<?php
// stats-lib.php — mesure d'audience maison, SANS cookie et sans donnée personnelle.
// On ne stocke que des compteurs par jour (pages vues, visiteurs uniques, pages, sources, appareils, évènements).
// Le « visiteur unique » est estimé avec un code irréversible (adresse IP + navigateur + sel secret + date) qui n'est gardé que la journée.
require_once __DIR__ . '/priv-lib.php';
const STATS_MOIS_CONSERVES = 25;   // conservation maximale des compteurs (recommandation CNIL : 25 mois)

function stats_dir() {
    $d = __DIR__ . '/stats-data';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
        @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($d . '/index.html', '');
    }
    return $d;
}
function stats_salt() {
    $f = priv_file(stats_dir() . '/salt.php', stats_dir() . '/.salt');
    $s = trim((string)priv_get($f));
    if (!$s) { $s = bin2hex(random_bytes(16)); priv_put($f, $s); }
    return $s;
}
// Modifie le fichier du mois sous verrou : $fn reçoit le tableau du jour et le modifie
function stats_update($jour, $fn) {
    $f = priv_file(stats_dir() . '/' . substr($jour, 0, 7) . '.php', stats_dir() . '/' . substr($jour, 0, 7) . '.json');
    $fp = @fopen($f, 'c+');
    if (!$fp) return;
    flock($fp, LOCK_EX);
    $m = json_decode(priv_read_fp($fp), true);
    if (!is_array($m)) $m = [];
    $j = $m[$jour] ?? ['views' => 0, 'visitors' => 0, 'pages' => [], 'refs' => [], 'dev' => [], 'ev' => []];
    $fn($j);
    $m[$jour] = $j;
    priv_write_fp($fp, json_encode($m, JSON_UNESCAPED_UNICODE));
    flock($fp, LOCK_UN); fclose($fp);
}
function stats_inc(&$arr, $k, $cap = 150) {
    if (!isset($arr[$k]) && count($arr) >= $cap) $k = 'autres';
    $arr[$k] = ($arr[$k] ?? 0) + 1;
}
function stats_event($nom) {
    $nom = preg_replace('/[^a-z0-9_]/', '', strtolower($nom));
    if ($nom === '') return;
    stats_update(date('Y-m-d'), function (&$j) use ($nom) { stats_inc($j['ev'], $nom, 30); });
}
function stats_hit($path, $ref, $mobile) {
    $jour = date('Y-m-d');
    $seen = stats_dir() . '/seen-' . $jour . '.php';
    $h = substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . stats_salt() . '|' . $jour), 0, 16);
    $nouveau = true;
    if (is_file($seen) && strpos((string)@file_get_contents($seen), $h) !== false) $nouveau = false;
    if ($nouveau) priv_append($seen, $h . "\n");
    stats_update($jour, function (&$j) use ($path, $ref, $mobile, $nouveau) {
        $j['views']++;
        if ($nouveau) { $j['visitors']++; stats_inc($j['refs'], $ref ?: 'direct', 60); stats_inc($j['dev'], $mobile ? 'mobile' : 'ordinateur', 5); }
        stats_inc($j['pages'], $path, 150);
    });
    if (mt_rand(1, 40) === 1) stats_menage($jour);
}
function stats_menage($aujourdhui) {
    foreach (glob(stats_dir() . '/seen-*.txt') ?: [] as $f) @unlink($f);   // ancien format lisible depuis le web
    foreach (glob(stats_dir() . '/seen-*.php') ?: [] as $f) if (basename($f) !== 'seen-' . $aujourdhui . '.php') @unlink($f);   // codes de visiteurs : jamais gardés plus d'un jour
    $lim = date('Y-m', strtotime('-' . STATS_MOIS_CONSERVES . ' months'));
    foreach (glob(stats_dir() . '/????-??.json') ?: [] as $f) priv_file(substr($f, 0, -5) . '.php', $f);   // anciens mois : convertis
    foreach (glob(stats_dir() . '/????-??.php') ?: [] as $f) if (substr(basename($f), 0, 7) < $lim) @unlink($f);
}

// Résumé des statistiques sur $jours jours (et la période d'avant, pour comparer) : utilisé par le Centre de Commandement.
function stats_resume($jours) {
    $jours = max(1, min(365, (int)$jours));
    $data = [];
    $nbMois = (int)ceil($jours * 2 / 28) + 1;
    for ($i = 0; $i < $nbMois; $i++) {
        $mois = stats_dir() . '/' . date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
        $m = json_decode((string)priv_get(priv_file($mois . '.php', $mois . '.json')), true);
        if (is_array($m)) $data += $m;
    }
    $r = ['jours' => $jours, 'visiteurs' => 0, 'vues' => 0, 'avant' => ['visiteurs' => 0, 'vues' => 0],
          'serie' => [], 'pages' => [], 'sources' => [], 'appareils' => [], 'evenements' => [], 'aujourdhui' => ['visiteurs' => 0, 'vues' => 0]];
    for ($i = 2 * $jours - 1; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $j = $data[$d] ?? null;
        if ($i >= $jours) { if ($j) { $r['avant']['visiteurs'] += $j['visitors']; $r['avant']['vues'] += $j['views']; } continue; }
        $r['serie'][] = [$d, $j ? (int)$j['visitors'] : 0, $j ? (int)$j['views'] : 0];
        if (!$j) continue;
        $r['visiteurs'] += $j['visitors']; $r['vues'] += $j['views'];
        foreach (['pages' => 'pages', 'refs' => 'sources', 'dev' => 'appareils', 'ev' => 'evenements'] as $k => $o)
            foreach ($j[$k] ?? [] as $n => $c) $r[$o][$n] = ($r[$o][$n] ?? 0) + $c;
    }
    $t = $data[date('Y-m-d')] ?? null;
    if ($t) $r['aujourdhui'] = ['visiteurs' => (int)$t['visitors'], 'vues' => (int)$t['views']];
    foreach (['pages' => 15, 'sources' => 15, 'appareils' => 5, 'evenements' => 10] as $k => $n) { arsort($r[$k]); $r[$k] = array_slice($r[$k], 0, $n, true); }
    return $r;
}

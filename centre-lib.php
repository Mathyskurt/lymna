<?php
// centre-lib.php — sauvegarde chiffrée des données du Centre de Commandement sur l'hébergement,
// avec historique des versions. Utilisé par admin-acces.php (après connexion) et auto-centre.php (tâches planifiées).
// Ouvert directement depuis le web, il n'affiche rien.

if (!function_exists('sec_dir')) { http_response_code(404); exit; }

const CENTRE_SNAP_MIN = 1800;      // une version d'historique au plus toutes les 30 minutes
const CENTRE_SNAP_GARDER = 60;     // les 60 versions les plus récentes sont toutes gardées…
const CENTRE_SNAP_JOURS = 120;     // …puis une par jour pendant 120 jours

function centre_dir() {
    $d = sec_dir() . '/centre';
    if (!is_dir($d)) @mkdir($d, 0750, true);
    return $d;
}

// Clé de chiffrement propre à l'hébergement (créée une fois, jamais transmise)
function centre_key($nom = 'centre') {
    $f = sec_dir() . '/' . preg_replace('/[^a-z0-9-]/', '', $nom) . '-cle.php';
    $k = is_file($f) ? priv_get($f) : '';
    if (!$k || strlen($k) !== 64) { $k = bin2hex(random_bytes(32)); priv_put($f, $k); @chmod($f, 0600); }
    return hex2bin($k);
}
function centre_seal($plain) {
    $iv = random_bytes(12); $tag = '';
    $ct = openssl_encrypt(gzencode($plain, 6), 'aes-256-gcm', centre_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}
function centre_open($sealed) {
    $b = base64_decode((string)$sealed, true);
    if ($b === false || strlen($b) < 29) return null;
    $p = openssl_decrypt(substr($b, 28), 'aes-256-gcm', centre_key(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
    if ($p === false) return null;
    $z = @gzdecode($p);
    return $z === false ? $p : $z;
}

// Fichier : PRIV_GUARD + JSON {rev, maj, appareil, taille, resume, data:<scellé>}
function centre_read_file($f, $avecDonnees = true) {
    $raw = is_file($f) ? priv_get($f) : false;
    if ($raw === false || $raw === '') return null;
    $j = json_decode($raw, true);
    if (!is_array($j)) return null;
    if ($avecDonnees) { $j['data'] = centre_open($j['data'] ?? ''); if ($j['data'] === null) return null; }
    else unset($j['data']);
    return $j;
}
function centre_write_file($f, $rev, $json, $appareil) {
    $meta = ['rev' => (int)$rev, 'maj' => date('c'), 'appareil' => mb_substr((string)$appareil, 0, 60), 'taille' => strlen($json),
             'resume' => centre_resume($json), 'data' => centre_seal($json)];
    $tmp = $f . '.tmp';
    if (priv_put($tmp, json_encode($meta, JSON_UNESCAPED_UNICODE)) === false) return false;
    @chmod($tmp, 0600);
    return @rename($tmp, $f);
}
// Petit résumé lisible (pour choisir entre deux versions sans les ouvrir)
function centre_resume($json) {
    $d = json_decode($json, true);
    if (!is_array($d)) return [];
    $fact = array_filter($d['documents'] ?? [], fn($x) => ($x['type'] ?? '') === 'facture');
    return ['clients' => count($d['clients'] ?? []), 'factures' => count($fact), 'prospects' => count($d['prospects'] ?? []),
            'rdv' => count($d['rdvs'] ?? []), 'documents' => count($d['documents'] ?? [])];
}

function centre_actuel_file() { return centre_dir() . '/actuel.php'; }
function centre_etat() { return centre_read_file(centre_actuel_file(), false); }
function centre_lire() { return centre_read_file(centre_actuel_file(), true); }

// Données décodées (tableau PHP) de la version actuelle, pour les tâches planifiées
function centre_db() { $c = centre_lire(); return $c ? json_decode($c['data'], true) : null; }

function centre_snapshot($json, $rev, $appareil, $force = false, $motif = '') {
    $d = centre_dir();
    $list = glob($d . '/v-*.php') ?: [];
    rsort($list);
    if (!$force && $list && filemtime($list[0]) > time() - CENTRE_SNAP_MIN) return;
    $f = $d . '/v-' . date('Ymd-His') . '-r' . (int)$rev . ($motif ? '-' . preg_replace('/[^a-z]/', '', $motif) : '') . '.php';
    centre_write_file($f, $rev, $json, $appareil);
    centre_prune();
}
function centre_prune() {
    $list = glob(centre_dir() . '/v-*.php') ?: [];
    rsort($list);
    $jours = []; $limite = time() - CENTRE_SNAP_JOURS * 86400;
    foreach ($list as $i => $f) {
        if ($i < CENTRE_SNAP_GARDER) continue;
        $jour = substr(basename($f), 2, 8);
        if (filemtime($f) < $limite || isset($jours[$jour])) { @unlink($f); continue; }
        $jours[$jour] = true;
    }
}
function centre_versions() {
    $out = [];
    $list = glob(centre_dir() . '/v-*.php') ?: [];
    rsort($list);
    foreach ($list as $f) {
        $m = centre_read_file($f, false);
        if (!$m) continue;
        $id = basename($f, '.php');
        $out[] = ['id' => $id, 'maj' => $m['maj'], 'rev' => $m['rev'], 'appareil' => $m['appareil'] ?? '', 'taille' => $m['taille'] ?? 0,
                  'resume' => $m['resume'] ?? [], 'motif' => strpos($id, '-archive') ? 'copie d’un autre appareil' : (strpos($id, '-avantrestauration') ? 'avant restauration' : (strpos($id, '-remplacee') ? 'version remplacée' : ''))];
    }
    return $out;
}

// Écrit une nouvelle version. $base = révision sur laquelle l'appareil a travaillé (conflit si une autre écriture est passée entre-temps).
function centre_ecrire($json, $base, $appareil, $force = false, $archiver = true) {
    if (json_decode($json) === null) return ['ok' => false, 'erreur' => 'données illisibles'];
    $fp = @fopen(centre_dir() . '/.verrou', 'c'); if ($fp) flock($fp, LOCK_EX);
    try {
        $cur = centre_etat();
        $rev = $cur ? (int)$cur['rev'] : 0;
        if (!$force && $cur && (int)$base !== $rev)
            return ['ok' => false, 'conflit' => true, 'rev' => $rev, 'maj' => $cur['maj'], 'appareil' => $cur['appareil'] ?? '', 'resume' => $cur['resume'] ?? []];
        if ($force && $cur && $archiver) { $old = centre_lire(); if ($old) centre_snapshot($old['data'], $old['rev'], $old['appareil'] ?? '', true, 'remplacee'); }
        if (!centre_write_file(centre_actuel_file(), $rev + 1, $json, $appareil)) return ['ok' => false, 'erreur' => 'écriture impossible sur l’hébergement'];
        centre_snapshot($json, $rev + 1, $appareil);
        return ['ok' => true, 'rev' => $rev + 1, 'maj' => date('c')];
    } finally { if ($fp) { flock($fp, LOCK_UN); fclose($fp); } }
}
// Garde une copie dans l'historique sans changer la version actuelle (ex. données d'un appareil qu'on choisit de ne pas garder)
function centre_archiver($json, $appareil) {
    if (json_decode($json) === null) return ['ok' => false];
    centre_snapshot($json, 0, $appareil, true, 'archive');
    return ['ok' => true];
}
function centre_restaurer($id, $appareil) {
    if (!preg_match('/^v-[0-9]{8}-[0-9]{6}-r[0-9]+(-[a-z]+)?$/', $id)) return ['ok' => false, 'erreur' => 'version inconnue'];
    $v = centre_read_file(centre_dir() . '/' . $id . '.php', true);
    if (!$v) return ['ok' => false, 'erreur' => 'version illisible'];
    $cur = centre_lire();
    if ($cur) centre_snapshot($cur['data'], $cur['rev'], $cur['appareil'] ?? '', true, 'avantrestauration');
    $r = centre_ecrire($v['data'], 0, $appareil . ' (restauration)', true, false);
    if ($r['ok']) $r['data'] = $v['data'];
    return $r;
}

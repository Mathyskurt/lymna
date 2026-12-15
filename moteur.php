<?php
// moteur.php — chiffres réels du bloc « lymna.engine » de la page d'accueil (aucune donnée personnelle).
//  - applis : applications présentées dans le Store (comptées dans les pages store/<rayon>/index.html)
//  - nouveaute : dernière mise à jour d'appli, dernier dossier ou dernier flash info (le plus récent)
//  - projets / dispo : « Projets en cours » et texte de disponibilité, saisis dans le Centre de Commandement (sec-data/vitrine.php)
// Résultat mis en cache 10 minutes dans sec-data/moteur-cache.php (fichier protégé).
require_once __DIR__ . '/priv-lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');

const MOTEUR_CACHE_S = 600;
$cache = __DIR__ . '/sec-data/moteur-cache.php';
$raw = is_file($cache) && filemtime($cache) > time() - MOTEUR_CACHE_S ? priv_get($cache) : false;
if ($raw !== false && is_array(json_decode($raw, true))) { echo $raw; exit; }

// Applications du Store
$noms = [];
$pages = glob(__DIR__ . '/store/*/index.html') ?: [];
$ordre = ['musique', 'restauration', 'associations', 'famille'];   // rayons payants d'abord
usort($pages, function ($x, $y) use ($ordre) { $a = array_search(basename(dirname($x)), $ordre); $b = array_search(basename(dirname($y)), $ordre); return ($a === false ? 99 : $a) <=> ($b === false ? 99 : $b); });
foreach ($pages as $f) {
    $s = (string)@file_get_contents($f);
    if (preg_match_all('#class="st-app-head".*?<(h2|h3)[^>]*>(.*?)</\1>#s', $s, $m)) {
        foreach ($m[2] as $n) { $n = trim(html_entity_decode(strip_tags($n), ENT_QUOTES, 'UTF-8')); if ($n !== '') $noms[$n] = true; }
    }
}
$noms = array_keys($noms);

// Projets en cours et disponibilité : saisis par Lymna.fr dans le Centre de Commandement (vide = non affiché)
$v = json_decode((string)priv_get(__DIR__ . '/sec-data/vitrine.php'), true); if (!is_array($v)) $v = [];
$projets = isset($v['projets']) && is_int($v['projets']) ? $v['projets'] : null;
$dispo = isset($v['dispo']) ? (string)$v['dispo'] : '';

// Dernière nouveauté : la plus récente entre la dernière mise à jour d'appli (version.json), le dernier dossier de la semaine et le dernier flash info
$cands = [];
$vj = json_decode((string)@file_get_contents(__DIR__ . '/lymna-caisse/version.json'), true);
if (is_array($vj) && !empty($vj['date']) && !empty($vj['version'])) {
    $t = $vj['history'][0]['items'][0]['t'] ?? '';
    $cands[] = ['date' => (string)$vj['date'], 'titre' => 'Lymna Caisse ' . $vj['version'] . ($t !== '' ? ' · ' . $t : ''), 'url' => '/store/lymna-caisse/', 'type' => 'Mise à jour'];
}
// Autres applis du Store qui publient leur version (fichier <appli>/version.json : version, date AAAA-MM-JJ, titre)
foreach ([['fetes', 'Lymna Fêtes', '/store/lymna-fetes/']] as [$dir, $nom, $url]) {
    $vx = json_decode((string)@file_get_contents(__DIR__ . '/' . $dir . '/version.json'), true);
    if (is_array($vx) && !empty($vx['date']) && !empty($vx['version']))
        $cands[] = ['date' => (string)$vx['date'], 'titre' => $nom . ' ' . $vx['version'] . (!empty($vx['titre']) ? ' · ' . $vx['titre'] : ''), 'url' => $url, 'type' => 'Mise à jour'];
}
$mois = ['janvier' => 1, 'février' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6, 'juillet' => 7, 'août' => 8, 'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'décembre' => 12];
$ah = (string)@file_get_contents(__DIR__ . '/actualites/index.html');
if (preg_match_all('#<a href="(/actualites/[a-z0-9-]+/)"[^>]*>.*?(\d{1,2})(?:er)? (janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre) (\d{4}).*?<h3[^>]*>(.*?)</h3>#su', $ah, $mm, PREG_SET_ORDER)) {
    foreach ($mm as $m) $cands[] = ['date' => sprintf('%04d-%02d-%02d', $m[4], $mois[$m[3]], $m[2]), 'titre' => trim(html_entity_decode(strip_tags($m[5]), ENT_QUOTES, 'UTF-8')), 'url' => $m[1], 'type' => 'Dossier'];
}
if (is_file(__DIR__ . '/actu-lib.php')) {
    require_once __DIR__ . '/actu-lib.php';
    $fl = actu_all();
    if ($fl) $cands[] = ['date' => (string)$fl[0]['date'], 'titre' => (string)($fl[0]['titre'] ?? $fl[0]['title'] ?? ''), 'url' => actu_url($fl[0]), 'type' => 'Flash info'];
}
$cands = array_values(array_filter($cands, function ($c) { return $c['titre'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $c['date']); }));
usort($cands, function ($a, $b) { return strcmp($b['date'], $a['date']); });
$nouveaute = $cands[0] ?? null;

$out = json_encode(['ok' => true, 'applis' => count($noms), 'noms' => $noms, 'projets' => $projets, 'dispo' => $dispo, 'nouveaute' => $nouveaute, 'maj' => date('c')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (is_dir(__DIR__ . '/sec-data')) priv_put($cache, $out);
echo $out;

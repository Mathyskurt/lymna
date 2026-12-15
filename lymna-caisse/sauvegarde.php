<?php
/* =========================================================================
   Lymna Caisse — sauvegardes en ligne
   À déposer dans le même dossier que la caisse.

   Chaque caisse y envoie, après chaque clôture, une sauvegarde complète
   CHIFFRÉE SUR LA TABLETTE (AES-256-GCM). Ce serveur ne peut pas la lire :
   elle s'ouvre avec le code de récupération du restaurant, ou, si le
   restaurant l'a autorisé, avec la clé privée de Lymna.fr (outil SAV).

   Rangement : sauvegardes-data/<dossier>/ où <dossier> est une empreinte du
   code de récupération (personne ne peut deviner le dossier d'un restaurant).
   Les 3 dernières versions sont gardées. Seule la tablette qui détient le
   jeton d'écriture peut ajouter une version.
   ========================================================================= */
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
// CORS : seuls lymna.fr et l'outil SAV (fichier ouvert sur l'ordinateur de Lymna.fr, origine « null ») sont autorisés.
// La caisse elle-même appelle ce fichier depuis le même site : elle n'a pas besoin de cet en-tête.
$origin = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
if ($origin === 'https://lymna.fr' || $origin === 'null') header('Access-Control-Allow-Origin: ' . $origin);
header('Vary: Origin');

const KEEP = 3;                    // versions gardées par restaurant
const MAX_PART = 2200000;          // octets par morceau envoyé
const MAX_PARTS = 40;              // soit ~85 Mo maximum par sauvegarde
const MAX_FOLDERS = 3000;
const ADMIN_FAILS_MAX = 10;         // jetons SAV refusés tolérés par adresse IP en 10 minutes

function out($data, $code = 200) { header('Content-Type: application/json; charset=utf-8'); http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function param($k) { return isset($_GET[$k]) ? (string) $_GET[$k] : ''; }
$guard = "<?php exit; ?>\n";
/* Clé SAV de Lymna.fr : « sav-cle.php » (protégé par <?php exit; ?>) en priorité, sinon l'ancien « sav-cle.json » */
function savCfg() {
  $g = "<?php exit; ?>\n";
  $php = __DIR__ . '/sav-cle.php'; $json = __DIR__ . '/sav-cle.json';
  // L'hébergement sert les .json à tout le monde : l'ancien sav-cle.json est converti en sav-cle.php (protégé), puis retiré
  // (un nouveau sav-cle.json déposé plus tard remplace la clé précédente de la même façon)
  if (is_file($json)) {
    $raw = @file_get_contents($json);
    if ($raw !== false && is_array(json_decode($raw, true)) && @file_put_contents($php, $g . $raw, LOCK_EX) !== false && @file_get_contents($php) === $g . $raw) @unlink($json);
  }
  foreach (array(__DIR__ . '/sav-cle.php', __DIR__ . '/sav-cle.json') as $f) {
    if (!is_file($f)) continue;
    $raw = (string) @file_get_contents($f);
    if (strpos($raw, $g) === 0) $raw = substr($raw, strlen($g));
    $c = json_decode($raw, true);
    if (is_array($c)) return $c;
  }
  return null;
}
/* Limite de débit par adresse IP (petits fichiers protégés dans $rlDir) */
function rlFile($rlDir, $name) { $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0'; return $rlDir . '/rl-' . $name . '-' . substr(sha1($ip . 'lymna-caisse'), 0, 24) . '.php'; }
function rlCount($rlDir, $name, $window, $add) {
  $g = "<?php exit; ?>\n"; $now = time();
  $h = @fopen(rlFile($rlDir, $name), 'c+'); if (!$h) return 0; // panne disque : on ne bloque pas
  flock($h, LOCK_EX);
  $raw = stream_get_contents($h); if (strpos($raw, $g) === 0) $raw = substr($raw, strlen($g));
  $t = json_decode($raw, true); $t = array_values(array_filter(is_array($t) ? $t : array(), function ($x) use ($now, $window) { return is_int($x) && $x > $now - $window; }));
  if ($add) $t[] = $now;
  ftruncate($h, 0); rewind($h); fwrite($h, $g . json_encode($t)); fflush($h);
  flock($h, LOCK_UN); fclose($h);
  if (mt_rand(1, 50) === 1) foreach (glob($rlDir . '/rl-*.php') ?: array() as $o) if (filemtime($o) < $now - 86400) @unlink($o);
  return count($t);
}
/* Une nouvelle sauvegarde n'est ouverte que pour une caisse connue de licence.php, en essai ou abonnée */
function licenceOk($id) {
  global $guard;
  $f = __DIR__ . '/licences-data/licences.php';
  if (!is_file($f)) return false;
  $raw = (string) @file_get_contents($f);
  if (strpos($raw, $guard) === 0) $raw = substr($raw, strlen($guard));
  $db = json_decode($raw, true);
  return is_array($db) && isset($db[$id]['status']) && in_array($db[$id]['status'], array('trial', 'active'), true);
}
function readMeta($file) { global $guard; if (!file_exists($file)) return null; $raw = file_get_contents($file); if (strpos($raw, $guard) === 0) $raw = substr($raw, strlen($guard)); $m = json_decode($raw, true); return is_array($m) ? $m : null; }
function writeMeta($file, $m) { global $guard; return @file_put_contents($file, $guard . json_encode($m, JSON_UNESCAPED_SLASHES), LOCK_EX) !== false; }

$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
if ($method === 'OPTIONS') { header('Access-Control-Allow-Methods: POST, GET'); header('Access-Control-Allow-Headers: Content-Type, X-Lymna-Token'); out(array('ok' => true)); }

$dir = __DIR__ . '/sauvegardes-data';
if (!is_dir($dir) && !@mkdir($dir, 0750, true)) out(array('error' => 'dossier sauvegardes-data impossible à créer (droits d’écriture)'), 500);
if (!file_exists($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
if (!file_exists($dir . '/index.html')) @file_put_contents($dir . '/index.html', '');

$a = param('a');
$lk = param('lk');
$lkOk = (bool) preg_match('/^[0-9a-f]{32}$/', $lk);
$verOk = function ($v) { return (bool) preg_match('/^\d{14}-[0-9a-z]{4}$/', $v); };

if ($method === 'GET' && $a === '') out(array('app' => 'lymna-sauvegarde', 'v' => 1));

/* ---------- liste des versions d'un restaurant (il faut connaître son code) ---------- */
if ($method === 'GET' && $a === 'list') {
  if (!$lkOk) out(array('error' => 'requête invalide'), 400);
  $m = readMeta("$dir/$lk/meta.php");
  out(array('ok' => true, 'versions' => $m ? $m['versions'] : array()));
}

/* ---------- téléchargement d'une version (contenu chiffré) ---------- */
if ($method === 'GET' && $a === 'get') {
  $ver = param('ver');
  if (!$lkOk || !$verOk($ver)) out(array('error' => 'requête invalide'), 400);
  $f = "$dir/$lk/$ver.bin";
  if (!file_exists($f)) out(array('error' => 'sauvegarde introuvable'), 404);
  header('Content-Type: application/octet-stream');
  header('Content-Length: ' . filesize($f));
  readfile($f);
  exit;
}

/* ---------- envoi d'une version, par morceaux, par la tablette ---------- */
if ($method === 'POST' && $a === 'put') {
  $ver = param('ver'); $part = (int) param('part'); $parts = (int) param('parts');
  $id = param('id');
  $token = isset($_SERVER['HTTP_X_LYMNA_TOKEN']) ? (string) $_SERVER['HTTP_X_LYMNA_TOKEN'] : '';
  if (!$lkOk || !$verOk($ver) || $parts < 1 || $parts > MAX_PARTS || $part < 0 || $part >= $parts || !preg_match('/^[2-9A-Z]{6}$/', $id) || !preg_match('/^[0-9a-f]{64}$/', $token)) out(array('error' => 'requête invalide'), 400);
  $body = file_get_contents('php://input', false, null, 0, MAX_PART + 1);
  if ($body === false || strlen($body) === 0 || strlen($body) > MAX_PART) out(array('error' => 'morceau trop gros ou vide'), 413);
  if ($part === 0 && substr($body, 0, 4) !== 'LYB1') out(array('error' => 'ce n’est pas une sauvegarde chiffrée de la caisse'), 400);

  $folder = "$dir/$lk";
  $metaFile = "$folder/meta.php";
  $m = readMeta($metaFile);
  if (!$m) {
    if (!licenceOk($id)) out(array('error' => 'caisse inconnue ou abonnement inactif : touchez « Vérifier maintenant » dans l’abonnement, puis recommencez'), 403);
    if (count(glob($dir . '/*', GLOB_ONLYDIR)) >= MAX_FOLDERS) out(array('error' => 'espace de sauvegarde plein : contactez Lymna.fr'), 507);
    if (!is_dir($folder) && !@mkdir($folder, 0750)) out(array('error' => 'écriture impossible'), 500);
    $m = array('id' => $id, 'writeHash' => hash('sha256', $token), 'createdAt' => gmdate('c'), 'versions' => array());
    if (!writeMeta($metaFile, $m)) out(array('error' => 'écriture impossible'), 500);
  } elseif (!hash_equals((string) $m['writeHash'], hash('sha256', $token))) { usleep(400000); out(array('error' => 'cette tablette n’est pas autorisée à écrire dans cette sauvegarde'), 403); }

  // morceaux oubliés depuis plus d'un jour : ménage
  foreach (glob("$folder/*.p[0-9]*") as $old) if (filemtime($old) < time() - 86400) @unlink($old);

  if (@file_put_contents("$folder/$ver.p$part", $body, LOCK_EX) === false) out(array('error' => 'écriture impossible'), 500);
  for ($i = 0; $i < $parts; $i++) if (!file_exists("$folder/$ver.p$i")) out(array('ok' => true, 'complete' => false));

  // tous les morceaux sont là : assemblage
  $tmp = "$folder/$ver.tmp"; $h = fopen($tmp, 'wb'); $size = 0;
  if (!$h) out(array('error' => 'écriture impossible'), 500);
  for ($i = 0; $i < $parts; $i++) { $c = file_get_contents("$folder/$ver.p$i"); $size += strlen($c); fwrite($h, $c); }
  fclose($h);
  for ($i = 0; $i < $parts; $i++) @unlink("$folder/$ver.p$i");
  if (!@rename($tmp, "$folder/$ver.bin")) out(array('error' => 'écriture impossible'), 500);

  $m = readMeta($metaFile);
  $m['id'] = $id;
  $m['versions'] = array_values(array_filter($m['versions'], function ($v) use ($ver) { return $v['ver'] !== $ver; }));
  $m['versions'][] = array('ver' => $ver, 'size' => $size, 'at' => gmdate('c'));
  while (count($m['versions']) > KEEP) { $gone = array_shift($m['versions']); @unlink("$folder/" . $gone['ver'] . '.bin'); }
  if (!writeMeta($metaFile, $m)) out(array('error' => 'écriture impossible'), 500);
  out(array('ok' => true, 'complete' => true, 'size' => $size, 'versions' => $m['versions']));
}

/* ---------- vue d'ensemble pour l'outil SAV de Lymna.fr (jeton de Lymna.fr) ---------- */
if ($method === 'POST' && $a === 'admin') {
  $cfg = savCfg();
  $in = json_decode(file_get_contents('php://input', false, null, 0, 4000), true);
  $token = is_array($in) && isset($in['token']) ? (string) $in['token'] : '';
  if (rlCount($dir, 'admin', 600, false) >= ADMIN_FAILS_MAX) out(array('error' => 'trop d’essais : réessayez dans 10 minutes'), 429);
  if (!is_array($cfg) || !isset($cfg['listHash']) || !hash_equals((string) $cfg['listHash'], hash('sha256', $token))) { rlCount($dir, 'admin', 600, true); usleep(400000); out(array('error' => 'jeton refusé'), 403); }
  $items = array();
  foreach (glob($dir . '/*', GLOB_ONLYDIR) as $f) {
    $m = readMeta("$f/meta.php");
    if ($m) $items[] = array('lk' => basename($f), 'id' => $m['id'], 'createdAt' => $m['createdAt'], 'versions' => $m['versions']);
  }
  out(array('ok' => true, 'items' => $items));
}
out(array('error' => 'action inconnue'), 400);

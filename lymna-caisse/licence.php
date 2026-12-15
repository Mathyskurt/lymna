<?php
/* =========================================================================
   Lymna Caisse — abonnements (activation des caisses)
   À déposer dans le même dossier que la caisse.

   Chaque caisse demande ici son état d'abonnement avec son n° d'installation.
   Une caisse jamais vue démarre en ESSAI (30 jours). Lymna.fr active,
   prolonge ou suspend chaque caisse depuis l'outil SAV (jeton de Lymna.fr,
   le même que pour les enregistrements : fichier sav-cle.php, ou à défaut sav-cle.json).

   Rien de personnel ici : seulement le n° d'installation, les dates et la
   version du logiciel.
   ========================================================================= */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
// CORS : seuls lymna.fr et l'outil SAV (fichier ouvert sur l'ordinateur de Lymna.fr, origine « null ») sont autorisés.
// La caisse elle-même appelle ce fichier depuis le même site : elle n'a pas besoin de cet en-tête.
$origin = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
if ($origin === 'https://lymna.fr' || $origin === 'null') header('Access-Control-Allow-Origin: ' . $origin);
header('Vary: Origin');

const TRIAL_DAYS = 30;
const TRIAL_PER_IP_HOUR = 5;           // nouvelles caisses en essai acceptées par adresse IP et par heure
const ADMIN_FAILS_MAX = 10;             // jetons SAV refusés tolérés par adresse IP en 10 minutes
const MAX_ITEMS = 5000;
const NOTICE_DAYS = 15;                 // résiliation au plus tard 15 jours avant l'échéance annuelle
const LYMNA_MAIL = 'contact@lymna.fr'; // reçoit une copie de chaque résiliation
date_default_timezone_set('Europe/Paris');

function out($data, $code = 200) { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
$guard = "<?php exit; ?>\n";
$dir = __DIR__ . '/licences-data';
if (!is_dir($dir) && !@mkdir($dir, 0750, true)) out(array('error' => 'dossier licences-data impossible à créer (droits d’écriture)'), 500);
if (!file_exists($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
if (!file_exists($dir . '/index.html')) @file_put_contents($dir . '/index.html', '');
$file = $dir . '/licences.php';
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

/* Lecture-modification-écriture sous verrou (plusieurs caisses en même temps) */
function withDb($fn) {
  global $file, $guard;
  $h = fopen($file, 'c+'); if (!$h) out(array('error' => 'écriture impossible'), 500);
  flock($h, LOCK_EX);
  $raw = stream_get_contents($h);
  if (strpos($raw, $guard) === 0) $raw = substr($raw, strlen($guard));
  $db = json_decode($raw, true); if (!is_array($db)) $db = array();
  $res = $fn($db);
  if ($res['save']) { ftruncate($h, 0); rewind($h); fwrite($h, $guard . json_encode($db, JSON_UNESCAPED_SLASHES)); fflush($h); }
  flock($h, LOCK_UN); fclose($h);
  return $res['out'];
}
function publicState($l) {
  return array('id' => $l['id'], 'status' => $l['status'], 'until' => $l['until'], 'note' => isset($l['msg']) ? $l['msg'] : '',
    'termEnd' => isset($l['termEnd']) ? $l['termEnd'] : '', 'cancel' => isset($l['cancel']) ? $l['cancel'] : null);
}
function plusYear($d) { return date('Y-m-d', strtotime($d . ' +1 year')); }
/* Reconduction tacite et fin de contrat, à la date du jour (heure de Paris) */
function refresh(&$l) {
  $today = date('Y-m-d'); $changed = false;
  if (!empty($l['cancel']) && $today > $l['cancel']['effective'] && $l['status'] !== 'ended') { $l['status'] = 'ended'; $changed = true; }
  if ($l['status'] === 'active' && !empty($l['termEnd']) && empty($l['cancel'])) {
    while ($today > $l['termEnd']) { $l['termEnd'] = plusYear($l['termEnd']); $changed = true; }
  }
  return $changed;
}

$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
if ($method === 'OPTIONS') { header('Access-Control-Allow-Methods: POST, GET'); header('Access-Control-Allow-Headers: Content-Type'); out(array('ok' => true)); }

/* ---------- une caisse demande son état ---------- */
if ($method === 'GET') {
  $id = isset($_GET['id']) ? (string) $_GET['id'] : '';
  if ($id === '') out(array('app' => 'lymna-licence', 'v' => 1));
  if (!preg_match('/^[2-9A-Z]{6}$/', $id)) out(array('error' => 'n° d’installation invalide'), 400);
  $ver = isset($_GET['v']) ? substr(preg_replace('/[^0-9.]/', '', (string) $_GET['v']), 0, 12) : '';
  $state = withDb(function (&$db) use ($id, $ver) {
    $now = time(); $save = false;
    if (!isset($db[$id])) {
      if (count($db) >= MAX_ITEMS) out(array('error' => 'registre plein : contactez Lymna.fr'), 507);
      global $dir;
      if (rlCount($dir, 'trial', 3600, false) >= TRIAL_PER_IP_HOUR) out(array('error' => 'trop de nouvelles caisses depuis cette connexion : réessayez dans une heure'), 429);
      rlCount($dir, 'trial', 3600, true);
      $db[$id] = array('id' => $id, 'status' => 'trial', 'until' => gmdate('Y-m-d', $now + TRIAL_DAYS * 86400), 'firstSeen' => gmdate('c', $now), 'lastSeen' => gmdate('c', $now), 'version' => $ver);
      $save = true;
    } elseif (strtotime($db[$id]['lastSeen']) < $now - 3600 || $db[$id]['version'] !== $ver) {
      $db[$id]['lastSeen'] = gmdate('c', $now); $db[$id]['version'] = $ver; $save = true;
    }
    // empreinte du secret de la caisse (enregistrée au premier contact) : seule cette caisse peut résilier
    $k = isset($_GET['k']) ? (string) $_GET['k'] : '';
    if (empty($db[$id]['keyHash']) && preg_match('/^[0-9a-f]{64}$/', $k)) { $db[$id]['keyHash'] = $k; $save = true; }
    if (refresh($db[$id])) $save = true;
    return array('save' => $save, 'out' => publicState($db[$id]));
  });
  out(array('app' => 'lymna-licence', 'ok' => true, 'today' => date('Y-m-d')) + $state);
}

/* ---------- gestion par l'outil SAV de Lymna.fr ---------- */
if ($method !== 'POST') out(array('error' => 'méthode non prise en charge'), 405);
$in = json_decode(file_get_contents('php://input', false, null, 0, 8000), true);
$action = is_array($in) && isset($in['action']) ? (string) $in['action'] : '';

/* ---------- résiliation demandée par la caisse elle-même (secret de la caisse) ---------- */
if ($action === 'cancel' || $action === 'uncancel') {
  $id = isset($in['id']) ? (string) $in['id'] : '';
  $secret = isset($in['secret']) ? (string) $in['secret'] : '';
  if (!preg_match('/^[2-9A-Z]{6}$/', $id) || strlen($secret) < 16) out(array('error' => 'requête invalide'), 400);
  $res = withDb(function (&$db) use ($id, $secret, $action) {
    if (!isset($db[$id]) || empty($db[$id]['keyHash'])) return array('save' => false, 'out' => array('error' => 'caisse inconnue : touchez « Vérifier maintenant » puis recommencez', 'code' => 404));
    if (!hash_equals((string) $db[$id]['keyHash'], hash('sha256', $secret))) { usleep(400000); return array('save' => false, 'out' => array('error' => 'cette caisse n’est pas autorisée', 'code' => 403)); }
    $l = &$db[$id]; refresh($l);
    $today = date('Y-m-d');
    if ($action === 'uncancel') {
      if (empty($l['cancel'])) return array('save' => false, 'out' => array('ok' => true) + publicState($l));
      if ($today > $l['cancel']['effective']) return array('save' => false, 'out' => array('error' => 'le contrat est déjà terminé', 'code' => 409));
      $l['cancelHistory'][] = $l['cancel'] + array('withdrawnAt' => date('c'));
      unset($l['cancel']);
      return array('save' => true, 'out' => array('ok' => true, 'withdrawn' => true) + publicState($l));
    }
    if (!empty($l['cancel'])) return array('save' => false, 'out' => array('ok' => true, 'already' => true) + publicState($l));
    if ($l['status'] === 'trial') return array('save' => false, 'out' => array('error' => 'aucun abonnement en cours (période d’essai)', 'code' => 409));
    if ($l['status'] === 'ended') return array('save' => false, 'out' => array('error' => 'le contrat est déjà terminé', 'code' => 409));
    $term = !empty($l['termEnd']) ? $l['termEnd'] : $l['until'];
    $deadline = date('Y-m-d', strtotime($term . ' -' . NOTICE_DAYS . ' days'));
    $effective = $today <= $deadline ? $term : plusYear($term);
    $l['cancel'] = array('requestedAt' => date('c'), 'effective' => $effective, 'deadline' => $deadline, 'onTime' => $today <= $deadline, 'ref' => strtoupper(substr(bin2hex(random_bytes(4)), 0, 8)));
    return array('save' => true, 'out' => array('ok' => true) + publicState($l));
  });
  if (isset($res['code'])) { $c = $res['code']; unset($res['code']); out($res, $c); }
  if ($action === 'cancel' && empty($res['already']) && function_exists('mail')) {
    $c = $res['cancel'];
    @mail(LYMNA_MAIL, "Résiliation Lymna Caisse $id", "La caisse $id a demandé la résiliation de son abonnement.\nDemande enregistrée le " . $c['requestedAt'] . " (réf. " . $c['ref'] . ").\nFin du contrat : " . $c['effective'] . " à 23 h 59.\n", 'Content-Type: text/plain; charset=utf-8');
  }
  out($res);
}

$cfg = savCfg();
$token = is_array($in) && isset($in['token']) ? (string) $in['token'] : '';
if (rlCount($dir, 'admin', 600, false) >= ADMIN_FAILS_MAX) out(array('error' => 'trop d’essais : réessayez dans 10 minutes'), 429);
if (!is_array($cfg) || !isset($cfg['listHash']) || !hash_equals((string) $cfg['listHash'], hash('sha256', $token))) { rlCount($dir, 'admin', 600, true); usleep(400000); out(array('error' => 'jeton refusé'), 403); }
if ($action === 'list') {
  $items = withDb(function (&$db) { $save = false; foreach ($db as &$l) if (refresh($l)) $save = true; unset($l); return array('save' => $save, 'out' => $db); });
  foreach ($items as &$l) unset($l['keyHash']); unset($l);
  out(array('ok' => true, 'today' => date('Y-m-d'), 'items' => array_values($items)));
}
if ($action === 'set') {
  $id = isset($in['id']) ? (string) $in['id'] : '';
  $status = isset($in['status']) ? (string) $in['status'] : '';
  $until = isset($in['until']) ? (string) $in['until'] : '';
  $msg = isset($in['msg']) ? (function_exists('mb_substr') ? mb_substr((string) $in['msg'], 0, 140, 'UTF-8') : substr((string) $in['msg'], 0, 140)) : '';
  if (!preg_match('/^[2-9A-Z]{6}$/', $id) || !in_array($status, array('trial', 'active', 'suspended', 'ended'), true) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $until)) out(array('error' => 'requête invalide'), 400);
  $term = isset($in['termEnd']) ? (string) $in['termEnd'] : '';
  if ($term !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $term)) out(array('error' => 'échéance invalide'), 400);
  $clear = !empty($in['clearCancel']);
  $l = withDb(function (&$db) use ($id, $status, $until, $msg, $term, $clear) {
    if (!isset($db[$id])) $db[$id] = array('id' => $id, 'firstSeen' => gmdate('c'), 'lastSeen' => '', 'version' => '');
    $l = &$db[$id];
    $l['status'] = $status; $l['until'] = $until; $l['msg'] = $msg; $l['changedAt'] = gmdate('c');
    if ($term !== '') $l['termEnd'] = $term;
    elseif ($status === 'active' && empty($l['termEnd'])) $l['termEnd'] = date('Y-m-d', strtotime('+1 year -1 day'));
    if ($clear && !empty($l['cancel'])) { $l['cancelHistory'][] = $l['cancel'] + array('clearedByLymnaAt' => date('c')); unset($l['cancel']); if ($l['status'] === 'ended') $l['status'] = 'active'; }
    refresh($l);
    $o = $l; unset($o['keyHash']);
    return array('save' => true, 'out' => $o);
  });
  out(array('ok' => true, 'item' => $l));
}
out(array('error' => 'action inconnue'), 400);

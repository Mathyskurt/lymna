<?php
/* =========================================================================
   Lymna Caisse — boîte de dépôt des enregistrements d'assistance
   À déposer dans le même dossier que la caisse, avec « sav-cle.json »
   (clé publique créée par l'outil SAV de Lymna.fr), ou sa version protégée
   « sav-cle.php » (même contenu précédé de <?php exit; ?> et d'un retour à la ligne).
   Le fichier de clé n'est plus lisible depuis le web : la caisse lit la partie
   publique (kid, clé publique) ici, avec sav.php?cle=1.

   Chaque caisse y dépose son enregistrement CHIFFRÉ sur la tablette avec la
   clé publique de Lymna.fr : ce serveur ne peut pas le lire. Seul l'outil SAV
   de Lymna.fr, avec sa clé privée protégée par mot de passe, le déchiffre,
   puis le supprime d'ici après l'avoir récupéré.
   ========================================================================= */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
// CORS : seuls lymna.fr et l'outil SAV (fichier ouvert sur l'ordinateur de Lymna.fr, origine « null ») sont autorisés.
// La caisse elle-même appelle ce fichier depuis le même site : elle n'a pas besoin de cet en-tête.
$origin = isset($_SERVER['HTTP_ORIGIN']) ? (string) $_SERVER['HTTP_ORIGIN'] : '';
if ($origin === 'https://lymna.fr' || $origin === 'null') header('Access-Control-Allow-Origin: ' . $origin);
header('Vary: Origin');

function out($data, $code = 200) { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function b64ok($v, $max) { return is_string($v) && strlen($v) > 0 && strlen($v) <= $max && preg_match('/^[A-Za-z0-9+\/=]+$/', $v); }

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
$cfg = savCfg();
$ready = is_array($cfg) && isset($cfg['kid'], $cfg['listHash'], $cfg['publicKey']);
$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
if ($method === 'OPTIONS') { header('Access-Control-Allow-Methods: POST, GET'); header('Access-Control-Allow-Headers: Content-Type'); out(array('ok' => true)); }
if ($method === 'GET' && isset($_GET['cle'])) {
  // partie publique de la clé de Lymna.fr, pour la caisse (jamais l'empreinte du jeton SAV)
  if (!$ready) out(array('error' => 'clé de Lymna.fr absente'), 404);
  $pub = array('app' => 'lymna-sav');
  foreach (array('v', 'kid', 'alg', 'publicKey', 'createdAt') as $k) if (isset($cfg[$k])) $pub[$k] = $cfg[$k];
  $pub['app'] = 'lymna-sav';
  out($pub);
}
if ($method === 'GET') out(array('app' => 'lymna-sav', 'v' => 1, 'ready' => $ready));
if ($method !== 'POST') out(array('error' => 'méthode non prise en charge'), 405);
if (!$ready) out(array('error' => 'enregistrement non activé : clé Lymna.fr (sav-cle.json) absente'), 503);

$dir = __DIR__ . '/sav-data';
if (!is_dir($dir) && !@mkdir($dir, 0750, true)) out(array('error' => 'dossier sav-data impossible à créer (droits d’écriture)'), 500);
if (!file_exists($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
if (!file_exists($dir . '/index.html')) @file_put_contents($dir . '/index.html', '');
$guard = "<?php exit; ?>\n";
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

$in = json_decode(file_get_contents('php://input', false, null, 0, 64000), true);
if (!is_array($in) || !isset($in['action'])) out(array('error' => 'requête invalide'), 400);
$action = (string) $in['action'];

/* ---------- dépôt par une caisse ---------- */
if ($action === 'register') {
  $id = isset($in['id']) ? (string) $in['id'] : '';
  $enc = isset($in['enc']) && is_array($in['enc']) ? $in['enc'] : null;
  if (!preg_match('/^[2-9A-Z]{6}$/', $id)) out(array('error' => 'n° d’installation invalide'), 400);
  if (!isset($in['kid']) || $in['kid'] !== $cfg['kid']) out(array('error' => 'la clé de Lymna.fr a changé : rechargez la caisse et recommencez'), 409);
  if (!$enc || !b64ok(isset($enc['ek']) ? $enc['ek'] : null, 1200) || !b64ok(isset($enc['iv']) ? $enc['iv'] : null, 40) || !b64ok(isset($enc['ct']) ? $enc['ct'] : null, 20000)) out(array('error' => 'contenu invalide'), 400);
  if (count(glob($dir . '/*.php')) >= 1000 && !file_exists("$dir/$id.php")) out(array('error' => 'boîte de dépôt pleine'), 507);
  $rec = array('id' => $id, 'kid' => $cfg['kid'], 'receivedAt' => gmdate('c'), 'enc' => array('alg' => 'RSA-OAEP-256+A256GCM', 'ek' => $enc['ek'], 'iv' => $enc['iv'], 'ct' => $enc['ct']));
  if (@file_put_contents("$dir/$id.php", $guard . json_encode($rec, JSON_UNESCAPED_SLASHES), LOCK_EX) === false) out(array('error' => 'écriture impossible'), 500);
  out(array('ok' => true, 'receivedAt' => $rec['receivedAt']));
}

/* ---------- récupération et suppression par l'outil SAV (jeton de Lymna.fr) ---------- */
$token = isset($in['token']) ? (string) $in['token'] : '';
if (rlCount($dir, 'admin', 600, false) >= 10) out(array('error' => 'trop d’essais : réessayez dans 10 minutes'), 429);
if (!hash_equals((string) $cfg['listHash'], hash('sha256', $token))) { rlCount($dir, 'admin', 600, true); usleep(400000); out(array('error' => 'jeton refusé'), 403); }
if ($action === 'list') {
  $items = array();
  foreach (glob($dir . '/*.php') as $f) {
    $raw = file_get_contents($f);
    if (strpos($raw, $guard) === 0) $raw = substr($raw, strlen($guard));
    $r = json_decode($raw, true);
    if (is_array($r)) $items[] = $r;
  }
  out(array('ok' => true, 'items' => $items));
}
if ($action === 'delete') {
  $n = 0;
  foreach ((isset($in['ids']) && is_array($in['ids'])) ? $in['ids'] : array() as $id) {
    if (is_string($id) && preg_match('/^[2-9A-Z]{6}$/', $id) && file_exists("$dir/$id.php") && @unlink("$dir/$id.php")) $n++;
  }
  out(array('ok' => true, 'deleted' => $n));
}
out(array('error' => 'action inconnue'), 400);

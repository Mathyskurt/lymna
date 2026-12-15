<?php
/* =========================================================================
   Lymna Caisse — relais entre la caisse et l'écran cuisine
   À déposer dans le même dossier que la caisse (index.html).
   Ne contient que des bons de cuisine (table, couverts, plats, notes) :
   ni nom de client, ni montant, ni donnée de vente.
   Les bons terminés sont effacés après 12 h, tous les bons après 48 h.
   ========================================================================= */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

function out($data, $code = 200) {
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
function txt($v, $max) {
  $v = is_scalar($v) ? (string) $v : '';
  $v = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $v);
  if ($v === null) return '';
  return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : substr($v, 0, $max);
}
function ident($v) { $v = is_scalar($v) ? (string) $v : ''; return preg_match('/^[A-Za-z0-9_-]{1,40}$/', $v) ? $v : ''; }
function key_ok($v) { $v = is_scalar($v) ? (string) $v : ''; return preg_match('/^[A-Za-z0-9_-]{1,10}$/', $v) ? $v : ''; }
function num($v, $min, $max) { $n = is_numeric($v) ? (int) $v : 0; return max($min, min($max, $n)); }

$channel = isset($_GET['c']) ? (string) $_GET['c'] : '';
if ($channel === '') out(array('app' => 'lymna-cuisine', 'v' => 1));
if (!preg_match('/^[a-f0-9]{32}$/', $channel)) out(array('error' => 'canal invalide'), 400);

$dir = __DIR__ . '/cuisine-data';
if (!is_dir($dir) && !@mkdir($dir, 0750, true)) out(array('error' => 'dossier cuisine-data impossible à créer (droits d’écriture)'), 500);
if (!file_exists($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
if (!file_exists($dir . '/index.html')) @file_put_contents($dir . '/index.html', '');
$file = $dir . '/' . $channel . '.php';
$guard = "<?php exit; ?>\n"; // le fichier ne peut pas être lu depuis le web

function decode_state($raw, $guard) {
  if ($raw === false || $raw === '') return null;
  if (strpos($raw, $guard) === 0) $raw = substr($raw, strlen($guard));
  $st = json_decode($raw, true);
  if (!is_array($st) || !isset($st['tickets']) || !is_array($st['tickets'])) return null;
  $st['rev'] = isset($st['rev']) ? (int) $st['rev'] : 0;
  if (!isset($st['soldout']) || !is_array($st['soldout'])) $st['soldout'] = array();
  if (!isset($st['menu']) || !is_array($st['menu'])) $st['menu'] = array();
  return $st;
}
/* Réponse complète : bons, plats épuisés (toujours un objet JSON) et liste des plats de la carte */
function full($st) { return array('rev' => $st['rev'], 'exists' => true, 'tickets' => $st['tickets'], 'soldout' => (object) $st['soldout'], 'menu' => $st['menu']); }
function since_param() { return isset($_GET['since']) && is_numeric($_GET['since']) ? (int) $_GET['since'] : -1; }

/* ---------- lecture (écran cuisine et caisse) ---------- */
$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
if ($method === 'GET') {
  if (!file_exists($file)) out(array('rev' => 0, 'exists' => false, 'tickets' => array()));
  $fp = @fopen($file, 'r');
  if (!$fp) out(array('error' => 'lecture impossible'), 500);
  flock($fp, LOCK_SH);
  $st = decode_state(stream_get_contents($fp), $guard);
  flock($fp, LOCK_UN); fclose($fp);
  if ($st === null) out(array('rev' => 0, 'exists' => true, 'tickets' => array(), 'soldout' => new stdClass(), 'menu' => array()));
  if ($st['rev'] === since_param()) out(array('rev' => $st['rev'], 'exists' => true));
  out(full($st));
}
if ($method !== 'POST') out(array('error' => 'méthode non prise en charge'), 405);

/* ---------- écriture : liste d'opérations ---------- */
$raw = file_get_contents('php://input', false, null, 0, 400000);
$in = json_decode($raw, true);
if (!is_array($in) || !isset($in['ops']) || !is_array($in['ops'])) out(array('error' => 'requête invalide'), 400);

$fp = @fopen($file, 'c+');
if (!$fp) out(array('error' => 'écriture impossible (droits sur cuisine-data)'), 500);
flock($fp, LOCK_EX);
$st = decode_state(stream_get_contents($fp), $guard);
if ($st === null) $st = array('rev' => 0, 'tickets' => array(), 'soldout' => array(), 'menu' => array());
$now = (int) round(microtime(true) * 1000);

function find_ticket(&$st, $id) {
  foreach ($st['tickets'] as $i => $t) if ($t['id'] === $id) return $i;
  return -1;
}
foreach (array_slice($in['ops'], 0, 200) as $op) {
  if (!is_array($op) || !isset($op['op'])) continue;
  $kind = (string) $op['op'];
  if ($kind === 'add' && isset($op['ticket']) && is_array($op['ticket'])) {
    $t = $op['ticket'];
    $id = ident(isset($t['id']) ? $t['id'] : '');
    if ($id === '' || find_ticket($st, $id) >= 0) continue;
    $items = array();
    foreach (array_slice(isset($t['items']) && is_array($t['items']) ? $t['items'] : array(), 0, 80) as $i => $it) {
      if (!is_array($it)) continue;
      $k = key_ok(isset($it['key']) ? $it['key'] : (string) $i);
      if ($k === '') $k = (string) $i;
      $items[] = array('key' => $k, 'pid' => ident(isset($it['pid']) ? $it['pid'] : ''), 'name' => txt(isset($it['name']) ? $it['name'] : '', 80), 'qty' => num(isset($it['qty']) ? $it['qty'] : 1, 1, 999),
        'note' => txt(isset($it['note']) ? $it['note'] : '', 160), 'course' => num(isset($it['course']) ? $it['course'] : 3, 1, 5));
    }
    $st['tickets'][] = array('id' => $id, 'table' => txt(isset($t['table']) ? $t['table'] : '', 40), 'covers' => num(isset($t['covers']) ? $t['covers'] : 0, 0, 999),
      'staff' => txt(isset($t['staff']) ? $t['staff'] : '', 40), 'sentAt' => num(isset($t['sentAt']) ? $t['sentAt'] : $now, 0, PHP_INT_MAX),
      'items' => $items, 'struck' => new stdClass(), 'cleared' => new stdClass(), 'status' => 'pending', 'doneAt' => null);
    continue;
  }
  /* plat épuisé (signalé par la cuisine ou la caisse) : jusqu'à ce qu'on le remette en vente */
  if ($kind === 'soldout') {
    $pid = ident(isset($op['pid']) ? $op['pid'] : '');
    if ($pid === '') continue;
    if (!empty($op['v'])) { if (count($st['soldout']) < 300) $st['soldout'][$pid] = array('name' => txt(isset($op['name']) ? $op['name'] : '', 80), 'at' => $now); }
    else unset($st['soldout'][$pid]);
    continue;
  }
  /* liste des plats envoyés en cuisine, pour que la cuisine puisse en déclarer un épuisé avant toute commande */
  if ($kind === 'menu' && isset($op['items']) && is_array($op['items'])) {
    $menu = array();
    foreach (array_slice($op['items'], 0, 300) as $it) {
      if (!is_array($it)) continue;
      $pid = ident(isset($it['pid']) ? $it['pid'] : '');
      if ($pid !== '') $menu[] = array('pid' => $pid, 'name' => txt(isset($it['name']) ? $it['name'] : '', 80), 'course' => num(isset($it['course']) ? $it['course'] : 3, 1, 5));
    }
    $st['menu'] = $menu;
    continue;
  }
  $i = find_ticket($st, ident(isset($op['id']) ? $op['id'] : ''));
  if ($i < 0) continue;
  $t = &$st['tickets'][$i];
  $t['struck'] = (array) $t['struck']; $t['cleared'] = (array) $t['cleared'];
  $v = !empty($op['v']);
  if ($kind === 'strike' || $kind === 'clear') {
    $k = key_ok(isset($op['k']) ? $op['k'] : '');
    $field = $kind === 'strike' ? 'struck' : 'cleared';
    if ($k !== '') { if ($v) $t[$field][$k] = true; else unset($t[$field][$k]); }
  } elseif ($kind === 'restore') {
    $t['cleared'] = array();
  } elseif ($kind === 'done') {
    $t['status'] = $v ? 'done' : 'pending';
    $t['doneAt'] = $v ? num(isset($op['at']) ? $op['at'] : $now, 0, PHP_INT_MAX) : null;
  }
  unset($t);
}

/* ménage : terminés > 12 h, tous > 48 h, 40 terminés au plus */
$keep = array(); $done = array();
foreach ($st['tickets'] as $t) {
  $t['struck'] = (object) (array) $t['struck']; $t['cleared'] = (object) (array) $t['cleared']; // toujours des objets JSON
  if ($t['sentAt'] < $now - 48 * 3600000) continue;
  if ($t['status'] === 'done') { if ($t['doneAt'] >= $now - 12 * 3600000) $done[] = $t; }
  else $keep[] = $t;
}
usort($done, function ($a, $b) { return $b['doneAt'] <=> $a['doneAt']; });
$st['tickets'] = array_merge(array_slice($keep, -250), array_slice($done, 0, 40));
$st['rev'] = $st['rev'] + 1;

ftruncate($fp, 0); rewind($fp);
$st['soldout'] = (object) $st['soldout'];
fwrite($fp, $guard . json_encode($st, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$st['soldout'] = (array) $st['soldout'];
fflush($fp); flock($fp, LOCK_UN); fclose($fp);
out(full($st));

<?php
// t.php — reçoit la « pastille » de mesure d'audience (sans cookie). Répond toujours 204, sans contenu.
require __DIR__ . '/lib.php';
require __DIR__ . '/stats-lib.php';
http_response_code(204);
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
if (($_SERVER['HTTP_DNT'] ?? '') === '1' || ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1') exit;                        // « Ne pas me suivre » respecté
$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
if ($ua === '' || preg_match('~bot|crawl|spider|slurp|curl|wget|python|headless|preview|monitor|facebookexternalhit|lighthouse~i', $ua)) exit;   // robots ignorés
if (!sec_same_origin() || empty($_SERVER['HTTP_ORIGIN']) && empty($_SERVER['HTTP_REFERER'])) exit;
if (!sec_rate('stat', sec_ip(), 120, 3600)) exit;
$p = parse_url((string)($_POST['p'] ?? '/'), PHP_URL_PATH) ?: '/';
if (!preg_match('~^/[a-zA-Z0-9/_.-]{0,118}$~', $p)) exit;
$ref = '';
$rh = strtolower((string)parse_url((string)($_POST['r'] ?? ''), PHP_URL_HOST));
$own = strtolower(preg_replace('/^www\./', '', (string)preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')));
if ($rh !== '' && preg_match('/^[a-z0-9.-]{3,60}$/', $rh) && preg_replace('/^www\./', '', $rh) !== $own) $ref = preg_replace('/^(www|m|l)\./', '', $rh);
stats_hit($p, $ref, (bool)preg_match('~Mobi|Android|iPhone|iPad~i', $ua));

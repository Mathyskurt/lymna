<?php
// fetes-public.php — informations publiques de Lymna Fêtes (jamais de clé secrète).
//   GET  : adresses des liens de paiement Stripe, pour la page du Store.
//   POST : signal d'ouverture du logiciel (un par appareil et par jour, sans donnée personnelle) pour les compteurs du Centre.
require_once __DIR__ . '/fetes-lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    http_response_code(204);
    if (!sec_same_origin() || !sec_rate('fetes-ouv', sec_ip(), 30, 3600)) exit;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('~bot|crawl|spider|headless|curl|wget|python~i', $ua)) exit;
    fe_compter(($_POST['n'] ?? '') === '1', ($_POST['l'] ?? '') === '1');
    exit;
}
$liens = [];
foreach (FETES_PAIEMENT as $code => $url) $liens[$code] = preg_match('#^https://(buy|checkout)\.stripe\.com/#', $url) === 1 ? $url : '';
echo json_encode(['enabled' => (bool)array_filter($liens) && fe_cle_ok(), 'liens' => $liens], JSON_UNESCAPED_SLASHES);

<?php
// tournee-public.php — donne à la page lymna.fr/store/tournee/ les adresses des liens de paiement Stripe (jamais de clé secrète).
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/tournee-config.php';
function trn_lien_ok($u) { return preg_match('#^https://(buy|checkout)\.stripe\.com/#', (string)$u) === 1; }
echo json_encode([
    'mensuel' => trn_lien_ok(TOURNEE_PAIEMENT_MENSUEL) ? TOURNEE_PAIEMENT_MENSUEL : '',
    'annuel'  => trn_lien_ok(TOURNEE_PAIEMENT_ANNUEL) ? TOURNEE_PAIEMENT_ANNUEL : '',
]);

<?php
// stripe-public.php — donne à la page VoltDJ l'adresse du lien de paiement Stripe (jamais de clé secrète).
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
require_once __DIR__ . '/stripe-config.php';
$ok = preg_match('#^https://(buy|checkout)\.stripe\.com/#', STRIPE_PAYMENT_LINK) === 1;
echo json_encode(['enabled' => $ok, 'link' => $ok ? STRIPE_PAYMENT_LINK : '']);

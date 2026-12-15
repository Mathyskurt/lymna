<?php
// quizroom-acheter.php — bouton « Acheter » de /store/quizroom/ : envoie vers le lien de paiement Stripe de Quizroom
// en ajoutant client_reference_id=quizroom, pour que stripe-webhook.php reconnaisse la vente à coup sûr.
require_once __DIR__ . '/quizroom-config.php';
header('Cache-Control: no-store');
if (QUIZROOM_PAIEMENT === '') { header('Location: /store/quizroom/#prix', true, 302); exit; }
header('Location: ' . QUIZROOM_PAIEMENT . (strpos(QUIZROOM_PAIEMENT, '?') === false ? '?' : '&') . 'client_reference_id=quizroom', true, 302);

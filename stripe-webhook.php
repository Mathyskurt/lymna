<?php
// stripe-webhook.php — reçoit les notifications de Stripe (achat, remboursement) et gère les clés de licence VoltDJ, Tournée, Lymna Fêtes et Quizroom.
// À déclarer dans Stripe › Développeurs › Webhooks (voir stripe-config.php). Stripe réessaie en cas d'échec.
require_once __DIR__ . '/paddle-lib.php';      // fonctions des licences (clés, e-mail, activation) communes à tous les moyens de paiement
require_once __DIR__ . '/stripe-config.php';
header('Content-Type: text/plain; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('POST uniquement'); }

$raw = (string)file_get_contents('php://input');
if (strlen($raw) > 1000000) { http_response_code(413); exit; }

// Signature Stripe : en-tête « t=horodatage,v1=signature » ; HMAC-SHA256 de « horodatage.contenu » avec la clé whsec_…
function st_verify($raw, $header, $secret, $tolerance = 300) {
    if ($secret === '' || $header === '') return false;
    $t = null; $sigs = [];
    foreach (explode(',', $header) as $part) {
        $kv = explode('=', trim($part), 2);
        if (count($kv) !== 2) continue;
        if ($kv[0] === 't') $t = $kv[1];
        if ($kv[0] === 'v1') $sigs[] = $kv[1];
    }
    if (!$t || !ctype_digit($t) || !$sigs || abs(time() - (int)$t) > $tolerance) return false;
    $calc = hash_hmac('sha256', $t . '.' . $raw, $secret);
    foreach ($sigs as $s) if (hash_equals($calc, $s)) return true;
    return false;
}
if (!st_verify($raw, $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '', STRIPE_WEBHOOK_SECRET)) {
    sec_log('stripe', 'signature');
    http_response_code(400); exit('signature invalide');
}
$ev = json_decode($raw, true);
if (!is_array($ev) || empty($ev['type'])) { http_response_code(400); exit('format'); }
$type = $ev['type']; $o = $ev['data']['object'] ?? [];

// Lymna Fêtes (comités des fêtes) : licences signées LF1, reconnues par leur lien ou leur montant (paiement unique)
if (is_file(__DIR__ . '/fetes-lib.php')) { require_once __DIR__ . '/fetes-lib.php'; fe_webhook($type, $o, $ev); }   // s'arrête ici (exit) si l'évènement concerne Lymna Fêtes

// Quizroom (jeu de quiz, 9,90 €) : clé QZR1 fabriquée et envoyée par e-mail, reconnue par son lien ou client_reference_id=quizroom
if (is_file(__DIR__ . '/quizroom-lib.php')) { require_once __DIR__ . '/quizroom-lib.php'; qz_webhook($type, $o, $ev); }   // s'arrête ici (exit) si l'évènement concerne Quizroom

// Tournée (logiciel pour artisans) : ses liens de paiement, renouvellements et remboursements sont traités à part
require_once __DIR__ . '/tournee-lib.php';
trn_webhook($type, $o, $ev);   // s'arrête ici (exit) si l'évènement concerne Tournée

// Achat payé : une clé de licence est créée et envoyée par e-mail
if ($type === 'checkout.session.completed' || $type === 'checkout.session.async_payment_succeeded') {
    if (($o['payment_status'] ?? '') !== 'paid') { http_response_code(200); exit('pas encore payé'); }   // virement en attente : on attend « async_payment_succeeded »
    if (STRIPE_PAYMENT_LINK_ID !== '' && ($o['payment_link'] ?? '') !== STRIPE_PAYMENT_LINK_ID) { http_response_code(200); exit('autre produit'); }
    $sid = (string)($o['id'] ?? '');
    if ($sid === '') { http_response_code(400); exit('session'); }
    $tf = pd_txn_file('stripe:' . $sid);
    $fp = @fopen(pd_dir() . '/lock', 'c'); if ($fp) flock($fp, LOCK_EX);
    if (pd_read($tf)) { if ($fp) { flock($fp, LOCK_UN); fclose($fp); } http_response_code(200); exit('déjà traité'); }
    $email = (string)($o['customer_details']['email'] ?? ($o['customer_email'] ?? ''));
    $pi = is_string($o['payment_intent'] ?? null) ? $o['payment_intent'] : '';
    $key = pd_new_key();
    $okKey = pd_write(pd_key_file($key), ['key' => $key, 'txn' => $sid, 'payment_intent' => $pi, 'email' => $email, 'status' => 'active',
        'created' => date('c'), 'env' => !empty($ev['livemode']) ? 'stripe-production' : 'stripe-test', 'amount' => $o['amount_total'] ?? null]);
    // Écriture ratée : on ne marque pas la session comme traitée et on répond 500 pour que Stripe réessaie plus tard
    if (!$okKey || !pd_write($tf, ['key' => $key])) {
        if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
        http_response_code(500); exit('écriture impossible, réessayez');
    }
    if ($pi !== '') pd_write(pd_txn_file('stripe-pi:' . $pi), ['key' => $key]);
    if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
    $sent = $email !== '' ? pd_send_key($email, $key) : false;
    stat_event('vente_voltdj');
    notify_phone('Vente VoltDJ', $sent ? 'Nouvelle vente VoltDJ (Stripe) : la clé a été envoyée par e-mail.' : 'Nouvelle vente VoltDJ (Stripe) : e-mail NON envoyé, retrouvez la clé dans paddle-data.', $sent ? 4 : 5);
    http_response_code(200); exit('ok');
}

// Remboursement total : la licence est désactivée
if ($type === 'charge.refunded') {
    $pi = is_string($o['payment_intent'] ?? null) ? $o['payment_intent'] : '';
    if ($pi !== '' && !empty($o['refunded'])) {
        $t = pd_read(pd_txn_file('stripe-pi:' . $pi));
        if ($t && !empty($t['key'])) {
            $kf = pd_key_file($t['key']); $r = pd_read($kf);
            if ($r && $r['status'] !== 'refunded') { $r['status'] = 'refunded'; $r['refunded'] = date('c'); pd_write($kf, $r); notify_phone('Remboursement VoltDJ', 'Une licence VoltDJ a été désactivée (remboursement Stripe).', 3); }
        }
    }
    http_response_code(200); exit('ok');
}
http_response_code(200); echo 'ignoré';

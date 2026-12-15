<?php
// tournee-lib.php — licences de Tournée : clés, attestations signées, e-mail d'envoi.
// Inclus par tournee-licence.php et stripe-webhook.php. Ne produit aucune sortie.
require_once __DIR__ . '/tournee-config.php';
require_once __DIR__ . '/lib.php';

function trn_dir() {
    $d = __DIR__ . '/tournee-data';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
        @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($d . '/index.html', '');
    }
    return $d;
}
function trn_norm($k) { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$k)); }
function trn_format($k) {
    $k = trn_norm($k);
    if (strlen($k) !== 15 || strpos($k, TOURNEE_PREFIX) !== 0) return null;
    return TOURNEE_PREFIX . '-' . substr($k, 3, 4) . '-' . substr($k, 7, 4) . '-' . substr($k, 11, 4);
}
// Données protégées (fichiers .php qui s'arrêtent dès la première ligne, voir priv-lib.php)
function trn_key_file($k) { return trn_dir() . '/k-' . hash('sha256', trn_norm($k)) . '.php'; }
function trn_idx_file($t) { return trn_dir() . '/i-' . hash('sha256', (string)$t) . '.php'; }
function trn_read($f) { $j = priv_get($f); $a = $j === false ? null : json_decode($j, true); return is_array($a) ? $a : null; }
function trn_write($f, $a) { return priv_put($f, json_encode($a, JSON_UNESCAPED_UNICODE)) !== false; }
function trn_lock() { $fp = @fopen(trn_dir() . '/lock', 'c'); if ($fp) flock($fp, LOCK_EX); return $fp; }
function trn_unlock($fp) { if ($fp) { flock($fp, LOCK_UN); fclose($fp); } }

function trn_new_key() {
    $al = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    do {
        $s = '';
        for ($i = 0; $i < 12; $i++) $s .= $al[random_int(0, strlen($al) - 1)];
        $k = TOURNEE_PREFIX . '-' . substr($s, 0, 4) . '-' . substr($s, 4, 4) . '-' . substr($s, 8, 4);
    } while (is_file(trn_key_file($k)));
    return $k;
}
// Fin de période selon la formule (en secondes Unix) ; null = sans fin
function trn_fin_formule($formule, $depuis = null) {
    $t = $depuis ?: time();
    if ($formule === 'mensuel') return $t + 31 * 86400;
    if ($formule === 'annuel') return $t + 366 * 86400;
    return null;
}

// ---------- Paire de clés de signature (créée sur le serveur au premier usage, jamais transmise) ----------
function trn_cle_privee() {
    $f = trn_dir() . '/signature.php';
    $pem = priv_get($f);
    if ($pem === false || strpos($pem, 'PRIVATE KEY') === false) {
        $fp = trn_lock();
        $pem = priv_get($f);
        if ($pem === false || strpos($pem, 'PRIVATE KEY') === false) {
            $k = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
            if (!$k || !openssl_pkey_export($k, $pem)) { trn_unlock($fp); return null; }
            priv_put($f, $pem);
        }
        trn_unlock($fp);
    }
    return openssl_pkey_get_private($pem);
}
function trn_b64url($bin) { return rtrim(strtr(base64_encode($bin), '+/', '-_'), '='); }
// Clé publique au format JWK (lue par l'application pour vérifier les attestations)
function trn_jwk() {
    $k = trn_cle_privee();
    if (!$k) return null;
    $d = openssl_pkey_get_details($k);
    if (empty($d['ec']['x']) || empty($d['ec']['y'])) return null;
    $pad = function ($b) { return str_pad($b, 32, "\0", STR_PAD_LEFT); };
    return ['kty' => 'EC', 'crv' => 'P-256', 'x' => trn_b64url($pad($d['ec']['x'])), 'y' => trn_b64url($pad($d['ec']['y'])), 'ext' => true];
}
// Signature DER (openssl) -> format brut r||s (64 octets) attendu par WebCrypto
function trn_der_vers_brut($der) {
    $p = 0;
    if (ord($der[$p++]) !== 0x30) return null;
    $len = ord($der[$p++]); if ($len & 0x80) { $p += $len & 0x7f; }
    $lire = function () use ($der, &$p) {
        if (ord($der[$p++]) !== 0x02) return null;
        $l = ord($der[$p++]);
        $v = substr($der, $p, $l); $p += $l;
        $v = ltrim($v, "\0");
        return str_pad($v, 32, "\0", STR_PAD_LEFT);
    };
    $r = $lire(); $s = $lire();
    return ($r === null || $s === null || strlen($r) !== 32 || strlen($s) !== 32) ? null : $r . $s;
}
// Attestation « charge.signature » : valable pour une entreprise, jusqu'à exp
function trn_jeton($rec, $espace) {
    $k = trn_cle_privee();
    if (!$k) return null;
    $j = isset($rec['jusqua']) && $rec['jusqua'] ? (int)$rec['jusqua'] : null;
    $exp = time() + 45 * 86400;
    if ($j) $exp = min($exp, $j + TOURNEE_GRACE_JOURS * 86400);
    $charge = trn_b64url(json_encode(['p' => 'tournee', 'e' => $espace, 'k' => substr(hash('sha256', $rec['key']), 0, 12), 'f' => $rec['formule'] ?? '', 'v' => time(), 'exp' => $exp, 'j' => $j], JSON_UNESCAPED_SLASHES));
    if (!openssl_sign($charge, $der, $k, OPENSSL_ALGO_SHA256)) return null;
    $brut = trn_der_vers_brut($der);
    return $brut === null ? null : $charge . '.' . trn_b64url($brut);
}
// La licence est-elle utilisable maintenant ?
function trn_active($rec) {
    if (!$rec || ($rec['status'] ?? '') !== 'active') return false;
    if (!empty($rec['jusqua']) && (int)$rec['jusqua'] + TOURNEE_GRACE_JOURS * 86400 < time()) return false;
    return true;
}

function trn_send_key($email, $key, $formule) {
    $subject = '=?UTF-8?B?' . base64_encode('Votre licence Tournée') . '?=';
    $f = ['mensuel' => 'abonnement mensuel', 'annuel' => 'abonnement annuel', 'a_vie' => 'licence à vie'][$formule] ?? 'licence';
    $body = "Bonjour,\r\n\r\nMerci pour votre achat de Tournée ($f).\r\n\r\nVotre clé de licence : $key\r\n\r\n"
          . "Pour l'activer :\r\n1. ouvrez Tournée : " . TOURNEE_APP_URL . "\r\n2. créez votre entreprise (ou ouvrez-la si vous l'avez déjà essayée) ;\r\n3. Réglages › Licence › collez la clé › Activer.\r\n\r\n"
          . "La clé fonctionne pour " . (TOURNEE_ENTREPRISES > 1 ? TOURNEE_ENTREPRISES . ' entreprises' : 'une entreprise') . ", sur tous ses appareils (ordinateur du bureau et téléphones de l'équipe).\r\n"
          . "Le guide d'utilisation illustré : " . TOURNEE_GUIDE_URL . "\r\n\r\n"
          . "Conservez cet e-mail : la clé vous permet de réinstaller Tournée à tout moment.\r\n"
          . ($formule !== 'a_vie' ? "Votre abonnement se renouvelle automatiquement ; vous pouvez le résilier à tout moment depuis le reçu Stripe ou en écrivant à contact@lymna.fr.\r\n" : '')
          . "Le reçu de votre paiement vous est envoyé par Stripe ; une facture vous est délivrée sur simple demande.\r\n"
          . "Vous disposez de 14 jours pour vous rétracter, sans frais : https://lymna.fr/store/retractation/?k=" . rawurlencode($key) . "\r\n"
          . "Une question ? Répondez à ce message ou écrivez à contact@lymna.fr.\r\n\r\nLymna.fr";
    $h = ['From: Lymna.fr <' . TOURNEE_FROM . '>', 'Reply-To: contact@lymna.fr', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
    return @mail($email, $subject, $body, implode("\r\n", $h));
}

// ---------- Paiements enregistrés dans la licence (pour le Centre de Commandement et le livre des recettes) ----------
// Chaque encaissement (premier paiement, renouvellements) est noté une seule fois, avec son identifiant Stripe.
function trn_noter_paiement(&$r, $id, $montant, $quand = null) {
    if ($id === '' || $montant === null) return false;
    $r['paiements'] = $r['paiements'] ?? [];
    foreach ($r['paiements'] as $p) if (($p['id'] ?? '') === $id) return false;
    $r['paiements'][] = ['id' => $id, 'date' => date('c', $quand ?: time()), 'montant' => (int)$montant];
    return true;
}
// Remboursement : rattaché au dernier paiement non encore remboursé (au plus son montant)
function trn_noter_remboursement(&$r, $charge, $montant) {
    $r['remboursements'] = $r['remboursements'] ?? [];
    foreach ($r['remboursements'] as $x) if (($x['charge'] ?? '') === $charge) return false;
    $r['remboursements'][] = ['charge' => $charge, 'date' => date('c'), 'montant' => (int)$montant];
    for ($i = count($r['paiements'] ?? []) - 1; $i >= 0; $i--) {
        if (empty($r['paiements'][$i]['rembourse'])) {
            $r['paiements'][$i]['rembourse'] = date('c');
            $r['paiements'][$i]['montant_rembourse'] = min((int)$montant, (int)$r['paiements'][$i]['montant']);
            break;
        }
    }
    return true;
}
// Liste des licences vendues (lecture seule, pour admin-acces.php)
function trn_ventes() {
    $out = [];
    foreach (glob(trn_dir() . '/k-*.php') ?: [] as $f) {
        $r = trn_read($f);
        if (!$r || empty($r['created'])) continue;
        // Licences vendues avant l'enregistrement des paiements : le premier paiement est reconstitué
        $p = $r['paiements'] ?? [];
        if (!$p && isset($r['amount'])) $p = [['id' => (string)($r['session'] ?? ''), 'date' => $r['created'], 'montant' => (int)$r['amount']]];
        $out[] = ['cle' => substr((string)$r['key'], 0, 9) . '…', 'email' => $r['email'] ?? '', 'formule' => $r['formule'] ?? '', 'statut' => $r['status'] ?? '',
                  'env' => $r['env'] ?? '', 'creee' => $r['created'], 'jusqua' => isset($r['jusqua']) ? date('c', (int)$r['jusqua']) : null,
                  'entreprises' => count($r['espaces'] ?? []), 'paiements' => $p, 'session' => (string)($r['session'] ?? '')];
    }
    usort($out, fn($a, $b) => strcmp($b['creee'], $a['creee']));
    return $out;
}
// Formule d'un paiement : par l'identifiant du lien (TOURNEE_LIENS), sinon par le montant d'un abonnement (TOURNEE_MONTANTS)
function trn_formule_session($o) {
    $lien = (string)($o['payment_link'] ?? '');
    if ($lien !== '' && isset(TOURNEE_LIENS[$lien])) return TOURNEE_LIENS[$lien];
    if (($o['mode'] ?? '') !== 'subscription' || !defined('TOURNEE_MONTANTS')) return null;
    $m = (int)($o['amount_subtotal'] ?? ($o['amount_total'] ?? 0));
    return TOURNEE_MONTANTS[$m] ?? null;
}

// ---------- Évènements Stripe (appelé par stripe-webhook.php) : renvoie true si l'évènement concernait Tournée ----------
function trn_webhook($type, $o, $ev) {
    // Achat payé (paiement unique ou premier paiement d'un abonnement)
    if ($type === 'checkout.session.completed' || $type === 'checkout.session.async_payment_succeeded') {
        $formule = trn_formule_session($o);
        if ($formule === null) return false;
        if (($o['payment_status'] ?? '') !== 'paid') { http_response_code(200); exit('pas encore payé'); }
        $sid = (string)($o['id'] ?? '');
        if ($sid === '') { http_response_code(400); exit('session'); }
        $fp = trn_lock();
        if (trn_read(trn_idx_file('session:' . $sid))) { trn_unlock($fp); http_response_code(200); exit('déjà traité'); }
        $email = (string)($o['customer_details']['email'] ?? ($o['customer_email'] ?? ''));
        $pi = is_string($o['payment_intent'] ?? null) ? $o['payment_intent'] : '';
        $sub = is_string($o['subscription'] ?? null) ? $o['subscription'] : '';
        $cus = is_string($o['customer'] ?? null) ? $o['customer'] : '';
        $inv = is_string($o['invoice'] ?? null) ? $o['invoice'] : '';
        $key = trn_new_key();
        $rec = ['key' => $key, 'formule' => $formule, 'status' => 'active', 'email' => $email, 'session' => $sid, 'payment_intent' => $pi, 'subscription' => $sub, 'customer' => $cus,
                'jusqua' => trn_fin_formule($formule), 'espaces' => [], 'created' => date('c'), 'env' => !empty($ev['livemode']) ? 'stripe-production' : 'stripe-test', 'amount' => $o['amount_total'] ?? null];
        trn_noter_paiement($rec, $inv !== '' ? $inv : $sid, $o['amount_total'] ?? null);
        if (!trn_write(trn_key_file($key), $rec) || !trn_write(trn_idx_file('session:' . $sid), ['key' => $key])) {
            trn_unlock($fp); http_response_code(500); exit('écriture impossible, réessayez');
        }
        if ($pi !== '') trn_write(trn_idx_file('pi:' . $pi), ['key' => $key]);
        if ($sub !== '') trn_write(trn_idx_file('sub:' . $sub), ['key' => $key]);
        if ($cus !== '') trn_write(trn_idx_file('cus:' . $cus), ['key' => $key]);
        trn_unlock($fp);
        $sent = $email !== '' ? trn_send_key($email, $key, $formule) : false;
        stat_event('vente_tournee');
        notify_phone('Vente Tournée', $sent ? 'Nouvelle vente Tournée (' . $formule . ') : la clé a été envoyée par e-mail.' : 'Nouvelle vente Tournée : e-mail NON envoyé, retrouvez la clé dans tournee-data.', $sent ? 4 : 5);
        http_response_code(200); exit('ok');
    }
    // Renouvellement d'abonnement payé : prolonge la licence jusqu'à la fin de la nouvelle période
    if ($type === 'invoice.paid') {
        $sub = $o['subscription'] ?? ($o['parent']['subscription_details']['subscription'] ?? '');
        if (!is_string($sub) || $sub === '') return false;
        $t = trn_read(trn_idx_file('sub:' . $sub));
        if (!$t) return false;
        $fp = trn_lock();
        $kf = trn_key_file($t['key']); $r = trn_read($kf);
        if ($r) {
            $fin = 0;
            foreach (($o['lines']['data'] ?? []) as $l) $fin = max($fin, (int)($l['period']['end'] ?? 0));
            if ($fin > 0) $r['jusqua'] = max((int)($r['jusqua'] ?? 0), $fin);
            $inv = (string)($o['id'] ?? '');
            // Le premier paiement est déjà noté à l'achat (checkout) : on ne le compte pas deux fois
            if (($o['billing_reason'] ?? '') === 'subscription_create' && !empty($r['paiements'])) $inv = '';
            if (trn_noter_paiement($r, $inv, $o['amount_paid'] ?? null, (int)($o['status_transitions']['paid_at'] ?? 0) ?: null) && ($o['billing_reason'] ?? '') === 'subscription_cycle')
                notify_phone('Renouvellement Tournée', 'Abonnement Tournée renouvelé (' . number_format(((int)($o['amount_paid'] ?? 0)) / 100, 2, ',', ' ') . ' €).', 3);
            if (($r['status'] ?? '') === 'impaye') $r['status'] = 'active';
            $r['renouvele'] = date('c');
            trn_write($kf, $r);
        }
        trn_unlock($fp);
        http_response_code(200); exit('ok');
    }
    // Abonnement terminé (résiliation effective, impayés) : la licence s'arrête à la fin de la période payée
    if ($type === 'customer.subscription.deleted') {
        $sub = (string)($o['id'] ?? '');
        $t = $sub !== '' ? trn_read(trn_idx_file('sub:' . $sub)) : null;
        if (!$t) return false;
        $fp = trn_lock();
        $kf = trn_key_file($t['key']); $r = trn_read($kf);
        if ($r) {
            $r['jusqua'] = (int)($o['ended_at'] ?? 0) ?: time();
            $r['status'] = 'termine'; $r['termine'] = date('c');
            trn_write($kf, $r);
            notify_phone('Tournée', 'Un abonnement Tournée est terminé.', 3);
        }
        trn_unlock($fp);
        http_response_code(200); exit('ok');
    }
    // Remboursement total : licence désactivée
    // (paiement unique : par le paiement ; abonnement : par la facture, sinon par le client Stripe)
    if ($type === 'charge.refunded') {
        $pi = is_string($o['payment_intent'] ?? null) ? $o['payment_intent'] : '';
        $t = $pi !== '' ? trn_read(trn_idx_file('pi:' . $pi)) : null;
        $inv = is_string($o['invoice'] ?? null) ? $o['invoice'] : '';
        $cus = is_string($o['customer'] ?? null) ? $o['customer'] : '';
        // Un client qui a aussi acheté VoltDJ : un remboursement VoltDJ reste à VoltDJ
        $voltdj = $pi !== '' && function_exists('pd_read') && function_exists('pd_txn_file') && pd_read(pd_txn_file('stripe-pi:' . $pi));
        if (!$t && !$voltdj && $cus !== '') $t = trn_read(trn_idx_file('cus:' . $cus));
        if (!$t) return false;
        $fp = trn_lock();
        $kf = trn_key_file($t['key']); $r = trn_read($kf);
        if ($r) {
            $nouveau = trn_noter_remboursement($r, (string)($o['id'] ?? ($pi ?: $inv)), (int)($o['amount_refunded'] ?? 0));
            if (!empty($o['refunded']) && $r['status'] !== 'refunded') {
                $r['status'] = 'refunded'; $r['refunded'] = date('c');
                notify_phone('Remboursement Tournée', 'Une licence Tournée a été désactivée (remboursement Stripe).', 3);
            }
            if ($nouveau || !empty($o['refunded'])) trn_write($kf, $r);
        }
        trn_unlock($fp);
        http_response_code(200); exit('ok');
    }
    return false;
}

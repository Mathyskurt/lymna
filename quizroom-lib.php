<?php
// quizroom-lib.php — licences de Quizroom : fabrication des clés QZR1 (Ed25519, libsodium), ventes Stripe, e-mails.
// Inclus par stripe-webhook.php, admin-acces.php et quizroom-acheter.php. Ne produit aucune sortie.
// Clé = signature Ed25519 de « quizroom-v1|<e-mail en minuscules> », écrite en base 31 (104 caractères, alphabet sans I L O 0 1),
// précédée de « QZR1- » et coupée tous les 8 caractères. Le jeu la vérifie avec la clé publique, même sans internet.
require_once __DIR__ . '/quizroom-config.php';
require_once __DIR__ . '/lib.php';

const QUIZROOM_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

function qz_dir() {
    $d = __DIR__ . '/quizroom-data';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
        @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($d . '/index.html', '');
    }
    return $d;
}
function qz_rec_file($id) { return qz_dir() . '/l-' . hash('sha256', (string)$id) . '.php'; }
function qz_idx_file($t) { return qz_dir() . '/i-' . hash('sha256', (string)$t) . '.php'; }
function qz_read($f) { $j = priv_get($f); $a = $j === false ? null : json_decode($j, true); return is_array($a) ? $a : null; }
function qz_write($f, $a) { return priv_put($f, json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false; }
function qz_lock() { $fp = @fopen(qz_dir() . '/lock', 'c'); if ($fp) flock($fp, LOCK_EX); return $fp; }
function qz_unlock($fp) { if ($fp) { flock($fp, LOCK_UN); fclose($fp); } }
function qz_eur($c) { return number_format(((int)$c) / 100, 2, ',', ' ') . ' €'; }
function qz_norm_email($e) { return strtolower(trim((string)$e)); }

// ---------- Clé de signature (installée une fois depuis le Centre, rangée dans sec-data/, jamais renvoyée) ----------
function qz_cle_file() { return sec_dir() . '/quizroom-cle.php'; }
function qz_sodium_ok() { return function_exists('sodium_crypto_sign_seed_keypair') && function_exists('sodium_crypto_sign_detached'); }
// Clé secrète libsodium (64 octets) ou null
function qz_cle_privee() {
    if (!qz_sodium_ok() || !is_file(qz_cle_file())) return null;
    $seed = base64_decode(trim((string)priv_get(qz_cle_file())), true);
    if ($seed === false || strlen($seed) !== 32) return null;
    $kp = sodium_crypto_sign_seed_keypair($seed);
    if (base64_encode(sodium_crypto_sign_publickey($kp)) !== QUIZROOM_PUB) return null;
    return sodium_crypto_sign_secretkey($kp);
}
function qz_cle_ok() { return qz_cle_privee() !== null; }
// Renvoie '' si tout va bien, sinon le message d'erreur
function qz_installer_cle($texte) {
    if (!qz_sodium_ok()) return "Ce serveur n'a pas l'extension PHP « sodium » : demandez à votre hébergeur de l'activer (PHP 7.2 ou plus récent).";
    $b64 = preg_replace('/\s+/', '', (string)$texte);
    $seed = base64_decode($b64, true);
    if ($seed === false || strlen($seed) !== 32) return "Ce n'est pas la clé secrète Quizroom (une ligne de 44 caractères finissant par « = »).";
    $kp = sodium_crypto_sign_seed_keypair($seed);
    if (base64_encode(sodium_crypto_sign_publickey($kp)) !== QUIZROOM_PUB) return 'Cette clé ne correspond pas à la clé publique intégrée au jeu : les licences seraient refusées.';
    $sig = sodium_crypto_sign_detached('essai', sodium_crypto_sign_secretkey($kp));
    if (!sodium_crypto_sign_verify_detached($sig, 'essai', sodium_crypto_sign_publickey($kp))) return 'Vérification de la signature impossible.';
    return priv_put(qz_cle_file(), base64_encode($seed)) !== false ? '' : "Écriture impossible dans sec-data/.";
}
// 64 octets -> 104 caractères en base 31 (division posée, sans GMP ni BCMath)
function qz_base31($bin) {
    $n = array_values(unpack('C*', $bin)); $s = '';
    for ($i = 0; $i < 104; $i++) {
        $r = 0;
        foreach ($n as $k => $o) { $v = ($r << 8) | $o; $n[$k] = intdiv($v, 31); $r = $v % 31; }
        $s = QUIZROOM_ALPHABET[$r] . $s;
    }
    return $s;
}
function qz_cle_pour($email) {
    $sk = qz_cle_privee(); if ($sk === null) return null;
    $sig = sodium_crypto_sign_detached('quizroom-v1|' . qz_norm_email($email), $sk);
    return 'QZR1-' . implode('-', str_split(qz_base31($sig), 8));
}

// ---------- Licences ----------
// $o : email, nom, montant (centimes), env, source, session, pi, note
function qz_creer($o) {
    $email = qz_norm_email($o['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return null;
    $key = qz_cle_pour($email);
    if (!$key) return null;
    $id = date('ymd') . '-' . bin2hex(random_bytes(4));
    $rec = ['id' => $id, 'key' => $key, 'email' => $email, 'nom' => trim(mb_substr((string)($o['nom'] ?? ''), 0, 80)),
            'montant' => (int)($o['montant'] ?? 0), 'status' => 'active', 'env' => $o['env'] ?? 'manuel', 'source' => $o['source'] ?? 'manuel',
            'session' => (string)($o['session'] ?? ''), 'pi' => (string)($o['pi'] ?? ''), 'created' => date('c'), 'note' => (string)($o['note'] ?? '')];
    return qz_write(qz_rec_file($id), $rec) ? $rec : null;
}
function qz_licences() {
    $out = [];
    foreach (glob(qz_dir() . '/l-*.php') ?: [] as $f) { $r = qz_read($f); if ($r && !empty($r['id'])) $out[] = $r; }
    usort($out, fn($a, $b) => strcmp($b['created'], $a['created']));
    return $out;
}
function qz_licence($id) { return qz_read(qz_rec_file($id)); }

function qz_mail($to, $sujet, $texte) {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $h = ['From: Lymna.fr <' . QUIZROOM_FROM . '>', 'Reply-To: contact@lymna.fr', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
    return @mail($to, '=?UTF-8?B?' . base64_encode($sujet) . '?=', str_replace("\n", "\r\n", $texte), implode("\r\n", $h));
}
// $motif : achat | renvoi | offerte
function qz_send_key($r, $motif = 'achat') {
    $intro = $motif === 'renvoi' ? 'Comme demandé, voici à nouveau votre clé Quizroom.'
           : ($motif === 'offerte' ? 'Bonne nouvelle : une licence Quizroom vous est offerte !' : 'Merci pour votre achat ! Voici votre clé Quizroom.');
    $t = "Bonjour,\n\n$intro\n\n"
       . "Adresse e-mail de la licence : {$r['email']}\n\n"
       . "Votre clé de licence :\n\n{$r['key']}\n\n"
       . "1. Téléchargez le jeu : " . QUIZROOM_TELECHARGEMENT . "\n"
       . "2. Décompressez le dossier, puis lancez « Lancer-Quizroom » (Windows) ou « Lancer-Quizroom.command » (Mac).\n"
       . "3. Au premier lancement, l'écran du jeu demande votre e-mail et votre clé : copiez-collez la clé en entier, de « QZR1 » jusqu'au dernier caractère.\n\n"
       . "Le guide pas à pas (PDF) : " . QUIZROOM_GUIDE . "\n"
       . "Les joueurs rejoignent la partie avec leur téléphone, en 4G/5G ou en Wi-Fi, en scannant le QR code affiché à l'écran.\n"
       . ($motif === 'achat' && ($r['source'] ?? '') === 'stripe' ? "\nLe reçu de votre paiement vous est envoyé par Stripe ; une facture vous est délivrée sur simple demande (TVA non applicable, art. 293 B du CGI).\nVous disposez de 14 jours pour vous rétracter, sans frais : https://lymna.fr/store/retractation/\n" : '')
       . "\nConservez cet e-mail. Une question ? Répondez à ce message ou écrivez à contact@lymna.fr.\n\nBonnes parties !\nLoïc MICHEL · Lymna.fr";
    return qz_mail($r['email'], 'Votre clé Quizroom', $t);
}

// ---------- Paiements Stripe (appelé par stripe-webhook.php AVANT Tournée et VoltDJ) ----------
function qz_est_quizroom($o) {
    if (($o['mode'] ?? 'payment') !== 'payment') return false;
    if (strncmp((string)($o['client_reference_id'] ?? ''), 'quizroom', 8) === 0) return true;
    $lien = (string)($o['payment_link'] ?? '');
    if ($lien !== '' && QUIZROOM_LIEN_ID !== '' && $lien === QUIZROOM_LIEN_ID) return true;
    // Dernier recours : 9,90 € venu d'un lien de paiement qui n'est pas celui de VoltDJ (même prix)
    $voltdj = defined('STRIPE_PAYMENT_LINK_ID') ? STRIPE_PAYMENT_LINK_ID : '';
    $m = (int)($o['amount_subtotal'] ?? ($o['amount_total'] ?? 0));
    return QUIZROOM_LIEN_ID === '' && $lien !== '' && $voltdj !== '' && $lien !== $voltdj && $m === QUIZROOM_MONTANT;
}
function qz_webhook($type, $o, $ev) {
    if ($type === 'checkout.session.completed' || $type === 'checkout.session.async_payment_succeeded') {
        if (!qz_est_quizroom($o)) return false;
        if (($o['payment_status'] ?? '') !== 'paid') { http_response_code(200); exit('pas encore payé'); }
        $sid = (string)($o['id'] ?? '');
        if ($sid === '') { http_response_code(400); exit('session'); }
        if (!qz_cle_ok()) { notify_phone('Quizroom', 'Vente reçue mais la clé de signature n\'est pas installée (Centre › Store › Quizroom). Stripe réessaiera.', 5); http_response_code(500); exit('clé de signature absente'); }
        $fp = qz_lock();
        if (qz_read(qz_idx_file('session:' . $sid))) { qz_unlock($fp); http_response_code(200); exit('déjà traité'); }
        $pi = is_string($o['payment_intent'] ?? null) ? $o['payment_intent'] : '';
        $email = (string)($o['customer_details']['email'] ?? ($o['customer_email'] ?? ''));
        $rec = qz_creer(['email' => $email, 'nom' => (string)($o['customer_details']['name'] ?? ''), 'montant' => (int)($o['amount_total'] ?? 0),
                         'env' => !empty($ev['livemode']) ? 'stripe-production' : 'stripe-test', 'source' => 'stripe', 'session' => $sid, 'pi' => $pi]);
        if (!$rec || !qz_write(qz_idx_file('session:' . $sid), ['id' => $rec['id']])) {
            qz_unlock($fp);
            if (!$rec && !filter_var(qz_norm_email($email), FILTER_VALIDATE_EMAIL)) { notify_phone('Quizroom', 'Vente reçue sans adresse e-mail lisible : voyez le paiement dans Stripe et créez la clé à la main.', 5); http_response_code(200); exit('e-mail absent'); }
            http_response_code(500); exit('écriture impossible, réessayez');
        }
        if ($pi !== '') qz_write(qz_idx_file('pi:' . $pi), ['id' => $rec['id']]);
        qz_unlock($fp);
        $sent = qz_send_key($rec, 'achat');
        stat_event('vente_quizroom');
        notify_phone('Vente Quizroom', $rec['email'] . ' · ' . qz_eur($rec['montant']) . ($sent ? ' : clé envoyée.' : ' : e-mail NON envoyé, clé dans le Centre.'), $sent ? 4 : 5);
        http_response_code(200); exit('ok');
    }
    if ($type === 'charge.refunded') {
        $pi = is_string($o['payment_intent'] ?? null) ? $o['payment_intent'] : '';
        $t = $pi !== '' ? qz_read(qz_idx_file('pi:' . $pi)) : null;
        if (!$t) return false;
        $fp = qz_lock();
        $f = qz_rec_file($t['id']); $r = qz_read($f);
        if ($r) {
            $r['rembourse'] = (int)($o['amount_refunded'] ?? 0);
            if (!empty($o['refunded']) && $r['status'] !== 'refunded') { $r['status'] = 'refunded'; $r['refunded'] = date('c'); notify_phone('Remboursement Quizroom', 'Achat de ' . $r['email'] . ' remboursé.', 3); }
            qz_write($f, $r);
        }
        qz_unlock($fp);
        http_response_code(200); exit('ok');
    }
    return false;
}

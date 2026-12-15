<?php
// paddle-lib.php — fonctions communes des licences VoltDJ (nom historique : le paiement passe par Stripe).
// Inclus par stripe-webhook.php, licence.php, retractation.php, admin-acces.php et store/voltdj/app/index.php.
require_once __DIR__ . '/stripe-config.php';
require_once __DIR__ . '/lib.php';

function pd_dir() {
    $d = __DIR__ . '/paddle-data';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
        @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($d . '/index.html', '');
    }
    return $d;
}
function pd_norm($k) { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)$k)); }
// Fichiers protégés en .php (l'hébergement servirait des .json à qui les demande) ; les anciens .json sont convertis au premier accès.
function pd_key_file($k) { return pd_dir() . '/k-' . hash('sha256', pd_norm($k)) . '.php'; }
function pd_txn_file($t) { return pd_dir() . '/t-' . hash('sha256', (string)$t) . '.php'; }
function pd_read($f) { priv_file($f, preg_replace('/\.php$/', '.json', $f)); $j = priv_get($f); $a = $j === false ? null : json_decode($j, true); return is_array($a) ? $a : null; }
function pd_write($f, $a) { priv_file($f, preg_replace('/\.php$/', '.json', $f)); return priv_put($f, json_encode($a, JSON_UNESCAPED_UNICODE)) !== false; }

// Clé de licence lisible : VDJ-XXXX-XXXX-XXXX (alphabet sans caractères ambigus)
function pd_new_key() {
    $al = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    do {
        $s = '';
        for ($i = 0; $i < 12; $i++) $s .= $al[random_int(0, strlen($al) - 1)];
        $k = LICENCE_PREFIX . '-' . substr($s, 0, 4) . '-' . substr($s, 4, 4) . '-' . substr($s, 8, 4);
    } while (is_file(pd_key_file($k)));
    return $k;
}

function pd_send_key($email, $key) {
    $app = APP_URL . '?k=' . rawurlencode($key);
    $subject = '=?UTF-8?B?' . base64_encode('Votre licence VoltDJ') . '?=';
    $body = "Bonjour,\r\n\r\nMerci pour votre achat de VoltDJ.\r\n\r\nVotre clé de licence : $key\r\n\r\n"
          . "Pour l'activer, ouvrez ce lien dans Chrome ou Edge :\r\n$app\r\n\r\nVous pourrez ensuite installer VoltDJ sur votre ordinateur. " . (LICENCE_MAX_APPAREILS > 1 ? "La clé fonctionne sur " . LICENCE_MAX_APPAREILS . " ordinateurs au maximum." : "La clé fonctionne sur un seul ordinateur.") . "\r\n"
          . "Le mode d'emploi illustré : " . dirname(rtrim(APP_URL, '/')) . "/mode-emploi.pdf\r\n\r\n"
          . "Conservez cet e-mail : la clé vous permet de réinstaller VoltDJ à tout moment.\r\n\r\n"
          . "Le reçu de votre paiement vous est envoyé par Stripe ; une facture vous est délivrée sur simple demande.\r\n"
          . "Vous disposez de 14 jours pour vous rétracter, sans frais : https://lymna.fr/store/retractation/?k=" . rawurlencode($key) . "\r\n"
          . "Une question ? Répondez à ce message ou écrivez à contact@lymna.fr.\r\n\r\nLymna.fr";
    $h = ['From: Lymna.fr <' . LICENCE_FROM . '>', 'Reply-To: contact@lymna.fr', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
    return @mail($email, $subject, $body, implode("\r\n", $h));
}

// Licence offerte (bouton « Offrir une licence » du Centre) : e-mail sans mention d'achat, de reçu ni de rétractation
function pd_send_gift($email, $key, $nom = '', $mot = '') {
    $app = APP_URL . '?k=' . rawurlencode($key);
    $subject = '=?UTF-8?B?' . base64_encode('Une licence VoltDJ vous est offerte') . '?=';
    $body = "Bonjour" . ($nom !== '' ? " $nom" : '') . ",\r\n\r\nLymna.fr vous offre une licence de VoltDJ, la console DJ à deux platines.\r\n\r\n"
          . ($mot !== '' ? $mot . "\r\n\r\n" : '')
          . "Votre clé de licence : $key\r\n\r\n"
          . "Pour l'activer, ouvrez ce lien dans Chrome ou Edge :\r\n$app\r\n\r\nVous pourrez ensuite installer VoltDJ sur votre ordinateur. " . (LICENCE_MAX_APPAREILS > 1 ? "La clé fonctionne sur " . LICENCE_MAX_APPAREILS . " ordinateurs au maximum." : "La clé fonctionne sur un seul ordinateur.") . "\r\n"
          . "Le mode d'emploi illustré : " . dirname(rtrim(APP_URL, '/')) . "/mode-emploi.pdf\r\n\r\n"
          . "Conservez cet e-mail : la clé vous permet de réinstaller VoltDJ à tout moment.\r\n"
          . "Une question ? Répondez à ce message ou écrivez à contact@lymna.fr.\r\n\r\nBonne musique !\r\nLymna.fr";
    $h = ['From: Lymna.fr <' . LICENCE_FROM . '>', 'Reply-To: contact@lymna.fr', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
    return @mail($email, $subject, $body, implode("\r\n", $h));
}

// ---------- accès à l'application : cookie signé, lié à une clé active et à un appareil ----------
function pd_secret() {
    $f = priv_file(pd_dir() . '/secret.php', pd_dir() . '/secret.key');   // même secret qu'avant : les appareils déjà activés le restent
    $s = trim((string)priv_get($f));
    if (strlen($s) < 32) { $s = bin2hex(random_bytes(32)); priv_put($f, $s); }
    return $s;
}
function pd_cookie_make($key, $did) {
    $p = hash('sha256', pd_norm($key)) . '.' . $did . '.' . (time() + 400 * 86400);
    return $p . '.' . hash_hmac('sha256', $p, pd_secret());
}
// Renvoie l'enregistrement de licence si le cookie est valide ET la licence toujours active, sinon null
function pd_cookie_check($c) {
    $a = explode('.', (string)$c);
    if (count($a) !== 4) return null;
    list($kh, $did, $exp, $mac) = $a;
    if (!ctype_xdigit($kh) || !ctype_xdigit($did) || !ctype_digit($exp) || (int)$exp < time()) return null;
    if (!hash_equals(hash_hmac('sha256', "$kh.$did.$exp", pd_secret()), $mac)) return null;
    $r = pd_read(pd_dir() . '/k-' . $kh . '.php');
    if (!$r || ($r['status'] ?? '') !== 'active' || !in_array($did, $r['devices'] ?? [], true)) return null;
    return $r;
}
// Active une clé sur cet appareil (max LICENCE_MAX_APPAREILS) : renvoie [ok, message, cookie]
function pd_activate($keyRaw, $did = '') {
    $k = pd_norm($keyRaw);
    if (strlen($k) !== 15 || strpos($k, LICENCE_PREFIX) !== 0) return [false, 'Clé invalide.', ''];
    $k = LICENCE_PREFIX . '-' . substr($k, 3, 4) . '-' . substr($k, 7, 4) . '-' . substr($k, 11, 4);
    $f = pd_key_file($k);
    $fp = @fopen(pd_dir() . '/lock', 'c'); if ($fp) flock($fp, LOCK_EX);
    $r = pd_read($f);
    if (!$r || ($r['status'] ?? '') !== 'active') { if ($fp) { flock($fp, LOCK_UN); fclose($fp); } return [false, 'Clé inconnue ou désactivée.', '']; }
    $dev = $r['devices'] ?? [];
    if ($did === '' || !ctype_xdigit($did)) $did = bin2hex(random_bytes(8));
    if (!in_array($did, $dev, true)) {
        if (count($dev) >= LICENCE_MAX_APPAREILS) { if ($fp) { flock($fp, LOCK_UN); fclose($fp); } return [false, (LICENCE_MAX_APPAREILS > 1 ? 'Cette clé est déjà utilisée sur ' . LICENCE_MAX_APPAREILS . ' ordinateurs.' : 'Cette clé est déjà utilisée sur un autre ordinateur.') . ' Écrivez à contact@lymna.fr pour en changer.', '']; }
        $dev[] = $did; $r['devices'] = $dev; pd_write($f, $r);
    }
    if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
    return [true, 'ok', pd_cookie_make($k, $did)];
}

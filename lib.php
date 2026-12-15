<?php
// lib.php — protections communes des formulaires de lymna.fr (anti-spam, limites de débit, contrôle d'origine)
// Ce fichier est inclus par contact.php, rdv.php et chat.php ; il ne produit aucune sortie par lui-même.

require_once __DIR__ . '/priv-lib.php';

function sec_dir() {
    $d = __DIR__ . '/sec-data';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
        @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($d . '/index.html', '');
    }
    if (!is_file($d . '/migration-v2.php')) priv_migrate_all($d);
    return $d;
}

// Une seule fois, à la première visite après la mise à jour : convertit tous les anciens fichiers de données
// (lisibles depuis le web chez Amen) en fichiers .php protégés, puis supprime les originaux.
function priv_migrate_all($secdir) {
    $r = dirname($secdir);
    $conv = function ($old, $new) { if (is_file($old)) priv_file($new, $old); };
    $conv("$r/rdv-data/bookings.json", "$r/rdv-data/bookings.php");
    $conv("$r/paddle-data/secret.key", "$r/paddle-data/secret.php");
    foreach (glob("$r/paddle-data/[kt]-*.json") ?: [] as $f) $conv($f, substr($f, 0, -5) . '.php');
    $conv("$r/stats-data/.salt", "$r/stats-data/salt.php");
    foreach (glob("$r/stats-data/????-??.json") ?: [] as $f) $conv($f, substr($f, 0, -5) . '.php');
    foreach (glob("$r/stats-data/seen-*.txt") ?: [] as $f) @unlink($f);
    foreach (glob("$secdir/rl-*.json") ?: [] as $f) @unlink($f);
    $conv("$secdir/blocked.log", "$secdir/blocked.php");
    @unlink("$secdir/blocked.log.old");
    @unlink("$secdir/admin-auth.json");
    @file_put_contents("$secdir/migration-v2.php", PRIV_GUARD . date('c') . "\n");
}
function sec_ip() { return $_SERVER['REMOTE_ADDR'] ?? '0'; }

// Journal minimal des blocages (sans contenu des messages, IP hachée)
function sec_log($name, $why) {
    $f = priv_file(sec_dir() . '/blocked.php', sec_dir() . '/blocked.log');
    @unlink(sec_dir() . '/blocked.log.old');
    if (@filesize($f) > 200000) @rename($f, sec_dir() . '/blocked-ancien.php');
    priv_append($f, date('c') . " $name $why " . substr(sha1(sec_ip() . 'lymna'), 0, 8) . "\n");
}

// Limite de débit : renvoie true si autorisé (max requêtes par fenêtre de $window secondes pour la clé $key)
function sec_rate($name, $key, $max, $window) {
    $f = sec_dir() . '/rl-' . preg_replace('/[^a-z0-9_-]/i', '', $name) . '-' . substr(sha1($key), 0, 24) . '.php';
    $fp = @fopen($f, 'c+');
    if (!$fp) return true; // en cas de panne disque, on n'empêche pas le formulaire
    flock($fp, LOCK_EX);
    $t = json_decode(priv_read_fp($fp), true);
    $now = time();
    $t = array_values(array_filter(is_array($t) ? $t : [], function ($x) use ($now, $window) { return $x > $now - $window; }));
    $ok = count($t) < $max;
    if ($ok) $t[] = $now;
    priv_write_fp($fp, json_encode($t));
    flock($fp, LOCK_UN); fclose($fp);
    if (mt_rand(1, 60) === 1) { // ménage occasionnel des vieux fichiers
        foreach (glob(sec_dir() . '/rl-*.php') ?: [] as $g) if (filemtime($g) < $now - 172800) @unlink($g);
        foreach (glob(sec_dir() . '/rl-*.json') ?: [] as $g) @unlink($g);   // ancien format lisible depuis le web
    }
    return $ok;
}

// Le formulaire doit venir de notre propre site (en-tête Origin ou Referer, quand il est présent)
function sec_same_origin() {
    $host = strtolower(preg_replace('/^www\.|:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host);
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $h) {
        if (!empty($_SERVER[$h])) {
            $p = strtolower((string)parse_url($_SERVER[$h], PHP_URL_HOST));
            return $p !== '' && preg_replace('/^www\./', '', $p) === $host;
        }
    }
    return true;
}

// Texte suspect : liens en nombre, BBCode, mots typiques des spams
function sec_spammy($text) {
    if (preg_match_all('~https?://|www\.~i', $text) > 2) return true;
    if (preg_match('~\[/?(url|link)\b|<a\s|<script|content-type:|bcc:|to:\s*\S+@~i', $text)) return true;
    return false;
}

// Contrôle global d'une soumission. Retourne null si tout va bien,
// ['silent'] pour un robot (on répond « merci » sans rien faire), ou [message, code HTTP] pour un refus.
//   $opts : name, ip_max, ip_window, min_ms (délai minimal de remplissage), check_t (bool)
function sec_guard($opts) {
    $name = $opts['name'];
    if (!sec_same_origin()) { sec_log($name, 'origin'); return ['Requête refusée.', 403]; }
    if (!empty($_POST['website'])) { sec_log($name, 'honeypot'); return ['silent']; }
    if (!empty($opts['check_t'])) {
        $t = (int)($_POST['t'] ?? 0);
        if ($t < ($opts['min_ms'] ?? 2500)) { sec_log($name, 'too-fast'); return ['silent']; }
    }
    if (!sec_rate($name . '-ip', sec_ip(), $opts['ip_max'] ?? 6, $opts['ip_window'] ?? 600)) {
        sec_log($name, 'rate-ip');
        return ['Trop de demandes en peu de temps. Merci de réessayer dans quelques minutes ou d’écrire à contact@lymna.fr.', 429];
    }
    return null;
}

// ---------- Alerte sur votre téléphone (service gratuit ntfy.sh) ----------
// 1) Installez l'application « ntfy » (iPhone / Android)  2) « Ajouter un abonnement » : saisissez exactement le sujet ci-dessous.
// Le message ne contient AUCUNE donnée personnelle du visiteur (ni nom, ni e-mail, ni téléphone) : seulement le type de demande.
const NTFY_TOPIC = 'lymna-73048b601182bb5f';
function notify_phone($titre, $message, $priorite = 4) {
    if (NTFY_TOPIC === '') return;
    $payload = json_encode(['topic' => NTFY_TOPIC, 'title' => $titre, 'message' => $message, 'priority' => $priorite, 'tags' => ['bell'], 'click' => 'mailto:contact@lymna.fr'], JSON_UNESCAPED_UNICODE);
    if (getenv('NTFY_TEST')) { @file_put_contents(getenv('NTFY_TEST'), $payload . "\n", FILE_APPEND); return; }   // (mode test uniquement)
    if (!function_exists('curl_init')) return;
    $ch = curl_init('https://ntfy.sh/');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    @curl_exec($ch); curl_close($ch);   // une panne du service ne doit jamais bloquer le formulaire
}

// Mesure d'audience : compte un évènement (demande de devis, rendez-vous…) sans donnée personnelle
function stat_event($nom) { if (is_file(__DIR__ . '/stats-lib.php')) { require_once __DIR__ . '/stats-lib.php'; stats_event($nom); } }

// Conversion unique des anciens fichiers de données (voir priv_migrate_all), déclenchée par la première visite.
if (!is_file(__DIR__ . "/sec-data/migration-v2.php")) sec_dir();

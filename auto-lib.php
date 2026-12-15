<?php
// auto-lib.php — automatismes du Centre de Commandement, exécutés côté serveur par auto-centre.php (tâche planifiée)
// ou à la demande depuis le Centre (bouton « Lancer maintenant »).
//   • rappel par e-mail aux clients la veille d'un rendez-vous saisi dans le Centre (si activé) ;
//   • relances automatiques des factures impayées (si activé) ;
//   • surveillance : page d'accueil, certificat HTTPS, expiration du nom de domaine (alerte par e-mail et sur le téléphone).
// Lit les données synchronisées du Centre (centre-lib.php). Ouvert directement depuis le web, il n'affiche rien.

if (!function_exists('sec_dir')) { http_response_code(404); exit; }
require_once __DIR__ . '/centre-lib.php';
date_default_timezone_set('Europe/Paris');

const AUTO_SITE     = 'lymna.fr';
const AUTO_TO       = 'contact@lymna.fr';
const AUTO_FROM     = 'noreply@lymna.fr';
const AUTO_ECHEANCE_JOURS = 30;     // factures payables à 30 jours (CGV art. 4)
const AUTO_RELANCE1_APRES = 7;      // 1re relance : 7 jours après l'échéance
const AUTO_RELANCE2_APRES = 21;     // 2e relance : 21 jours après l'échéance
const AUTO_CERT_ALERTE_J  = 14;
const AUTO_DOMAINE_ALERTE_J = 30;

function auto_etat_file() { return sec_dir() . '/auto-etat.php'; }
function auto_etat() { $j = is_file(auto_etat_file()) ? priv_get(auto_etat_file()) : ''; $a = $j ? json_decode($j, true) : []; return is_array($a) ? $a : []; }
function auto_save($e) { priv_put(auto_etat_file(), json_encode($e, JSON_UNESCAPED_UNICODE)); }
function auto_cle() {
    $f = sec_dir() . '/auto-cle.php';
    $k = is_file($f) ? trim((string)priv_get($f)) : '';
    if (!preg_match('/^[a-f0-9]{32}$/', $k)) { $k = bin2hex(random_bytes(16)); priv_put($f, $k); }
    return $k;
}
function auto_nouvelle_cle() { @unlink(sec_dir() . '/auto-cle.php'); return auto_cle(); }
function auto_log(&$e, $type, $texte) {
    $e['journal'] = $e['journal'] ?? [];
    array_unshift($e['journal'], ['date' => date('c'), 'type' => $type, 'texte' => $texte]);
    $e['journal'] = array_slice($e['journal'], 0, 150);
}
function auto_mail($to, $subject, $text) {
    $h = ['From: Lymna.fr <' . AUTO_FROM . '>', 'Reply-To: ' . AUTO_TO, 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
    if (getenv('AUTO_MAIL_TEST')) { @file_put_contents(getenv('AUTO_MAIL_TEST'), "TO: $to\nSUBJECT: $subject\n$text\n-----\n", FILE_APPEND); return true; }   // (mode test)
    return @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $text, implode("\r\n", $h));
}
function auto_alerte(&$e, $code, $titre, $texte) {      // une même alerte au plus une fois par jour
    $jour = date('Y-m-d');
    if (($e['alertes_envoyees'][$code] ?? '') === $jour) return;
    $e['alertes_envoyees'][$code] = $jour;
    auto_mail(AUTO_TO, '⚠️ ' . $titre, $texte . "\n\nCentre de Commandement : https://" . AUTO_SITE . "/admin-acces.php");
    if (function_exists('notify_phone')) notify_phone($titre, $texte, 4);
    auto_log($e, 'alerte', $titre . ' — ' . $texte);
}
function auto_eur($n) { return number_format((float)$n, 2, ',', ' ') . ' €'; }
function auto_date_fr($iso) { $t = strtotime($iso); return $t ? date('d/m/Y', $t) : $iso; }
function auto_mois_fr($t) {
    $m = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $j = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    return $j[(int)date('w', $t)] . ' ' . (int)date('j', $t) . ' ' . $m[(int)date('n', $t) - 1];
}

// ------------------------------------------------------------ 1. rappels de rendez-vous (la veille)
function auto_rappels_rdv($db, &$e, &$res) {
    $now = time();
    foreach ($db['rdvs'] ?? [] as $r) {
        $id = (string)($r['id'] ?? ''); $mail = trim((string)($r['contact'] ?? ''));
        if ($id === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL)) continue;
        if (preg_match('/lymna\.fr|formulaire/i', (string)($r['source'] ?? ''))) continue;   // réservations du site : rappel déjà envoyé par rdv.php
        $t = strtotime(($r['date'] ?? '') . ' ' . ($r['time'] ?? '09:00'));
        if (!$t || $t < $now + 2 * 3600 || $t > $now + 26 * 3600) continue;
        if (!empty($e['rappels'][$id])) continue;
        $lieu = ($r['type'] ?? '') === 'visio' && !empty($r['link']) ? "Lien de la visio : {$r['link']}\n" : (($r['type'] ?? '') === 'telephone' ? "Je vous appellerai à l'heure prévue.\n" : '');
        $ok = auto_mail($mail, 'Rappel : notre rendez-vous ' . auto_mois_fr($t) . ' à ' . date('H:i', $t),
            "Bonjour,\n\nPetit rappel de notre rendez-vous :\n\n" . ($r['title'] ?? 'Rendez-vous') . "\n" . ucfirst(auto_mois_fr($t)) . ' à ' . date('H:i', $t) . " (heure de Paris)\n$lieu\n"
          . "Un empêchement ? Répondez simplement à ce message ou appelez le 07 65 65 22 12.\n\nÀ bientôt,\nLoïc MICHEL — Lymna.fr");
        $e['rappels'][$id] = date('c');
        auto_log($e, 'rappel', ($ok ? 'Rappel envoyé' : 'ÉCHEC d’envoi du rappel') . " à $mail pour « " . ($r['title'] ?? '') . ' » du ' . auto_date_fr($r['date']) . ' à ' . ($r['time'] ?? ''));
        $res['rappels']++;
    }
}

// ------------------------------------------------------------ 2. relances des factures impayées
function auto_relances($db, &$e, &$res) {
    $ent = $db['entreprise'] ?? [];
    $today = strtotime(date('Y-m-d'));
    foreach ($db['documents'] ?? [] as $f) {
        if (($f['type'] ?? '') !== 'facture' || !empty($f['paid'])) continue;
        $id = (string)($f['id'] ?? ''); $mail = trim((string)($f['clientEmail'] ?? ''));
        if ($id === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL) || empty($f['date'])) continue;
        $ech = strtotime($f['date'] . ' +' . AUTO_ECHEANCE_JOURS . ' days');
        $st = $e['relances'][$id] ?? [];
        $r1 = $st['r1'] ?? ($f['relance1Le'] ?? '');
        $rib = "\n\nCoordonnées bancaires pour le virement :\nIBAN : " . ($ent['iban'] ?? '') . "\nBIC : " . ($ent['bic'] ?? '') . "\nRéférence à indiquer : " . ($f['numero'] ?? '');
        $sign = "\n\nSi votre règlement est déjà parti, merci de ne pas tenir compte de ce message.\n\nBien cordialement,\nLoïc MICHEL — " . ($ent['nom'] ?? 'Lymna.fr') . "\n" . ($ent['tel'] ?? '') . ' · ' . ($ent['email'] ?? AUTO_TO);
        if (!$r1 && $today >= $ech + AUTO_RELANCE1_APRES * 86400) {
            $ok = auto_mail($mail, 'Rappel de règlement — facture ' . ($f['numero'] ?? ''),
                "Bonjour,\n\nSauf erreur de notre part, la facture " . ($f['numero'] ?? '') . ' du ' . auto_date_fr($f['date']) . ' d’un montant de ' . auto_eur($f['total'] ?? 0)
              . ', arrivée à échéance le ' . date('d/m/Y', $ech) . ", n'a pas encore été réglée." . $rib . $sign);
            $e['relances'][$id]['r1'] = date('Y-m-d');
            auto_log($e, 'relance', ($ok ? '1re relance envoyée' : 'ÉCHEC 1re relance') . ' : ' . ($f['numero'] ?? '') . ' — ' . ($f['client'] ?? '') . ' (' . auto_eur($f['total'] ?? 0) . ')');
            $res['relances']++;
        } elseif ($r1 && empty($st['r2']) && empty($f['relance2Le']) && $today >= $ech + AUTO_RELANCE2_APRES * 86400 && $today >= strtotime($r1) + 10 * 86400) {
            $ok = auto_mail($mail, 'Second rappel — facture ' . ($f['numero'] ?? '') . ' impayée',
                "Bonjour,\n\nMalgré notre précédent rappel, la facture " . ($f['numero'] ?? '') . ' du ' . auto_date_fr($f['date']) . ' (' . auto_eur($f['total'] ?? 0)
              . ', échue le ' . date('d/m/Y', $ech) . ") reste impayée.\n\nNous vous remercions de procéder à son règlement dans les meilleurs délais. Pour mémoire, tout retard de paiement entraîne de plein droit "
              . "des pénalités de retard et une indemnité forfaitaire de 40 € pour frais de recouvrement (article L441-10 du Code de commerce, article 4 de nos CGV)." . $rib . $sign);
            $e['relances'][$id]['r2'] = date('Y-m-d');
            auto_log($e, 'relance', ($ok ? '2e relance envoyée' : 'ÉCHEC 2e relance') . ' : ' . ($f['numero'] ?? '') . ' — ' . ($f['client'] ?? ''));
            auto_alerte($e, 'impaye-' . $id, 'Facture toujours impayée : ' . ($f['numero'] ?? ''),
                ($f['client'] ?? '') . ' n’a pas réglé ' . auto_eur($f['total'] ?? 0) . ' malgré deux relances automatiques. Un appel ou une mise en demeure est à envisager.');
            $res['relances']++;
        }
    }
}

// ------------------------------------------------------------ 3. surveillance du site
function auto_http($url, $timeout = 15) {
    if (!function_exists('curl_init')) return [0, ''];
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_USERAGENT => 'LymnaSurveillance/1.0', CURLOPT_HTTPHEADER => ['Accept: */*']]);
    $b = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return [$code, $b === false ? '' : (string)$b];
}
function auto_surveillance(&$e, &$res, $host = AUTO_SITE) {
    $s = $e['sante'] ?? [];
    // a) page d'accueil
    [$code, $body] = auto_http("https://$host/?nostat=1");
    $ok = $code === 200 && stripos($body, 'Lymna') !== false;
    $s['accueil'] = ['ok' => $ok, 'code' => $code, 'date' => date('c')];
    if (!$ok) auto_alerte($e, 'accueil', 'Le site lymna.fr ne répond pas correctement', "La page d'accueil a répondu avec le code $code. Vérifiez le site et l'hébergement Amen.");
    // b) certificat HTTPS
    $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false, 'SNI_enabled' => true, 'peer_name' => $host]]);
    $sock = @stream_socket_client("ssl://$host:443", $en, $es, 10, STREAM_CLIENT_CONNECT, $ctx);
    if ($sock) {
        $p = stream_context_get_params($sock); fclose($sock);
        $cert = @openssl_x509_parse($p['options']['ssl']['peer_certificate'] ?? null);
        $fin = (int)($cert['validTo_time_t'] ?? 0);
        $j = $fin ? (int)floor(($fin - time()) / 86400) : null;
        $s['certificat'] = ['ok' => $j !== null && $j > AUTO_CERT_ALERTE_J, 'expire' => $fin ? date('c', $fin) : '', 'jours' => $j, 'emetteur' => $cert['issuer']['O'] ?? ($cert['issuer']['CN'] ?? ''), 'date' => date('c')];
        if ($j !== null && $j <= AUTO_CERT_ALERTE_J) auto_alerte($e, 'certificat', 'Certificat HTTPS bientôt expiré', "Le certificat de sécurité de $host expire dans $j jour(s) (" . date('d/m/Y', $fin) . "). Il se renouvelle normalement seul chez Amen : sinon, contactez leur assistance.");
    } else {
        $s['certificat'] = ['ok' => false, 'erreur' => 'connexion HTTPS impossible', 'date' => date('c')];
        auto_alerte($e, 'certificat', 'HTTPS injoignable sur lymna.fr', "Connexion sécurisée impossible ($es).");
    }
    // c) nom de domaine (RDAP de l'AFNIC), une fois par jour
    if (empty($s['domaine']['date']) || strtotime($s['domaine']['date']) < time() - 86400) {
        [$c2, $rd] = auto_http('https://rdap.nic.fr/domain/' . rawurlencode($host));
        $exp = '';
        if ($c2 === 200 && ($j = json_decode($rd, true))) foreach ($j['events'] ?? [] as $ev) if (($ev['eventAction'] ?? '') === 'expiration') $exp = $ev['eventDate'] ?? '';
        if ($exp) {
            $jours = (int)floor((strtotime($exp) - time()) / 86400);
            $s['domaine'] = ['ok' => $jours > AUTO_DOMAINE_ALERTE_J, 'expire' => date('c', strtotime($exp)), 'jours' => $jours, 'date' => date('c')];
            if ($jours <= AUTO_DOMAINE_ALERTE_J) auto_alerte($e, 'domaine', 'Nom de domaine lymna.fr à renouveler', "Le domaine $host expire dans $jours jour(s) (" . date('d/m/Y', strtotime($exp)) . "). Vérifiez le renouvellement automatique chez Amen.");
        } else $s['domaine'] = ['ok' => null, 'erreur' => 'date d’expiration non disponible', 'date' => date('c')];
    }
    $e['sante'] = $s;
    $res['surveillance'] = true;
}

// ------------------------------------------------------------ exécution
function auto_executer($source = 'tâche planifiée') {
    $fp = @fopen(sec_dir() . '/auto.lock', 'c');
    if ($fp && !flock($fp, LOCK_EX | LOCK_NB)) return ['ok' => false, 'erreur' => 'déjà en cours'];
    $e = auto_etat();
    $res = ['ok' => true, 'rappels' => 0, 'relances' => 0, 'surveillance' => false];
    $db = centre_db();
    $cfg = $db['automations'] ?? [];
    if ($db) {
        if (!empty($cfg['rappelsRdv'])) auto_rappels_rdv($db, $e, $res);
        if (!empty($cfg['relancesFactures'])) auto_relances($db, $e, $res);
    } else $res['note'] = 'Données du Centre pas encore synchronisées sur le serveur.';
    if (($cfg['surveillance'] ?? true) !== false) auto_surveillance($e, $res);
    if (is_file(__DIR__ . '/fetes-lib.php')) { require_once __DIR__ . '/fetes-lib.php'; fe_rappels($res); }   // Lymna Fêtes : rappel avant la fin des Pass Saison
    $e['derniere_execution'] = ['date' => date('c'), 'source' => $source];
    auto_save($e);
    if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
    return $res;
}

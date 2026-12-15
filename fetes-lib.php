<?php
// fetes-lib.php — licences de Lymna Fêtes : signature des clés LF1 (ECDSA P-256), ventes Stripe, e-mails, rappels, compteurs.
// Inclus par stripe-webhook.php, fetes-public.php, admin-acces.php et auto-lib.php. Ne produit aucune sortie.
// Format des clés (vérifié par le logiciel, même sans internet) : LF1.<données base64url>.<signature base64url>
//   données = {"v":1,"a":association,"t":"E"|"S","d":"AAAA-MM-JJ","f":"AAAA-MM-JJ","i":identifiant}
require_once __DIR__ . '/fetes-config.php';
require_once __DIR__ . '/lib.php';

const FETES_NOMS = ['E' => 'Licence Événement', 'S' => 'Pass Saison'];

function fe_dir() {
    $d = __DIR__ . '/fetes-data';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
        @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($d . '/index.html', '');
    }
    return $d;
}
function fe_rec_file($id) { return fe_dir() . '/l-' . hash('sha256', (string)$id) . '.php'; }
function fe_idx_file($t) { return fe_dir() . '/i-' . hash('sha256', (string)$t) . '.php'; }
function fe_read($f) { $j = priv_get($f); $a = $j === false ? null : json_decode($j, true); return is_array($a) ? $a : null; }
function fe_write($f, $a) { return priv_put($f, json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) !== false; }
function fe_lock() { $fp = @fopen(fe_dir() . '/lock', 'c'); if ($fp) flock($fp, LOCK_EX); return $fp; }
function fe_unlock($fp) { if ($fp) { flock($fp, LOCK_UN); fclose($fp); } }
function fe_b64u($bin) { return rtrim(strtr(base64_encode($bin), '+/', '-_'), '='); }
function fe_b64u_dec($s) { $s = strtr((string)$s, '-_', '+/'); return base64_decode($s . str_repeat('=', (4 - strlen($s) % 4) % 4), true); }

// ---------- Clé de signature (installée une fois depuis le Centre, rangée dans sec-data/, jamais renvoyée) ----------
function fe_cle_file() { return sec_dir() . '/fetes-cle.php'; }
function fe_cle_privee() {
    $pem = is_file(fe_cle_file()) ? priv_get(fe_cle_file()) : false;
    return ($pem && strpos($pem, 'PRIVATE KEY') !== false) ? openssl_pkey_get_private($pem) : null;
}
function fe_cle_ok() { return (bool)fe_cle_privee(); }
// JWK (contenu du fichier Cle-secrete-Lymna-Fetes.json) -> PEM « EC PRIVATE KEY » (SEC1, courbe P-256)
function fe_jwk_vers_pem($jwk) {
    if (!is_array($jwk) || ($jwk['kty'] ?? '') !== 'EC' || ($jwk['crv'] ?? '') !== 'P-256') return null;
    $d = fe_b64u_dec($jwk['d'] ?? ''); $x = fe_b64u_dec($jwk['x'] ?? ''); $y = fe_b64u_dec($jwk['y'] ?? '');
    if ($d === false || $x === false || $y === false || strlen($d) !== 32 || strlen($x) !== 32 || strlen($y) !== 32) return null;
    $der = "\x30\x77\x02\x01\x01\x04\x20" . $d . "\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07" . "\xa1\x44\x03\x42\x00\x04" . $x . $y;
    return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
}
// Renvoie '' si tout va bien, sinon le message d'erreur
function fe_installer_cle($texte) {
    $jwk = json_decode(trim((string)$texte), true);
    $pem = fe_jwk_vers_pem($jwk);
    if (!$pem) return "Ce n'est pas la clé secrète Lymna Fêtes (fichier JSON avec kty, crv, x, y et d).";
    if (($jwk['x'] ?? '') !== FETES_PUB['x'] || ($jwk['y'] ?? '') !== FETES_PUB['y']) return 'Cette clé ne correspond pas à la clé publique intégrée au logiciel : les licences seraient refusées.';
    $k = openssl_pkey_get_private($pem);
    if (!$k) return 'Clé illisible par le serveur.';
    if (!openssl_sign('essai', $sig, $k, OPENSSL_ALGO_SHA256)) return 'Signature impossible sur ce serveur (OpenSSL).';
    $pub = openssl_pkey_get_details($k)['key'] ?? '';
    if (openssl_verify('essai', $sig, $pub, OPENSSL_ALGO_SHA256) !== 1) return 'Vérification de la signature impossible.';
    return priv_put(fe_cle_file(), $pem) !== false ? '' : "Écriture impossible dans sec-data/.";
}
// Signature DER (openssl) -> format brut r||s (64 octets) attendu par WebCrypto
function fe_der_vers_brut($der) {
    $p = 0;
    if (strlen($der) < 8 || ord($der[$p++]) !== 0x30) return null;
    $len = ord($der[$p++]); if ($len & 0x80) { $p += $len & 0x7f; }
    $lire = function () use ($der, &$p) {
        if (ord($der[$p++]) !== 0x02) return null;
        $l = ord($der[$p++]);
        $v = ltrim(substr($der, $p, $l), "\0"); $p += $l;
        return str_pad($v, 32, "\0", STR_PAD_LEFT);
    };
    $r = $lire(); $s = $lire();
    return ($r === null || $s === null || strlen($r) !== 32 || strlen($s) !== 32) ? null : $r . $s;
}
function fe_signer($payload) {
    $k = fe_cle_privee(); if (!$k) return null;
    $data = fe_b64u(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    if (!openssl_sign($data, $der, $k, OPENSSL_ALGO_SHA256)) return null;
    $brut = fe_der_vers_brut($der);
    return $brut === null ? null : 'LF1.' . $data . '.' . fe_b64u($brut);
}

// ---------- Dates ----------
// « 14/07/2027 », « 14-07-2027 », « 14.07.27 », « 14072027 », « 2027-07-14 » -> 2027-07-14 (null si illisible)
function fe_date($txt) {
    $t = trim((string)$txt);
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $t, $m)) { $y = (int)$m[1]; $mo = (int)$m[2]; $d = (int)$m[3]; }
    elseif (preg_match('/^(\d{1,2})\s*[\/.\- ]\s*(\d{1,2})\s*[\/.\- ]\s*(\d{2}|\d{4})$/', $t, $m)) { $d = (int)$m[1]; $mo = (int)$m[2]; $y = (int)$m[3]; }
    elseif (preg_match('/^(\d{2})(\d{2})(\d{4})$/', $t, $m)) { $d = (int)$m[1]; $mo = (int)$m[2]; $y = (int)$m[3]; }
    else return null;
    if ($y < 100) $y += 2000;
    return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
}
// Fin incluse : Événement = 3 jours consécutifs ; Pass Saison = 12 mois
function fe_fin($t, $debut) {
    $x = new DateTime($debut);
    if ($t === 'E') $x->modify('+2 days'); else { $x->modify('+1 year'); $x->modify('-1 day'); }
    return $x->format('Y-m-d');
}
function fe_date_fr($iso) {
    $j = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $m = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $t = strtotime($iso); if (!$t) return (string)$iso;
    return $j[(int)date('w', $t)] . ' ' . (int)date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . date('Y', $t);
}
function fe_eur($c) { return number_format(((int)$c) / 100, 2, ',', ' ') . ' €'; }

// ---------- Licences ----------
// Crée la licence, signe la clé et l'enregistre. $o : formule (E|S), mer, asso, email, debut, montant (centimes), env, source, session, pi, a_verifier
function fe_creer($o) {
    $t = ($o['formule'] ?? '') === 'S' ? 'S' : 'E';
    $debut = fe_date($o['debut'] ?? '') ?: date('Y-m-d');
    $asso = trim(preg_replace('/\s+/', ' ', mb_substr((string)($o['asso'] ?? ''), 0, 80))) ?: 'Association';
    $id = date('ymd') . '-' . bin2hex(random_bytes(4));
    $fin = fe_fin($t, $debut);
    $key = fe_signer(['v' => 1, 'a' => $asso, 't' => $t, 'd' => $debut, 'f' => $fin, 'i' => $id]);
    if (!$key) return null;
    $rec = ['id' => $id, 'key' => $key, 'formule' => $t, 'mer' => !empty($o['mer']), 'asso' => $asso, 'email' => trim((string)($o['email'] ?? '')),
            'tel' => trim((string)($o['tel'] ?? '')), 'debut' => $debut, 'fin' => $fin, 'montant' => (int)($o['montant'] ?? 0), 'status' => 'active',
            'env' => $o['env'] ?? 'manuel', 'source' => $o['source'] ?? 'manuel', 'session' => (string)($o['session'] ?? ''), 'pi' => (string)($o['pi'] ?? ''),
            'created' => date('c'), 'a_verifier' => !empty($o['a_verifier']), 'note' => (string)($o['note'] ?? ''), 'anciennes' => []];
    return fe_write(fe_rec_file($id), $rec) ? $rec : null;
}
// Nouvelle clé aux nouvelles dates (erreur de date, fête reportée) : l'ancienne clé est gardée dans l'historique
function fe_redater($id, $debut) {
    $fp = fe_lock();
    $f = fe_rec_file($id); $r = fe_read($f);
    $d = fe_date($debut);
    if (!$r || !$d) { fe_unlock($fp); return null; }
    $fin = fe_fin($r['formule'], $d);
    $key = fe_signer(['v' => 1, 'a' => $r['asso'], 't' => $r['formule'], 'd' => $d, 'f' => $fin, 'i' => $r['id'] . '-' . (count($r['anciennes'] ?? []) + 1)]);
    if (!$key) { fe_unlock($fp); return null; }
    $r['anciennes'][] = ['key' => $r['key'], 'debut' => $r['debut'], 'fin' => $r['fin'], 'remplacee' => date('c')];
    $r['key'] = $key; $r['debut'] = $d; $r['fin'] = $fin; $r['a_verifier'] = false; $r['rappel'] = null;
    $ok = fe_write($f, $r);
    fe_unlock($fp);
    return $ok ? $r : null;
}
function fe_licences() {
    $out = [];
    foreach (glob(fe_dir() . '/l-*.php') ?: [] as $f) { $r = fe_read($f); if ($r && !empty($r['id'])) $out[] = $r; }
    usort($out, fn($a, $b) => strcmp($b['created'], $a['created']));
    return $out;
}
function fe_licence($id) { return fe_read(fe_rec_file($id)); }

function fe_mail($to, $sujet, $texte) {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $h = ['From: Lymna.fr <' . FETES_FROM . '>', 'Reply-To: contact@lymna.fr', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
    return @mail($to, '=?UTF-8?B?' . base64_encode($sujet) . '?=', str_replace("\n", "\r\n", $texte), implode("\r\n", $h));
}
// $motif : achat | redate | renvoi
function fe_send_key($r, $motif = 'achat') {
    $nom = FETES_NOMS[$r['formule']] ?? 'licence';
    $periode = $r['formule'] === 'E' ? 'du ' . fe_date_fr($r['debut']) . ' au ' . fe_date_fr($r['fin']) . ' inclus (3 jours consécutifs)' : 'du ' . fe_date_fr($r['debut']) . ' au ' . fe_date_fr($r['fin']) . ' inclus (12 mois)';
    $intro = $motif === 'redate' ? "Voici votre $nom Lymna Fêtes aux nouvelles dates. Elle remplace la clé envoyée précédemment."
           : ($motif === 'renvoi' ? "Comme demandé, voici à nouveau votre $nom Lymna Fêtes." : "Merci pour votre achat ! Voici votre $nom Lymna Fêtes.");
    $t = "Bonjour,\n\n$intro\n\nAssociation : {$r['asso']}\nValable $periode, sur autant d'appareils que vous le souhaitez.\n\n"
       . "Votre clé de licence :\n\n{$r['key']}\n\n"
       . "Pour l'activer :\n1. ouvrez Lymna Fêtes : " . FETES_APP_URL . " (Chrome ou Edge) ;\n2. collez la clé dans la case « Clé de licence », puis « Activer la licence » ;\n3. choisissez le poste de l'appareil (Organisateur, Buvette, Table de marque, Loto ou Écran TV).\n\n"
       . "Sur vos autres appareils : collez la même clé, ou rejoignez la fête en ligne avec son code (Réglages › Rejoindre) : la licence suit automatiquement.\n"
       . ($r['formule'] === 'E' ? "Après la date de fin, le bilan et la sauvegarde restent accessibles.\n" : "Un rappel vous sera envoyé " . FETES_RAPPEL_JOURS . " jours avant la fin du Pass.\n")
       . ($r['formule'] === 'E' && !empty($r['a_verifier']) ? "\nIMPORTANT : la date de votre fête n'a pas pu être lue, la licence commence donc aujourd'hui. Répondez simplement à ce message avec la bonne date : nous vous renvoyons une clé corrigée.\n" : '')
       . (!empty($r['mer']) ? "\nMise en route sur place : nous vous contactons très vite pour convenir d'une date.\n" : '')
       . ($motif === 'achat' && ($r['source'] ?? '') === 'stripe' ? "\nLe reçu de votre paiement vous est envoyé par Stripe ; une facture vous est délivrée sur simple demande (TVA non applicable, art. 293 B du CGI).\nVous disposez de 14 jours pour vous rétracter, sans frais : https://lymna.fr/store/retractation/\n" : '')
       . "\nConservez cet e-mail. Une question ? Répondez à ce message ou écrivez à contact@lymna.fr.\n\nBonne fête !\nLoïc MICHEL · Lymna.fr";
    return fe_mail($r['email'], 'Votre ' . $nom . ' Lymna Fêtes', $t);
}

// ---------- Paiements Stripe (appelé par stripe-webhook.php AVANT Tournée et VoltDJ) ----------
function fe_formule_session($o) {
    $lien = (string)($o['payment_link'] ?? '');
    if ($lien !== '' && isset(FETES_LIENS[$lien])) return FETES_LIENS[$lien];
    if (($o['mode'] ?? 'payment') !== 'payment') return null;
    $m = (int)($o['amount_subtotal'] ?? ($o['amount_total'] ?? 0));
    if (!isset(FETES_MONTANTS[$m])) return null;
    // Un montant reconnu mais sans champ « association » n'est probablement pas une vente Lymna Fêtes
    return fe_champ($o, 'association') !== null || $lien !== '' || fe_ref($o) ? FETES_MONTANTS[$m] : null;
}
// Champ saisi sur la page de paiement Stripe (champs personnalisés du lien), sinon repris du formulaire du Store
// (transmis dans client_reference_id = « lf_ » + base64url du JSON {"a": association, "d": date}).
function fe_ref($o) {
    $r = (string)($o['client_reference_id'] ?? '');
    if (strncmp($r, 'lf_', 3) !== 0) return [];
    $j = json_decode((string)fe_b64u_dec(substr($r, 3)), true);
    return is_array($j) ? $j : [];
}
function fe_champ($o, $cle) {
    $v = fe_champ_stripe($o, $cle);
    if ($v !== null && $v !== '') return $v;
    $ref = fe_ref($o); $k = ['association' => 'a', 'datefete' => 'd'][$cle] ?? '';
    return isset($ref[$k]) && is_string($ref[$k]) ? trim($ref[$k]) : null;
}
function fe_champ_stripe($o, $cle) {
    foreach (($o['custom_fields'] ?? []) as $c) {
        if (($c['key'] ?? '') !== $cle) continue;
        $v = $c['text']['value'] ?? ($c['numeric']['value'] ?? ($c['dropdown']['value'] ?? null));
        return $v === null ? null : trim((string)$v);
    }
    return null;
}
function fe_webhook($type, $o, $ev) {
    if ($type === 'checkout.session.completed' || $type === 'checkout.session.async_payment_succeeded') {
        $code = fe_formule_session($o);
        if ($code === null) return false;
        if (($o['payment_status'] ?? '') !== 'paid') { http_response_code(200); exit('pas encore payé'); }
        $sid = (string)($o['id'] ?? '');
        if ($sid === '') { http_response_code(400); exit('session'); }
        if (!fe_cle_ok()) { notify_phone('Lymna Fêtes', 'Vente reçue mais la clé de signature n\'est pas installée (Centre › Store › Lymna Fêtes). Stripe réessaiera.', 5); http_response_code(500); exit('clé de signature absente'); }
        $fp = fe_lock();
        if (fe_read(fe_idx_file('session:' . $sid))) { fe_unlock($fp); http_response_code(200); exit('déjà traité'); }
        $t = $code[0] === 'S' ? 'S' : 'E';
        $txtDate = fe_champ($o, 'datefete');
        $debut = fe_date($txtDate ?? '');
        $aVerifier = false;
        if ($t === 'E' && (!$debut || $debut < date('Y-m-d'))) { $debut = date('Y-m-d'); $aVerifier = true; }
        if ($t === 'S' && (!$debut || $debut < date('Y-m-d') || $debut > date('Y-m-d', strtotime('+6 months')))) $debut = date('Y-m-d');
        $pi = is_string($o['payment_intent'] ?? null) ? $o['payment_intent'] : '';
        $rec = fe_creer(['formule' => $t, 'mer' => strlen($code) > 1, 'asso' => fe_champ($o, 'association') ?: ($o['customer_details']['name'] ?? ''),
                         'email' => (string)($o['customer_details']['email'] ?? ($o['customer_email'] ?? '')), 'tel' => (string)($o['customer_details']['phone'] ?? ''),
                         'debut' => $debut, 'montant' => (int)($o['amount_total'] ?? 0), 'env' => !empty($ev['livemode']) ? 'stripe-production' : 'stripe-test',
                         'source' => 'stripe', 'session' => $sid, 'pi' => $pi, 'a_verifier' => $aVerifier, 'note' => $aVerifier && $txtDate ? 'Date saisie : « ' . mb_substr($txtDate, 0, 40) . ' »' : '']);
        if (!$rec || !fe_write(fe_idx_file('session:' . $sid), ['id' => $rec['id']])) { fe_unlock($fp); http_response_code(500); exit('écriture impossible, réessayez'); }
        if ($pi !== '') fe_write(fe_idx_file('pi:' . $pi), ['id' => $rec['id']]);
        fe_unlock($fp);
        $sent = $rec['email'] !== '' ? fe_send_key($rec, 'achat') : false;
        stat_event('vente_fetes');
        notify_phone('Vente Lymna Fêtes', FETES_NOMS[$t] . ($rec['mer'] ? ' + mise en route' : '') . ' · ' . $rec['asso'] . ' · ' . fe_eur($rec['montant'])
            . ($sent ? ' : clé envoyée.' : ' : e-mail NON envoyé, clé dans le Centre.') . ($aVerifier ? ' Date de fête à vérifier.' : ''), ($sent && !$aVerifier) ? 4 : 5);
        http_response_code(200); exit('ok');
    }
    if ($type === 'charge.refunded') {
        $pi = is_string($o['payment_intent'] ?? null) ? $o['payment_intent'] : '';
        $t = $pi !== '' ? fe_read(fe_idx_file('pi:' . $pi)) : null;
        if (!$t) return false;
        $fp = fe_lock();
        $f = fe_rec_file($t['id']); $r = fe_read($f);
        if ($r) {
            $r['rembourse'] = (int)($o['amount_refunded'] ?? 0);
            if (!empty($o['refunded']) && $r['status'] !== 'refunded') { $r['status'] = 'refunded'; $r['refunded'] = date('c'); notify_phone('Remboursement Lymna Fêtes', 'Licence de ' . $r['asso'] . ' remboursée.', 3); }
            fe_write($f, $r);
        }
        fe_unlock($fp);
        http_response_code(200); exit('ok');
    }
    return false;
}

// ---------- Rappel de renouvellement du Pass Saison (tâche planifiée du Centre, auto-centre.php) ----------
function fe_rappels(&$res) {
    $n = 0; $lim = date('Y-m-d', strtotime('+' . FETES_RAPPEL_JOURS . ' days')); $auj = date('Y-m-d');
    foreach (fe_licences() as $r) {
        if ($r['formule'] !== 'S' || $r['status'] !== 'active' || !empty($r['rappel']) || ($r['env'] ?? '') === 'stripe-test') continue;
        if ($r['fin'] > $lim || $r['fin'] < $auj || $r['email'] === '') continue;
        $t = "Bonjour,\n\nVotre Pass Saison Lymna Fêtes ({$r['asso']}) se termine le " . fe_date_fr($r['fin']) . ".\n\n"
           . "Pour continuer à utiliser le logiciel pour vos prochaines fêtes, renouvelez-le en quelques clics (99 € pour 12 mois, TVA non applicable) :\n" . FETES_STORE_URL . "#tarifs\n\n"
           . "Vos données restent sur vos appareils : il suffira de coller la nouvelle clé.\nUne question ? Répondez à ce message.\n\nLoïc MICHEL · Lymna.fr";
        if (fe_mail($r['email'], 'Votre Pass Saison Lymna Fêtes se termine bientôt', $t)) {
            $fp = fe_lock(); $f = fe_rec_file($r['id']); $x = fe_read($f); if ($x) { $x['rappel'] = date('c'); fe_write($f, $x); } fe_unlock($fp); $n++;
        }
    }
    $res['rappels_fetes'] = $n;
}

// ---------- Compteurs d'utilisation (sans donnée personnelle) ----------
// Chaque appareil envoie au plus un signal par jour quand le logiciel s'ouvre (n=1 la toute première fois sur cet appareil).
function fe_compteur_file($mois) { return fe_dir() . '/u-' . $mois . '.php'; }
function fe_compter($nouveau, $licence) {
    $jour = date('Y-m-d'); $f = fe_compteur_file(substr($jour, 0, 7));
    $fp = @fopen($f, 'c+'); if (!$fp) return;
    flock($fp, LOCK_EX);
    $m = json_decode(priv_read_fp($fp), true); if (!is_array($m)) $m = [];
    $j = $m[$jour] ?? ['a' => 0, 'n' => 0, 'l' => 0];
    $j['a']++; if ($nouveau) $j['n']++; if ($licence) $j['l']++;
    $m[$jour] = $j;
    priv_write_fp($fp, json_encode($m));
    flock($fp, LOCK_UN); fclose($fp);
}
// Résumé pour le Centre : appareils par jour, nouveaux appareils, sur 30 jours et depuis le début
function fe_utilisation() {
    $r = ['serie' => [], 'j30' => ['appareils' => 0, 'nouveaux' => 0], 'total' => ['ouvertures' => 0, 'nouveaux' => 0], 'aujourdhui' => 0];
    $tout = [];
    foreach (glob(fe_dir() . '/u-*.php') ?: [] as $f) { $m = json_decode((string)priv_get($f), true); if (is_array($m)) $tout += $m; }
    foreach ($tout as $j) { $r['total']['ouvertures'] += (int)$j['a']; $r['total']['nouveaux'] += (int)$j['n']; }
    for ($i = 29; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days")); $j = $tout[$d] ?? null;
        $r['serie'][] = [$d, $j ? (int)$j['a'] : 0];
        if ($j) { $r['j30']['appareils'] += (int)$j['a']; $r['j30']['nouveaux'] += (int)$j['n']; }
    }
    $r['aujourdhui'] = (int)(($tout[date('Y-m-d')] ?? [])['a'] ?? 0);
    return $r;
}

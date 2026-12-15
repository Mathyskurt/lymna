<?php
// retractation.php — fonction de rétractation en ligne des achats du Store (« renoncer au contrat ici »).
// Articles L221-18 s. du code de la consommation (ordonnance n° 2026-2 du 5 janvier 2026, directive (UE) 2023/2673).
// POST depuis /store/retractation/ : enregistre la demande, envoie l'accusé de réception (date et heure) par e-mail,
// prévient Lymna.fr (e-mail + Centre de Commandement). Le remboursement se fait ensuite depuis Stripe :
// la clé de licence est alors désactivée automatiquement (stripe-webhook.php, évènement charge.refunded).

require __DIR__ . '/lib.php';
if (is_file(__DIR__ . '/stripe-config.php')) require_once __DIR__ . '/paddle-lib.php';

const RT_TO   = 'contact@lymna.fr';
const RT_FROM = 'noreply@lymna.fr';
const RT_DELAI_JOURS = 14;
const RT_PRODUITS = ['voltdj' => 'VoltDJ (licence à vie)', 'tournee' => 'Tournée (abonnement)', 'autre' => 'Autre application du Store'];

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
function rt_out($a, $c = 200) { http_response_code($c); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }

function rt_file() {
    $d = __DIR__ . '/retract-data';
    if (!is_dir($d)) { @mkdir($d, 0750, true); @file_put_contents($d . '/index.html', ''); }
    return $d . '/demandes.php';
}
function rt_all() { $j = is_file(rt_file()) ? priv_get(rt_file()) : ''; $a = $j ? json_decode($j, true) : []; return is_array($a) ? $a : []; }
function rt_save($all) { return priv_put(rt_file(), json_encode(array_values($all), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) !== false; }

function rt_mail($to, $subject, $text, $reply = null) {
    $h = ['From: Lymna.fr <' . RT_FROM . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit'];
    if ($reply) $h[] = 'Reply-To: ' . $reply;
    return @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $text, implode("\r\n", $h));
}

// Tournée : même recherche dans les licences Tournée (tournee-data/)
function rt_trouver_tournee($email, $ref) {
    if (!is_file(__DIR__ . '/tournee-lib.php')) return null;
    require_once __DIR__ . '/tournee-lib.php';
    if ($ref !== '' && trn_format($ref)) {
        $r = trn_read(trn_key_file($ref));
        if ($r && strcasecmp($r['email'] ?? '', $email) === 0) return $r + ['_tournee' => true];
    }
    $best = null;
    foreach (glob(trn_dir() . '/k-*.php') ?: [] as $f) {
        $r = trn_read($f);
        if (!$r || strcasecmp($r['email'] ?? '', $email) !== 0) continue;
        if (!$best || strcmp($r['created'] ?? '', $best['created'] ?? '') > 0) $best = $r;
    }
    return $best ? $best + ['_tournee' => true] : null;
}

// Recherche de l'achat : par clé de licence, sinon par adresse e-mail (achat le plus récent)
function rt_trouver_achat($email, $ref, $produit = '') {
    if ($produit === 'tournee' || stripos($ref, 'TRN') === 0) { $t = rt_trouver_tournee($email, $ref); if ($t || $produit === 'tournee') return $t; }
    if (!function_exists('pd_dir')) return null;
    if ($ref !== '' && preg_match('/^[A-Z0-9-]{8,40}$/i', $ref)) {
        $r = pd_read(pd_key_file($ref));
        if ($r && strcasecmp($r['email'] ?? '', $email) === 0) return $r;
    }
    $best = null;
    foreach (glob(pd_dir() . '/k-*.php') ?: [] as $f) {
        $r = pd_read($f);
        if (!$r || strcasecmp($r['email'] ?? '', $email) !== 0) continue;
        if (!$best || strcmp($r['created'] ?? '', $best['created'] ?? '') > 0) $best = $r;
    }
    return $best;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') rt_out(['ok' => false, 'erreur' => 'Méthode non autorisée.'], 405);
if (!sec_same_origin()) { sec_log('retractation', 'origin'); rt_out(['ok' => false, 'erreur' => 'Requête refusée.'], 403); }
if (!empty($_POST['website'])) rt_out(['ok' => true, 'id' => 'ok']);   // pot de miel anti-robots
if (!sec_rate('retractation', sec_ip(), 5, 3600)) rt_out(['ok' => false, 'erreur' => 'Trop de demandes depuis cette connexion. Réessayez dans une heure ou écrivez à contact@lymna.fr.'], 429);

$nom     = trim(mb_substr((string)($_POST['nom'] ?? ''), 0, 120));
$email   = trim(mb_substr((string)($_POST['email'] ?? ''), 0, 160));
$produit = (string)($_POST['produit'] ?? 'voltdj');
$ref     = strtoupper(trim(mb_substr((string)($_POST['reference'] ?? ''), 0, 60)));
$dateAchat = trim(mb_substr((string)($_POST['date_achat'] ?? ''), 0, 20));
$motif   = trim(mb_substr((string)($_POST['motif'] ?? ''), 0, 1000));   // facultatif : aucun motif n'est exigé
if ($nom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset(RT_PRODUITS[$produit]) || preg_match('/[\r\n]/', $nom . $email))
    rt_out(['ok' => false, 'erreur' => 'Indiquez votre nom et l’adresse e-mail utilisée lors de l’achat.'], 400);
if (empty($_POST['confirmation'])) rt_out(['ok' => false, 'erreur' => 'Confirmation manquante.'], 400);

$achat = rt_trouver_achat($email, $ref, $produit);
$now = new DateTime('now', new DateTimeZone('Europe/Paris'));
$dansDelai = null;
if ($achat && !empty($achat['created'])) {
    $jours = (int)floor(($now->getTimestamp() - strtotime($achat['created'])) / 86400);
    $dansDelai = $jours <= RT_DELAI_JOURS;
}
$id = 'RT-' . $now->format('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$demande = ['id' => $id, 'recue' => $now->format('c'), 'nom' => $nom, 'email' => $email, 'produit' => RT_PRODUITS[$produit],
            'reference' => $ref, 'date_achat_declaree' => $dateAchat, 'motif' => $motif,
            'achat_trouve' => (bool)$achat, 'achat_date' => $achat['created'] ?? '', 'achat_montant' => isset($achat['amount']) ? $achat['amount'] / 100 : null,
            'achat_statut' => $achat['status'] ?? '', 'paiement' => ($achat['payment_intent'] ?? '') ?: ($achat['txn'] ?? ($achat['session'] ?? '')), 'dans_delai' => $dansDelai,
            'statut' => 'a_traiter'];

$fp = @fopen(rt_file() . '.lock', 'c'); if ($fp) flock($fp, LOCK_EX);
$all = rt_all(); array_unshift($all, $demande); $all = array_slice($all, 0, 500); $okSave = rt_save($all);
if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
if (!$okSave) rt_out(['ok' => false, 'erreur' => 'Enregistrement impossible. Écrivez-nous à contact@lymna.fr : votre demande sera traitée de la même façon.'], 500);

// La licence est marquée « rétractation demandée » (elle sera désactivée au remboursement)
if ($achat && !empty($achat['_tournee']) && !empty($achat['key'])) {
    $kf = trn_key_file($achat['key']); $r = trn_read($kf);
    if ($r) { $r['retractation'] = $now->format('c'); $r['retractation_id'] = $id; trn_write($kf, $r); }
} elseif ($achat && function_exists('pd_key_file') && !empty($achat['key'])) {
    $kf = pd_key_file($achat['key']); $r = pd_read($kf);
    if ($r) { $r['retractation'] = $now->format('c'); $r['retractation_id'] = $id; pd_write($kf, $r); }
}

$quand = $now->format('d/m/Y') . ' à ' . $now->format('H:i');
// Accusé de réception sur support durable (e-mail) : contenu de la demande, date et heure de réception
rt_mail($email, 'Accusé de réception de votre rétractation — ' . $id,
    "Bonjour $nom,\n\n"
  . "Nous avons bien reçu votre demande de rétractation le $quand (heure de Paris).\n\n"
  . "Récapitulatif de votre demande\n"
  . "• Numéro de la demande : $id\n"
  . "• Produit : " . RT_PRODUITS[$produit] . "\n"
  . "• Adresse e-mail de l'achat : $email\n"
  . ($ref !== '' ? "• Référence ou clé de licence indiquée : $ref\n" : '')
  . ($dateAchat !== '' ? "• Date d'achat indiquée : $dateAchat\n" : '')
  . "\nVous serez remboursé(e) de la totalité du prix payé, sur le moyen de paiement utilisé lors de l'achat, "
  . "au plus tard 14 jours après la réception de votre demande. La licence correspondante sera alors désactivée.\n\n"
  . "Conservez ce message : il fait foi de la date de votre rétractation.\n"
  . "Une question ? Répondez simplement à ce message ou écrivez à contact@lymna.fr.\n\n"
  . "Lymna.fr — Loïc MICHEL, entrepreneur individuel — 24240 Thénac — SIRET 753 571 736 00044", RT_TO);

rt_mail(RT_TO, "Rétractation Store — $nom — $id",
    "Nouvelle demande de rétractation reçue le $quand.\n\n"
  . "Nom : $nom\nE-mail : $email\nProduit : " . RT_PRODUITS[$produit] . "\nRéférence : " . ($ref ?: '—') . "\nDate d'achat déclarée : " . ($dateAchat ?: '—') . "\n"
  . "Achat retrouvé : " . ($achat ? 'oui, le ' . date('d/m/Y', strtotime($achat['created'])) . ($dansDelai === false ? ' (HORS délai de 14 jours)' : ' (dans le délai)') : 'non (vérifier dans Stripe)') . "\n"
  . "Motif (facultatif) : " . ($motif ?: '—') . "\n\n"
  . "À faire : rembourser dans Stripe (Paiements › rechercher l'adresse e-mail › Rembourser) au plus tard 14 jours après la demande. "
  . "La licence sera désactivée automatiquement au remboursement.\nSuivi : Centre de Commandement › Ventes & Répartition.", $email);

notify_phone('Rétractation Store', "$nom demande à se rétracter (" . RT_PRODUITS[$produit] . "). À rembourser sous 14 jours.", 4);
stat_event('retractation');

rt_out(['ok' => true, 'id' => $id, 'recue' => $now->format('c'), 'quand' => $quand]);

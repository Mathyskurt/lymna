<?php
// contact.php — reçoit le formulaire de lymna.fr et l'envoie par email à contact@lymna.fr
require __DIR__ . '/lib.php';
const TO   = 'contact@lymna.fr';
const FROM = 'noreply@lymna.fr'; // adresse du domaine hébergé chez Amen (meilleure délivrabilité)

header('X-Content-Type-Options: nosniff');
$isFetch = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
function done($ok, $msg, $code = 200) {
    global $isFetch;
    http_response_code($code);
    if ($isFetch) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lymna.fr</title>'
           . '<body style="font-family:sans-serif;background:#050810;color:#fff;display:grid;place-items:center;min-height:100vh;margin:0;text-align:center">'
           . '<p>' . htmlspecialchars($msg) . '<br><br><a style="color:#00F2FE" href="/">Retour au site</a></p>';
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') done(false, 'Méthode non autorisée.', 405);
$g = sec_guard(['name' => 'contact', 'ip_max' => 5, 'ip_window' => 900, 'check_t' => true, 'min_ms' => 2500]);
if ($g) { if ($g[0] === 'silent') done(true, 'Merci.'); done(false, $g[0], $g[1]); }

function clean($v, $max) { $v = trim((string)$v); $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v); return mb_substr($v, 0, $max); }
$nom    = clean($_POST['nom'] ?? '', 120);
$email  = clean($_POST['email'] ?? '', 160);
$cat    = clean($_POST['categorie'] ?? '', 80);
$tel    = clean($_POST['tel'] ?? '', 40);
$budgetK = clean($_POST['budget'] ?? '', 20);
$delaiK  = clean($_POST['delai'] ?? '', 20);
$source  = clean($_POST['source'] ?? '', 10) === 'chat' ? 'chat' : 'formulaire';
$besoin = mb_substr(trim((string)($_POST['besoin'] ?? '')), 0, 4000);

if ($nom === '' || $besoin === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    done(false, 'Merci de remplir tous les champs avec un email valide.', 422);
}
if (sec_spammy($besoin) || sec_spammy($nom)) { sec_log('contact', 'spammy'); done(true, 'Merci, votre demande a bien été envoyée.'); }
if (!sec_rate('contact-mail', strtolower($email), 3, 86400)) { sec_log('contact', 'rate-mail'); done(false, 'Votre demande a déjà été reçue, nous revenons vers vous rapidement.', 429); }

$labels = ['site' => 'Création / Refonte de Site Web', 'auto' => 'Automatisation Admin & Commerciale', 'app' => 'Application Privée Sur-Mesure', 'div' => 'Application Divertissement', 'mkt' => 'Marketing & Communication', 'maint' => 'Maintenance & accompagnement', 'global' => 'Projet Global'];
$catLabel = $labels[$cat] ?? 'Non précisée';
$budgets = ['b0' => 'Moins de 500 €', 'b1' => '500 à 1 500 €', 'b2' => '1 500 à 5 000 €', 'b3' => 'Plus de 5 000 €', 'bx' => 'Ne sait pas encore'];
$delais  = ['d0' => 'Dès que possible', 'd1' => 'Sous 1 à 2 mois', 'd2' => 'Dans plusieurs mois', 'dx' => 'Pas de date précise'];
$budgetL = $budgets[$budgetK] ?? 'Non précisé';
$delaiL  = $delais[$delaiK] ?? 'Non précisé';

$subject = mb_encode_mimeheader('Demande via lymna.fr — ' . $catLabel, 'UTF-8');
$body    = "Nom / Entreprise : $nom\nEmail : $email\nTéléphone : " . ($tel !== '' ? $tel : 'non renseigné') . "\n\nProjet : $catLabel\nBudget : $budgetL\nDélai souhaité : $delaiL\nOrigine : $source\n\nMessage :\n$besoin\n";
$replyTo = str_replace(["\r", "\n"], '', $email);   // aucune injection d'en-tête possible
$headers = ['From: Lymna.fr <' . FROM . '>', 'Reply-To: ' . $replyTo, 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8'];

$sent = mail(TO, $subject, $body, implode("\r\n", $headers));
if ($sent) {
    stat_event($source === 'chat' ? 'chat_coordonnees' : 'demande_devis');
    notify_phone($source === 'chat' ? 'Nouveau contact via le chat' : 'Nouvelle demande de devis', "$catLabel — budget : $budgetL — délai : $delaiL\nLisez l'e-mail reçu sur contact@lymna.fr.");
}
$sent ? done(true, 'Merci, votre demande a bien été envoyée.')
      : done(false, 'L’envoi a échoué. Écrivez-nous à ' . TO . '.', 500);

<?php
// reservation.php — reçoit la demande de réservation du site Le Riff et l'envoie par email au restaurant
const TO   = 'leriff24240@gmail.com';
const FROM = 'noreply@lymna.fr'; // adresse du domaine hébergé chez Amen (meilleure délivrabilité)

header('Content-Type: application/json; charset=utf-8');
function done($ok, $msg, $code = 200) { http_response_code($code); echo json_encode(['ok' => $ok, 'message' => $msg]); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') done(false, 'Méthode non autorisée.', 405);

// --- Protections anti-spam (autonomes, ce fichier peut être déplacé seul) ---
$sd = __DIR__ . '/sec-data';
if (!is_dir($sd)) { @mkdir($sd, 0750, true); @file_put_contents($sd . '/.htaccess', "Require all denied\nDeny from all\n"); }
$host = preg_replace('/:\d+$/', '', strtolower(preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? '')));
foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $h) {
    if (!empty($_SERVER[$h])) {
        $p = strtolower(preg_replace('/^www\./', '', (string)parse_url($_SERVER[$h], PHP_URL_HOST)));
        if ($p !== $host) done(false, 'Requête refusée.', 403);
        break;
    }
}
if (!empty($_POST['website'])) done(true, 'Merci.'); // champ piège anti-spam
if ((int)($_POST['t'] ?? 0) < 2500) done(true, 'Merci.'); // formulaire rempli trop vite : robot
// Compteur anti-abus en .php protégé (un .json serait lisible depuis le web chez cet hébergeur)
$rfOld = $sd . '/rl-' . substr(sha1($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 20) . '.json';
if (is_file($rfOld)) @unlink($rfOld);
$rf = $sd . '/rl-riff-' . substr(sha1($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 20) . '.php';
$rg = "<?php exit; ?>\n";
$raw = (string)@file_get_contents($rf); if (strpos($raw, $rg) === 0) $raw = substr($raw, strlen($rg));
$hits = array_values(array_filter((array)json_decode($raw, true), function ($x) { return $x > time() - 900; }));
if (count($hits) >= 4) done(false, 'Trop de demandes. Appelez-nous au 06 69 44 35 15.', 429);
$hits[] = time(); @file_put_contents($rf, $rg . json_encode($hits), LOCK_EX);

function clean($v, $max) { $v = trim((string)$v); $v = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v); return mb_substr($v, 0, $max); }
$nom   = clean($_POST['nom'] ?? '', 100);
$tel   = clean($_POST['tel'] ?? '', 30);
$email = clean($_POST['email'] ?? '', 160);
$pers  = clean($_POST['personnes'] ?? '', 3);
$jour  = clean($_POST['jour'] ?? '', 20);
$svc   = ($_POST['service'] ?? '') === 'soir' ? 'soir' : 'midi';
$msg   = mb_substr(trim((string)($_POST['message'] ?? '')), 0, 1000);

if ($nom === '' || $jour === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $jour) || (int)$pers < 1) {
    done(false, 'Merci de renseigner votre nom, le jour et le nombre de personnes.', 422);
}
if ($tel === '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    done(false, 'Merci d’indiquer un téléphone ou un email valide pour confirmer la réservation.', 422);
}

if (preg_match_all('~https?://|www\.~i', $msg . $nom) > 1) done(true, 'Merci !'); // spam
$subject = mb_encode_mimeheader("Réservation $svc — $nom ($pers pers.) le $jour", 'UTF-8');
$body = "Nouvelle demande de réservation (site Le Riff)\n\n"
      . "Nom : $nom\nPersonnes : $pers\nJour : $jour\nService : $svc\n"
      . "Téléphone : " . ($tel ?: 'non renseigné') . "\nEmail : " . ($email ?: 'non renseigné') . "\n\n"
      . "Remarque :\n" . ($msg ?: '—') . "\n";
$headers = ['From: Le Riff (site) <' . FROM . '>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8'];
if (filter_var($email, FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . $email;

mail(TO, $subject, $body, implode("\r\n", $headers))
    ? done(true, 'Merci ! Votre demande est envoyée. Le restaurant vous confirme la réservation rapidement.')
    : done(false, 'L’envoi a échoué. Appelez-nous au 06 69 44 35 15.', 500);

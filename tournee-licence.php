<?php
// tournee-licence.php — serveur de licences de Tournée (appelé par l'application, sur le même site).
//   GET  ?cle=1                       -> clé publique (JWK) qui vérifie les attestations
//   POST a=activer|verifier, k=clé, e=identifiant de l'entreprise -> { ok, jeton } ou { ok:false, message, revoque }
require_once __DIR__ . '/tournee-lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');
function trn_out($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($methode === 'GET' && isset($_GET['cle'])) {
    $jwk = trn_jwk();
    if (!$jwk) trn_out(['ok' => false, 'message' => 'Clé de signature indisponible.'], 500);
    header('Cache-Control: public, max-age=86400');
    trn_out($jwk);
}
if ($methode !== 'POST') { header('Allow: GET, POST'); trn_out(['ok' => false, 'message' => 'Méthode non autorisée.'], 405); }
if (!sec_same_origin()) { sec_log('tournee-licence', 'origin'); trn_out(['ok' => false, 'message' => 'Requête refusée.'], 403); }
if (!sec_rate('tournee-licence', sec_ip(), 30, 600)) trn_out(['ok' => false, 'message' => 'Trop d’essais, réessayez dans quelques minutes.'], 429);

$action = (string)($_POST['a'] ?? '');
$key = trn_format($_POST['k'] ?? '');
$espace = (string)($_POST['e'] ?? '');
if (!in_array($action, ['activer', 'verifier'], true)) trn_out(['ok' => false, 'message' => 'Action inconnue.'], 400);
if (!$key) trn_out(['ok' => false, 'message' => 'Clé invalide : elle a la forme TRN-XXXX-XXXX-XXXX.']);
if (!preg_match('/^[A-Za-z0-9_-]{4,64}$/', $espace)) trn_out(['ok' => false, 'message' => 'Entreprise inconnue.'], 400);

$fp = trn_lock();
$kf = trn_key_file($key);
$r = trn_read($kf);
if (!$r) { trn_unlock($fp); sec_log('tournee-licence', 'inconnue'); trn_out(['ok' => false, 'message' => 'Clé inconnue. Vérifiez-la dans l’e-mail reçu après l’achat.', 'revoque' => $action === 'verifier']); }
if (!trn_active($r)) {
    trn_unlock($fp);
    $m = ($r['status'] ?? '') === 'refunded' ? 'Cette licence a été remboursée.' : 'Cette licence n’est plus active (abonnement terminé ou impayé).';
    trn_out(['ok' => false, 'message' => $m . ' Écrivez à contact@lymna.fr si besoin.', 'revoque' => true]);
}
$espaces = $r['espaces'] ?? [];
if (!in_array($espace, $espaces, true)) {
    if ($action === 'verifier' || count($espaces) >= TOURNEE_ENTREPRISES) {
        trn_unlock($fp);
        trn_out(['ok' => false, 'message' => 'Cette clé est déjà utilisée pour une autre entreprise. Écrivez à contact@lymna.fr pour la transférer.', 'revoque' => $action === 'verifier']);
    }
    $espaces[] = $espace;
    $r['espaces'] = $espaces;
    $r['nom'] = mb_substr(trim((string)($_POST['n'] ?? '')), 0, 120);
    $r['active_le'] = $r['active_le'] ?? date('c');
}
$r['vu'] = date('c');
trn_write($kf, $r);
trn_unlock($fp);
$jeton = trn_jeton($r, $espace);
if (!$jeton) trn_out(['ok' => false, 'message' => 'Signature impossible sur le serveur.'], 500);
trn_out(['ok' => true, 'jeton' => $jeton]);

<?php
// licence.php — vérifie une clé de licence VoltDJ (appelé par l'application).
require_once __DIR__ . '/paddle-lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
// La clé n'est acceptée qu'en POST : en GET elle finirait en clair dans les journaux du serveur.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') { http_response_code(405); header('Allow: POST'); echo json_encode(['ok' => false, 'message' => 'Méthode non autorisée (POST uniquement).']); exit; }
if (!sec_rate('licence', sec_ip(), 20, 600)) { http_response_code(429); echo json_encode(['ok' => false, 'message' => 'Trop d’essais, réessayez dans quelques minutes.']); exit; }
$k = pd_norm($_POST['k'] ?? '');
if (strlen($k) !== 15 || strpos($k, LICENCE_PREFIX) !== 0) { echo json_encode(['ok' => false, 'message' => 'Clé invalide.']); exit; }
$k = LICENCE_PREFIX . '-' . substr($k, 3, 4) . '-' . substr($k, 7, 4) . '-' . substr($k, 11, 4);
$r = pd_read(pd_key_file($k));
if (!$r || ($r['status'] ?? '') !== 'active') { echo json_encode(['ok' => false, 'message' => 'Clé inconnue ou désactivée.']); exit; }
echo json_encode(['ok' => true]);

<?php
// auto-centre.php — point d'entrée des automatismes du Centre de Commandement (rappels, relances, surveillance).
// À appeler toutes les heures par une tâche planifiée : https://lymna.fr/auto-centre.php?cron=<CLÉ>
// La clé et l'adresse complète s'affichent dans le Centre (onglet « Tâches & Site Web » › Automatismes).
// Astuce : avec cron-job.org, activez « Notifier en cas d'échec » : vous serez prévenu si le site tombe.

require __DIR__ . '/lib.php';
require __DIR__ . '/auto-lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$cle = (string)($_GET['cron'] ?? '');
if ($cle === '' || !hash_equals(auto_cle(), $cle)) { http_response_code(403); echo json_encode(['ok' => false]); exit; }
@set_time_limit(90);
echo json_encode(auto_executer('tâche planifiée'), JSON_UNESCAPED_UNICODE);

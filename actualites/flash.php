<?php
// flash.php — affiche un flash info : /actualites/flash.php?s=<titre>
require __DIR__ . '/../actu-lib.php';
header('Content-Type: text/html; charset=utf-8');
$it = actu_get((string)($_GET['s'] ?? ''));
$tpl = @file_get_contents(__DIR__ . '/_tpl.html');
if (!$it || !$tpl) {
    http_response_code(404);
    readfile(__DIR__ . '/../404.html');
    exit;
}
$desc = mb_strlen($it['resume']) > 158 ? rtrim(mb_substr($it['resume'], 0, 155), " ,;:.") . '…' : $it['resume'];
$path = ltrim(actu_url($it), '/');
echo str_replace(
    ['@@TITLE@@', '@@DESC@@', '@@PATH@@', '@@JSONLD@@', '@@CONTENT@@'],
    [actu_e($it['titre'] . ' | Lymna.fr'), actu_e($desc), $path, actu_jsonld($it), actu_page_html($it)],
    $tpl
);

<?php
// Porte d'entrée de l'application VoltDJ : sert l'application uniquement aux acheteurs (clé de licence valide).
// Réglage : LICENCE_REQUISE dans stripe-config.php.
require_once dirname(__DIR__, 3) . '/paddle-lib.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow, noarchive');
const COOKIE = 'vdj_s';
const HOME = 'https://lymna.fr/';

function page($titre, $corps) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . htmlspecialchars($titre) . '</title>'
       . '<link rel="manifest" href="manifest.webmanifest"><link rel="icon" type="image/png" href="favicon-32.png"><meta name="theme-color" content="#050810">'
       . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#050810;color:#fff;font-family:system-ui,sans-serif;padding:24px;box-sizing:border-box}main{max-width:420px;width:100%;text-align:center}'
       . 'img{border-radius:18px}h1{margin:14px 0 6px}p{color:#9aa7bd;line-height:1.5}a{color:#00F2FE}input{width:100%;box-sizing:border-box;padding:14px;border-radius:12px;border:1px solid rgba(255,255,255,.2);background:#0b1220;color:#fff;font-size:18px;text-align:center;letter-spacing:.08em;margin:14px 0 12px}'
       . '.b{display:inline-block;padding:13px 28px;border-radius:999px;border:0;background:#00F2FE;color:#050810;font-weight:700;font-size:16px;cursor:pointer;text-decoration:none;margin:6px}.g{background:transparent;color:#fff;border:1px solid rgba(255,255,255,.3)}.err{color:#ff8a8a}</style></head><body><main>'
       . '<img src="icon-192.png" alt="" width="84" height="84"><h1>VoltDJ</h1>' . $corps . '</main></body></html>';
    exit;
}
function set_cookie($v) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    setcookie(COOKIE, $v, ['expires' => time() + 400 * 86400, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
}
// L'application est dans app-page.php (un .php ne peut pas être lu directement depuis le web, contrairement à un .html chez Amen).
function app() { define('VOLTDJ_OK', true); header('Content-Type: text/html; charset=utf-8'); echo include __DIR__ . '/app-page.php'; exit; }

if (!LICENCE_REQUISE) app();   // phase de test : application ouverte

$ck = $_COOKIE[COOKIE] ?? '';
$msg = '';
$k = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['k'] ?? '') : ($_GET['k'] ?? '');
if ($k !== '') {                                            // activation (lien de l'e-mail ou saisie manuelle)
    if (!sec_rate('activ', sec_ip(), 12, 600)) { http_response_code(429); page('VoltDJ', '<p class="err">Trop d’essais. Réessayez dans quelques minutes.</p>'); }
    $did = '';
    $p = explode('.', $ck); if (count($p) === 4 && ctype_xdigit($p[1])) $did = $p[1];
    list($ok, $m, $cookie) = pd_activate($k, $did);
    if ($ok) { set_cookie($cookie); header('Location: ?ok=1', true, 303); exit; }
    sec_log('licence', 'refus'); $msg = $m;
} elseif (pd_cookie_check($ck)) {
    if (isset($_GET['ok'])) {
        page('VoltDJ activé', '<p><b style="color:#fff">Licence activée.</b> Merci pour votre achat !</p>'
           . '<button id="i" class="b" type="button">Installer VoltDJ sur cet ordinateur</button><a class="b g" href="index.php">Ouvrir VoltDJ</a><p id="m"></p>'
           . '<p style="font-size:13px">Sur Mac avec Safari : menu Fichier › Ajouter au Dock. Pour un contrôleur MIDI, utilisez Chrome ou Edge.</p>'
           . '<script>(function(){var e=null,m=document.getElementById("m");window.addEventListener("beforeinstallprompt",function(x){x.preventDefault();e=x;});'
           . 'if(navigator.serviceWorker)navigator.serviceWorker.register("sw.js").catch(function(){});'
           . 'document.getElementById("i").addEventListener("click",function(){if(e){e.prompt();e=null;}else{m.textContent="Utilisez l’icône d’installation à droite de la barre d’adresse (Chrome ou Edge), ou « Ouvrir VoltDJ » puis menu ⋮ › Installer VoltDJ.";}});})();</script>');
    }
    app();
}

if ($ck !== '' && !pd_cookie_check($ck)) $msg = $msg ?: 'Votre licence n’est plus active. Saisissez une clé valide.';
page('VoltDJ', '<p>Saisissez votre clé de licence, reçue par e-mail après l’achat.</p>'
   . '<form method="post" action="index.php"><input name="k" placeholder="VDJ-XXXX-XXXX-XXXX" autocomplete="off" spellcheck="false" required><br><button class="b" type="submit">Activer</button></form>'
   . ($msg ? '<p class="err">' . htmlspecialchars($msg) . '</p>' : '')
   . '<p><a href="../">Acheter VoltDJ</a></p>');

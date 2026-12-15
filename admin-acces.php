<?php
// admin-acces.php — verrou du Centre de Commandement.
// Verrou du Centre de Commandement : sans mot de passe, la page n'est jamais servie.
// Le Centre de Commandement lui-même est dans admin-page.php, qui ne s'affiche jamais sans passer par ici.
// (L'hébergement Amen sert les fichiers .html directement, sans lire .htaccess : rien de secret ne doit être en .html, .json ou .txt.)
//
//   https://lymna.fr/admin-acces.php                  -> page de connexion, puis le Centre de Commandement
//   https://lymna.fr/admin.html                       -> renvoie simplement vers admin-acces.php
//   https://lymna.fr/admin-acces.php?mot-de-passe     -> changer le mot de passe (déconnecte tous les appareils)
//   https://lymna.fr/admin-acces.php?deconnexion      -> se déconnecter sur cet appareil
//
// Mot de passe oublié : supprimez le fichier sec-data/admin-auth.php sur l'hébergement ;
// le mot de passe initial (donné à la mise en place) redevient valable.

require __DIR__ . '/lib.php';

const ADMIN_HASH_INITIAL = '$2y$11$V1FCb5YwE0QlaFzyIYsTp.sWLupMiE9LB.gJ5OS9wKAe4QeSsdn4G';
const ADMIN_DUREE = 30 * 86400;          // reste connecté 30 jours sur l'appareil
const ADMIN_COOKIE = 'lymna_admin';
const ADMIN_PAGE = __DIR__ . '/admin-page.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

// Réglages gardés dans un fichier .php : ouvert depuis le web, il n'affiche rien.
function adm_file() { return sec_dir() . '/admin-auth.php'; }
function adm_conf() {
    $c = is_file(adm_file()) ? (include adm_file()) : [];
    if (!is_array($c)) $c = [];
    $old = sec_dir() . '/admin-auth.json';               // ancien format (lisible depuis le web) : supprimé
    if (is_file($old)) { @unlink($old); $c['secret'] = ''; }
    $save = false;
    if (empty($c['hash'])) { $c['hash'] = ADMIN_HASH_INITIAL; $save = true; }
    if (empty($c['secret'])) { $c['secret'] = bin2hex(random_bytes(32)); $save = true; }
    if ($save) adm_save($c);
    return $c;
}
function adm_save($c) {
    $data = ['hash' => (string)$c['hash'], 'secret' => (string)$c['secret']];
    @file_put_contents(adm_file(), "<?php\n// Créé automatiquement par admin-acces.php : ne pas partager.\nreturn " . var_export($data, true) . ";\n", LOCK_EX);
    @chmod(adm_file(), 0600);
    if (function_exists('opcache_invalidate')) @opcache_invalidate(adm_file(), true);
}
function adm_b64($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function adm_sig($payload, $c) { return adm_b64(hash_hmac('sha256', $payload, $c['secret'] . '|' . $c['hash'], true)); }
function adm_https() { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'); }
function adm_cookie($value, $exp) {
    setcookie(ADMIN_COOKIE, $value, ['expires' => $exp, 'path' => '/', 'secure' => adm_https(), 'httponly' => true, 'samesite' => 'Strict']);
}
function adm_ok($c) {
    $v = (string)($_COOKIE[ADMIN_COOKIE] ?? '');
    $p = explode('.', $v);
    if (count($p) !== 2) return false;
    if (!hash_equals(adm_sig($p[0], $c), $p[1])) return false;
    $exp = (int)base64_decode(strtr($p[0], '-_', '+/'));
    return $exp > time();
}
function adm_login($c) {
    $p = adm_b64((string)(time() + ADMIN_DUREE));
    adm_cookie($p . '.' . adm_sig($p, $c), time() + ADMIN_DUREE);
}
function adm_page($titre, $contenu, $code = 200) {
    http_response_code($code);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<meta name="robots" content="noindex,nofollow"><title>' . htmlspecialchars($titre) . ' · Lymna.fr</title>'
       . '<link rel="icon" href="/favicon.ico?v=2"><link rel="manifest" href="/admin.webmanifest?v=3">'
       . '<style>*{box-sizing:border-box}body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#050810;color:#e6f1ff;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;padding:24px}'
       . '.c{width:100%;max-width:380px;background:#0a1224;border:1px solid #1b2a47;border-radius:20px;padding:32px 28px;box-shadow:0 0 60px rgba(34,211,238,.08)}'
       . '.logo{display:block;height:64px;margin:0 auto 6px;aspect-ratio:690/335;background:url(/assets/lymna-fr-logo.webp) center/contain no-repeat}'
       . 'h1{font-size:17px;text-align:center;margin:0 0 22px;font-weight:600;color:#9fb3d1}label{display:block;font-size:13px;color:#9fb3d1;margin:14px 0 6px}'
       . 'input{width:100%;padding:12px 14px;border-radius:12px;border:1px solid #23365c;background:#060c1a;color:#fff;font-size:16px}input:focus{outline:none;border-color:#22d3ee}'
       . 'button{width:100%;margin-top:20px;padding:12px;border:0;border-radius:12px;background:linear-gradient(90deg,#22d3ee,#34d399);color:#03121a;font-weight:700;font-size:16px;cursor:pointer}'
       . '.err{background:#3b0d16;border:1px solid #7f1d2d;color:#fecdd3;padding:10px 12px;border-radius:10px;font-size:14px;margin-bottom:6px}.ok{background:#052e24;border:1px solid #0f766e;color:#ccfbf1;padding:10px 12px;border-radius:10px;font-size:14px}'
       . 'a{color:#67e8f9}.p{font-size:13px;color:#7d90b0;text-align:center;margin-top:18px}</style></head><body><main class="c"><span class="logo" role="img" aria-label="Lymna.fr"></span>'
       . '<h1>' . htmlspecialchars($titre) . '</h1>' . $contenu . '</main></body></html>';
    exit;
}

$c = adm_conf();
$err = '';

// --- Déconnexion ---
if (isset($_GET['deconnexion'])) {
    adm_cookie('', time() - 3600);
    header('Location: /admin-acces.php'); exit;
}

// --- Changement du mot de passe ---
if (isset($_GET['mot-de-passe'])) {
    if (!adm_ok($c)) { header('Location: /admin-acces.php'); exit; }
    $msg = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $old = (string)($_POST['actuel'] ?? ''); $n1 = (string)($_POST['nouveau'] ?? ''); $n2 = (string)($_POST['confirmation'] ?? '');
        if (!sec_same_origin()) $msg = '<p class="err">Requête refusée.</p>';
        elseif (!sec_rate('admin-mdp', sec_ip(), 8, 900)) $msg = '<p class="err">Trop d’essais. Réessayez dans 15 minutes.</p>';
        elseif (!password_verify($old, $c['hash'])) { sleep(1); $msg = '<p class="err">Le mot de passe actuel est incorrect.</p>'; }
        elseif (mb_strlen($n1) < 12) $msg = '<p class="err">Le nouveau mot de passe doit faire au moins 12 caractères.</p>';
        elseif ($n1 !== $n2) $msg = '<p class="err">Les deux nouveaux mots de passe ne sont pas identiques.</p>';
        else {
            $c['hash'] = password_hash($n1, PASSWORD_BCRYPT, ['cost' => 11]);
            $c['secret'] = bin2hex(random_bytes(32));          // déconnecte tous les autres appareils
            adm_save($c); adm_login($c);
            adm_page('Mot de passe changé', '<p class="ok">C’est fait. Les autres appareils devront se reconnecter avec le nouveau mot de passe.</p><p class="p"><a href="/admin-acces.php">Retour au Centre de Commandement</a></p>');
        }
    }
    adm_page('Changer le mot de passe', $msg . '<form method="post" action="/admin-acces.php?mot-de-passe" autocomplete="on">'
        . '<input type="text" name="username" value="contact@lymna.fr" autocomplete="username" hidden>'
        . '<label for="a">Mot de passe actuel</label><input id="a" type="password" name="actuel" autocomplete="current-password" required>'
        . '<label for="n">Nouveau mot de passe (12 caractères minimum)</label><input id="n" type="password" name="nouveau" autocomplete="new-password" minlength="12" required>'
        . '<label for="v">Nouveau mot de passe, une deuxième fois</label><input id="v" type="password" name="confirmation" autocomplete="new-password" minlength="12" required>'
        . '<button type="submit">Changer le mot de passe</button></form><p class="p"><a href="/admin-acces.php">Annuler</a></p>');
}

// --- Connexion ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['motdepasse'])) {
    if (!sec_same_origin()) $err = 'Requête refusée.';
    elseif (!sec_rate('admin-login', sec_ip(), 8, 900)) { sec_log('admin', 'trop-essais'); $err = 'Trop d’essais. Réessayez dans 15 minutes.'; }
    elseif (password_verify((string)$_POST['motdepasse'], $c['hash'])) {
        adm_login($c);
        header('Location: /admin-acces.php', true, 303); exit;
    } else { sleep(1); sec_log('admin', 'mauvais-mdp'); $err = 'Mot de passe incorrect.'; }
}

// --- Réglages publics de la vitrine (projets en cours, disponibilité) : lus par moteur.php pour la page d'accueil ---
if (($_GET['api'] ?? '') === 'vitrine') {
    header('Content-Type: application/json; charset=utf-8');
    if (!adm_ok($c)) { http_response_code(401); echo json_encode(['erreur' => 'connexion requise']); exit; }
    $vf = sec_dir() . '/vitrine.php';
    $v = json_decode((string)priv_get($vf), true); if (!is_array($v)) $v = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!sec_same_origin()) { http_response_code(403); echo json_encode(['ok' => false]); exit; }
        $in = json_decode((string)file_get_contents('php://input', false, null, 0, 4000), true);
        $p = trim((string)($in['projets'] ?? ''));
        $v['projets'] = ($p !== '' && ctype_digit($p) && (int)$p <= 999) ? (int)$p : null;
        $v['dispo'] = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($in['dispo'] ?? ''))), 0, 80);
        priv_put($vf, json_encode($v, JSON_UNESCAPED_UNICODE));
        @unlink(sec_dir() . '/moteur-cache.php');   // l'accueil se met à jour tout de suite
    }
    echo json_encode(['ok' => true] + $v, JSON_UNESCAPED_UNICODE); exit;
}

// --- Données de fréquentation pour l'onglet « Fréquentation » (connecté uniquement) ---
if (($_GET['api'] ?? '') === 'stats') {
    header('Content-Type: application/json; charset=utf-8');
    if (!adm_ok($c)) { http_response_code(401); echo json_encode(['erreur' => 'connexion requise']); exit; }
    require_once __DIR__ . '/stats-lib.php';
    // Remise à zéro des « Contacts, rendez-vous et ventes » (compteurs d'évènements) : visiteurs et pages vues sont gardés
    if (($_GET['a'] ?? '') === 'raz-evenements' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!sec_same_origin()) { http_response_code(403); echo json_encode(['ok' => false, 'erreur' => 'Requête refusée.']); exit; }
        $retires = 0;
        foreach (glob(stats_dir() . '/????-??.php') ?: [] as $f) {
            $fp = @fopen($f, 'c+'); if (!$fp) continue;
            flock($fp, LOCK_EX);
            $m = json_decode(priv_read_fp($fp), true);
            if (is_array($m)) {
                $modif = false;
                foreach ($m as $jour => $j) {
                    if (!empty($j['ev'])) { $retires += array_sum(array_map('intval', (array)$j['ev'])); $m[$jour]['ev'] = []; $modif = true; }
                }
                if ($modif) priv_write_fp($fp, json_encode($m, JSON_UNESCAPED_UNICODE));
            }
            flock($fp, LOCK_UN); fclose($fp);
        }
        echo json_encode(['ok' => true, 'retires' => $retires]); exit;
    }
    echo json_encode(stats_resume((int)($_GET['j'] ?? 30)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// --- Sauvegarde et synchronisation des données du Centre (chiffrées sur l'hébergement, connecté uniquement) ---
if (($_GET['api'] ?? '') === 'centre') {
    header('Content-Type: application/json; charset=utf-8');
    $json = function ($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit; };
    if (!adm_ok($c)) $json(['erreur' => 'connexion requise'], 401);
    require_once __DIR__ . '/centre-lib.php';
    @set_time_limit(60);
    $a = (string)($_GET['a'] ?? 'etat');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!sec_same_origin()) $json(['ok' => false, 'erreur' => 'Requête refusée.'], 403);
        $in = json_decode(file_get_contents('php://input', false, null, 0, 60000000), true) ?: [];
        $data = null;
        if (isset($in['gz'])) { $z = base64_decode((string)$in['gz'], true); $data = $z === false ? null : @gzdecode($z); }
        elseif (isset($in['data'])) $data = is_string($in['data']) ? $in['data'] : json_encode($in['data'], JSON_UNESCAPED_UNICODE);
        $app = (string)($in['appareil'] ?? 'appareil inconnu');
        if ($a === 'ecrire') {
            if ($data === null || $data === false) $json(['ok' => false, 'erreur' => 'données manquantes'], 400);
            $r = centre_ecrire($data, (int)($in['base'] ?? -1), $app, !empty($in['forcer']));
            $json($r, !empty($r['conflit']) ? 409 : ($r['ok'] ? 200 : 500));
        }
        if ($a === 'archiver') { if ($data === null || $data === false) $json(['ok' => false], 400); $json(centre_archiver($data, $app)); }
        if ($a === 'restaurer') $json(centre_restaurer((string)($in['id'] ?? ''), $app));
        $json(['ok' => false, 'erreur' => 'action inconnue'], 400);
    }
    if ($a === 'lire') {
        $cur = centre_lire();
        if (!$cur) $json(['ok' => true, 'vide' => true, 'rev' => 0]);
        if (!headers_sent() && function_exists('ob_gzhandler')) ob_start('ob_gzhandler');
        $json(['ok' => true, 'rev' => $cur['rev'], 'maj' => $cur['maj'], 'appareil' => $cur['appareil'] ?? '', 'data' => $cur['data']]);
    }
    if ($a === 'versions') $json(['ok' => true, 'versions' => centre_versions()]);
    $e = centre_etat();
    $json($e ? ['ok' => true, 'rev' => $e['rev'], 'maj' => $e['maj'], 'appareil' => $e['appareil'] ?? '', 'resume' => $e['resume'] ?? []] : ['ok' => true, 'vide' => true, 'rev' => 0]);
}

// --- Store : ventes Stripe (licences VoltDJ, abonnements Tournée) et demandes de rétractation (connecté uniquement) ---
if (($_GET['api'] ?? '') === 'store') {
    header('Content-Type: application/json; charset=utf-8');
    $json = function ($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit; };
    if (!adm_ok($c)) $json(['erreur' => 'connexion requise'], 401);
    $rf = __DIR__ . '/retract-data/demandes.php';
    $rlire = function () use ($rf) { $j = is_file($rf) ? priv_get($rf) : ''; $a = $j ? json_decode($j, true) : []; return is_array($a) ? $a : []; };
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!sec_same_origin()) $json(['ok' => false], 403);
        $in = json_decode(file_get_contents('php://input', false, null, 0, 10000), true) ?: [];
        if (($_GET['a'] ?? '') === 'statut' && in_array($in['statut'] ?? '', ['a_traiter', 'rembourse', 'classe'], true)) {
            $fp = @fopen($rf . '.lock', 'c'); if ($fp) flock($fp, LOCK_EX);
            $all = $rlire(); $ok = false;
            foreach ($all as &$d) if (($d['id'] ?? '') === ($in['id'] ?? '')) { $d['statut'] = $in['statut']; $d['traitee'] = date('c'); $ok = true; }
            unset($d);
            if ($ok) priv_put($rf, json_encode($all, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
            $json(['ok' => $ok]);
        }
        // Licence offerte : clé créée à la main depuis le Centre, envoyée par e-mail (non comptée dans les ventes ni les recettes)
        if (($_GET['a'] ?? '') === 'offrir') {
            require_once __DIR__ . '/paddle-lib.php';
            $email = trim((string)($in['email'] ?? ''));
            $nom = trim(preg_replace('/[\r\n\t]+/', ' ', mb_substr((string)($in['nom'] ?? ''), 0, 80)));
            $mot = trim(str_replace("\r", '', mb_substr((string)($in['mot'] ?? ''), 0, 1000)));
            $envoyer = !empty($in['envoyer']);
            if ($envoyer && !filter_var($email, FILTER_VALIDATE_EMAIL)) $json(['ok' => false, 'erreur' => 'Adresse e-mail invalide.'], 400);
            $fp = @fopen(pd_dir() . '/lock', 'c'); if ($fp) flock($fp, LOCK_EX);
            $key = pd_new_key();
            $ok = pd_write(pd_key_file($key), ['key' => $key, 'txn' => 'offerte-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)), 'email' => $email, 'nom' => $nom,
                'status' => 'active', 'created' => date('c'), 'env' => 'offerte', 'amount' => 0]);
            if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
            if (!$ok) $json(['ok' => false, 'erreur' => 'Écriture impossible sur le serveur.'], 500);
            $sent = ($envoyer && $email !== '') ? pd_send_gift($email, $key, $nom, $mot) : false;
            $json(['ok' => true, 'cle' => $key, 'envoye' => $sent]);
        }
        $json(['ok' => false, 'erreur' => 'action inconnue'], 400);
    }
    $ventes = [];
    if (is_file(__DIR__ . '/stripe-config.php')) {
        require_once __DIR__ . '/paddle-lib.php';
        foreach (glob(pd_dir() . '/k-*.php') ?: [] as $f) {
            $r = pd_read($f);
            if (!$r || empty($r['created'])) continue;
            $ventes[] = ['id' => (string)($r['txn'] ?? basename($f)), 'date' => $r['created'], 'montant' => isset($r['amount']) ? round($r['amount'] / 100, 2) : null,
                         'email' => $r['email'] ?? '', 'statut' => $r['status'] ?? '', 'env' => $r['env'] ?? '', 'rembourse_le' => $r['refunded'] ?? '',
                         'retractation' => $r['retractation_id'] ?? '', 'nom' => $r['nom'] ?? ''];
        }
        usort($ventes, fn($a, $b) => strcmp($b['date'], $a['date']));
    }
    // Tournée (abonnements pour artisans) : licences, paiements et renouvellements notés par stripe-webhook.php
    $tournee = [];
    if (is_file(__DIR__ . '/tournee-lib.php')) { require_once __DIR__ . '/tournee-lib.php'; $tournee = array_slice(trn_ventes(), 0, 500); }
    $json(['ok' => true, 'ventes' => array_slice($ventes, 0, 500), 'tournee' => $tournee, 'retractations' => $rlire()]);
}

// --- Automatismes : rappels, relances, surveillance (connecté uniquement) ---
if (($_GET['api'] ?? '') === 'auto') {
    header('Content-Type: application/json; charset=utf-8');
    $json = function ($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit; };
    if (!adm_ok($c)) $json(['erreur' => 'connexion requise'], 401);
    require_once __DIR__ . '/auto-lib.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!sec_same_origin()) $json(['ok' => false], 403);
        $a = (string)($_GET['a'] ?? '');
        if ($a === 'lancer') { @set_time_limit(90); $json(auto_executer('lancement manuel depuis le Centre')); }
        if ($a === 'nouvelle_cle') { auto_nouvelle_cle(); }
        else $json(['ok' => false, 'erreur' => 'action inconnue'], 400);
    }
    $e = auto_etat();
    $host = preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['HTTP_HOST'] ?? 'lymna.fr');
    $json(['ok' => true, 'url_cron' => 'https://' . $host . '/auto-centre.php?cron=' . auto_cle(), 'derniere_execution' => $e['derniere_execution'] ?? null,
           'sante' => $e['sante'] ?? [], 'journal' => array_slice($e['journal'] ?? [], 0, 60), 'relances' => $e['relances'] ?? [], 'rappels' => $e['rappels'] ?? []]);
}

// --- Veille IA : vraies actualités lues dans les flux RSS (connecté uniquement) ---
if (($_GET['api'] ?? '') === 'veille') {
    header('Content-Type: application/json; charset=utf-8');
    $json = function ($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit; };
    if (!adm_ok($c)) $json(['erreur' => 'connexion requise'], 401);
    require_once __DIR__ . '/veille-lib.php';
    @set_time_limit(90);
    if (($_GET['a'] ?? '') === 'article') { $r = veille_article((string)($_GET['id'] ?? '')); $json($r, $r['ok'] ? 200 : (!empty($r['sans_cle']) ? 200 : 502)); }
    $r = veille_actualiser(!empty($_GET['forcer']));
    $json($r, $r['ok'] ? 200 : 502);
}

// --- Boîte mail contact@lymna.fr (onglet « Boîte mail » et pastille de notification, connecté uniquement) ---
if (($_GET['api'] ?? '') === 'mail') {
    header('Content-Type: application/json; charset=utf-8');
    $json = function ($a, $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE); exit; };
    if (!adm_ok($c)) $json(['erreur' => 'connexion requise'], 401);
    require_once __DIR__ . '/mail-lib.php';
    @set_time_limit(60);
    $a = (string)($_GET['a'] ?? 'liste');
    try {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!sec_same_origin()) $json(['ok' => false, 'erreur' => 'Requête refusée.'], 403);
            $in = json_decode(file_get_contents('php://input', false, null, 0, 10000), true) ?: [];
            if ($a === 'config') {
                if (!sec_rate('mail-config', sec_ip(), 10, 900)) $json(['ok' => false, 'erreur' => 'Trop d’essais, réessayez dans 15 minutes.'], 429);
                $serveur = strtolower(trim((string)($in['serveur'] ?? MAIL_SERVEUR_DEFAUT)));
                $port = (int)($in['port'] ?? MAIL_PORT_DEFAUT);
                $adresse = trim((string)($in['adresse'] ?? MAIL_ADRESSE_DEFAUT));
                $mdp = (string)($in['mdp'] ?? '');
                if (!preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $serveur) || $port < 1 || $port > 65535 || !filter_var($adresse, FILTER_VALIDATE_EMAIL) || $mdp === '')
                    $json(['ok' => false, 'erreur' => 'Serveur, port, adresse et mot de passe sont nécessaires.'], 400);
                mail_tester($serveur, $port, $adresse, $mdp);          // refuse d'enregistrer un réglage qui ne fonctionne pas
                mail_cfg_save($serveur, $port, $adresse, $mdp);
                $json(['ok' => true]);
            }
            if ($a === 'oublier') { mail_cfg_delete(); $json(['ok' => true]); }
            if ($a === 'marquer') $json(mail_marquer((int)($in['uid'] ?? 0), !empty($in['lu'])));
            $json(['ok' => false, 'erreur' => 'action inconnue'], 400);
        }
        $cfg = mail_cfg();
        if (!$cfg) $json(['ok' => true, 'configure' => false, 'serveur' => MAIL_SERVEUR_DEFAUT, 'port' => MAIL_PORT_DEFAUT, 'adresse' => MAIL_ADRESSE_DEFAUT]);
        if ($a === 'lire') $json(mail_lire((int)($_GET['uid'] ?? 0)));
        $r = mail_liste();
        $r['adresse'] = $cfg['adresse']; $r['serveur'] = $cfg['serveur']; $r['port'] = $cfg['port'];
        $json($r);
    } catch (Exception $e) {
        $json(['ok' => false, 'configure' => (bool)mail_cfg(), 'erreur' => $e->getMessage()], 502);
    }
}

// --- Accès au Centre de Commandement ---
if (adm_ok($c)) {
    if (!is_file(ADMIN_PAGE)) adm_page('Fichier manquant', '<p class="err">Le fichier admin-page.php est absent de l’hébergement.</p>', 500);
    define('LYMNA_ADMIN_OK', true);
    header('Content-Type: text/html; charset=utf-8');
    echo include ADMIN_PAGE;
    exit;
}

adm_page('Centre de Commandement', ($err ? '<p class="err">' . htmlspecialchars($err) . '</p>' : '')
    . '<form method="post" action="/admin-acces.php" autocomplete="on">'
    . '<input type="text" name="username" value="contact@lymna.fr" autocomplete="username" hidden>'
    . '<label for="m">Mot de passe</label><input id="m" type="password" name="motdepasse" autocomplete="current-password" autofocus required>'
    . '<button type="submit">Se connecter</button></form>'
    . '<p class="p">Accès réservé. Vous restez connecté 30 jours sur cet appareil.</p>');

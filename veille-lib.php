<?php
// veille-lib.php — veille IA du Centre de Commandement : vraies actualités lues dans les flux RSS des sites spécialisés.
// Utilisé par admin-acces.php (?api=veille), uniquement après connexion. Ouvert directement depuis le web, il n'affiche rien.
// Avec une clé API dans chat-config.php, Claude traduit et résume chaque article en français (sans rien inventer) ;
// sans clé, le titre et l'extrait d'origine sont repris tels quels.

if (!function_exists('sec_dir')) { http_response_code(404); exit; }

// Sources (flux RSS publics). 'fr' = en français ; 'ia' = flux généraliste, on ne garde que les articles qui parlent d'IA.
const VEILLE_SOURCES = [
    ['ActuIA',                 'https://www.actuia.com/feed/',                                   'fr', false],
    ['Le Big Data',            'https://www.lebigdata.fr/feed',                                  'fr', true],
    ['Journal du Net',         'https://www.journaldunet.com/intelligence-artificielle/rss/',    'fr', false],
    ['Siècle Digital',         'https://siecledigital.fr/feed/',                                 'fr', true],
    ['TechCrunch',             'https://techcrunch.com/category/artificial-intelligence/feed/',  'en', false],
    ['The Verge',              'https://www.theverge.com/rss/ai-artificial-intelligence/index.xml', 'en', false],
    ['OpenAI',                 'https://openai.com/news/rss.xml',                                'en', false],
    ['Google (blog IA)',       'https://blog.google/technology/ai/rss/',                         'en', false],
    ['Hugging Face',           'https://huggingface.co/blog/feed.xml',                           'en', false],
    ['MIT Technology Review',  'https://www.technologyreview.com/topic/artificial-intelligence/feed', 'en', false],
];
const VEILLE_JOURS = 7;          // articles de moins de 7 jours
const VEILLE_NB = 10;            // taille du top
const VEILLE_CATEGORIES = ['Modèles & Souveraineté', 'PME & Business', 'Régulation & Sécurité', 'Outils & Agents'];
const VEILLE_MOTS_IA = '/\b(IA|I\.A\.|intelligence artificielle|IA générative|ChatGPT|OpenAI|Mistral|Anthropic|Claude|Gemini|Copilot|LLM|agents? IA|chatbot|deep ?learning|machine learning|Nvidia|GPU|AI)\b/u';

function veille_nettoie($s, $max) {
    $s = html_entity_decode(strip_tags((string)$s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    $s = preg_replace('/\s*(The post .*? appeared first on .*|L’article .*? est apparu en premier sur .*|Cet article .*? est apparu en premier sur .*)$/u', '', $s);
    if (mb_strlen($s) <= $max) return $s;
    $c = mb_substr($s, 0, $max);
    $p = max(mb_strrpos($c, '. ') ?: 0, 0);
    return $p > $max * 0.5 ? mb_substr($c, 0, $p + 1) : rtrim(mb_substr($c, 0, mb_strrpos($c, ' ') ?: $max), ' ,;:') . '…';
}

// Téléchargement de tous les flux en parallèle (une dizaine de secondes au plus)
function veille_telecharger() {
    $fx = getenv('VEILLE_FIXTURES');                      // (mode test uniquement)
    $mh = curl_multi_init(); $hs = []; $out = [];
    foreach (VEILLE_SOURCES as $i => $s) {
        if ($fx) { $f = $fx . '/' . md5($s[1]) . '.xml'; $out[$i] = is_file($f) ? file_get_contents($f) : false; continue; }
        $ch = curl_init($s[1]);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_MAXFILESIZE => 4000000,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; LymnaVeille/1.0; +https://lymna.fr)', CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => ['Accept: application/rss+xml, application/atom+xml, application/xml;q=0.9, */*;q=0.5']]);
        curl_multi_add_handle($mh, $ch); $hs[$i] = $ch;
    }
    if ($hs) {
        do { $st = curl_multi_exec($mh, $run); if ($run) curl_multi_select($mh, 1.0); } while ($run && $st === CURLM_OK);
        foreach ($hs as $i => $ch) {
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $b = curl_multi_getcontent($ch);
            $out[$i] = ($code >= 200 && $code < 300 && $b) ? $b : false;
            curl_multi_remove_handle($mh, $ch); curl_close($ch);
        }
    }
    curl_multi_close($mh);
    return $out;
}

function veille_lire($xml, $src) {
    [$nom, , $lang, $filtrer] = $src;
    if (!$xml) return [];
    libxml_use_internal_errors(true);
    $d = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
    if (!$d) return [];
    $items = isset($d->channel->item) ? $d->channel->item : (isset($d->entry) ? $d->entry : (isset($d->item) ? $d->item : []));
    $out = [];
    foreach ($items as $it) {
        $titre = veille_nettoie($it->title, 220);
        $lien = '';
        foreach ($it->link ?? [] as $l) { $h = (string)($l['href'] ?? ''); $v = $h !== '' ? $h : trim((string)$l); if ($v !== '' && (string)($l['rel'] ?? 'alternate') === 'alternate') { $lien = $v; break; } }
        $date = (string)($it->pubDate ?? '') ?: (string)($it->published ?? '') ?: (string)($it->updated ?? '');
        $dc = $it->children('http://purl.org/dc/elements/1.1/'); if ($date === '' && $dc) $date = (string)$dc->date;
        $ts = $date !== '' ? strtotime($date) : false;
        $ns = $it->children('http://purl.org/rss/1.0/modules/content/');
        $brut = (string)($it->description ?? '') ?: (string)($it->summary ?? '') ?: (($ns && (string)$ns->encoded !== '') ? (string)$ns->encoded : (string)($it->content ?? ''));
        $extrait = veille_nettoie($brut, 600);
        if ($titre === '' || !preg_match('~^https?://~i', $lien) || !$ts) continue;
        if ($filtrer && !preg_match(VEILLE_MOTS_IA, $titre . ' ' . mb_substr($extrait, 0, 300))) continue;
        $out[] = ['id' => 'v_' . substr(sha1(preg_replace('~[?#].*$~', '', $lien)), 0, 14), 'source' => $nom, 'lang' => $lang,
                  'titre' => $titre, 'url' => $lien, 'ts' => $ts, 'extrait' => $extrait];
    }
    return $out;
}

function veille_categorie($t) {
    $t = mb_strtolower($t);
    if (preg_match('/rgpd|cnil|ai act|loi|règle|régul|sécurit|cyber|hack|ransom|fraude|arnaque|justice|procès|bruxelles|commission/u', $t)) return 'Régulation & Sécurité';
    if (preg_match('/pme|tpe|entreprise|commerce|marketing|emploi|salari|business|vente|client|startup|lève|levée|marché|investi/u', $t)) return 'PME & Business';
    if (preg_match('/agent|outil|appli|assistant|wordpress|plugin|automatis|copilot|navigateur|fonctionnalit/u', $t)) return 'Outils & Agents';
    return 'Modèles & Souveraineté';
}

// Sélection : les plus récents, d'abord en français, 3 articles au plus par source, sans doublon de titre
function veille_selection($tous) {
    $lim = time() - VEILLE_JOURS * 86400;
    $tous = array_values(array_filter($tous, fn($a) => $a['ts'] >= $lim && $a['ts'] <= time() + 3600));
    usort($tous, fn($a, $b) => $b['ts'] <=> $a['ts']);
    $vus = []; $parSource = []; $fr = []; $en = [];
    foreach ($tous as $a) {
        $cle = mb_substr(preg_replace('/[^a-z0-9]+/u', '', mb_strtolower($a['titre'])), 0, 60);
        if (isset($vus[$a['id']]) || isset($vus[$cle])) continue;
        if (($parSource[$a['source']] ?? 0) >= 3) continue;
        $vus[$a['id']] = $vus[$cle] = true; $parSource[$a['source']] = ($parSource[$a['source']] ?? 0) + 1;
        if ($a['lang'] === 'fr') $fr[] = $a; else $en[] = $a;
    }
    $nbEn = min(count($en), max(3, VEILLE_NB - count($fr)));
    $sel = array_merge(array_slice($fr, 0, VEILLE_NB - $nbEn), array_slice($en, 0, $nbEn));
    usort($sel, fn($a, $b) => $b['ts'] <=> $a['ts']);
    return array_slice($sel, 0, VEILLE_NB);
}

// Rédaction en français par Claude (clé de chat-config.php), à partir du titre et de l'extrait SEULEMENT
function veille_rediger(&$sel) {
    if (is_file(__DIR__ . '/chat-config.php')) @include_once __DIR__ . '/chat-config.php';
    $cle = defined('ANTHROPIC_API_KEY') ? trim(ANTHROPIC_API_KEY) : '';
    if (($cle === '' && !getenv('VEILLE_FAKE_AI')) || !$sel) return false;
    $liste = '';
    foreach ($sel as $i => $a) $liste .= ($i + 1) . ". [{$a['source']}] {$a['titre']}\n   Extrait : " . ($a['extrait'] ?: '(aucun)') . "\n";
    $system = "Tu prépares la veille IA de Lymna.fr, qui accompagne des TPE/PME françaises. Pour CHAQUE article numéroté (titre + extrait), écris en français clair, avec tes propres mots :\n"
      . "- titre : titre français fidèle, 110 caractères max ;\n- resume : 1 à 2 phrases, 140 à 280 caractères ;\n"
      . "- accroche : 1 phrase pour un post Facebook/LinkedIn qui donne envie de lire, 70 à 150 caractères, terminée par « : » ;\n"
      . "- categorie : une parmi " . implode(', ', VEILLE_CATEGORIES) . ".\n"
      . "RÈGLES STRICTES : utilise UNIQUEMENT les informations du titre et de l'extrait ; n'invente aucun chiffre, date, nom, citation ni conséquence ; si l'extrait est mince, reste général. Pas de conseil financier ou juridique.\n"
      . "Réponds UNIQUEMENT par un tableau JSON : [{\"n\":1,\"titre\":\"…\",\"resume\":\"…\",\"accroche\":\"…\",\"categorie\":\"…\"}, …], un objet par article, dans l'ordre.";
    $model = defined('CHAT_MODEL') && CHAT_MODEL ? CHAT_MODEL : 'claude-haiku-5-5';
    $fake = getenv('VEILLE_FAKE_AI');                    // (mode test uniquement)
    if ($fake) $txt = $fake;
    else {
        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 45, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_POSTFIELDS => json_encode(['model' => $model, 'max_tokens' => 3000, 'system' => $system, 'messages' => [['role' => 'user', 'content' => $liste]]], JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['content-type: application/json', 'x-api-key: ' . $cle, 'anthropic-version: 2023-06-01']]);
        $r = curl_exec($ch); $c = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        if ($r === false || $c !== 200) return false;
        $j = json_decode($r, true); $txt = '';
        foreach (($j['content'] ?? []) as $b) if (($b['type'] ?? '') === 'text') $txt .= $b['text'];
    }
    $a = strpos($txt, '['); $b = strrpos($txt, ']');
    $arr = ($a !== false && $b !== false) ? json_decode(substr($txt, $a, $b - $a + 1), true) : null;
    if (!is_array($arr)) return false;
    foreach ($arr as $o) {
        $n = (int)($o['n'] ?? 0) - 1;
        if (!isset($sel[$n])) continue;
        $t = veille_nettoie($o['titre'] ?? '', 140); $r2 = veille_nettoie($o['resume'] ?? '', 360); $h = veille_nettoie($o['accroche'] ?? '', 200);
        if (mb_strlen($t) >= 10) $sel[$n]['titre_fr'] = $t;
        if (mb_strlen($r2) >= 60) $sel[$n]['resume'] = $r2;
        if (mb_strlen($h) >= 30) $sel[$n]['accroche'] = $h;
        if (in_array($o['categorie'] ?? '', VEILLE_CATEGORIES, true)) $sel[$n]['categorie'] = $o['categorie'];
    }
    return true;
}

function veille_cache_file() { return sec_dir() . '/veille-cache.php'; }

function veille_actualiser($forcer = false) {
    $cf = veille_cache_file();
    $cache = is_file($cf) ? json_decode((string)priv_get($cf), true) : null;
    $age = $cache ? time() - (int)($cache['genere'] ?? 0) : PHP_INT_MAX;
    // même en forçant, pas plus d'une vraie recherche par minute ; sinon une recherche toutes les 15 minutes
    if ($cache && ($age < 60 || (!$forcer && $age < 900))) { $cache['depuis_cache'] = true; return $cache; }
    $bruts = veille_telecharger();
    $tous = []; $etat = [];
    foreach (VEILLE_SOURCES as $i => $s) { $l = veille_lire($bruts[$i] ?? false, $s); $etat[$s[0]] = ($bruts[$i] ?? false) === false ? 'injoignable' : count($l); $tous = array_merge($tous, $l); }
    $sel = veille_selection($tous);
    if (!$sel) {
        if ($cache) { $cache['depuis_cache'] = true; $cache['avertissement'] = 'Aucune source n’a répondu : affichage de la dernière veille.'; return $cache; }
        return ['ok' => false, 'erreur' => 'Aucun article récent n’a pu être lu dans les sources.', 'sources' => $etat];
    }
    $ia = veille_rediger($sel);
    $articles = [];
    foreach ($sel as $i => $a) {
        $articles[] = ['id' => $a['id'], 'rank' => $i + 1, 'title' => $a['titre_fr'] ?? $a['titre'], 'title_original' => $a['titre'],
            'category' => $a['categorie'] ?? veille_categorie($a['titre'] . ' ' . $a['extrait']), 'source' => $a['source'], 'url' => $a['url'],
            'summary' => $a['resume'] ?? veille_nettoie($a['extrait'], 280), 'hook' => $a['accroche'] ?? ($a['titre_fr'] ?? $a['titre']) . ' :',
            'lang' => $a['lang'], 'traduit' => isset($a['titre_fr']), 'publishedAt' => date('c', $a['ts'])];
    }
    $res = ['ok' => true, 'genere' => time(), 'ia' => $ia, 'articles' => $articles, 'sources' => $etat];
    priv_put($cf, json_encode($res, JSON_UNESCAPED_UNICODE));
    return $res;
}

// ------------------------------------------------------------------ résumé détaillé d'un article (pour la publication sur le site)
// Le serveur lit la page de l'article (uniquement un article de la veille en cours, jamais une adresse quelconque),
// en extrait le texte principal, puis Claude rédige un résumé AVEC SES PROPRES MOTS (pas de copie du texte d'origine).
function veille_article_texte($html) {
    if (!preg_match('~<meta[^>]+charset=["\']?utf-8~i', substr($html, 0, 3000)) && !mb_check_encoding($html, 'UTF-8')) $html = mb_convert_encoding($html, 'UTF-8', 'Windows-1252');
    $html = preg_replace('~<(script|style|noscript|svg|form|iframe|nav|header|footer|aside|figure)\b.*?</\1>~is', ' ', $html);
    if (preg_match('~<article\b[^>]*>(.*?)</article>~is', $html, $m) && strlen(strip_tags($m[1])) > 800) $html = $m[1];
    elseif (preg_match('~<main\b[^>]*>(.*?)</main>~is', $html, $m) && strlen(strip_tags($m[1])) > 800) $html = $m[1];
    preg_match_all('~<(p|h2|h3|li)\b[^>]*>(.*?)</\1>~is', $html, $mm, PREG_SET_ORDER);
    $out = []; $vu = [];
    foreach ($mm as $x) {
        $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($x[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if (mb_strlen($t) < ($x[1] === 'p' ? 60 : 25) || isset($vu[$t])) continue;
        if (preg_match('/cookie|newsletter|abonnez|inscrivez-vous|tous droits réservés|publicité|partager sur|lire aussi|à lire également/iu', $t)) continue;
        $vu[$t] = true; $out[] = ($x[1] === 'p' ? '' : '— ') . $t;
    }
    return mb_substr(implode("\n", $out), 0, 14000);
}

function veille_article($id) {
    if (!preg_match('/^v_[a-f0-9]{14}$/', (string)$id)) return ['ok' => false, 'erreur' => 'article inconnu'];
    $dir = sec_dir() . '/veille-articles'; if (!is_dir($dir)) @mkdir($dir, 0750, true);
    $cf = "$dir/$id-v2.php";   // v2 : résumés longs
    if (is_file($cf) && ($c = json_decode((string)priv_get($cf), true))) return $c + ['depuis_cache' => true];
    $cache = is_file(veille_cache_file()) ? json_decode((string)priv_get(veille_cache_file()), true) : null;
    $art = null; foreach (($cache['articles'] ?? []) as $a) if ($a['id'] === $id) $art = $a;
    if (!$art) return ['ok' => false, 'erreur' => 'Article absent de la veille actuelle : actualisez la veille puis réessayez.'];
    if (is_file(__DIR__ . '/chat-config.php')) @include_once __DIR__ . '/chat-config.php';
    $cle = defined('ANTHROPIC_API_KEY') ? trim(ANTHROPIC_API_KEY) : '';
    if ($cle === '' && !getenv('VEILLE_FAKE_AI_ARTICLE')) return ['ok' => false, 'sans_cle' => true, 'erreur' => 'Le résumé détaillé est rédigé par l’IA : ajoutez votre clé dans chat-config.php (la même que pour l’assistant du site).'];
    // 1. lecture de l'article
    $html = '';
    if (getenv('VEILLE_FIXTURES')) { $f = getenv('VEILLE_FIXTURES') . '/art-' . md5($art['url']) . '.html'; $html = is_file($f) ? file_get_contents($f) : ''; }
    else {
        $ch = curl_init($art['url']);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_MAXFILESIZE => 3000000, CURLOPT_ENCODING => '',
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; LymnaVeille/1.0; +https://lymna.fr)', CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml']]);
        $b = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        if ($b !== false && $code >= 200 && $code < 300) $html = (string)$b;
    }
    $texte = $html !== '' ? veille_article_texte($html) : '';
    $base = mb_strlen($texte) >= 600 ? "TEXTE DE L'ARTICLE :\n$texte" : "Seul l'extrait est disponible (article non lisible) :\n" . ($art['summary'] ?? '');
    // 2. résumé par Claude
    $system = "Tu rédiges, pour le site de Lymna.fr (accompagnement web et IA des TPE/PME françaises), le résumé d'un article d'actualité sur l'IA publié par {$art['source']}.\n"
      . "Écris EN FRANÇAIS, AVEC TES PROPRES MOTS : ne recopie aucune phrase de l'article, aucune citation de plus de 15 mots, ne reproduis pas son plan paragraphe par paragraphe.\n"
      . "Utilise UNIQUEMENT les informations du texte fourni : n'invente aucun chiffre, date, nom ni conséquence ; si une information manque, n'en parle pas. Attribue les affirmations à la source (« selon {$art['source']} », « d'après l'entreprise »…).\n"
      . "Réponds UNIQUEMENT par un objet JSON : {\"titre\":\"titre français fidèle, 110 caractères max\",\"chapeau\":\"2 phrases d'introduction qui donnent l'essentiel\","
      . "\"paragraphes\":[\"4 à 6 paragraphes de 3 à 5 phrases : ce qui est annoncé, les détails importants donnés par l'article, les acteurs concernés, les limites ou réserves mentionnées\"],"
      . "\"contexte\":[\"1 à 2 paragraphes de mise en perspective PÉDAGOGIQUE, avec tes connaissances générales et sûres (expliquer un terme technique, rappeler la tendance de fond), sans aucune affirmation chiffrée ou datée absente de l'article\"],"
      . "\"points\":[\"4 à 6 grandes lignes à retenir, une phrase chacune\"],"
      . "\"pour_les_entreprises\":[\"2 paragraphes : ce que cela peut changer concrètement pour une TPE/PME, un commerçant ou un artisan, avec 2 ou 3 exemples d'usage réalistes, sans promesse exagérée\"],"
      . "\"a_retenir\":\"1 à 2 phrases de conclusion pratique\"}.\n"
      . "Longueur totale visée : 600 à 900 mots, MAIS la partie qui résume l'article (chapeau + paragraphes + points) ne doit jamais dépasser la moitié de la longueur de l'article d'origine : la longueur vient d'abord du contexte et de la partie entreprises. "
      . "Si seul un extrait est disponible : chapeau, 1 paragraphe, 2 à 3 points, et un contexte et une partie entreprises généraux, sans rien affirmer sur l'article au-delà de l'extrait.";
    $model = defined('CHAT_MODEL') && CHAT_MODEL ? CHAT_MODEL : 'claude-haiku-5-5';
    if (getenv('VEILLE_FAKE_AI_ARTICLE')) $txt = getenv('VEILLE_FAKE_AI_ARTICLE');
    else {
        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_POSTFIELDS => json_encode(['model' => $model, 'max_tokens' => 4000, 'system' => $system,
                'messages' => [['role' => 'user', 'content' => "Titre d'origine : {$art['title_original']}\nSource : {$art['source']}\n\n$base"]]], JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['content-type: application/json', 'x-api-key: ' . $cle, 'anthropic-version: 2023-06-01']]);
        $r = curl_exec($ch); $c = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        if ($r === false || $c !== 200) return ['ok' => false, 'erreur' => 'L’IA n’a pas répondu (code ' . $c . '). Réessayez dans un instant.'];
        $j = json_decode($r, true); $txt = '';
        foreach (($j['content'] ?? []) as $bl) if (($bl['type'] ?? '') === 'text') $txt .= $bl['text'];
    }
    $a = strpos($txt, '{'); $b = strrpos($txt, '}');
    $o = ($a !== false && $b !== false) ? json_decode(substr($txt, $a, $b - $a + 1), true) : null;
    if (!is_array($o) || empty($o['paragraphes'])) return ['ok' => false, 'erreur' => 'Résumé illisible, réessayez.'];
    $clean = fn($s, $m) => veille_nettoie($s, $m);
    $res = ['ok' => true, 'id' => $id, 'article_lu' => mb_strlen($texte) >= 600,
            'titre' => $clean($o['titre'] ?? $art['title'], 140) ?: $art['title'],
            'chapeau' => $clean($o['chapeau'] ?? '', 400),
            'paragraphes' => array_values(array_filter(array_map(fn($p) => $clean($p, 1200), array_slice((array)$o['paragraphes'], 0, 6)))),
            'contexte' => array_values(array_filter(array_map(fn($p) => $clean($p, 1200), array_slice((array)($o['contexte'] ?? []), 0, 2)))),
            'points' => array_values(array_filter(array_map(fn($p) => $clean($p, 300), array_slice((array)($o['points'] ?? []), 0, 6)))),
            'entreprises' => array_values(array_filter(array_map(fn($p) => $clean($p, 1200), array_slice((array)($o['pour_les_entreprises'] ?? []), 0, 3)))),
            'a_retenir' => $clean($o['a_retenir'] ?? '', 400), 'genere' => time()];
    priv_put($cf, json_encode($res, JSON_UNESCAPED_UNICODE));
    foreach (glob("$dir/v_*.php") ?: [] as $f) if (filemtime($f) < time() - 30 * 86400) @unlink($f);   // ménage : 30 jours
    return $res;
}

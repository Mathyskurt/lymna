<?php
// actu-lib.php — fonctions communes des « Flash info » de lymna.fr (stockage, affichage, purge). Aucune sortie par lui-même.
const ACTU_JOURS = 92;   // durée de conservation : environ 3 mois, puis suppression automatique
const ACTU_SITE  = 'https://lymna.fr';

function actu_dir() {
    $d = __DIR__ . '/actu-data';
    if (!is_dir($d)) {
        @mkdir($d, 0750, true);
        @file_put_contents($d . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($d . '/index.html', '');
    }
    return $d;
}
function actu_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function actu_limite() { return date('Y-m-d', time() - ACTU_JOURS * 86400); }

function actu_slug($titre) {
    $s = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $titre);
    if ($s === false || $s === '') $s = $titre;
    $s = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $s));
    $s = trim(substr(trim($s, '-'), 0, 70), '-');
    return $s !== '' ? $s : 'actualite';
}

// Toutes les actualités encore valides, de la plus récente à la plus ancienne
function actu_all() {
    $out = []; $lim = actu_limite();
    foreach (glob(actu_dir() . '/*.json') ?: [] as $f) {
        $j = json_decode((string)@file_get_contents($f), true);
        if (!is_array($j) || empty($j['slug']) || empty($j['date']) || $j['date'] < $lim) continue;
        $out[] = $j;
    }
    usort($out, function ($a, $b) { return strcmp($b['ts'] ?? $b['date'], $a['ts'] ?? $a['date']); });
    return $out;
}
function actu_get($slug) {
    if (!preg_match('/^[a-z0-9-]{1,80}$/', $slug)) return null;
    foreach (glob(actu_dir() . '/*_' . $slug . '.json') ?: [] as $f) {
        $j = json_decode((string)@file_get_contents($f), true);
        if (is_array($j) && ($j['slug'] ?? '') === $slug && ($j['date'] ?? '') >= actu_limite()) return $j;
    }
    return null;
}
// Suppression des actualités de plus de 3 mois
function actu_purge() {
    $n = 0; $lim = actu_limite();
    foreach (glob(actu_dir() . '/*.json') ?: [] as $f) {
        $base = basename($f);
        if (preg_match('/^(\d{4}-\d{2}-\d{2})_/', $base, $m) && $m[1] < $lim) { @unlink($f); $n++; }
    }
    return $n;
}
// Adresse sans réécriture d'URL : l'hébergement (nginx) ne lit pas .htaccess, /actualites/flash/<titre>/ y répondrait 404
function actu_url($it) { return '/actualites/flash.php?s=' . rawurlencode($it['slug']); }

function actu_date_fr($ymd, $avecJour = false) {
    $mois = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
    $t = strtotime($ymd . ' 12:00:00');
    if (!$t) return $ymd;
    return ($avecJour ? $jours[(int)date('w', $t)] . ' ' : '') . (int)date('j', $t) . ((int)date('j', $t) === 1 ? 'er' : '') . ' ' . $mois[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function actu_card($it) {
    return '<a href="' . actu_e(actu_url($it)) . '" class="glass rounded-2xl p-6 flex flex-col group" style="transition:transform .3s,border-color .3s" onmouseover="this.style.borderColor=\'rgba(0,242,254,.5)\'" onmouseout="this.style.borderColor=\'\'">'
        . '<div class="flex items-center gap-2 text-xs"><span class="badge">' . actu_e($it['tag'] ?? 'IA') . '</span><span class="text-mute">' . actu_e(actu_date_fr($it['date'])) . '</span></div>'
        . '<h3 class="font-display font-semibold text-lg mt-3 group-hover:text-neon transition-colors">' . actu_e($it['titre']) . '</h3>'
        . '<p class="mt-2 text-sm text-mute">' . actu_e(mb_strlen($it['resume']) > 190 ? rtrim(mb_substr($it['resume'], 0, 187), " ,;:.") . '…' : $it['resume']) . '</p>'
        . '<span class="text-neon text-sm mt-4">Lire le flash →</span></a>';
}

// Bloc « Flash info » de la page Actualités (15 par page, regroupés par jour)
function actu_hub_html($page) {
    $all = actu_all(); $par = 15; $pages = max(1, (int)ceil(count($all) / $par));
    $page = max(1, min($pages, $page));
    $h = '<h3 class="font-display font-semibold text-xl mt-10">Flash info</h3>';
    if (!$all) return $h . '<p class="mt-3 text-mute">Les premiers flashs arrivent très bientôt.</p>';
    $jour = '';
    foreach (array_slice($all, ($page - 1) * $par, $par) as $it) {
        if ($it['date'] !== $jour) {
            if ($jour !== '') $h .= '</div>';
            $jour = $it['date'];
            $h .= '<p class="mt-6 text-sm text-neon font-semibold">' . actu_e(ucfirst(actu_date_fr($jour, true))) . '</p><div class="mt-3 grid md:grid-cols-2 gap-4">';
        }
        $h .= actu_card($it);
    }
    $h .= '</div>';
    if ($pages > 1) {
        $h .= '<nav class="mt-8 flex items-center justify-between text-sm" aria-label="Pagination">';
        $h .= $page > 1 ? '<a class="text-neon hover:underline" href="/actualites/' . ($page > 2 ? '?p=' . ($page - 1) : '') . '">← Plus récentes</a>' : '<span></span>';
        $h .= '<span class="text-mute">Page ' . $page . ' / ' . $pages . '</span>';
        $h .= $page < $pages ? '<a class="text-neon hover:underline" href="/actualites/?p=' . ($page + 1) . '">Plus anciennes →</a>' : '<span></span>';
        $h .= '</nav>';
    }
    return $h . '<p class="mt-6 text-xs text-mute">Les flashs sont conservés trois mois, puis supprimés automatiquement.</p>';
}

function actu_page_html($it) {
    $src = actu_e($it['source_url']);
    return '<section class="page mx-auto max-w-3xl px-5 pt-36 pb-20"><div class="glass p-8 sm:p-12" style="border-radius:1.5rem 3rem 1.5rem 3rem">'
        . '<a href="/actualites/" class="text-sm text-neon hover:underline">← Toutes les actualités</a>'
        . '<div class="flex flex-wrap items-center gap-2 text-xs mt-5"><span class="badge">Flash info</span><span class="badge">' . actu_e($it['tag'] ?? 'IA') . '</span><time class="text-mute" datetime="' . actu_e($it['date']) . '">' . actu_e(actu_date_fr($it['date'], true)) . '</time></div>'
        . '<h1 class="font-display font-bold text-3xl sm:text-4xl mt-3">' . actu_e($it['titre']) . '</h1>'
        . '<p class="mt-4 text-lg text-slate-200 leading-relaxed">' . actu_e($it['resume']) . '</p>'
        . '<div class="mt-8 rounded-2xl border p-5" style="border-color:rgba(0,242,254,.35);background:rgba(0,242,254,.05)"><p class="text-neon text-sm font-semibold">Ce que ça peut changer pour votre entreprise</p><p class="mt-2 text-slate-200">' . actu_e($it['impact']) . '</p></div>'
        . '<p class="mt-8 text-sm text-mute">Source : <a class="text-neon hover:underline" href="' . $src . '" target="_blank" rel="noopener noreferrer nofollow">' . actu_e($it['source_nom']) . '</a> — lisez l’article d’origine pour le détail complet.</p>'
        . '<p class="mt-2 text-xs text-mute">Résumé rédigé automatiquement par une IA à partir de la source citée, puis publié sans relecture humaine : en cas de doute, fiez-vous à la source. Ce flash est supprimé automatiquement après trois mois.</p>'
        . '<div class="mt-8 flex flex-wrap gap-3"><a href="/#rdv" class="btn btn-primary rounded-full px-6 py-3 text-sm font-semibold">Parler de mon projet</a><a href="/actualites/" class="btn btn-ghost glass rounded-full px-6 py-3 text-sm font-semibold">Toutes les actualités</a></div>'
        . '</div></section>';
}
function actu_jsonld($it) {
    $url = ACTU_SITE . actu_url($it);
    $a = ['@context' => 'https://schema.org', '@type' => 'NewsArticle', 'headline' => $it['titre'], 'description' => $it['resume'], 'datePublished' => $it['ts'] ?? $it['date'],
        'inLanguage' => 'fr-FR', 'mainEntityOfPage' => $url, 'image' => ACTU_SITE . '/assets/og.jpg', 'isBasedOn' => $it['source_url'],
        'author' => ['@type' => 'Organization', 'name' => 'Lymna.fr', 'url' => ACTU_SITE . '/'],
        'publisher' => ['@type' => 'Organization', 'name' => 'Lymna.fr', 'logo' => ['@type' => 'ImageObject', 'url' => ACTU_SITE . '/assets/icon-192.png']]];
    $b = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Accueil', 'item' => ACTU_SITE . '/'],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Actualités IA', 'item' => ACTU_SITE . '/actualites/'],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $it['titre'], 'item' => $url]]];
    $f = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG;
    return '<script type="application/ld+json">' . json_encode($a, $f) . '</script>' . "\n" . '<script type="application/ld+json">' . json_encode($b, $f) . '</script>';
}

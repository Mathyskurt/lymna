<?php
// Sitemap d'actualités de lymna.fr — génération automatique (16 décembre 2026).
//
// Ce fichier scanne le dossier actualites/ : chaque sous-dossier contenant un
// index.html est un article publié (publication via admin-page.php). Le titre
// et la date sont lus dans le HTML de l'article (balise <title> et champ
// datePublished des données structurées). Aucune mise à jour manuelle n'est
// nécessaire : tout nouvel article publié apparaît automatiquement ici.
//
// Format : sitemap d'actualités Google (news:news), articles triés du plus
// récent au plus ancien.

$base = __DIR__ . '/actualites';
$articles = [];

foreach (glob($base . '/*/index.html') ?: [] as $fichier) {
    $slug = basename(dirname($fichier));
    $html = file_get_contents($fichier);
    if ($html === false) {
        continue;
    }

    // Date de publication : données structurées, sinon date de modification du fichier.
    $date = null;
    if (preg_match('/"datePublished"\s*:\s*"(\d{4}-\d{2}-\d{2})/', $html, $m)) {
        $date = $m[1];
    } else {
        $date = date('Y-m-d', filemtime($fichier));
    }

    // Titre : balise <title>, suffixe « | Lymna.fr » retiré.
    $titre = $slug;
    if (preg_match('/<title>(.*?)<\/title>/s', $html, $m)) {
        $titre = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
        $titre = preg_replace('/\s*\|\s*Lymna\.fr\s*$/i', '', $titre);
    }

    $articles[] = [
        'url'   => 'https://lymna.fr/actualites/' . $slug . '/',
        'titre' => $titre,
        'date'  => $date,
    ];
}

usort($articles, fn($a, $b) => strcmp($b['date'], $a['date']));

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">
<?php foreach ($articles as $article): ?>
  <url>
    <loc><?= htmlspecialchars($article['url'], ENT_XML1, 'UTF-8') ?></loc>
    <news:news>
      <news:publication>
        <news:name>Lymna</news:name>
        <news:language>fr</news:language>
      </news:publication>
      <news:publication_date><?= htmlspecialchars($article['date'], ENT_XML1, 'UTF-8') ?></news:publication_date>
      <news:title><?= htmlspecialchars($article['titre'], ENT_XML1, 'UTF-8') ?></news:title>
    </news:news>
  </url>
<?php endforeach; ?>
</urlset>

<?php
// Sitemap d'actualités de lymna.fr — version corrigée (15 décembre 2026).
//
// La version précédemment en ligne renvoyait un <urlset> vide : aucun article
// n'était déclaré à Google. Ce fichier génère le sitemap au format
// « sitemap d'actualités » de Google à partir du tableau $articles ci-dessous.
//
// À terme, alimenter $articles depuis la source réelle des articles du site
// (base de données ou fichiers générés par actu-auto.php) plutôt qu'à la main.
// Rappel Google : un sitemap d'actualités ne doit contenir que les articles
// publiés au cours des 2 derniers jours pour Google Actualités ; les articles
// plus anciens restent référencés par sitemap.xml.

$articles = [
    // ['url' => 'https://lymna.fr/actualites/exemple/', 'titre' => 'Titre de l’article', 'date' => '2026-12-15'],
    ['url' => 'https://lymna.fr/actualites/gpt-6-2-gemini-4-neon-introduction-bourse-anthropic/', 'titre' => 'GPT-6.2, Gemini 4, Neon, introduction en bourse d’Anthropic', 'date' => '2026-11-23'],
    ['url' => 'https://lymna.fr/actualites/claude-fable-gemini-4-chatgpt-wallet-claude-meetings/', 'titre' => 'Claude Fable, Gemini 4, ChatGPT Wallet, Claude Meetings', 'date' => '2026-11-16'],
    ['url' => 'https://lymna.fr/actualites/chatgpt-images-quotas-partages-meta/', 'titre' => 'ChatGPT Images, quotas partagés, Meta', 'date' => '2026-11-09'],
    ['url' => 'https://lymna.fr/actualites/mistral-large-4-poids-ouverts/', 'titre' => 'Mistral Large 4 en poids ouverts', 'date' => '2026-11-02'],
];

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

# Google Search Console — lymna.fr

État au 15 décembre 2026.

## Historique

- 10 décembre 2026 : Search Console signale des pages non indexées — « Bloquée par le fichier robots.txt » (contact.php, rdv.php, rdv.php?date=, t.php — blocages volontaires, pages de formulaires) et « Autre page avec balise canonique correcte » (/?nostat=1 — normal). À cette date, aucun sitemap n'était soumis et l'ancien `sitemap-actus.xml` déclaré dans robots.txt renvoyait 404.
- Depuis, robots.txt déclare `sitemap.xml` et `sitemap-actus.php`, et `sitemap.xml` répond correctement avec les URL publiques du site.
- 14 décembre 2026 : nouvelles raisons de non-indexation signalées — « Page avec redirection » et « Introuvable (404) » ; les pages exactes restent à vérifier dans le rapport d'indexation.
- Google a commencé à collecter des impressions de lymna.fr dans la recherche le 9 décembre 2026.

## Problème restant

`sitemap-actus.php` en ligne renvoie un `<urlset>` vide : les articles d'actualités ne sont pas déclarés à Google via le sitemap d'actualités. Une version corrigée est dans ce dépôt (`sitemap-actus.php`), à déployer sur l'hébergement puis à brancher sur la source des articles.

## Marche à suivre

1. Déployer le `sitemap-actus.php` corrigé sur l'hébergement de lymna.fr.
2. Dans Search Console → Sitemaps, soumettre `sitemap.xml` et `sitemap-actus.php` s'ils ne le sont pas encore.
3. Vérifier les pages derrière les raisons « Page avec redirection » et « Introuvable (404) » du 14 décembre, corriger les liens internes ou redirections concernés.
4. À chaque nouvel article : l'ajouter au sitemap d'actualités (idéalement automatiquement) et demander l'indexation de son URL dans Search Console.

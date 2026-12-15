# Lymna — lymna.fr

Site de Loïc Michel : actualités IA en français et services d'automatisation pour les petites entreprises (site vitrine, automatisations, applications métier).

- Site en ligne : https://lymna.fr
- Réseaux : Facebook (Page Lymna), Instagram (@lymna.fr)

## Contenu de ce dépôt

Ce dépôt a été initialisé le 15 décembre 2026 avec les fichiers publics du site récupérés en ligne :

- `robots.txt` — le fichier robots actuel du site (il déclare les deux sitemaps).
- `sitemap.xml` — le sitemap principal, régénéré proprement à partir des URL publiques actuelles.
- `sitemap-actus.php` — version corrigée du sitemap d'actualités : la version en ligne renvoie actuellement un `<urlset>` vide, celle-ci liste les articles publiés au format sitemap d'actualités Google. Le tableau `$articles` en tête du fichier est à alimenter à chaque nouvel article (ou à brancher sur la source des articles du site).
- `docs/search-console.md` — état des problèmes d'indexation signalés par Google Search Console et marche à suivre.

## À ajouter

Le code source du site (fichiers PHP hébergés sur le serveur : pages, `actu-auto.php`, webhooks, etc.) n'est pas encore dans ce dépôt. Il pourra y être ajouté depuis l'hébergement pour versionner le site et déployer les corrections (dont le `sitemap-actus.php` corrigé ci-dessus).

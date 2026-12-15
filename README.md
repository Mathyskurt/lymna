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

## Code du site

Le code source du site (récupéré depuis l'hébergement Amen le 16 décembre 2026) est versionné ici : pages HTML, scripts PHP, styles et scripts JS.

Ne sont volontairement **pas** dans ce dépôt (voir `.gitignore`) :

- les fichiers de configuration contenant des secrets (`*-config.php`, `actu-auto.php`, `rdv.php`, `stats.php`) — ils restent uniquement sur le serveur ;
- les dossiers de données (`*-data/`, licences, sauvegardes) ;
- les médias et binaires (images, polices, PDF), qui restent sur l'hébergement.

Le `sitemap-actus.php` corrigé de ce dépôt a été déployé sur lymna.fr le 16 décembre 2026 (l'ancienne version est conservée sur le serveur sous `sitemap-actus.php.bak`) et vérifié en ligne : il déclare les 4 articles publiés.

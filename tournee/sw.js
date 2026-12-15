/* Tournée — fonctionnement hors connexion : l'application est servie depuis le cache,
   puis mise à jour en arrière-plan dès que le réseau revient. */
const CACHE = 'tournee-202612131229';
const FICHIERS = ["./","./index.html","./manifest.webmanifest","./icone-192.png","./icone-512.png","./firebase/firebase-app-compat.js","./firebase/firebase-auth-compat.js","./firebase/firebase-firestore-compat.js","./polices/barlow-condensed-latin-600-normal.woff2","./polices/barlow-condensed-latin-700-normal.woff2","./polices/barlow-condensed-latin-800-normal.woff2","./polices/barlow-latin-400-normal.woff2","./polices/barlow-latin-500-normal.woff2","./polices/barlow-latin-600-normal.woff2","./polices/barlow-latin-700-normal.woff2"];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(FICHIERS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((cles) => Promise.all(cles.filter((k) => k.startsWith('tournee-') && k !== CACHE).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  const url = new URL(req.url);
  // seulement les fichiers de l'application (jamais les appels au serveur de licences ou aux .php)
  if (req.method !== 'GET' || url.origin !== self.location.origin || /\.php$/.test(url.pathname) || url.pathname.indexOf('/__faux/') !== -1) return;
  e.respondWith(caches.open(CACHE).then((cache) => cache.match(req, { ignoreSearch: true }).then((enCache) => {
    const reseau = fetch(req).then((rep) => { if (rep && rep.ok && rep.type === 'basic') cache.put(req, rep.clone()); return rep; }).catch(() => enCache);
    return enCache || reseau;
  })));
});

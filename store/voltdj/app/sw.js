// VoltDJ — service worker : l'application s'ouvre même sans connexion (une fois chargée une première fois).
// L'application est servie par index.php (vérification de la licence) ; index.html ne fait que renvoyer vers index.php.
const CACHE = 'voltdj-1.4.0';
const FICHIERS = ['./', 'index.php', 'manifest.webmanifest', 'icon-192.png', 'icon-512.png', 'icon-maskable-512.png', 'apple-touch-icon.png', 'favicon-32.png'];
self.addEventListener('install', e => { e.waitUntil(caches.open(CACHE).then(c => c.addAll(FICHIERS)).catch(() => {}).then(() => self.skipWaiting())); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', e => {
  const r = e.request;
  if (r.method !== 'GET') return;
  const u = new URL(r.url);
  if (u.origin !== location.origin) return;                       // polices Google, etc. : laissées au navigateur
  if (r.mode === 'navigate') {                                    // page : réseau d'abord (toujours la dernière version), cache si hors ligne
    const cle = u.pathname.endsWith('/index.php') ? 'index.php' : './';
    e.respondWith(fetch(r).then(res => {
      if (res.ok && !u.search) { const cp = res.clone(); caches.open(CACHE).then(c => c.put(cle, cp)); }   // jamais les pages d'activation (?k=, ?ok=)
      return res;
    }).catch(() => caches.match(cle).then(h => h || caches.match('index.php'))));
    return;
  }
  e.respondWith(caches.match(r).then(h => h || fetch(r).then(res => { const cp = res.clone(); caches.open(CACHE).then(c => c.put(r, cp)); return res; })));
});

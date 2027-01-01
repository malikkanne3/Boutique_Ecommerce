/* E-Shop SN — service worker (PWA)
 * - Les pages (HTML) ne sont JAMAIS mises en cache : elles contiennent des données personnelles
 *   (panier, commandes, jetons de sécurité). Hors connexion, on affiche une page « hors ligne ».
 * - Les fichiers fixes (CSS, JS, images du site, polices, Bootstrap) sont gardés sur le téléphone :
 *   le site s'ouvre plus vite et consomme moins de data.
 * - Pour forcer la mise à jour du cache, changez VERSION. */
const VERSION = 'v9';
// Barre d'état Android : l'icône « badge » doit être une silhouette blanche sur fond transparent (sinon : carré blanc)
const BADGE = new URL('images/pwa/badge-96.png', self.registration.scope).href;
const STATIC_CACHE = 'eshop-static-' + VERSION;
const IMAGE_CACHE  = 'eshop-img-' + VERSION;
const MAX_IMAGES   = 120;

const BASE = new URL(self.registration.scope).pathname;           // ex : "/" ou "/ecommerce/public/"
const OFFLINE_URL = new URL('offline.html', self.registration.scope).href;
const PRECACHE = [OFFLINE_URL, new URL('images/logo-icon-192.png', self.registration.scope).href];

// Chemins publics autorisés dans le cache (jamais /pj/, /preuves/, /factures/… qui sont privés)
const STATIC_PREFIXES = ['css/', 'js/', 'build/', 'images/'].map(function (p) { return BASE + p; });
const IMAGE_PREFIXES  = [BASE + 'storage/'];
const CDN_HOSTS = ['cdn.jsdelivr.net', 'fonts.googleapis.com', 'fonts.gstatic.com'];

self.addEventListener('install', function (event) {
  event.waitUntil(caches.open(STATIC_CACHE).then(function (c) { return c.addAll(PRECACHE); }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(keys.filter(function (k) { return k.indexOf('eshop-') === 0 && k !== STATIC_CACHE && k !== IMAGE_CACHE; }).map(function (k) { return caches.delete(k); }));
    }).then(function () { return self.clients.claim(); })
  );
});

function trim(cacheName, max) {
  caches.open(cacheName).then(function (cache) {
    cache.keys().then(function (keys) { if (keys.length > max) { cache.delete(keys[0]).then(function () { trim(cacheName, max); }); } });
  });
}

/* Réponse du cache tout de suite, puis mise à jour en arrière-plan */
function staleWhileRevalidate(request, cacheName, max) {
  return caches.open(cacheName).then(function (cache) {
    return cache.match(request).then(function (cached) {
      var network = fetch(request).then(function (res) {
        if (res && (res.ok || res.type === 'opaque')) { cache.put(request, res.clone()); if (max) trim(cacheName, max); }
        return res;
      }).catch(function () { return cached; });
      return cached || network;
    });
  });
}

self.addEventListener('fetch', function (event) {
  var req = event.request;
  if (req.method !== 'GET') { return; }
  var url = new URL(req.url);

  // Pages : réseau d'abord, page « hors ligne » si pas de connexion
  if (req.mode === 'navigate') {
    event.respondWith(fetch(req).catch(function () { return caches.match(OFFLINE_URL); }));
    return;
  }

  if (url.origin === self.location.origin) {
    var path = url.pathname;
    if (STATIC_PREFIXES.some(function (p) { return path.indexOf(p) === 0; })) {
      event.respondWith(staleWhileRevalidate(req, STATIC_CACHE));
    } else if (IMAGE_PREFIXES.some(function (p) { return path.indexOf(p) === 0; })) {
      event.respondWith(staleWhileRevalidate(req, IMAGE_CACHE, MAX_IMAGES));
    }
    return;
  }

  if (CDN_HOSTS.indexOf(url.hostname) !== -1) {
    event.respondWith(staleWhileRevalidate(req, STATIC_CACHE));
  }
});


/* ---------- Notifications push ----------
 * Le serveur envoie un signal vide ; on demande ici le texte à /push/pending (session de l'utilisateur). */
const ICON = new URL('images/logo-icon-192.png', self.registration.scope).href;

self.addEventListener('push', function (event) {
  event.waitUntil((async function () {
    var data = { title: 'E-Shop SN', body: 'Vous avez une nouvelle notification.', url: self.registration.scope };
    try {
      var res = await fetch(new URL('push/pending', self.registration.scope).href, {
        credentials: 'include', cache: 'no-store',
        headers: { 'Accept': 'application/json', 'ngrok-skip-browser-warning': '1' }
      });
      if (res.ok) { var j = await res.json(); if (j && j.title) { data = j; } }
    } catch (e) { /* hors ligne : message générique */ }
    return self.registration.showNotification(data.title, {
      body: data.body, icon: data.icon || ICON, badge: BADGE, tag: 'eshop-notif', renotify: true, vibrate: [120, 60, 120], data: { url: data.url }
    });
  })());
});

self.addEventListener('notificationclick', function (event) {
  event.notification.close();
  var target = (event.notification.data && event.notification.data.url) || self.registration.scope;
  event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (list) {
    for (var i = 0; i < list.length; i++) {
      if ('focus' in list[i]) { list[i].navigate(target); return list[i].focus(); }
    }
    return self.clients.openWindow(target);
  }));
});

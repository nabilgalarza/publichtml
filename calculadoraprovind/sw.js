/* Calculadora PROVIND offline. Sube CACHE cuando cambie la app. */
const CACHE = 'calculadoraprovind-v29';
const PRECACHE = ['./app.css', './app.js', './apple-touch-icon.png', './icon-192.png', './logo.png', './splash-384.png', './splash-512.png', './index.html', './instalar.html', './manifest.json', './motor.js', './vendor/fontawesome/css/all.min.css', './vendor/fontawesome/webfonts/fa-brands-400.woff2', './vendor/fontawesome/webfonts/fa-solid-900.woff2', './vendor/fonts/inter-latin-400-normal.woff2', './vendor/fonts/inter-latin-500-normal.woff2', './vendor/fonts/inter-latin-600-normal.woff2', './vendor/fonts/inter-latin-700-normal.woff2', './vendor/fonts/inter-latin-800-normal.woff2', './vendor/fonts/inter-latin-900-normal.woff2', './vendor/fonts/inter-latin-ext-400-normal.woff2', './vendor/fonts/inter-latin-ext-500-normal.woff2', './vendor/fonts/inter-latin-ext-600-normal.woff2', './vendor/fonts/inter-latin-ext-700-normal.woff2', './vendor/fonts/inter-latin-ext-800-normal.woff2', './vendor/fonts/inter-latin-ext-900-normal.woff2', './vendor/fonts/inter.css', './vendor/jspdf/jspdf.plugin.autotable.min.js', './vendor/jspdf/jspdf.umd.min.js'];

self.addEventListener('install', function (event) {
  event.waitUntil(
    caches.open(CACHE).then(function (cache) {
      return cache.addAll(PRECACHE);
    }).then(function () {
      return self.skipWaiting();
    })
  );
});

self.addEventListener('activate', function (event) {
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(
        keys.filter(function (key) {
          return key !== CACHE;
        }).map(function (key) {
          return caches.delete(key);
        })
      );
    }).then(function () {
      return self.clients.claim();
    })
  );
});

self.addEventListener('fetch', function (event) {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  var scopePath = new URL(self.registration.scope).pathname;
  if (url.pathname.indexOf(scopePath) !== 0) return;
  /* Demos locales: sin SW (evita caer en index.html offline). */
  if (/demo-[^/]+\.html$/i.test(url.pathname)) return;

  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).then(function (res) {
        if (res && res.ok) {
          var copy = res.clone();
          caches.open(CACHE).then(function (cache) {
            cache.put(req, copy);
          });
        }
        return res;
      }).catch(function () {
        return caches.match(req, { ignoreSearch: true }).then(function (cached) {
          return cached || caches.match('./index.html');
        });
      })
    );
    return;
  }

  event.respondWith(
    caches.match(req, { ignoreSearch: true }).then(function (cached) {
      if (cached) return cached;
      return fetch(req).then(function (res) {
        if (res && res.ok) {
          const copy = res.clone();
          caches.open(CACHE).then(function (cache) {
            cache.put(req, copy);
          });
        }
        return res;
      }).catch(function () {
        if (req.mode === 'navigate') {
          return caches.match('./index.html');
        }
        return caches.match(url.pathname.replace(scopePath, './'));
      });
    })
  );
});

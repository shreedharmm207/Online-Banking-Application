/**
 * WEBANK Banking-Safe Service Worker
 * - Caches static shell assets and offline fallback page.
 * - NEVER caches /api/* responses or POST requests so financial data stays strictly live.
 */
const CACHE_NAME = 'webank-shell-v1';
const STATIC_ASSETS = [
  '/offline.html',
  '/manifest.json',
  '/favicon.png',
  '/assets/css/style.css?v=3.0.0',
  '/assets/css/admin.css?v=3.0.0',
  '/assets/js/api.js?v=3.0.0',
  '/assets/js/ui.js?v=3.0.0',
  '/assets/js/pwa.js?v=3.0.0',
  '/assets/icons/icon-192.png',
  '/assets/icons/icon-512.png',
  '/assets/icons/icon.svg'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).catch(() => {})
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);

  // Never cache non-GET requests or live banking API endpoints
  if (req.method !== 'GET' || url.pathname.startsWith('/api/')) {
    return;
  }

  // Only handle same-origin requests
  if (url.origin !== self.location.origin) {
    return;
  }

  // Navigation requests (HTML/PHP pages): network-first with offline fallback
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match('/offline.html'))
    );
    return;
  }

  // Static assets: cache-first, refresh in background
  event.respondWith(
    caches.match(req).then((cached) => {
      const fetchPromise = fetch(req)
        .then((res) => {
          if (res && res.ok) {
            const clone = res.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(req, clone));
          }
          return res;
        })
        .catch(() => cached);
      return cached || fetchPromise;
    })
  );
});

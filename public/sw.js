const CACHE_NAME = 'ssg-portal-v3';
const OFFLINE_URLS = [
  '/',
  '/student/dashboard',
  '/css/app.css',
  '/css/design-system.css',
  '/js/app.js',
  '/ssg-icon-192.png',
  '/ssg-icon-512.png',
  '/manifest.webmanifest',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(OFFLINE_URLS)).catch(() => undefined),
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(
      keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key)),
    )),
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') {
    return;
  }

  const requestUrl = new URL(event.request.url);
  const bypassCache =
    requestUrl.pathname.startsWith('/kiosk') ||
    requestUrl.pathname === '/login' ||
    requestUrl.pathname === '/logout' ||
    requestUrl.pathname === '/forgot-password';

  if (bypassCache) {
    event.respondWith(fetch(event.request));
    return;
  }

  event.respondWith(
    fetch(event.request)
      .then((response) => {
        const copy = response.clone();
        caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy)).catch(() => undefined);
        return response;
      })
      .catch(() => caches.match(event.request).then((cached) => cached || caches.match('/'))),
  );
});

/*
 * Keeps the installed app from showing the browser's error page when there is no connection.
 * It caches the offline page and its icon, and nothing else: no posts, messages or photos
 * ever sit in this cache. Everything else goes straight to the network.
 */
const CACHE = 'bu-offline-v1';
const OFFLINE = ['/offline', '/images/brand/icon-192.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(OFFLINE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    if (event.request.mode === 'navigate') {
        event.respondWith(fetch(event.request).catch(() => caches.match('/offline')));

        return;
    }

    // The offline page's own icon is a sub-request, so it has to come from the cache as well.
    if (OFFLINE.includes(new URL(event.request.url).pathname)) {
        event.respondWith(caches.match(event.request).then((cached) => cached || fetch(event.request)));
    }
});

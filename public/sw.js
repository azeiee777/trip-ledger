// TripLedger service worker. Pages always come from the network, so nobody
// sees stale balances and nothing personal is stored on the device. Offline,
// a page explains what happened. Built CSS and JavaScript have unique names,
// so they are kept and served from the cache.
const CACHE = 'tripledger-v1';
const OFFLINE = '/offline.html';
const KEEP = 40;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll([OFFLINE, '/favicon.svg', '/icons/icon-192.png'])));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)));
        return;
    }

    if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(caches.match(request).then((hit) => hit || fetch(request).then((response) => {
            if (response.ok) {
                const copy = response.clone();
                event.waitUntil(caches.open(CACHE).then(async (cache) => {
                    await cache.put(request, copy);
                    const keys = await cache.keys();
                    const assets = keys.filter((key) => new URL(key.url).pathname.startsWith('/build/assets/'));
                    await Promise.all(assets.slice(0, Math.max(0, assets.length - KEEP)).map((key) => cache.delete(key)));
                }));
            }

            return response;
        })));
    }
});

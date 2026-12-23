/**
 * Service worker Harfest (PWA).
 *
 * - Aset statis (build Vite, ikon, gambar brand) disimpan di cache agar aplikasi cepat dibuka.
 * - Halaman HTML selalu diambil dari jaringan supaya data tiket, kuota, dan sesi login tetap terbaru.
 *   Halaman pribadi tidak pernah disimpan di cache. Saat offline, ditampilkan /offline.html.
 */
const CACHE_VERSION = 'harfest-v1';
const OFFLINE_URL = '/offline.html';
const PRECACHE_URLS = [
    OFFLINE_URL,
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_VERSION)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key !== CACHE_VERSION).map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

function isStaticAsset(url) {
    return url.origin === self.location.origin
        && (url.pathname.startsWith('/build/')
            || url.pathname.startsWith('/icons/')
            || url.pathname.startsWith('/images/'));
}

self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Video/audio (mis. video latar WebM di /storage) dan request Range dibiarkan langsung ke jaringan,
    // supaya file besar tidak memenuhi cache HP dan pemutaran/seek video tetap normal.
    if (request.method !== 'GET'
        || request.headers.has('range')
        || request.destination === 'video'
        || request.destination === 'audio') {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    const url = new URL(request.url);

    if (isStaticAsset(url)) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }

                return fetch(request).then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(CACHE_VERSION).then((cache) => cache.put(request, copy));
                    }

                    return response;
                });
            })
        );
    }
});

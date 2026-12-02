const CACHE_VERSION = 'v1';
const STATIC_CACHE = `barak-lab-static-${CACHE_VERSION}`;

const PRECACHE_URLS = [
    '/offline.html',
    '/manifest.json',
    '/icons/icon-192x192.png',
    '/icons/icon-512x512.png',
    '/admin/css/custom-admin.css',
    '/admin/js/pwa-accessibility.js',
];

const STATIC_ASSET_PREFIXES = ['/icons/', '/admin/', '/build/'];
const STATIC_ASSET_EXTENSIONS = /\.(?:css|js|png|jpe?g|svg|webp|woff2?|ico|json)$/i;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key !== STATIC_CACHE)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Never cache authenticated HTML pages, redirects, or dynamic routes.
    // Provide offline fallback only when a navigation request fails due to network loss.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/offline.html'))
        );
        return;
    }

    const isStaticAsset =
        (STATIC_ASSET_PREFIXES.some((prefix) => url.pathname.startsWith(prefix)) ||
            url.pathname === '/manifest.json' ||
            url.pathname === '/favicon.ico') &&
        STATIC_ASSET_EXTENSIONS.test(url.pathname);

    if (!isStaticAsset) {
        return;
    }

    // Stale-while-revalidate for public static assets only
    event.respondWith(
        caches.open(STATIC_CACHE).then((cache) =>
            cache.match(request).then((cachedResponse) => {
                const networkFetch = fetch(request)
                    .then((networkResponse) => {
                        if (
                            networkResponse &&
                            networkResponse.ok &&
                            networkResponse.type === 'basic'
                        ) {
                            cache.put(request, networkResponse.clone());
                        }
                        return networkResponse;
                    })
                    .catch(() => cachedResponse);

                return cachedResponse || networkFetch;
            })
        )
    );
});

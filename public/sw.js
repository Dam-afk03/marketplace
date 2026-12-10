const CACHE_VERSION = 'v1';
const STATIC_CACHE = `kuronestore-static-${CACHE_VERSION}`;
const PUBLIC_PAGE_CACHE = `kuronestore-pages-${CACHE_VERSION}`;
const OFFLINE_URL = '/offline';

const PRECACHE_ASSETS = [
    OFFLINE_URL,
    '/css/style.css',
    '/css/marketplace.css',
    '/css/responsive.css',
    '/js/main.js',
    '/images/logo.png',
    '/icons/icon-192x192.png',
    '/icons/icon-512x512.png',
];

const NEVER_CACHE_PREFIXES = [
    '/login',
    '/register',
    '/logout',
    '/admin',
    '/checkout',
    '/pesanan',
    '/push',
    '/up',
];

const STATIC_PREFIXES = [
    '/css/',
    '/js/',
    '/images/',
    '/icons/',
    '/storage/products/',
];

function isSensitivePath(pathname) {
    return NEVER_CACHE_PREFIXES.some(
        (prefix) => pathname === prefix || pathname.startsWith(`${prefix}/`) || pathname.startsWith(`${prefix}-`)
    );
}

function isStaticAsset(pathname) {
    return pathname === '/favicon.ico'
        || pathname === '/manifest.webmanifest'
        || STATIC_PREFIXES.some((prefix) => pathname.startsWith(prefix));
}

function isPublicStorefrontPage(pathname) {
    if (pathname === '/' || pathname === OFFLINE_URL) {
        return true;
    }

    return [
        '/accounts',
        '/ff',
        '/ml',
        '/how-to-buy',
        '/testimonials',
        '/contact',
    ].some((path) => pathname === path) || pathname.startsWith('/akun/');
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key !== STATIC_CACHE && key !== PUBLIC_PAGE_CACHE)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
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

    const { pathname } = url;

    // Halaman sensitif/transaksional (login, admin, checkout, pembayaran, pesanan) tidak pernah di-cache.
    if (isSensitivePath(pathname)) {
        if (request.mode === 'navigate') {
            event.respondWith(
                fetch(request).catch(() => caches.match(OFFLINE_URL))
            );
        }
        return;
    }

    // Aset statis: Cache-First dengan pembaruan latar belakang (Stale-While-Revalidate).
    if (isStaticAsset(pathname)) {
        event.respondWith(
            caches.open(STATIC_CACHE).then((cache) =>
                cache.match(request).then((cached) => {
                    const networkFetch = fetch(request)
                        .then((response) => {
                            if (response && response.ok && response.type === 'basic') {
                                cache.put(request, response.clone());
                            }
                            return response;
                        })
                        .catch(() => cached);

                    return cached || networkFetch;
                })
            )
        );
        return;
    }

    // Halaman publik storefront: Network-First, fallback ke cache halaman publik, lalu fallback /offline.
    if (request.mode === 'navigate' && isPublicStorefrontPage(pathname)) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response && response.ok && response.type === 'basic' && !response.redirected) {
                        const copy = response.clone();
                        caches.open(PUBLIC_PAGE_CACHE).then((cache) => cache.put(request, copy));
                    }
                    return response;
                })
                .catch(async () => {
                    const cachedPage = await caches.match(request);
                    return cachedPage || caches.match(OFFLINE_URL);
                })
        );
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL))
        );
    }
});

self.addEventListener('push', (event) => {
    if (!event.data) {
        return;
    }

    let payload = {};
    try {
        payload = event.data.json();
    } catch (_) {
        payload = {
            title: 'KuroneStore',
            body: event.data.text(),
            url: '/',
        };
    }

    const title = payload.title || 'KuroneStore';
    const options = {
        body: payload.body || 'Ada pembaruan pesanan.',
        icon: payload.icon || '/icons/icon-192x192.png',
        badge: payload.badge || '/icons/icon-192x192.png',
        tag: payload.tag || 'kuronestore-notif',
        renotify: false,
        data: {
            url: payload.url || '/',
        },
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.url) || '/';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (const client of windowClients) {
                if (client.url.includes(targetUrl) && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
            return null;
        })
    );
});

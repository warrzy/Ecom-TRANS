/* Service worker TRANSPRO — version {{ $version }}.
 * Règle de confidentialité : seules les ressources PUBLIQUES sont mises en cache
 * (fichiers de build versionnés, logos, icônes, page hors ligne). Aucune page
 * applicative ni réponse d'API n'est stockée sur l'appareil.
 */
const VERSION = '{{ $version }}';
const PRECACHE = `transpro-precache-${VERSION}`;
const ASSETS = `transpro-assets-${VERSION}`;
const OFFLINE_URL = '/hors-ligne';
const PRECACHE_URLS = [OFFLINE_URL, '/manifest.webmanifest', '/favicon.svg', '/brand/transpro-icon.svg', '/icons/icon-192.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(PRECACHE).then((cache) => cache.addAll(PRECACHE_URLS)));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('transpro-') && ![PRECACHE, ASSETS].includes(key)).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('message', (event) => {
    if (event.data === 'SKIP_WAITING') self.skipWaiting();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Navigation : toujours le réseau (données privées) ; page hors ligne en secours.
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    // Fichiers de build versionnés : immuables, cache d'abord.
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then(
                (cached) =>
                    cached ||
                    fetch(request).then((response) => {
                        if (response.ok) {
                            const copy = response.clone();
                            caches.open(ASSETS).then((cache) => cache.put(request, copy));
                        }
                        return response;
                    }),
            ),
        );
        return;
    }

    // Logos et icônes publics : cache puis rafraîchissement.
    if (url.pathname.startsWith('/brand/') || url.pathname.startsWith('/icons/') || url.pathname === '/favicon.svg') {
        event.respondWith(
            caches.match(request).then((cached) => {
                const network = fetch(request)
                    .then((response) => {
                        if (response.ok) {
                            const copy = response.clone();
                            caches.open(PRECACHE).then((cache) => cache.put(request, copy));
                        }
                        return response;
                    })
                    .catch(() => cached);
                return cached || network;
            }),
        );
    }
    // Tout le reste (API, pages Inertia, fichiers privés) : réseau uniquement.
});

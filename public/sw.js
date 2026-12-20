const CACHE_NAME = 'aurobarber-pwa-v4';
const OFFLINE_URL = '/offline.html';
const PRECACHE_ASSETS = [
    OFFLINE_URL,
    '/brand/icon.svg',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_ASSETS))
            .catch(() => {})
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') {
        return;
    }

    const url = new URL(event.request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Nunca interceptar ou cachear requisições Livewire ou API
    if (url.pathname.startsWith('/livewire') || url.pathname.startsWith('/api/')) {
        return;
    }

    // Navegações de página (incluindo /{id}, /login e /saas): Network-First SEM gravar HTML em cache,
    // exibindo a tela offline bonita caso não haja conexão.
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    // Nunca fazer cache de rotas administrativas, de autenticação ou de unidade (/{id})
    if (
        /^\/\d+(\/|$)/.test(url.pathname) ||
        url.pathname === '/login' ||
        url.pathname.startsWith('/sso/') ||
        url.pathname.startsWith('/trocar-unidade/') ||
        url.pathname.startsWith('/painel') ||
        url.pathname.startsWith('/admin') ||
        url.pathname.startsWith('/saas')
    ) {
        return;
    }

    // Assets estáticos (/build, /icons, /brand, /fonts): Stale-While-Revalidate
    if (
        url.pathname.startsWith('/icons/') ||
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/brand/') ||
        url.pathname.startsWith('/fonts/')
    ) {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) =>
                cache.match(event.request).then((cached) => {
                    const networkFetch = fetch(event.request)
                        .then((response) => {
                            if (response && response.status === 200) {
                                cache.put(event.request, response.clone());
                            }
                            return response;
                        })
                        .catch(() => cached);

                    return cached || networkFetch;
                })
            )
        );
    }
});

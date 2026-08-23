// GramVibe Service Worker v14 — умная обработка корневого URL
const CACHE = 'gramvibe-v14';

self.addEventListener('install', e => {
    self.skipWaiting();
});

self.addEventListener('activate', e => {
    e.waitUntil(
        caches.keys()
            .then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', e => {
    const url = new URL(e.request.url);

    // Только GET и только наш домен
    if (e.request.method !== 'GET' || url.origin !== location.origin) return;

    // API и загрузки НЕ кэшируем
    if (url.pathname.includes('api.php') || url.pathname.includes('uploads/')) return;

    // КОРНЕВОЙ URL: всегда идём в сеть (чтобы сработал .htaccess → index.php)
    if (url.pathname === '/' || url.pathname === '') {
        e.respondWith(fetch(e.request));
        return;
    }

    // Остальное: network-first
    e.respondWith(
        fetch(e.request)
            .then(res => {
                const copy = res.clone();
                caches.open(CACHE).then(c => c.put(e.request, copy)).catch(() => {});
                return res;
            })
            .catch(() => caches.match(e.request))
    );
});

// ========== PUSH-УВЕДОМЛЕНИЯ ==========
self.addEventListener('push', e => {
    let data = {};
    try { data = e.data.json(); } catch (err) { data = { title: 'GramVibe', body: e.data ? e.data.text() : '' }; }
    e.waitUntil(self.registration.showNotification(data.title || 'GramVibe', {
        body: data.body || '',
        icon: data.icon || '/icon-192.png',
        badge: data.badge || '/icon-192.png',
        tag: data.tag || 'gramvibe',
        data: { url: data.url || '/' }
    }));
});

self.addEventListener('notificationclick', e => {
    e.notification.close();
    const url = (e.notification.data && e.notification.data.url) ? e.notification.data.url : '/';
    e.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(list => {
            for (const client of list) { if ('focus' in client) return client.focus(); }
            return clients.openWindow(url);
        })
    );
});
/*
 * TUTY POS — service worker des notifications push (cuisine et serveurs).
 * Affiche l'alerte même quand l'application est fermée ; si l'écran concerné
 * est déjà ouvert et visible, il sonne lui-même et la notification est évitée.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch {
        data = { title: 'TUTY POS', body: event.data ? event.data.text() : '' };
    }

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            const target = data.url ? new URL(data.url, self.location.origin).pathname : null;
            const visible = clients.some(
                (client) => client.visibilityState === 'visible' && (!target || new URL(client.url).pathname === target),
            );
            if (visible) return;

            return self.registration.showNotification(data.title || 'TUTY POS', {
                body: data.body || '',
                tag: data.tag || 'tuty',
                icon: data.icon,
                badge: data.icon,
                renotify: true,
                requireInteraction: true,
                vibrate: [200, 100, 200],
                data: { url: data.url || self.registration.scope },
            });
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = event.notification.data?.url || self.registration.scope;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            const path = new URL(url, self.location.origin).pathname;
            const existing = clients.find((client) => new URL(client.url).pathname === path) || clients[0];
            if (existing) {
                return existing.focus().then((client) => client.navigate?.(url) ?? client);
            }
            return self.clients.openWindow(url);
        }),
    );
});

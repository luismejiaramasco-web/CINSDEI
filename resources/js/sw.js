import { precacheAndRoute } from 'workbox-precaching';

// Precarga los recursos compilados por Vite
precacheAndRoute(self.__WB_MANIFEST || []);

// Manejo de Notificaciones Push PWA
self.addEventListener('push', function (e) {
    if (!(self.Notification && self.Notification.permission === 'granted')) {
        return;
    }

    if (e.data) {
        const msg = e.data.json();
        e.waitUntil(
            self.registration.showNotification(msg.title || 'CINSDEI', {
                body: msg.body || '',
                icon: msg.icon || '/logo.png',
                badge: msg.badge || '/logo.png',
                tag: msg.tag || 'cinsdei-notification',
                renotify: Boolean(msg.data?.renotify),
                actions: msg.actions || [],
                data: msg.data || {},
            })
        );
    }
});

// Al tocar la notificación: enfoca una pestaña abierta de la app o abre la URL destino
self.addEventListener('notificationclick', function (e) {
    const notification = e.notification;
    notification.close();

    if (e.action === 'close') {
        return;
    }

    const targetUrl = notification.data?.url || '/agenda';
    e.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (const client of windowClients) {
                if ('focus' in client && client.url.startsWith(self.location.origin)) {
                    if ('navigate' in client) {
                        client.navigate(targetUrl);
                    }
                    return client.focus();
                }
            }
            return clients.openWindow(targetUrl);
        })
    );
});

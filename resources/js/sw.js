import { precacheAndRoute } from 'workbox-precaching';

// Normaliza rutas relativas al servir sw.js desde la raíz ("/sw.js")
const manifest = (self.__WB_MANIFEST || []).map((entry) => {
    if (typeof entry === 'string') {
        return entry.startsWith('/') || entry.startsWith('http') ? entry : `/build/${entry}`;
    }
    const url = entry?.url || '';
    return {
        ...entry,
        url: url.startsWith('/') || url.startsWith('http') ? url : `/build/${url}`,
    };
});

// Precarga los recursos compilados por Vite
precacheAndRoute(manifest);

// Activa actualizaciones inmediatamente (clave para PWAs instaladas en iPhone/Android)
self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

// Manejo de Notificaciones Push PWA
self.addEventListener('push', function (e) {
    if (!(self.Notification && self.Notification.permission === 'granted')) {
        return;
    }

    if (e.data) {
        const msg = e.data.json();
        e.waitUntil(
            Promise.all([
                self.registration.showNotification(msg.title || 'CINSDEI', {
                    body: msg.body || '',
                    icon: msg.icon || '/logo.png',
                    badge: msg.badge || '/logo.png',
                    tag: msg.tag || 'cinsdei-notification',
                    renotify: Boolean(msg.data?.renotify),
                    silent: false,
                    vibrate: Array.isArray(msg.vibrate) ? msg.vibrate : [200, 100, 200, 100, 300],
                    actions: msg.actions || [],
                    data: msg.data || {},
                }),
                // Avisar a pestañas abiertas para reproducir el timbre propio de CINSDEI
                clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
                    for (const client of windowClients) {
                        client.postMessage({
                            type: 'CINSDEI_PUSH_RECEIVED',
                            title: msg.title || 'CINSDEI',
                            body: msg.body || '',
                        });
                    }
                }),
            ])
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

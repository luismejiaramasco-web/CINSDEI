import { precacheAndRoute } from 'workbox-precaching';

// Precarga los recursos compilados por Vite
precacheAndRoute(self.__WB_MANIFEST || []);

// Manejo de Notificaciones Push
self.addEventListener('push', function(e) {
    if (!(self.Notification && self.Notification.permission === 'granted')) {
        return;
    }

    if (e.data) {
        var msg = e.data.json();
        e.waitUntil(self.registration.showNotification(msg.title, {
            body: msg.body,
            icon: msg.icon || '/images/icons/icon-192x192.png',
            actions: msg.actions,
            data: msg.data
        }));
    }
});

// Manejo de click en las notificaciones
self.addEventListener('notificationclick', function(e) {
    var notification = e.notification;
    var action = e.action;

    if (action === 'close') {
        notification.close();
    } else {
        notification.close();
        if (notification.data && notification.data.url) {
            clients.openWindow(notification.data.url);
        }
    }
});

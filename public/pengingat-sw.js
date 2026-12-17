self.addEventListener('push', event => {
    event.waitUntil(self.registration.showNotification('E-Presensi BPRS', {
        body: event.data?.text() || 'Periksa status absen pulang Anda.',
        tag: 'pengingat-pulang'
    }));
});
self.addEventListener('notificationclick', event => {
    event.notification.close();
    event.waitUntil(self.clients.openWindow(new URL('dashboard', self.registration.scope).href));
});

self.addEventListener('push', event => {
    event.waitUntil(self.registration.showNotification('E-Presensi BPRS', {
        body: event.data?.text() || 'Periksa status absen pulang Anda.',
        tag: event.data?.text().startsWith('[Uji coba]') ? 'uji-admin' : 'pengingat-pulang'
    }));
});
self.addEventListener('notificationclick', event => {
    event.notification.close();
    event.waitUntil(self.clients.openWindow(new URL('dashboard', self.registration.scope).href));
});

self.addEventListener('push', event => {
    const body = event.data?.text() || 'Periksa status absen pulang Anda.';
    const approval = body.startsWith('Pengajuan ');
    const tag = approval ? undefined : body.startsWith('Waktunya mengaji') ? 'mengaji'
        : body.startsWith('[Uji coba]') ? 'uji-admin' : 'pengingat-pulang';
    event.waitUntil(self.registration.showNotification('E-Presensi BPRS', {
        body, tag, data: { izin: body.startsWith('Pengajuan Anda') }
    }));
});
self.addEventListener('notificationclick', event => {
    event.notification.close();
    const path = event.notification.data?.izin ? 'presensi/izin' : 'dashboard';
    event.waitUntil(self.clients.openWindow(new URL(path, self.registration.scope).href));
});

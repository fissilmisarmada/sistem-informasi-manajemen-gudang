// Web Push service worker — payload dari WebPushMessage::toArray() (title/body/icon/tag/data.url)
function resolveUrl(raw) {
    try {
        const u = new URL(raw || '/', self.registration.scope);
        // Notifikasi lama berisi URL absolut (APP_URL) yang bisa beda origin
        // (mis. https://localhost:8000 saat dibuka dari http://127.0.0.1:8000) —
        // navigasi lintas origin gagal → tampilkan halaman error. Ambil path-nya saja.
        if (u.origin !== self.location.origin) return u.pathname + u.search + u.hash;
        return u.href;
    } catch (e) {
        return '/';
    }
}

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { title: 'Notifikasi Gudang', body: event.data ? event.data.text() : '' };
    }
    event.waitUntil(self.registration.showNotification(data.title || 'Notifikasi Gudang', {
        body: data.body || '',
        icon: data.icon || '/favicon.ico',
        tag: data.tag || undefined,
        data: { url: resolveUrl((data.data && data.data.url) || '/') },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = resolveUrl((event.notification.data && event.notification.data.url) || '/');
    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const w of windows) {
            if ('focus' in w) {
                await w.focus();
                try {
                    if ('navigate' in w) { await w.navigate(url); return; }
                } catch (e) { /* jatuh ke openWindow */ }
                if (self.clients.openWindow) await self.clients.openWindow(url);
                return;
            }
        }
        if (self.clients.openWindow) await self.clients.openWindow(url);
    })());
});

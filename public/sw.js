/* PuskesMap Service Worker — Notifikasi Navigasi Live & Dukungan PWA */

const NAV_NOTIFICATION_TAG = "puskesmap-live-nav";

self.addEventListener("install", () => {
    self.skipWaiting();
});

self.addEventListener("activate", (event) => {
    event.waitUntil(self.clients.claim());
});

self.addEventListener("message", (event) => {
    const payload = event.data || {};

    if (payload.type === "NAV_NOTIFICATION_UPDATE") {
        const title = payload.title || "Navigasi PuskesMap Aktif";
        const options = {
            body: payload.body || "Ikuti jalur menuju Puskesmas tujuan.",
            icon: "/images/logo-sm.png",
            badge: "/images/logo-sm.png",
            tag: NAV_NOTIFICATION_TAG,
            renotify: Boolean(payload.renotify),
            silent: !payload.renotify,
            requireInteraction: Boolean(payload.requireInteraction),
            data: {
                url: payload.url || "/peta",
            },
            actions: payload.isArrived
                ? [{ action: "open", title: "Buka Peta" }]
                : [
                      { action: "open", title: "Buka Peta" },
                      { action: "stop", title: "Selesai" },
                  ],
        };

        event.waitUntil(self.registration.showNotification(title, options));
        return;
    }

    if (payload.type === "NAV_NOTIFICATION_CLEAR") {
        event.waitUntil(
            self.registration
                .getNotifications({ tag: NAV_NOTIFICATION_TAG })
                .then((list) => list.forEach((n) => n.close())),
        );
    }
});

self.addEventListener("notificationclick", (event) => {
    const action = event.action || "open";
    const targetUrl = event.notification?.data?.url || "/peta";

    event.notification.close();

    event.waitUntil(
        self.clients
            .matchAll({ type: "window", includeUncontrolled: true })
            .then((windowClients) => {
                if (action === "stop") {
                    windowClients.forEach((client) => {
                        client.postMessage({ type: "PUSKESMAP_STOP_NAVIGATION" });
                    });
                    return;
                }

                for (const client of windowClients) {
                    if (client.url.includes("/peta") && "focus" in client) {
                        return client.focus();
                    }
                }

                if (windowClients.length > 0 && "focus" in windowClients[0]) {
                    return windowClients[0].focus();
                }

                if (self.clients.openWindow) {
                    return self.clients.openWindow(targetUrl);
                }
            }),
    );
});

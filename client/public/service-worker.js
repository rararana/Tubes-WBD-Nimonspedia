/**
 * Service Worker for Push Notifications
 * Handles push events and notification clicks
 */

const SW_VERSION = "v2.0.0"; // Increment this to force update

// Install event
self.addEventListener("install", (event) => {
  console.log(`[SW] Service Worker ${SW_VERSION} installing...`);
  self.skipWaiting();
});

// Activate event
self.addEventListener("activate", (event) => {
  console.log(`[SW] Service Worker ${SW_VERSION} activated`);
  event.waitUntil(self.clients.claim());
});

// Push event
self.addEventListener("push", (event) => {
  console.log("[SW] 📬 Push notification received");

  let notificationData = {
    title: "Nimonspedia",
    body: "You have a new notification",
    icon: "/images/nimonspedia-logo2.png",
    badge: "/images/badge.png",
    data: {},
    tag: "notification-" + Date.now(), // Default unique tag
  };

  console.log(event);

  if (event.data) {
    try {
      const payload = event.data.json();
      console.log("[SW] Push payload:", payload);
      notificationData = {
        title: payload.title || notificationData.title,
        body: payload.body || notificationData.body,
        icon: payload.icon || notificationData.icon,
        badge: payload.badge || notificationData.badge,
        data: payload.data || {},
        // 🔥 CRITICAL CHANGE: Make tag unique so every message is a NEW popup
        tag: (payload.data?.type || "notification") + "-" + Date.now(),
        requireInteraction: false,
      };
    } catch (error) {
      console.error("[SW] Error parsing push payload:", error);
    }
  }

  event.waitUntil(
    self.registration.showNotification(notificationData.title, {
      body: notificationData.body,
      icon: notificationData.icon,
      badge: notificationData.badge,
      data: notificationData.data,
      tag: notificationData.tag,
      requireInteraction: notificationData.requireInteraction,
      renotify: true, // 🔥 Force a new alert/vibration even if tag exists
    })
  );
});

// Notification click event - handle navigation
self.addEventListener("notificationclick", (event) => {
  console.log("[SW] Notification clicked:", event.notification.data);

  event.notification.close();

  const data = event.notification.data;
  let targetUrl = "/";

  // Determine target URL based on notification type
  if (data && data.type === "chat") {
    targetUrl = `/chat?store=${data.storeId}&buyer=${data.buyerId}`;
  } else if (data && data.type === "auction") {
    targetUrl = `/auction/${data.auctionId}`;
  } else if (data && data.type === "order") {
    targetUrl = `/orders/${data.orderId}`;
  } else if (data && data.url) {
    targetUrl = data.url;
  }

  // Open or focus window
  event.waitUntil(
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then((clientList) => {
      // Check if there's already a window open
      for (let i = 0; i < clientList.length; i++) {
        const client = clientList[i];

        // Safety check if client.url exists
        if (!client.url) continue;

        const clientUrl = new URL(client.url);
        const targetUrlObj = new URL(targetUrl, self.location.origin); // Fix relative URL issues

        // If the target URL is already open, focus it
        if (clientUrl.pathname === targetUrlObj.pathname) {
          return client.focus();
        }
      }

      // If no window is open or target URL not found, open a new one
      if (self.clients.openWindow) {
        return self.clients.openWindow(targetUrl);
      }
    })
  );
});

// Background sync (optional)
self.addEventListener("sync", (event) => {
  console.log("[SW] Background sync:", event.tag);
});

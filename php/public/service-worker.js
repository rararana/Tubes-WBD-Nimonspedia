/**
 * Service Worker for Push Notifications
 * Handles push events and notification clicks
 */

// Install event
self.addEventListener("install", (event) => {
  console.log("[SW] Service Worker installing...");
  self.skipWaiting();
});

// Activate event
self.addEventListener("activate", (event) => {
  console.log("[SW] Service Worker activated");
  event.waitUntil(self.clients.claim());
});

// Push event - receive and display notification
self.addEventListener("push", (event) => {
  console.log("[SW] Push notification received");

  let notificationData = {
    title: "Nimonspedia",
    body: "You have a new notification",
    icon: "/images/nimonspedia-logo2.png",
    badge: "/images/badge.png",
    data: {},
  };

  if (event.data) {
    try {
      const payload = event.data.json();
      notificationData = {
        title: payload.title || notificationData.title,
        body: payload.body || notificationData.body,
        icon: payload.icon || notificationData.icon,
        badge: payload.badge || notificationData.badge,
        data: payload.data || {},
        tag: payload.data?.type || "notification", // Group similar notifications
        requireInteraction: false, // Don't require user interaction to dismiss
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
  if (data.type === "chat") {
    targetUrl = `/chat?store=${data.storeId}&buyer=${data.buyerId}`;
  } else if (data.type === "auction") {
    targetUrl = `/auction/${data.auctionId}`;
  } else if (data.type === "order") {
    targetUrl = `/orders/${data.orderId}`;
  } else if (data.url) {
    targetUrl = data.url;
  }

  // Open or focus window
  event.waitUntil(
    self.clients.matchAll({ type: "window", includeUncontrolled: true }).then((clientList) => {
      // Check if there's already a window open
      for (let i = 0; i < clientList.length; i++) {
        const client = clientList[i];
        const clientUrl = new URL(client.url);
        const targetUrlObj = new URL(targetUrl, client.url);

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

// Background sync (optional - for offline notification queuing)
self.addEventListener("sync", (event) => {
  console.log("[SW] Background sync:", event.tag);
  // Can be used to sync notifications when coming back online
});

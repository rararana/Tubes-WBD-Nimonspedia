/**
 * Utility functions for registering and managing Web Push notifications
 */

const API_BASE_URL = import.meta.env.VITE_NODE_API_URL || "http://localhost:3000";

/**
 * Convert VAPID public key to Uint8Array
 * @param {string} base64String - VAPID public key in base64 format
 */
function urlBase64ToUint8Array(base64String) {
  const padding = "=".repeat((4 - (base64String.length % 4)) % 4);
  const base64 = (base64String + padding).replace(/-/g, "+").replace(/_/g, "/");

  const rawData = window.atob(base64);
  const outputArray = new Uint8Array(rawData.length);

  for (let i = 0; i < rawData.length; ++i) {
    outputArray[i] = rawData.charCodeAt(i);
  }
  return outputArray;
}

/**
 * Check if push notifications are supported
 */
export function isPushSupported() {
  return "serviceWorker" in navigator && "PushManager" in window && "Notification" in window;
}

/**
 * Register service worker
 * @returns {Promise<ServiceWorkerRegistration>}
 */
export async function registerServiceWorker() {
  if (!("serviceWorker" in navigator)) {
    throw new Error("Service Workers are not supported");
  }

  try {
    const registration = await navigator.serviceWorker.register("/service-worker.js", {
      scope: "/",
    });

    console.log("[Push] Service Worker registered:", registration);
    return registration;
  } catch (error) {
    console.error("[Push] Service Worker registration failed:", error);
    throw error;
  }
}

/**
 * Request notification permission from user
 * @returns {Promise<NotificationPermission>}
 */
export async function requestNotificationPermission() {
  if (!("Notification" in window)) {
    throw new Error("Notifications are not supported");
  }

  const permission = await Notification.requestPermission();
  console.log("[Push] Notification permission:", permission);
  return permission;
}

/**
 * Subscribe to push notifications
 * @param {ServiceWorkerRegistration} registration - Service worker registration
 * @param {string} vapidPublicKey - VAPID public key
 * @returns {Promise<PushSubscription>}
 */
export async function subscribeToPush(registration, vapidPublicKey) {
  if (!registration) {
    throw new Error("Service Worker not registered");
  }

  try {
    const applicationServerKey = urlBase64ToUint8Array(vapidPublicKey);

    const subscription = await registration.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: applicationServerKey,
    });

    console.log("[Push] Push subscription created:", subscription);
    return subscription;
  } catch (error) {
    console.error("[Push] Push subscription failed:", error);
    throw error;
  }
}

/**
 * Get existing push subscription
 * @param {ServiceWorkerRegistration} registration
 * @returns {Promise<PushSubscription|null>}
 */
export async function getExistingSubscription(registration) {
  if (!registration) return null;

  try {
    const subscription = await registration.pushManager.getSubscription();
    return subscription;
  } catch (error) {
    console.error("[Push] Error getting subscription:", error);
    return null;
  }
}

/**
 * Send subscription to server
 * @param {PushSubscription} subscription - Push subscription object
 * @returns {Promise<boolean>} Success status
 */
export async function sendSubscriptionToServer(subscription) {
  try {
    const response = await fetch(`${API_BASE_URL}/api/push/subscribe`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      credentials: "include",
      body: JSON.stringify({
        subscription: subscription.toJSON(),
      }),
    });

    if (!response.ok) {
      throw new Error(`Failed to send subscription: ${response.statusText}`);
    }

    console.log("[Push] Subscription sent to server");
    return true;
  } catch (error) {
    console.error("[Push] Error sending subscription to server:", error);
    throw error;
  }
}

/**
 * Unsubscribe from push notifications
 * @param {ServiceWorkerRegistration} registration
 * @returns {Promise<boolean>}
 */
export async function unsubscribeFromPush(registration) {
  if (!registration) return false;

  try {
    const subscription = await registration.pushManager.getSubscription();

    if (subscription) {
      // Unsubscribe from browser
      await subscription.unsubscribe();

      // Notify server
      await fetch(`${API_BASE_URL}/api/push/unsubscribe`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        credentials: "include",
        body: JSON.stringify({
          endpoint: subscription.endpoint,
        }),
      });

      console.log("[Push] Unsubscribed from push notifications");
      return true;
    }

    return false;
  } catch (error) {
    console.error("[Push] Error unsubscribing:", error);
    throw error;
  }
}

/**
 * Get VAPID public key from server
 * @returns {Promise<string>}
 */
export async function getVapidPublicKey() {
  try {
    const response = await fetch(`${API_BASE_URL}/api/push/vapid-public-key`);

    if (!response.ok) {
      throw new Error("Failed to get VAPID public key");
    }

    const data = await response.json();
    return data.publicKey;
  } catch (error) {
    console.error("[Push] Error getting VAPID public key:", error);
    throw error;
  }
}

/**
 * Complete push notification setup flow
 * @returns {Promise<boolean>} Success status
 */
export async function setupPushNotifications() {
  try {
    // 1. Check support
    if (!isPushSupported()) {
      console.warn("[Push] Push notifications not supported");
      return false;
    }

    // 2. Request permission
    const permission = await requestNotificationPermission();
    if (permission !== "granted") {
      console.warn("[Push] Notification permission denied");
      return false;
    }

    // 3. Register service worker
    const registration = await registerServiceWorker();

    // Wait for service worker to be ready
    await navigator.serviceWorker.ready;

    // 4. Check if already subscribed
    const existingSubscription = await getExistingSubscription(registration);
    if (existingSubscription) {
      console.log("[Push] Already subscribed, updating server");
      await sendSubscriptionToServer(existingSubscription);
      return true;
    }

    // 5. Get VAPID key
    const vapidPublicKey = await getVapidPublicKey();

    // 6. Subscribe to push
    const subscription = await subscribeToPush(registration, vapidPublicKey);

    // 7. Send subscription to server
    await sendSubscriptionToServer(subscription);

    console.log("[Push] Push notifications setup complete");
    return true;
  } catch (error) {
    console.error("[Push] Setup failed:", error);
    throw error;
  }
}

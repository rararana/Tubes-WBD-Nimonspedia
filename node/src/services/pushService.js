const webPush = require("web-push");
const { pool } = require("../config/database");

// Configure VAPID keys
if (process.env.VAPID_PUBLIC_KEY && process.env.VAPID_PRIVATE_KEY) {
  webPush.setVapidDetails(
    process.env.VAPID_SUBJECT || "mailto:admin@nimonspedia.com",
    process.env.VAPID_PUBLIC_KEY,
    process.env.VAPID_PRIVATE_KEY
  );
}

async function sendPushNotification(userId, payload) {
  try {
    // Check user's push preferences
    const prefResult = await pool.query("SELECT * FROM push_preferences WHERE user_id = $1", [userId]);

    const prefs = prefResult.rows[0] || {
      chat_enabled: true,
      auction_enabled: true,
      order_enabled: true,
    };

    // Check if notification type is enabled
    const notificationType = payload.data?.type;
    if (notificationType === "chat" && !prefs.chat_enabled) return;
    if (notificationType === "auction" && !prefs.auction_enabled) return;
    if (notificationType === "order" && !prefs.order_enabled) return;

    // Get user's subscriptions
    const subResult = await pool.query("SELECT * FROM push_subscriptions WHERE user_id = $1", [userId]);

    const notificationPayload = JSON.stringify({
      title: payload.title,
      body: payload.body,
      icon: "/images/nimonspedia-logo2.png",
      badge: "/images/badge.png",
      data: payload.data,
    });

    // Send to all user's devices
    const sendPromises = subResult.rows.map(async (sub) => {
      try {
        await webPush.sendNotification(
          {
            endpoint: sub.endpoint,
            keys: {
              p256dh: sub.p256dh_key,
              auth: sub.auth_key,
            },
          },
          notificationPayload
        );
      } catch (error) {
        // If subscription is no longer valid, remove it
        if (error.statusCode === 410) {
          await pool.query("DELETE FROM push_subscriptions WHERE subscription_id = $1", [sub.subscription_id]);
        }
        console.error("Push notification error:", error);
      }
    });

    await Promise.all(sendPromises);
  } catch (error) {
    console.error("Send push notification error:", error);
  }
}

async function saveSubscription(userId, subscription) {
  await pool.query(
    `INSERT INTO push_subscriptions (user_id, endpoint, p256dh_key, auth_key)
     VALUES ($1, $2, $3, $4)
     ON CONFLICT (user_id, endpoint) DO NOTHING`,
    [userId, subscription.endpoint, subscription.keys.p256dh, subscription.keys.auth]
  );
}

async function removeSubscription(userId, endpoint) {
  await pool.query("DELETE FROM push_subscriptions WHERE user_id = $1 AND endpoint = $2", [userId, endpoint]);
}

async function updatePreferences(userId, preferences) {
  await pool.query(
    `INSERT INTO push_preferences (user_id, chat_enabled, auction_enabled, order_enabled)
     VALUES ($1, $2, $3, $4)
     ON CONFLICT (user_id) DO UPDATE
     SET chat_enabled = $2, auction_enabled = $3, order_enabled = $4, updated_at = NOW()`,
    [userId, preferences.chat_enabled, preferences.auction_enabled, preferences.order_enabled]
  );
}

module.exports = {
  sendPushNotification,
  saveSubscription,
  removeSubscription,
  updatePreferences,
};

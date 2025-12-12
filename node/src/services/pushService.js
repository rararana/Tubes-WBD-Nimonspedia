const webPush = require("web-push");
const { pool } = require("../config/database");
const { checkFeatureAccess } = require("./featureFlagService");

// Configure VAPID keys
if (process.env.VAPID_PUBLIC_KEY && process.env.VAPID_PRIVATE_KEY) {
  webPush.setVapidDetails(
    process.env.VAPID_SUBJECT || "mailto:admin@nimonspedia.com",
    process.env.VAPID_PUBLIC_KEY,
    process.env.VAPID_PRIVATE_KEY
  );
}

/**
 * Send push notification to a user with proper feature flag and preference checks
 * @param {number} userId - Target user ID
 * @param {object} payload - Notification payload
 * @param {string} payload.title - Notification title
 * @param {string} payload.body - Notification body
 * @param {object} payload.data - Additional data
 * @param {string} payload.data.type - Notification type: 'chat', 'auction', or 'order'
 */
async function sendPushNotification(userId, payload) {
  try {
    console.log(`[PUSH] 📤 Attempting to send notification to user ${userId}:`, payload.title);
    const notificationType = payload.data?.type;

    // 1. Check feature flags (global and user-specific)
    let featureName;
    if (notificationType === "chat") featureName = "chat_enabled";
    else if (notificationType === "auction") featureName = "auction_enabled";
    else if (notificationType === "order") featureName = "checkout_enabled";

    if (featureName) {
      const hasFeatureAccess = await checkFeatureAccess(userId, featureName);
      if (!hasFeatureAccess) {
        console.log(`[PUSH] ✗ Feature ${featureName} disabled for user ${userId}, skipping notification`);
        return;
      }
      console.log(`[PUSH] ✓ Feature ${featureName} enabled for user ${userId}`);
    }

    // 2. Check user's push preferences
    const prefResult = await pool.query("SELECT * FROM push_preferences WHERE user_id = $1", [userId]);

    const prefs = prefResult.rows[0] || {
      chat_enabled: true,
      auction_enabled: true,
      order_enabled: true,
    };

    // Check if notification type is enabled in preferences
    if (notificationType === "chat" && !prefs.chat_enabled) {
      console.log(`[PUSH] ✗ Chat notifications disabled by user ${userId}`);
      return;
    }
    if (notificationType === "auction" && !prefs.auction_enabled) {
      console.log(`[PUSH] ✗ Auction notifications disabled by user ${userId}`);
      return;
    }
    if (notificationType === "order" && !prefs.order_enabled) {
      console.log(`[PUSH] ✗ Order notifications disabled by user ${userId}`);
      return;
    }

    console.log(`[PUSH] ✓ User ${userId} preferences allow ${notificationType} notifications`);

    // Get user's subscriptions
    const subResult = await pool.query("SELECT * FROM push_subscriptions WHERE user_id = $1", [userId]);

    if (subResult.rows.length === 0) {
      console.log(`[PUSH] ✗ No push subscriptions found for user ${userId}`);
      return;
    }

    console.log(`[PUSH] Found ${subResult.rows.length} subscription(s) for user ${userId}`);

    const notificationPayload = JSON.stringify({
      title: payload.title,
      body: payload.body,
      icon: "/images/nimonspedia-logo2.png",
      badge: "/images/badge.png",
      data: payload.data,
    });

    // Send to all user's devices
    const sendPromises = subResult.rows.map(async (sub, index) => {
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
        console.log(`[PUSH] ✓ Notification sent successfully to subscription ${index + 1}`);
      } catch (error) {
        // If subscription is no longer valid, remove it
        if (error.statusCode === 410) {
          console.log(`[PUSH] Subscription ${index + 1} no longer valid (410), removing from database`);
          await pool.query("DELETE FROM push_subscriptions WHERE subscription_id = $1", [sub.subscription_id]);
        } else {
          console.error(`[PUSH] ✗ Error sending to subscription ${index + 1}:`, error.message);
        }
      }
    });

    await Promise.all(sendPromises);
    console.log(`[PUSH] ✓ Push notification delivery completed for user ${userId}`);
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

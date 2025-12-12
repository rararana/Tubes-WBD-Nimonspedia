const express = require("express");
const router = express.Router();
const { requireAuth } = require("../../middleware/authMiddleware");
const { saveSubscription, removeSubscription, updatePreferences } = require("../../services/pushService");
const { sendPushNotification } = require("../../services/pushService");
const { buildOrderNotification } = require("../../services/payloadBuilders");
const { pool } = require("../../config/database");

// Get VAPID public key
router.get("/vapid-public-key", (req, res) => {
  res.json({ publicKey: process.env.VAPID_PUBLIC_KEY });
});

// Subscribe to push notifications
router.post("/subscribe", requireAuth, async (req, res) => {
  try {
    const { subscription } = req.body;
    await saveSubscription(req.user.user_id, subscription);
    res.json({ message: "Subscription saved successfully" });
  } catch (error) {
    console.error("Subscribe error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Unsubscribe from push notifications
router.post("/unsubscribe", requireAuth, async (req, res) => {
  try {
    const { endpoint } = req.body;
    await removeSubscription(req.user.user_id, endpoint);
    res.json({ message: "Unsubscribed successfully" });
  } catch (error) {
    console.error("Unsubscribe error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Get push preferences
router.get("/preferences", requireAuth, async (req, res) => {
  try {
    const result = await pool.query("SELECT * FROM push_preferences WHERE user_id = $1", [req.user.user_id]);

    const prefs = result.rows[0] || {
      chat_enabled: true,
      auction_enabled: true,
      order_enabled: true,
    };

    res.json({ preferences: prefs });
  } catch (error) {
    console.error("Get preferences error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Update push preferences
router.put("/preferences", requireAuth, async (req, res) => {
  try {
    const preferences = req.body;
    await updatePreferences(req.user.user_id, preferences);
    res.json({ message: "Preferences updated successfully" });
  } catch (error) {
    console.error("Update preferences error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Internal endpoint for order notifications (called from PHP)
router.post("/send-order-notification", async (req, res) => {
  try {
    const { userId, orderId, status, storeName } = req.body;

    if (!userId || !orderId || !status) {
      return res.status(400).json({ error: "Missing required fields" });
    }

    const payload = buildOrderNotification(orderId, status, storeName);
    await sendPushNotification(userId, payload);

    res.json({ message: "Order notification sent" });
  } catch (error) {
    console.error("Send order notification error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

module.exports = router;

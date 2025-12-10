const express = require("express");
const router = express.Router();
const { requireAuth } = require("../../middleware/authMiddleware");
const {
  getChatRoomsForUser,
  getChatHistory,
} = require("../../services/chatService");

// Get chat rooms for authenticated user
router.get("/rooms", requireAuth, async (req, res) => {
  try {
    const rooms = await getChatRoomsForUser(req.user.user_id, req.user.role);
    res.json({ rooms });
  } catch (error) {
    console.error("Get chat rooms error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

router.get("/messages", requireAuth, async (req, res) => {
  try {
    const { storeId, buyerId, beforeId } = req.query;

    const messages = await getChatHistory(storeId, buyerId, 50, beforeId);

    res.json({ messages });
  } catch (error) {
    console.error("Get messages error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

module.exports = router;

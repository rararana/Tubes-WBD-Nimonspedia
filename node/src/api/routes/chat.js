const express = require("express");
const fs = require("fs");
const path = require("path");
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

router.post("/upload", requireAuth, (req, res) => {
  try {
    const { image, fileName } = req.body;
    if (!image) {
      return res.status(400).json({ error: "No image data" });
    }

    const dir = path.join(process.cwd(), "public/images/chat");
    if (!fs.existsSync(dir)) {
      fs.mkdirSync(dir, { recursive: true });
    }

    const matches = image.match(/^data:([A-Za-z-+\/]+);base64,(.+)$/);
    if (!matches || matches.length !== 3) {
      return res.status(400).json({ error: "Invalid base64 string" });
    }

    const imageBuffer = Buffer.from(matches[2], "base64");
    const uniqueSuffix = Date.now() + "-" + Math.round(Math.random() * 1e9);
    const ext = fileName ? path.extname(fileName) : ".jpg";
    const savedFileName = `chat-${uniqueSuffix}${ext}`;
    const filePath = path.join(dir, savedFileName);

    fs.writeFileSync(filePath, imageBuffer);

    const imageUrl = `/images/chat/${savedFileName}`;
    res.json({ success: true, path: imageUrl });
  } catch (error) {
    console.error("Upload error:", error);
    res.status(500).json({ error: "Failed to upload image" });
  }
});

module.exports = router;

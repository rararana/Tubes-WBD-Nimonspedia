const { saveMessage, getChatHistory, markMessagesAsRead } = require("../services/chatService");
const { checkFeatureAccess } = require("../services/featureFlagService");
const { sendPushNotification } = require("../services/pushService");

function handleChatEvents(io, socket) {
  // Join chat room
  socket.on("chat:join", async (data) => {
    try {
      const { storeId, buyerId } = data;

      // Validate access
      if (socket.userRole === "BUYER" && socket.userId !== parseInt(buyerId)) {
        return socket.emit("chat:error", { message: "Unauthorized access" });
      }

      const roomName = `chat:${storeId}:${buyerId}`;
      socket.join(roomName);

      // Load chat history
      const messages = await getChatHistory(storeId, buyerId);
      socket.emit("chat:history", messages);

      // Mark messages as read
      await markMessagesAsRead(storeId, buyerId, socket.userId);

      console.log(`User ${socket.userId} joined chat room ${roomName}`);
    } catch (error) {
      socket.emit("chat:error", { message: error.message });
    }
  });

  // Leave chat room
  socket.on("chat:leave", (data) => {
    const { storeId, buyerId } = data;
    const roomName = `chat:${storeId}:${buyerId}`;
    socket.leave(roomName);
    console.log(`User ${socket.userId} left chat room ${roomName}`);
  });

  // Send message
  socket.on("chat:sendMessage", async (data) => {
    try {
      const { storeId, buyerId, messageType, content, productId } = data;

      // Check if chat feature is enabled
      const hasAccess = await checkFeatureAccess(socket.userId, "chat_enabled");
      if (!hasAccess) {
        return socket.emit("chat:error", {
          message: "Chat feature is disabled for your account",
        });
      }

      // Validate sender access
      const roomName = `chat:${storeId}:${buyerId}`;

      // Save message to database
      const message = await saveMessage({
        storeId,
        buyerId,
        senderId: socket.userId,
        messageType,
        content,
        productId,
      });

      // Broadcast message to all users in chat room
      io.to(roomName).emit("chat:newMessage", message);

      // Determine recipient
      const recipientId = socket.userId === parseInt(buyerId) ? await getStoreOwnerId(storeId) : parseInt(buyerId);

      // Send push notification to recipient
      await sendPushNotification(recipientId, {
        title: `New message from ${socket.userName}`,
        body: messageType === "text" ? content : "Sent an image",
        data: { type: "chat", storeId, buyerId },
      });

      console.log(`Message sent in chat ${roomName} by user ${socket.userId}`);
    } catch (error) {
      console.error("Chat send message error:", error);
      socket.emit("chat:error", { message: error.message });
    }
  });

  // Typing indicator
  socket.on("chat:typing", (data) => {
    const { storeId, buyerId, isTyping } = data;
    const roomName = `chat:${storeId}:${buyerId}`;

    socket.to(roomName).emit("chat:userTyping", {
      userId: socket.userId,
      userName: socket.userName,
      isTyping,
    });
  });
}

// Helper function to get store owner ID
async function getStoreOwnerId(storeId) {
  const { pool } = require("../config/database");
  const result = await pool.query("SELECT user_id FROM stores WHERE store_id = $1", [storeId]);
  return result.rows[0]?.user_id;
}

module.exports = { handleChatEvents };

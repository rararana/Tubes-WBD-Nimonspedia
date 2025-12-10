const {
  saveMessage,
  getChatHistory,
  markMessagesAsRead,
} = require("../services/chatService");
const { checkFeatureAccess } = require("../services/featureFlagService");
const { sendPushNotification } = require("../services/pushService");

function handleChatEvents(io, socket) {
  if (socket.userId) {
    socket.join(`user:${socket.userId}`);
  }

  // Join chat room
  socket.on("chat:join", async (data) => {
    try {
      const { storeId, buyerId } = data;

      // Validate access
      // if (socket.userRole === "BUYER" && socket.userId !== parseInt(buyerId)) {
      //   return socket.emit("chat:error", { message: "Unauthorized access" });
      // }

      const roomName = `chat:${storeId}:${buyerId}`;
      socket.join(roomName);

      // Load chat history
      const messages = await getChatHistory(storeId, buyerId);
      socket.emit("chat:history", messages);

      // Mark messages as read
      await markMessagesAsRead(storeId, buyerId, socket.userId);
      socket.to(roomName).emit("chat:messageStatus", {
        status: "read",
      });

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
      const hasAccess = await checkFeatureAccess(socket.userId, "chat_enabled");
      if (!hasAccess) {
        return socket.emit("chat:error", { message: "Chat disabled" });
      }

      // Save Message
      const message = await saveMessage({
        storeId,
        buyerId,
        senderId: socket.userId,
        messageType,
        content,
        productId,
      });

      socket.emit("chat:messageSent", message);
      const roomName = `chat:${storeId}:${buyerId}`;
      io.to(roomName).emit("chat:newMessage", { ...message, status: "sent" });

      const isSenderBuyer = String(socket.userId) === String(buyerId);
      let recipientId;

      if (isSenderBuyer) {
        recipientId = await getStoreOwnerId(storeId);
      } else {
        recipientId = buyerId;
      }

      // Send notif
      if (recipientId) {
        io.to(`user:${recipientId}`).emit("chat:newMessage", message);
        await sendPushNotification(recipientId, {
          title: `Pesan baru dari ${socket.userName || "Seseorang"}`,
          body: messageType === "text" ? content : "Mengirim gambar",
          data: { type: "chat", storeId, buyerId },
        });
      }
    } catch (error) {
      console.error("Chat error:", error);
      socket.emit("chat:error", { message: error.message });
    }
  });

  socket.on("chat:delivered", ({ messageId, storeId, buyerId }) => {
    const room = `chat:${storeId}:${buyerId}`;
    socket.to(room).emit("chat:messageStatus", {
      messageId,
      status: "delivered",
    });
  });

  socket.on("chat:read", async ({ storeId, buyerId }) => {
    await markMessagesAsRead(storeId, buyerId, socket.userId);

    const room = `chat:${storeId}:${buyerId}`;
    socket.to(room).emit("chat:messageStatus", {
      status: "read",
    });
  });

  socket.on("chat:userTyping", (data) => {
    const { storeId, buyerId } = data;
    const roomName = `chat:${storeId}:${buyerId}`;

    socket.to(roomName).emit("chat:userTyping", {
      storeId,
      buyerId,
      userId: socket.userId,
      name: socket.userName,
    });
  });

  socket.on("chat:stopTyping", (data) => {
    const { storeId, buyerId } = data;
    const roomName = `chat:${storeId}:${buyerId}`;

    socket.to(roomName).emit("chat:stopTyping", {
      storeId,
      buyerId,
    });
  });
}

// Helper function to get store owner ID
async function getStoreOwnerId(storeId) {
  const { pool } = require("../config/database");
  const result = await pool.query(
    "SELECT user_id FROM stores WHERE store_id = $1",
    [storeId]
  );
  return result.rows[0]?.user_id;
}

module.exports = { handleChatEvents };

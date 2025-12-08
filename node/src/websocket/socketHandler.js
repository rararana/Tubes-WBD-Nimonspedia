const { verifySessionToken } = require("../middleware/authMiddleware");
const { handleAuctionEvents } = require("./auctionSocket");
const { handleChatEvents } = require("./chatSocket");

function initSocket(io) {
  // Authentication middleware for socket connections
  io.use(async (socket, next) => {
    try {
      const token = socket.handshake.auth.token;

      if (!token) {
        return next(new Error("Authentication token required"));
      }

      const user = await verifySessionToken(token);

      if (!user) {
        return next(new Error("Invalid authentication token"));
      }

      socket.userId = user.user_id;
      socket.userRole = user.role;
      socket.userName = user.name;

      next();
    } catch (error) {
      console.error("Socket authentication error:", error);
      next(new Error("Authentication failed"));
    }
  });

  io.on("connection", (socket) => {
    console.log(`User connected: ${socket.userId} (${socket.userRole})`);

    // Join user to their personal room
    socket.join(`user:${socket.userId}`);

    // Handle auction events
    handleAuctionEvents(io, socket);

    // Handle chat events
    handleChatEvents(io, socket);

    // Handle disconnection
    socket.on("disconnect", () => {
      console.log(`User disconnected: ${socket.userId}`);
    });

    // Handle errors
    socket.on("error", (error) => {
      console.error(`Socket error for user ${socket.userId}:`, error);
    });
  });

  console.log("WebSocket server initialized");
}

module.exports = { initSocket };

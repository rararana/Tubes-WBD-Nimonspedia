const { verifySessionToken } = require("../middleware/authMiddleware");
const { handleAuctionEvents } = require("./auctionSocket");
const { handleChatEvents } = require("./chatSocket");

function initSocket(io) {
  console.log("[WEBSOCKET] Initializing WebSocket server...");

  // Authentication middleware for socket connections
  io.use(async (socket, next) => {
    try {
      const token = socket.handshake.auth.token;

      if (!token) {
        console.log("[WEBSOCKET AUTH] ✗ No token provided");
        return next(new Error("Authentication token required"));
      }

      const user = await verifySessionToken(token);

      if (!user) {
        console.log("[WEBSOCKET AUTH] ✗ Invalid token");
        return next(new Error("Invalid authentication token"));
      }

      socket.userId = user.user_id;
      socket.userRole = user.role;
      socket.userName = user.name;

      next();
    } catch (error) {
      console.error("[WEBSOCKET AUTH ERROR]", error);
      next(new Error("Authentication failed"));
    }
  });

  io.on("connection", (socket) => {
    console.log(`[WEBSOCKET] User ${socket.userId} (${socket.userRole}) connected | Total: ${io.engine.clientsCount}`);

    // Join user to their personal room
    socket.join(`user:${socket.userId}`);

    // Handle auction events
    handleAuctionEvents(io, socket);

    // Handle chat events
    handleChatEvents(io, socket);

    // Handle disconnection
    socket.on("disconnect", () => {
      console.log(`[WEBSOCKET] User ${socket.userId} disconnected | Total: ${io.engine.clientsCount}`);
    });

    // Handle errors
    socket.on("error", (error) => {
      console.error(`[WEBSOCKET ERROR] User ${socket.userId}:`, error);
    });
  });

  console.log("[WEBSOCKET] ✓ WebSocket server initialized successfully");
}

module.exports = { initSocket };

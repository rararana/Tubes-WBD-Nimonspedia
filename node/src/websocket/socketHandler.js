const { socketAuthMiddleware } = require("../middleware/authMiddleware");
const { handleAuctionEvents } = require("./auctionSocket");
const { handleChatEvents } = require("./chatSocket");

function initSocket(io) {
  console.log("[WEBSOCKET] Initializing WebSocket server...");

  // Use Redis-based authentication middleware
  io.use(socketAuthMiddleware);

  io.on("connection", (socket) => {
    console.log(
      `[WEBSOCKET] ✓ User ${socket.user.user_id} (${socket.user.role}) connected | Total: ${io.engine.clientsCount}`
    );

    // Set socket user properties for easy access
    socket.userId = socket.user.user_id;
    socket.userRole = socket.user.role;
    socket.userName = socket.user.name;

    // Join user to their personal room
    socket.join(`user:${socket.userId}`);

    // Send connection confirmation
    socket.emit("authenticated", {
      userId: socket.userId,
      userName: socket.userName,
      role: socket.userRole,
    });

    // Heartbeat/ping-pong mechanism for keep-alive
    let heartbeatInterval = setInterval(() => {
      socket.emit("ping", { timestamp: Date.now() });
    }, 25000); // Send ping every 25 seconds

    socket.on("pong", () => {
      // Client responded to ping - connection is alive
    });

    // Handle auction events
    handleAuctionEvents(io, socket);

    // Handle chat events
    handleChatEvents(io, socket);

    // Handle disconnection
    socket.on("disconnect", (reason) => {
      clearInterval(heartbeatInterval);
      console.log(`[WEBSOCKET] ✗ User ${socket.userId} disconnected (${reason}) | Total: ${io.engine.clientsCount}`);
    });

    // Handle errors
    socket.on("error", (error) => {
      console.error(`[WEBSOCKET ERROR] User ${socket.userId}:`, error);
    });
  });

  console.log("[WEBSOCKET] ✓ WebSocket server initialized successfully");
}

module.exports = { initSocket };

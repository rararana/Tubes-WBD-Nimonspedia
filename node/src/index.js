require("dotenv").config();
const express = require("express");
const http = require("http");
const cookieParser = require("cookie-parser");
const cors = require("cors");
const { Server } = require("socket.io");
const cron = require("node-cron");
const { initDatabase } = require("./config/database");
const { initSocket } = require("./websocket/socketHandler");
const {
  checkAndEndAuctions,
  checkAndStartAuctions,
} = require("./services/auctionService");
const chatRoutes = require("./api/routes/chat");
const adminRoutes = require("./api/routes/admin");
const auctionRoutes = require("./api/routes/auction");
const pushRoutes = require("./api/routes/push");

const app = express();
const server = http.createServer(app);

// MIDDLEWARE SETUP
app.use(
  cors({
    origin: [
      "http://localhost:3000",
      "http://localhost:5173",
      "http://localhost:80",
      "http://localhost",
      process.env.CORS_ORIGIN,
    ].filter(Boolean),
    credentials: true,
    methods: ["GET", "POST", "PUT", "DELETE", "OPTIONS"],
    allowedHeaders: ["Content-Type", "Authorization", "X-Session-Id"], // Allow session headers
  })
);

app.use(cookieParser());
app.use(express.json());
app.use(express.urlencoded({ extended: true }));

// SOCKET.IO SETUP
const io = new Server(server, {
  cors: {
    origin: process.env.CORS_ORIGIN || "http://localhost:80",
    credentials: true,
  },
  path: "/ws/socket.io",
});

// Initialize WebSocket handlers
initSocket(io);

app.set("io", io);

app.use("/api/chat", chatRoutes);
app.use("/api/admin", adminRoutes);
app.use("/api/auction", auctionRoutes);
app.use("/api/push", pushRoutes);

// Health check
app.get("/health", (req, res) => {
  res.status(200).json({ status: "ok", timestamp: new Date().toISOString() });
});

// Error handling middleware
app.use((err, req, res, next) => {
  console.error("Error Log:", err);
  res.status(err.status || 500).json({
    error: err.message || "Internal server error",
  });
});

cron.schedule("* * * * * *", async () => {
  try {
    const started = await checkAndStartAuctions(io);
    if (started > 0) console.log(`[CRON] ✓ Started ${started} auctions`);

    await checkAndEndAuctions(io);
  } catch (error) {
    console.error("[CRON] ✗ Auction cron error:", error.message);
  }
});


const PORT = process.env.PORT || 3000;

console.log("[SERVER] Initializing database connection...");
initDatabase()
  .then(() => {
    console.log("[SERVER] Database initialized successfully");
    server.listen(PORT, () => {
      console.log("\n" + "=".repeat(60));
      console.log(`[SERVER] Node.js server running on port ${PORT}`);
      console.log(`[SERVER] Cookie Parser: ENABLED`);
      console.log(`[SERVER] Time: ${new Date().toISOString()}`);
      console.log("=".repeat(60) + "\n");
    });
  })
  .catch((err) => {
    console.error("[SERVER] Failed to initialize database:", err);
    process.exit(1);
  });

// Graceful shutdown
process.on("SIGTERM", () => {
  console.log("[SERVER] SIGTERM received. Closing...");
  server.close(() => process.exit(0));
});

require("dotenv").config();
const express = require("express");
const http = require("http");
const { Server } = require("socket.io");
const cors = require("cors");
const { initDatabase } = require("./config/database");
const { initSocket } = require("./websocket/socketHandler");
const cron = require("node-cron");
const { checkAndEndAuctions, checkAndStartAuctions } = require("./services/auctionService");

const app = express();
const server = http.createServer(app);

// CORS configuration
app.use(
  cors({
    origin: process.env.CORS_ORIGIN || "http://localhost:80",
    credentials: true,
  })
);

app.use(express.json());
app.use(express.urlencoded({ extended: true }));

// Socket.io setup
const io = new Server(server, {
  cors: {
    origin: process.env.CORS_ORIGIN || "http://localhost:80",
    credentials: true,
  },
  path: "/ws/socket.io",
});

// Initialize WebSocket handlers
initSocket(io);

// Store io instance in app for use in routes
app.set("io", io);

// API Routes
app.use("/api/admin", require("./api/routes/admin"));
app.use("/api/auction", require("./api/routes/auction"));
app.use("/api/chat", require("./api/routes/chat"));
app.use("/api/push", require("./api/routes/push"));

// Health check
app.get("/health", (req, res) => {
  res.status(200).json({ status: "ok", timestamp: new Date().toISOString() });
});

// Error handling
app.use((err, req, res, next) => {
  console.error("Error:", err);
  res.status(err.status || 500).json({
    error: err.message || "Internal server error",
  });
});

// Tiap menit, cek lelang yang harus dimulai atau diakhiri
console.log("[CRON] Scheduling auction management cron job (runs every minute)");
cron.schedule("* * * * *", async () => {
  const now = new Date().toISOString();
  console.log(`\n[CRON] ⏰ Running scheduled auction check at ${now}`);

  try {
    // Cek dan mulai lelang yang sudah waktunya
    console.log("[CRON] Checking for auctions to start...");
    const started = await checkAndStartAuctions(io);
    if (started > 0) {
      console.log(`[CRON] ✓ Started ${started} auction(s)`);
    } else {
      console.log("[CRON] No auctions to start");
    }

    // Cek dan akhiri lelang yang sudah waktunya
    console.log("[CRON] Checking for auctions to end...");
    await checkAndEndAuctions(io);

    console.log(`[CRON] ✓ Completed auction check at ${new Date().toISOString()}`);
  } catch (error) {
    console.error("[CRON] ✗ Auction cron job error:", error);
  }
});

const PORT = process.env.PORT || 3000;

// Initialize database and start server
console.log("[SERVER] Initializing database connection...");
initDatabase()
  .then(() => {
    console.log("[SERVER] ✓ Database initialized successfully");
    server.listen(PORT, () => {
      console.log("\n" + "=".repeat(60));
      console.log(`[SERVER] ✓ Node.js server running on port ${PORT}`);
      console.log(`[SERVER] Environment: ${process.env.NODE_ENV}`);
      console.log(`[SERVER] Time: ${new Date().toISOString()}`);
      console.log("=".repeat(60) + "\n");
    });
  })
  .catch((err) => {
    console.error("[SERVER] ✗ Failed to initialize database:", err);
    process.exit(1);
  });

// Graceful shutdown
process.on("SIGTERM", () => {
  console.log("[SERVER] SIGTERM signal received: closing HTTP server");
  server.close(() => {
    console.log("[SERVER] HTTP server closed");
    process.exit(0);
  });
});

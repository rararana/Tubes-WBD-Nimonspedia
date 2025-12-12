require("dotenv").config();
const express = require("express");
const http = require("http");
const cookieParser = require("cookie-parser");
const cors = require("cors");
const { Server } = require("socket.io");
const cron = require("node-cron");
const { initDatabase } = require("./config/database");
const { initSocket } = require("./websocket/socketHandler");
const { checkAndEndAuctions, checkAndStartAuctions } = require("./services/auctionService");
const { checkAndSendEndingSoonNotifications, cleanupEndingSoonTracking } = require("./services/endingSoonService");

// Import Middleware
const { socketAuthMiddleware } = require("./middleware/authMiddleware");

// Routes
const chatRoutes = require("./api/routes/chat");
const adminRoutes = require("./api/routes/admin");
const auctionRoutes = require("./api/routes/auction");
const pushRoutes = require("./api/routes/push");

const app = express();
const server = http.createServer(app);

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
    allowedHeaders: ["Content-Type", "Authorization", "X-Session-Id"],
  })
);

app.use(cookieParser());
app.use(express.json({ limit: "20mb" }));
app.use(express.urlencoded({ extended: true, limit: "20mb" }));

const io = new Server(server, {
  cors: {
    origin: process.env.CORS_ORIGIN || "http://localhost:80",
    credentials: true,
  },
  path: "/ws/socket.io",
});

io.use(socketAuthMiddleware);

initSocket(io);
app.set("io", io);

app.use("/api/chat", chatRoutes);
app.use("/api/admin", adminRoutes);
app.use("/api/auction", auctionRoutes);
app.use("/api/push", pushRoutes);

app.get("/health", (req, res) => {
  res.status(200).json({ status: "ok", timestamp: new Date().toISOString() });
});

app.use((err, req, res, next) => {
  console.error("Error Log:", err);
  res.status(err.status || 500).json({ error: err.message || "Internal server error" });
});

cron.schedule("* * * * * *", async () => {
  try {
    const started = await checkAndStartAuctions(io);
    if (started > 0) console.log(`[CRON] Started ${started} auctions`);
    await checkAndEndAuctions(io);
  } catch (error) {
    console.error("[CRON] Error:", error.message);
  }
});

// Check for ending soon auctions every 30 seconds
cron.schedule("*/30 * * * * *", async () => {
  try {
    await checkAndSendEndingSoonNotifications();
  } catch (error) {
    console.error("[CRON] Ending Soon Error:", error.message);
  }
});

// Cleanup ending soon tracking every 5 minutes
cron.schedule("*/5 * * * *", async () => {
  try {
    await cleanupEndingSoonTracking();
  } catch (error) {
    console.error("[CRON] Cleanup Error:", error.message);
  }
});

const PORT = process.env.PORT || 3000;
const HOST = process.env.HOST || "0.0.0.0";

console.log("[SERVER] Initializing...");
initDatabase()
  .then(() => {
    server.listen(PORT, HOST, () => {
      console.log(`[SERVER] Running on ${HOST}:${PORT}`);
    });
  })
  .catch((err) => {
    console.error("[SERVER] DB Fail:", err);
    process.exit(1);
  });

process.on("SIGTERM", () => {
  server.close(() => process.exit(0));
});

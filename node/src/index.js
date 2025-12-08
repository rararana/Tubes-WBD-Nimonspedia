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

// Tiap detik, cek lelang yang harus dimulai atau diakhiri (untuk sistem 15 detik)
cron.schedule("* * * * * *", async () => {
  try {
    // Cek dan mulai lelang yang sudah waktunya
    const started = await checkAndStartAuctions(io);
    if (started > 0) {
      console.log(`Started ${started} auction(s)`);
    }
    
    // Cek dan akhiri lelang yang sudah waktunya
    await checkAndEndAuctions(io);
  } catch (error) {
    console.error("Auction cron job error:", error);
  }
});

const PORT = process.env.PORT || 3000;

// Initialize database and start server
initDatabase()
  .then(() => {
    server.listen(PORT, () => {
      console.log(`Node.js server running on port ${PORT}`);
      console.log(`Environment: ${process.env.NODE_ENV}`);
    });
  })
  .catch((err) => {
    console.error("Failed to initialize database:", err);
    process.exit(1);
  });

// Graceful shutdown
process.on("SIGTERM", () => {
  console.log("SIGTERM signal received: closing HTTP server");
  server.close(() => {
    console.log("HTTP server closed");
    process.exit(0);
  });
});

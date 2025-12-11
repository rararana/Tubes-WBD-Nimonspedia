const jwt = require("jsonwebtoken");
const axios = require("axios");
const Redis = require("ioredis");
const PHPUnserialize = require("php-unserialize");
const cookie = require("cookie");

// Setup Redis Connection
const redis = new Redis({
  host: process.env.REDIS_HOST || "redis",
  port: 6379,
});

// Verify JWT token
function verifyJWT(token) {
  try {
    return jwt.verify(token, process.env.JWT_SECRET);
  } catch (error) {
    return null;
  }
}

// Verify session via HTTP (Fallback/Legacy)
async function verifySessionToken(sessionId) {
  try {
    const phpUrl = process.env.PHP_SESSION_VALIDATION_URL || "http://php/api/auth/session.php";
    const response = await axios.get(phpUrl, {
      headers: { Cookie: `PHPSESSID=${sessionId}` },
    });
    return response.data && response.data.authenticated ? response.data.user : null;
  } catch (error) {
    return null;
  }
}

// WebSocket Auth via PHP Session Validation
async function socketAuthMiddleware(socket, next) {
  try {
    const rawCookies = socket.handshake.headers.cookie;
    if (!rawCookies) {
      console.log("[WEBSOCKET AUTH] ✗ No cookie in handshake");
      return next(new Error("Authentication error: No cookie"));
    }

    const parsedCookies = cookie.parse(rawCookies);
    const sessionId = parsedCookies.PHPSESSID;

    if (!sessionId) {
      console.log("[WEBSOCKET AUTH] ✗ No PHPSESSID in cookies");
      return next(new Error("Authentication error: No session ID"));
    }

    console.log(`[WEBSOCKET AUTH] Validating session: ${sessionId.substring(0, 8)}...`);

    // Try Redis first (for future compatibility)
    const redisKey = `PHPREDIS_SESSION:${sessionId}`;
    const rawData = await redis.get(redisKey);

    if (rawData) {
      // Redis session found
      const sessionData = PHPUnserialize.unserialize(rawData);

      if (!sessionData.user_id) {
        console.log("[WEBSOCKET AUTH] ✗ No user_id in Redis session");
        return next(new Error("Authentication error: Not logged in"));
      }

      socket.user = {
        user_id: sessionData.user_id,
        name: sessionData.name,
        role: sessionData.role,
        email: sessionData.email,
      };

      console.log(`[WEBSOCKET AUTH] ✓ Authenticated via Redis: user ${sessionData.user_id} (${sessionData.role})`);
      return next();
    }

    // Fallback to HTTP session validation
    console.log("[WEBSOCKET AUTH] Redis session not found, trying HTTP validation...");
    const user = await verifySessionToken(sessionId);

    if (!user) {
      console.log("[WEBSOCKET AUTH] ✗ Session validation failed");
      return next(new Error("Authentication error: Session expired"));
    }

    socket.user = {
      user_id: user.user_id,
      name: user.name,
      role: user.role,
      email: user.email,
    };

    console.log(`[WEBSOCKET AUTH] ✓ Authenticated via HTTP: user ${user.user_id} (${user.role})`);
    next();
  } catch (err) {
    console.error("[WEBSOCKET AUTH] ✗ Error:", err.message);
    next(new Error("Authentication error: Internal error"));
  }
} // Admin Middleware (HTTP)
function requireAdmin(req, res, next) {
  const authHeader = req.headers.authorization;
  if (!authHeader || !authHeader.startsWith("Bearer ")) {
    return res.status(401).json({ error: "No token provided" });
  }
  const decoded = verifyJWT(authHeader.substring(7));
  if (!decoded || decoded.role !== "ADMIN") {
    return res.status(403).json({ error: "Admin access required" });
  }
  req.user = decoded;
  next();
}

// User Middleware (HTTP)
async function requireAuth(req, res, next) {
  try {
    const sessionId = req.cookies?.PHPSESSID || req.headers["x-session-id"];
    if (!sessionId) return res.status(401).json({ error: "No session" });

    const rawUser = await verifySessionToken(sessionId);
    if (!rawUser) return res.status(401).json({ error: "Invalid session" });

    req.user = {
      user_id: rawUser.user_id || rawUser.id,
      role: rawUser.role ? rawUser.role.toUpperCase() : "",
      name: rawUser.name || rawUser.username,
    };
    next();
  } catch (error) {
    return res.status(500).json({ error: "Auth error" });
  }
}

module.exports = {
  verifyJWT,
  verifySessionToken,
  requireAdmin,
  requireAuth,
  socketAuthMiddleware,
};

const jwt = require("jsonwebtoken");
const axios = require("axios");

// Verify JWT token (for admin authentication)
function verifyJWT(token) {
  try {
    return jwt.verify(token, process.env.JWT_SECRET);
  } catch (error) {
    return null;
  }
}

// Verify session token from PHP
async function verifySessionToken(token) {
  try {
    const response = await axios.get(process.env.PHP_SESSION_VALIDATION_URL, {
      headers: {
        Cookie: `PHPSESSID=${token}`,
      },
    });

    if (response.data && response.data.authenticated) {
      return response.data.user;
    }

    return null;
  } catch (error) {
    console.error("Session validation error:", error);
    return null;
  }
}

// Admin authentication middleware
function requireAdmin(req, res, next) {
  const authHeader = req.headers.authorization;

  if (!authHeader || !authHeader.startsWith("Bearer ")) {
    return res.status(401).json({ error: "No token provided" });
  }

  const token = authHeader.substring(7);
  const decoded = verifyJWT(token);

  if (!decoded || decoded.role !== "ADMIN") {
    return res.status(403).json({ error: "Admin access required" });
  }

  req.user = decoded;
  next();
}

// User authentication middleware (session-based from PHP)
async function requireAuth(req, res, next) {
  const sessionId = req.cookies?.PHPSESSID || req.headers["x-session-id"];

  if (!sessionId) {
    return res.status(401).json({ error: "Not authenticated" });
  }

  const user = await verifySessionToken(sessionId);

  if (!user) {
    return res.status(401).json({ error: "Invalid session" });
  }

  req.user = user;
  next();
}

module.exports = {
  verifyJWT,
  verifySessionToken,
  requireAdmin,
  requireAuth,
};

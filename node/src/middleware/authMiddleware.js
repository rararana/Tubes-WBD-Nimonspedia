const jwt = require("jsonwebtoken");
const axios = require("axios");

// Verify JWT token
function verifyJWT(token) {
  try {
    return jwt.verify(token, process.env.JWT_SECRET);
  } catch (error) {
    return null;
  }
}

// Verify session token from PHP
async function verifySessionToken(sessionId) {
  try {
    // PENTING: Gunakan hostname 'php' di Docker network
    const phpUrl =
      process.env.PHP_SESSION_VALIDATION_URL ||
      "http://php/api/auth/session.php";

    console.log("Calling PHP at:", phpUrl);

    const response = await axios.get(phpUrl, {
      headers: {
        Cookie: `PHPSESSID=${sessionId}`,
      },
    });

    if (response.data && response.data.authenticated) {
      return response.data.user;
    }

    console.warn("PHP says not authenticated");
    return null;
  } catch (error) {
    console.error("Session validation error:", error.message);
    return null;
  }
}

// Admin authentication middleware (JWT-based)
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

// User authentication middleware (session-based untuk BUYER/SELLER)
async function requireAuth(req, res, next) {
  try {
    // Coba ambil session dari cookie ATAU header
    const sessionId = req.cookies?.PHPSESSID || req.headers["x-session-id"];

    if (!sessionId) {
      console.error("No session ID in cookies or headers");
      return res.status(401).json({
        error: "Not authenticated - no session",
      });
    }

    console.log("🔍 Validating session with PHP...");
    const rawUser = await verifySessionToken(sessionId); // <-- Variabel namanya rawUser

    if (!rawUser) {
      return res.status(401).json({ error: "Invalid session" });
    }

    // --- PERBAIKAN DISINI ---
    // SEBELUMNYA ERROR KARENA MEMANGGIL 'user.name'
    // SEKARANG SUDAH BENAR MEMANGGIL 'rawUser.name'
    console.log("User authenticated:", rawUser.name, "(" + rawUser.role + ")");

    req.user = {
      user_id: rawUser.user_id || rawUser.id,
      role: rawUser.role ? rawUser.role.toUpperCase() : "",
      name: rawUser.name || rawUser.username,
    };
    next();
  } catch (error) {
    console.error("Auth middleware error:", error);
    return res
      .status(500)
      .json({ error: "Authentication error", message: error.message });
  }
}

module.exports = {
  verifyJWT,
  verifySessionToken,
  requireAdmin,
  requireAuth,
};

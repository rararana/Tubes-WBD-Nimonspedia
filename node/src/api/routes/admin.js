const express = require("express");
const router = express.Router();
const bcrypt = require("bcrypt");
const jwt = require("jsonwebtoken");
const { pool } = require("../../config/database");
const { requireAdmin } = require("../../middleware/authMiddleware");

// Admin login
router.post("/login", async (req, res) => {
  try {
    const { email, password } = req.body;

    const result = await pool.query("SELECT * FROM users WHERE email = $1 AND role = $2", [email, "ADMIN"]);

    if (result.rows.length === 0) {
      return res.status(401).json({ error: "Invalid credentials" });
    }

    const user = result.rows[0];

    // Convert PHP's $2y$ bcrypt hash to $2a$ for Node.js compatibility
    const password_hash = user.password.replace(/^\$2y\$/, "$2a$");
    const validPassword = await bcrypt.compare(password, password_hash);

    if (!validPassword) {
      return res.status(401).json({ error: "Invalid credentials" });
    }

    const token = jwt.sign({ user_id: user.user_id, email: user.email, role: user.role }, process.env.JWT_SECRET, {
      expiresIn: process.env.JWT_EXPIRES_IN || "1h",
    });

    res.json({
      token,
      user: {
        user_id: user.user_id,
        email: user.email,
        name: user.name,
        role: user.role,
      },
    });
  } catch (error) {
    console.error("Admin login error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Get global feature flags (admin only)
// MUST come before other routes to avoid conflicts
router.get("/global-features", requireAdmin, async (req, res) => {
  try {
    const features = ["checkout_enabled", "chat_enabled", "auction_enabled"];
    const result = await pool.query(
      `SELECT feature_name, is_enabled, reason, updated_at
       FROM user_feature_access
       WHERE user_id IS NULL`
    );

    // Create a map of feature statuses
    const featureMap = {};
    result.rows.forEach((row) => {
      featureMap[row.feature_name] = {
        isEnabled: row.is_enabled,
        reason: row.reason,
        updatedAt: row.updated_at,
      };
    });

    // Build response with all features
    const allFeatures = features.map((feature) => ({
      featureName: feature,
      isEnabled: featureMap[feature]?.isEnabled ?? true,
      reason: featureMap[feature]?.reason || null,
      updatedAt: featureMap[feature]?.updatedAt || null,
    }));

    res.json({ features: allFeatures });
  } catch (error) {
    console.error("Get global features error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Update global feature flag (admin only)
router.post("/global-features", requireAdmin, async (req, res) => {
  try {
    const { featureName, isEnabled, reason } = req.body;

    // Validate feature name
    const validFeatures = ["checkout_enabled", "chat_enabled", "auction_enabled"];
    if (!validFeatures.includes(featureName)) {
      return res.status(400).json({ error: "Invalid feature name" });
    }

    // Require reason when disabling or updating reason for disabled feature
    if (!isEnabled && !reason) {
      return res.status(400).json({ error: "Reason required when disabling feature" });
    }

    // Check if global record exists
    const existing = await pool.query(
      "SELECT access_id FROM user_feature_access WHERE user_id IS NULL AND feature_name = $1",
      [featureName]
    );

    if (existing.rows.length > 0) {
      // Update existing record
      await pool.query(
        `UPDATE user_feature_access 
         SET is_enabled = $1, reason = $2, updated_at = NOW()
         WHERE user_id IS NULL AND feature_name = $3`,
        [isEnabled, reason || null, featureName]
      );
    } else {
      // Insert new record
      await pool.query(
        `INSERT INTO user_feature_access (user_id, feature_name, is_enabled, reason)
         VALUES (NULL, $1, $2, $3)`,
        [featureName, isEnabled, reason || null]
      );
    }

    res.json({
      message: "Global feature flag updated successfully",
      featureName,
      isEnabled,
      reason: reason || null,
    });
  } catch (error) {
    console.error("Update global feature error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Get feature flags for a specific user with all features (admin only)
// MUST come before /users route to avoid route conflict
router.get("/user/:userId/features", requireAdmin, async (req, res) => {
  try {
    const { userId } = req.params;

    // Check if user exists and prevent accessing admin features
    const userCheck = await pool.query("SELECT user_id, name, email, role FROM users WHERE user_id = $1", [userId]);
    if (userCheck.rows.length === 0) {
      return res.status(404).json({ error: "User not found" });
    }

    const user = userCheck.rows[0];

    // Prevent accessing admin user features
    if (user.role === "ADMIN") {
      return res.status(403).json({ error: "Cannot view admin user features" });
    }

    // Get all features with their status for this user
    const features = ["checkout_enabled", "chat_enabled", "auction_enabled"];
    const result = await pool.query(
      `SELECT feature_name, is_enabled, reason, updated_at
       FROM user_feature_access
       WHERE user_id = $1`,
      [userId]
    );

    // Create a map of feature statuses
    const featureMap = {};
    result.rows.forEach((row) => {
      featureMap[row.feature_name] = {
        isEnabled: row.is_enabled,
        reason: row.reason,
        updatedAt: row.updated_at,
      };
    });

    // Build response with all features
    const allFeatures = features.map((feature) => ({
      featureName: feature,
      isEnabled: featureMap[feature]?.isEnabled ?? true, // Default to true if not set
      reason: featureMap[feature]?.reason || null,
      updatedAt: featureMap[feature]?.updatedAt || null,
    }));

    res.json({
      user: {
        userId: user.user_id,
        name: user.name,
        email: user.email,
        role: user.role,
      },
      features: allFeatures,
    });
  } catch (error) {
    console.error("Get user features error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Get all users with search and filter (admin only)
router.get("/users", requireAdmin, async (req, res) => {
  try {
    const { role, search, page = 1, limit = 20 } = req.query;
    const offset = (page - 1) * limit;

    let query = "SELECT user_id, email, role, name, address, balance, created_at FROM users";
    const params = [];
    const conditions = [];

    // Filter by role
    if (role && (role === "BUYER" || role === "SELLER" || role === "ADMIN")) {
      conditions.push(`role = $${params.length + 1}`);
      params.push(role);
    }

    // Search by name or email
    if (search) {
      conditions.push(`(LOWER(name) LIKE $${params.length + 1} OR LOWER(email) LIKE $${params.length + 1})`);
      params.push(`%${search.toLowerCase()}%`);
    }

    if (conditions.length > 0) {
      query += " WHERE " + conditions.join(" AND ");
    }

    query += ` ORDER BY created_at DESC LIMIT $${params.length + 1} OFFSET $${params.length + 2}`;
    params.push(limit, offset);

    const result = await pool.query(query, params);

    // Count query
    let countQuery = "SELECT COUNT(*) FROM users";
    if (conditions.length > 0) {
      countQuery += " WHERE " + conditions.join(" AND ");
    }
    const countParams = params.slice(0, -2); // Remove limit and offset
    const countResult = await pool.query(countQuery, countParams);

    res.json({
      users: result.rows,
      total: parseInt(countResult.rows[0].count),
      page: parseInt(page),
      limit: parseInt(limit),
    });
  } catch (error) {
    console.error("Get users error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Update user feature access (admin only)
router.post("/feature-access", requireAdmin, async (req, res) => {
  try {
    const { userId, featureName, isEnabled, reason } = req.body;

    // Validate feature name
    const validFeatures = ["checkout_enabled", "chat_enabled", "auction_enabled"];
    if (!validFeatures.includes(featureName)) {
      return res.status(400).json({ error: "Invalid feature name" });
    }

    // Require reason when disabling
    if (!isEnabled && !reason) {
      return res.status(400).json({ error: "Reason required when disabling feature" });
    }

    // Check if user exists and prevent modifying admins
    const userCheck = await pool.query("SELECT user_id, role FROM users WHERE user_id = $1", [userId]);
    if (userCheck.rows.length === 0) {
      return res.status(404).json({ error: "User not found" });
    }

    // Prevent admins from modifying other admins
    if (userCheck.rows[0].role === "ADMIN") {
      return res.status(403).json({ error: "Cannot modify admin user features" });
    }

    // Check if record already exists
    const existing = await pool.query(
      "SELECT access_id FROM user_feature_access WHERE user_id = $1 AND feature_name = $2",
      [userId, featureName]
    );

    if (existing.rows.length > 0) {
      // Update existing record
      await pool.query(
        `UPDATE user_feature_access 
         SET is_enabled = $1, reason = $2, updated_at = NOW()
         WHERE user_id = $3 AND feature_name = $4`,
        [isEnabled, reason || null, userId, featureName]
      );
    } else {
      // Insert new record
      await pool.query(
        `INSERT INTO user_feature_access (user_id, feature_name, is_enabled, reason)
         VALUES ($1, $2, $3, $4)`,
        [userId, featureName, isEnabled, reason || null]
      );
    }

    res.json({
      message: "Feature access updated successfully",
      userId,
      featureName,
      isEnabled,
      reason: reason || null,
    });
  } catch (error) {
    console.error("Update feature access error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Get feature flags for a specific user or all users (admin only)
router.get("/feature-flags", requireAdmin, async (req, res) => {
  try {
    const { userId } = req.query;

    let query = `
      SELECT ufa.*, u.name as user_name, u.email, u.role
      FROM user_feature_access ufa
      LEFT JOIN users u ON ufa.user_id = u.user_id`;

    const params = [];

    if (userId) {
      query += " WHERE ufa.user_id = $1";
      params.push(userId);
    }

    query += " ORDER BY ufa.updated_at DESC";

    const result = await pool.query(query, params);
    res.json({ flags: result.rows });
  } catch (error) {
    console.error("Get feature flags error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

module.exports = router;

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
    const password_hash = user.password.replace(/^\$2y\$/, '$2a$');
    const validPassword = await bcrypt.compare(password, password_hash);

    if (!validPassword) {
      return res.status(401).json({ error: "Invalid credentials" });
    }

    const token = jwt.sign({ user_id: user.user_id, email: user.email, role: user.role }, process.env.JWT_SECRET, {
      expiresIn: process.env.JWT_EXPIRES_IN || "24h",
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

// Get all users (admin only)
router.get("/users", requireAdmin, async (req, res) => {
  try {
    const { role, page = 1, limit = 20 } = req.query;
    const offset = (page - 1) * limit;

    let query = "SELECT user_id, email, role, name, address, balance, created_at FROM users";
    const params = [];

    if (role) {
      query += " WHERE role = $1";
      params.push(role);
    }

    query += " ORDER BY created_at DESC LIMIT $" + (params.length + 1) + " OFFSET $" + (params.length + 2);
    params.push(limit, offset);

    const result = await pool.query(query, params);

    const countQuery = role ? "SELECT COUNT(*) FROM users WHERE role = $1" : "SELECT COUNT(*) FROM users";
    const countParams = role ? [role] : [];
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

// Update feature access (admin only)
router.post("/feature-access", requireAdmin, async (req, res) => {
  try {
    const { userId, featureName, isEnabled, reason } = req.body;

    await pool.query(
      `INSERT INTO user_feature_access (user_id, feature_name, is_enabled, reason)
       VALUES ($1, $2, $3, $4)`,
      [userId, featureName, isEnabled, reason]
    );

    res.json({ message: "Feature access updated successfully" });
  } catch (error) {
    console.error("Update feature access error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Get feature flags
router.get("/feature-flags", requireAdmin, async (req, res) => {
  try {
    const { userId } = req.query;

    let query = `
      SELECT ufa.*, u.name as user_name, u.email
      FROM user_feature_access ufa
      LEFT JOIN users u ON ufa.user_id = u.user_id`;

    const params = [];

    if (userId) {
      query += " WHERE ufa.user_id = $1 OR ufa.user_id IS NULL";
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

const express = require("express");
const router = express.Router();
const { getAuctionDetails } = require("../../services/auctionService");
const { broadcastAuctionCreated } = require("../../websocket/auctionSocket");
const { pool } = require("../../config/database");
const { requireAuth } = require("../../middleware/authMiddleware");

// Get all auctions
router.get("/", async (req, res) => {
  try {
    const { status, page = 1, limit = 20 } = req.query;
    const offset = (page - 1) * limit;

    let query = `
      SELECT a.*, p.product_name, p.main_image_path, s.store_name,
             (SELECT COUNT(*) FROM auction_bids WHERE auction_id = a.auction_id) as bid_count
      FROM auctions a
      JOIN products p ON a.product_id = p.product_id
      JOIN stores s ON p.store_id = s.store_id`;

    const params = [];

    if (status) {
      query += " WHERE a.status = $1";
      params.push(status);
    }

    query += " ORDER BY a.created_at DESC LIMIT $" + (params.length + 1) + " OFFSET $" + (params.length + 2);
    params.push(limit, offset);

    const result = await pool.query(query, params);
    res.json({ auctions: result.rows });
  } catch (error) {
    console.error("Get auctions error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Get auction by ID
router.get("/:id", async (req, res) => {
  try {
    const auction = await getAuctionDetails(req.params.id);

    if (!auction) {
      return res.status(404).json({ error: "Auction not found" });
    }

    res.json({ auction });
  } catch (error) {
    console.error("Get auction error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Get auction bids with pagination
router.get("/:id/bids", async (req, res) => {
  try {
    const { limit = 10, offset = 0 } = req.query;
    const userId = req.userId; // From auth middleware if logged in

    const result = await pool.query(
      `SELECT ab.*, u.name as bidder_name,
              CASE WHEN ab.bidder_id = $2 THEN true ELSE false END as is_own_bid
       FROM auction_bids ab
       JOIN users u ON ab.bidder_id = u.user_id
       WHERE ab.auction_id = $1
       ORDER BY ab.bid_time DESC
       LIMIT $3 OFFSET $4`,
      [req.params.id, userId || null, parseInt(limit), parseInt(offset)]
    );

    // Get total count
    const countResult = await pool.query("SELECT COUNT(*) as total FROM auction_bids WHERE auction_id = $1", [
      req.params.id,
    ]);

    // Get unique bidders count
    const biddersResult = await pool.query(
      "SELECT COUNT(DISTINCT bidder_id) as unique_bidders FROM auction_bids WHERE auction_id = $1",
      [req.params.id]
    );

    res.json({
      bids: result.rows,
      total: parseInt(countResult.rows[0].total),
      unique_bidders: parseInt(biddersResult.rows[0].unique_bidders),
      has_more: parseInt(offset) + result.rows.length < parseInt(countResult.rows[0].total),
    });
  } catch (error) {
    console.error("Get auction bids error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

// Cancel auction (seller only, no bids yet)
router.post("/:id/cancel", requireAuth, async (req, res) => {
  try {
    const { cancelAuction } = require("../../services/auctionService");
    const sellerId = req.user.user_id; // From auth middleware

    if (!sellerId) {
      return res.status(401).json({ error: "Unauthorized" });
    }

    const result = await cancelAuction(req.params.id, sellerId, req.body.reason);

    // Broadcast cancellation
    const io = req.app.get("io");
    if (io) {
      io.to(`auction:${req.params.id}`).emit("auction:cancelled", {
        auctionId: req.params.id,
        reason: req.body.reason || "Cancelled by seller",
      });
    }

    res.json(result);
  } catch (error) {
    console.error("Cancel auction error:", error);
    res.status(error.message.includes("Unauthorized") ? 403 : 400).json({ error: error.message });
  }
});

// Stop auction (seller only, ends auction immediately)
router.post("/:id/stop", requireAuth, async (req, res) => {
  try {
    const { stopAuction } = require("../../services/auctionService");
    const sellerId = req.user.user_id; // From auth middleware

    if (!sellerId) {
      return res.status(401).json({ error: "Unauthorized" });
    }

    const io = req.app.get("io");
    const result = await stopAuction(req.params.id, sellerId, io);

    res.json(result);
  } catch (error) {
    console.error("Stop auction error:", error);
    res.status(error.message.includes("Unauthorized") ? 403 : 400).json({ error: error.message });
  }
});

// Webhook for auction created (called by PHP)
router.post("/notify/created", async (req, res) => {
  try {
    const { auctionId } = req.body;

    if (!auctionId) {
      return res.status(400).json({ error: "auctionId required" });
    }

    // Get the io instance from app
    const io = req.app.get("io");

    if (io) {
      broadcastAuctionCreated(io, auctionId);
      console.log(`[WEBHOOK] Broadcasted new auction ${auctionId} to scheduled room`);
    }

    res.json({ success: true });
  } catch (error) {
    console.error("Notify auction created error:", error);
    res.status(500).json({ error: "Internal server error" });
  }
});

module.exports = router;

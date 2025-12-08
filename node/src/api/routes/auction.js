const express = require("express");
const router = express.Router();
const { requireAuth } = require("../../middleware/authMiddleware");
const { getAuctionDetails } = require("../../services/auctionService");
const { broadcastAuctionCreated } = require("../../websocket/auctionSocket");
const { pool } = require("../../config/database");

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

// Get auction bids
router.get("/:id/bids", async (req, res) => {
  try {
    const result = await pool.query(
      `SELECT ab.*, u.name as bidder_name
       FROM auction_bids ab
       JOIN users u ON ab.bidder_id = u.user_id
       WHERE ab.auction_id = $1
       ORDER BY ab.bid_time DESC`,
      [req.params.id]
    );

    res.json({ bids: result.rows });
  } catch (error) {
    console.error("Get auction bids error:", error);
    res.status(500).json({ error: "Internal server error" });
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

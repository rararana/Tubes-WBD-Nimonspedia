const { placeBid, getAuctionDetails, startAuctionTimer } = require("../services/auctionService");
const { checkFeatureAccess } = require("../services/featureFlagService");

function handleAuctionEvents(io, socket) {
  // Silently initialize handlers - log only on significant events

  // Join auction room
  socket.on("auction:join", async (auctionId) => {
    try {
      const roomName = `auction:${auctionId}`;
      socket.join(roomName);

      // Send current auction state to the joining user
      const auction = await getAuctionDetails(auctionId);

      // Calculate remaining time for display purposes only (don't start/restart timer on join)
      if (auction && auction.status === "active" && !auction.end_time) {
        const elapsed = Math.floor(auction.seconds_since_activity || 0);
        auction.remaining_seconds = Math.max(0, 15 - elapsed);
      }

      socket.emit("auction:state", auction);

      // Silently joined - no logging to avoid spam
    } catch (error) {
      console.error(`[AUCTION:JOIN ERROR] User ${socket.userId}, Auction ${auctionId}:`, error.message);
      socket.emit("auction:error", { message: error.message });
    }
  });

  // Leave auction room
  socket.on("auction:leave", (auctionId) => {
    const roomName = `auction:${auctionId}`;
    socket.leave(roomName);
    // Silently leave - no logging to reduce noise from React re-renders
  });

  // Join auction list room (for list page updates)
  socket.on("auctionList:join", (status) => {
    const roomName = `auction_list:${status}`; // e.g., "auction_list:active" or "auction_list:scheduled"
    socket.join(roomName);
    console.log(`[AUCTION LIST] ✓ User ${socket.userId} joined ${roomName}`);
  });

  // Leave auction list room
  socket.on("auctionList:leave", (status) => {
    const roomName = `auction_list:${status}`;
    socket.leave(roomName);
  });

  // Place bid
  socket.on("auction:bid", async (data) => {
    console.log(`[AUCTION:BID] User ${socket.userId} (${socket.userName}) attempting bid:`, data);
    try {
      const { auctionId, bidAmount } = data;

      // Check if auction feature is enabled for user
      const hasAccess = await checkFeatureAccess(socket.userId, "auction_enabled");
      console.log(`[AUCTION:BID] Feature access check for user ${socket.userId}: ${hasAccess}`);
      if (!hasAccess) {
        console.log(`[AUCTION:BID] ✗ Bid rejected - Feature disabled for user ${socket.userId}`);
        return socket.emit("auction:error", {
          message: "Auction feature is disabled for your account",
        });
      }

      // Validate user is a buyer
      if (socket.userRole !== "BUYER") {
        console.log(`[AUCTION:BID] ✗ Bid rejected - User ${socket.userId} is not a BUYER (Role: ${socket.userRole})`);
        return socket.emit("auction:error", {
          message: "Only buyers can place bids",
        });
      }

      // Place the bid
      console.log(`[AUCTION:BID] Processing bid: Auction ${auctionId}, User ${socket.userId}, Amount ${bidAmount}`);
      const result = await placeBid(auctionId, socket.userId, bidAmount);
      console.log(`[AUCTION:BID] ✓ Bid placed successfully - New price: ${result.currentPrice}`);

      // Send balance update to the bidder
      socket.emit("balance:updated", { newBalance: result.newBalance });

      // Get updated unique bidder count
      const { pool } = require("../config/database");
      const bidCountResult = await pool.query(
        `SELECT COUNT(DISTINCT bidder_id) as bidder_count FROM auction_bids WHERE auction_id = $1`,
        [auctionId]
      );
      const bidderCount = parseInt(bidCountResult.rows[0].bidder_count);

      // Broadcast new bid to all users in auction room with timer reset
      const bidData = {
        auctionId,
        bidderId: socket.userId,
        bidderName: socket.userName,
        bidAmount: result.bidAmount,
        currentPrice: result.currentPrice,
        timestamp: new Date(),
        remainingSeconds: 15, // Timer resets to 15 seconds after bid
        bidderCount: bidderCount, // Number of unique bidders
      };

      io.to(`auction:${auctionId}`).emit("auction:newBid", bidData);

      // Also broadcast to auction list room so list page updates
      io.to("auction_list:active").emit("auction:newBid", bidData);

      console.log(
        `[AUCTION:BID] ✓ Broadcasted new bid to auction:${auctionId} and auction_list:active, bidderCount: ${bidderCount}, remainingSeconds: 15`
      );
    } catch (error) {
      console.error(`[AUCTION:BID ERROR] User ${socket.userId}, Auction ${data.auctionId}:`, error.message);
      socket.emit("auction:error", { message: error.message });
    }
  });

  // Socket disconnect
  socket.on("disconnect", () => {
    console.log(`[AUCTION SOCKET] User ${socket.userId} (${socket.userName}) disconnected`);
  });
}

// Broadcast auction list updates
function broadcastAuctionStarted(io, auctionId) {
  console.log(
    `[BROADCAST] 📢 Broadcasting auction ${auctionId} started to auction_list:active and auction_list:scheduled`
  );

  io.to("auction_list:active").emit("auction_list:update", {
    type: "STATUS_CHANGE",
    auctionId: auctionId,
    newStatus: "active",
    startTime: new Date(),
  });

  io.to("auction_list:scheduled").emit("auction_list:update", {
    type: "STATUS_CHANGE",
    auctionId: auctionId,
    newStatus: "active",
  });
}

function broadcastAuctionEnded(io, auctionId, productId, reason = "scheduled") {
  io.to(`auction:${auctionId}`).emit("auction:ended", {
    auctionId: auctionId,
    winnerId: null,
    reason: reason,
  });

  io.to("auction_list:active").emit("auction_list:update", {
    type: "STATUS_CHANGE",
    auctionId: auctionId,
    newStatus: "ended",
  });

  io.emit("product_auction:status_change", {
    auctionId: auctionId,
    productId: productId,
    newStatus: "ended",
  });
}

function broadcastAuctionCreated(io, auctionId) {
  io.to("auction_list:scheduled").emit("auction_list:update", {
    type: "NEW",
    auctionId: auctionId,
    newStatus: "scheduled",
  });
}

module.exports = { handleAuctionEvents, broadcastAuctionStarted, broadcastAuctionEnded, broadcastAuctionCreated };

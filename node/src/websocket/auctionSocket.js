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

      // If auction is active and timer not yet started, ensure timer is running
      if (auction && auction.status === "active") {
        startAuctionTimer(auctionId, io);
      }

      socket.emit("auction:state", auction);

      // Only log significant joins (active auctions)
      if (auction && auction.status === "active") {
        console.log(
          `[AUCTION:JOIN] User ${socket.userId} joined active auction ${auctionId} (Price: $${auction.current_price})`
        );
      }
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

      // Broadcast new bid to all users in auction room
      io.to(`auction:${auctionId}`).emit("auction:newBid", {
        auctionId,
        bidderId: socket.userId,
        bidderName: socket.userName,
        bidAmount: result.bidAmount,
        currentPrice: result.currentPrice,
        timestamp: new Date(),
      });

      console.log(`[AUCTION:BID] ✓ Broadcasted new bid to room auction:${auctionId}`);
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

module.exports = { handleAuctionEvents };

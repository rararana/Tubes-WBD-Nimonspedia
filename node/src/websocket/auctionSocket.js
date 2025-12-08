const { placeBid, getAuctionDetails } = require("../services/auctionService");
const { checkFeatureAccess } = require("../services/featureFlagService");

function handleAuctionEvents(io, socket) {
  // Join auction room
  socket.on("auction:join", async (auctionId) => {
    try {
      const roomName = `auction:${auctionId}`;
      socket.join(roomName);

      // Send current auction state to the joining user
      const auction = await getAuctionDetails(auctionId);
      socket.emit("auction:state", auction);

      console.log(`User ${socket.userId} joined auction ${auctionId}`);
    } catch (error) {
      socket.emit("auction:error", { message: error.message });
    }
  });

  // Leave auction room
  socket.on("auction:leave", (auctionId) => {
    const roomName = `auction:${auctionId}`;
    socket.leave(roomName);
    console.log(`User ${socket.userId} left auction ${auctionId}`);
  });

  // Place bid
  socket.on("auction:bid", async (data) => {
    try {
      const { auctionId, bidAmount } = data;

      // Check if auction feature is enabled for user
      const hasAccess = await checkFeatureAccess(socket.userId, "auction_enabled");
      if (!hasAccess) {
        return socket.emit("auction:error", {
          message: "Auction feature is disabled for your account",
        });
      }

      // Validate user is a buyer
      if (socket.userRole !== "BUYER") {
        return socket.emit("auction:error", {
          message: "Only buyers can place bids",
        });
      }

      // Place the bid
      const result = await placeBid(auctionId, socket.userId, bidAmount);

      // Broadcast new bid to all users in auction room
      io.to(`auction:${auctionId}`).emit("auction:newBid", {
        auctionId,
        bidderId: socket.userId,
        bidderName: socket.userName,
        bidAmount: result.bidAmount,
        currentPrice: result.currentPrice,
        timestamp: new Date(),
      });

      console.log(`Bid placed: User ${socket.userId}, Auction ${auctionId}, Amount ${bidAmount}`);
    } catch (error) {
      socket.emit("auction:error", { message: error.message });
    }
  });
}

module.exports = { handleAuctionEvents };

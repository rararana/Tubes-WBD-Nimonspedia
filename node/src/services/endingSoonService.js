/**
 * Auction Ending Soon Notification Service
 * Tracks and sends notifications when auctions are about to end
 */

const { pool } = require("../config/database");
const { sendPushNotification } = require("./pushService");
const { buildEndingSoonNotification } = require("./payloadBuilders");

// Track which auctions have already sent ending-soon notifications
// Format: Map<auctionId, Set<userId>>
const endingSoonSent = new Map();

/**
 * Check and send ending soon notifications for active auctions
 * Threshold: 5 minutes before end (configurable)
 */
async function checkAndSendEndingSoonNotifications() {
  const THRESHOLD_MINUTES = 5;

  try {
    // Find auctions that are ending soon (within threshold) and haven't ended yet
    const query = `
      SELECT 
        a.auction_id,
        a.product_id,
        a.end_time,
        a.winner_id,
        p.product_name,
        EXTRACT(EPOCH FROM (a.end_time - NOW())) as seconds_remaining
      FROM auctions a
      JOIN products p ON a.product_id = p.product_id
      WHERE a.status = 'active'
        AND a.end_time IS NOT NULL
        AND a.end_time > NOW()
        AND a.end_time <= NOW() + INTERVAL '${THRESHOLD_MINUTES} minutes'
    `;

    const result = await pool.query(query);

    for (const auction of result.rows) {
      const auctionId = auction.auction_id;
      const secondsRemaining = Math.floor(auction.seconds_remaining);

      // Skip if already sent for this auction
      if (endingSoonSent.has(auctionId)) {
        continue;
      }

      // Get all unique bidders for this auction
      const biddersQuery = `
        SELECT DISTINCT bidder_id
        FROM auction_bids
        WHERE auction_id = $1
      `;

      const biddersResult = await pool.query(biddersQuery, [auctionId]);
      const bidders = biddersResult.rows.map((row) => row.bidder_id);

      if (bidders.length === 0) {
        continue; // No bidders to notify
      }

      // Build notification payload
      const payload = buildEndingSoonNotification(
        auction.product_name,
        secondsRemaining,
        auctionId
      );

      // Send notification to all bidders
      const notificationPromises = bidders.map((bidderId) =>
        sendPushNotification(bidderId, payload).catch((err) => {
          console.error(`[ENDING_SOON] Error sending to user ${bidderId}:`, err);
        })
      );

      await Promise.all(notificationPromises);

      // Mark as sent
      endingSoonSent.set(auctionId, new Set(bidders));

      console.log(
        `[ENDING_SOON] Sent notifications for auction ${auctionId} to ${bidders.length} bidders`
      );
    }
  } catch (error) {
    console.error("[ENDING_SOON] Error checking ending soon auctions:", error);
  }
}

/**
 * Clear ending soon tracking for an auction (when it ends)
 * @param {number} auctionId
 */
function clearEndingSoonTracking(auctionId) {
  if (endingSoonSent.has(auctionId)) {
    endingSoonSent.delete(auctionId);
    console.log(`[ENDING_SOON] Cleared tracking for auction ${auctionId}`);
  }
}

/**
 * Clean up old tracking data (for auctions that have ended)
 */
async function cleanupEndingSoonTracking() {
  try {
    // Get all auctions that are no longer active
    const query = `
      SELECT auction_id
      FROM auctions
      WHERE status IN ('ended', 'cancelled')
    `;

    const result = await pool.query(query);
    const endedAuctionIds = result.rows.map((row) => row.auction_id);

    // Remove from tracking
    endedAuctionIds.forEach((auctionId) => {
      if (endingSoonSent.has(auctionId)) {
        endingSoonSent.delete(auctionId);
      }
    });

    if (endedAuctionIds.length > 0) {
      console.log(`[ENDING_SOON] Cleaned up ${endedAuctionIds.length} ended auctions`);
    }
  } catch (error) {
    console.error("[ENDING_SOON] Error cleaning up tracking:", error);
  }
}

module.exports = {
  checkAndSendEndingSoonNotifications,
  clearEndingSoonTracking,
  cleanupEndingSoonTracking,
};

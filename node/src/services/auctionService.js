const { pool } = require("../config/database");
const { sendPushNotification } = require("./pushService");
const { buildAuctionWinNotification, buildOutbidNotification } = require("./payloadBuilders");
const { broadcastAuctionEnded } = require("../websocket/auctionSocket");
const { clearEndingSoonTracking } = require("./endingSoonService");

// Track auction timers: auctionId -> { timer, io }
const auctionTimers = new Map();

// Check if auction has an active timer
function hasAuctionTimer(auctionId) {
  return auctionTimers.has(auctionId);
}

// Auto-end auction after 15 seconds of inactivity
function startAuctionTimer(auctionId, io) {
  // Don't restart if timer already exists
  if (auctionTimers.has(auctionId)) {
    return;
  }

  const timer = setTimeout(async () => {
    console.log(`[TIMER] ⏰ Auto-ending auction ${auctionId} after 15 seconds of inactivity`);
    await endAuctionNow(auctionId, io);
    auctionTimers.delete(auctionId);
  }, 15000); // 15 seconds

  auctionTimers.set(auctionId, { timer, io });
  // Timer started silently
}

function clearAuctionTimer(auctionId) {
  const existing = auctionTimers.get(auctionId);
  if (existing) {
    clearTimeout(existing.timer);
    // Timer cleared silently
  }
}

// Reset timer (clear and restart) - used when new bid is placed
function resetAuctionTimer(auctionId, io) {
  clearAuctionTimer(auctionId);
  auctionTimers.delete(auctionId);
  startAuctionTimer(auctionId, io);
}

// Immediately end a specific auction
async function endAuctionNow(auctionId, io) {
  const client = await pool.connect();

  try {
    await client.query("BEGIN");

    // Get auction details
    const auctionResult = await client.query(
      `SELECT a.*, p.product_name
       FROM auctions a
       JOIN products p ON a.product_id = p.product_id
       WHERE a.auction_id = $1 AND a.status = 'active'
       FOR UPDATE`,
      [auctionId]
    );

    if (auctionResult.rows.length === 0) {
      console.log(`[TIMER] ⚠️ Auction ${auctionId} not found or not active`);
      return;
    }

    const auction = auctionResult.rows[0];

    // Update auction status and set end_time
    await client.query(
      `UPDATE auctions
       SET status = 'ended', end_time = NOW()
       WHERE auction_id = $1`,
      [auctionId]
    );

    await client.query("COMMIT");

    console.log(`[TIMER] ✓ Ended auction ${auctionId}, winner: ${auction.winner_id || "none"}`);

    // Clear ending soon tracking
    clearEndingSoonTracking(auctionId);

    // If there's a winner, create order and notify
    if (auction.winner_id) {
      const orderClient = await pool.connect();
      try {
        await createOrderFromAuction(orderClient, auction);

        // Notify winner with proper payload
        const winPayload = buildAuctionWinNotification(
          auction.product_name,
          auction.current_price,
          auction.auction_id
        );
        await sendPushNotification(auction.winner_id, winPayload);
      } finally {
        orderClient.release();
      }
    }

    // Broadcast auction end
    if (io) {
      broadcastAuctionEnded(io, auction.auction_id, auction.product_id, "inactivity");
    }
  } catch (error) {
    await client.query("ROLLBACK");
    console.error(`Error ending auction ${auctionId}:`, error);
  } finally {
    client.release();
  }
}

async function placeBid(auctionId, bidderId, bidAmount) {
  const client = await pool.connect();

  try {
    await client.query("BEGIN");

    // Get auction details with lock
    const auctionResult = await client.query(
      `SELECT a.*, p.product_name
       FROM auctions a
       JOIN products p ON a.product_id = p.product_id
       WHERE a.auction_id = $1 AND a.status = 'active'
       FOR UPDATE`,
      [auctionId]
    );

    if (auctionResult.rows.length === 0) {
      throw new Error("Auction not found or not active");
    }

    const auction = auctionResult.rows[0];
    const previousWinnerId = auction.winner_id; // Store for outbid notification

    // Get bidder balance separately
    const bidderResult = await client.query(`SELECT balance FROM users WHERE user_id = $1`, [bidderId]);

    if (bidderResult.rows.length === 0) {
      throw new Error("User not found");
    }

    const bidder_balance = bidderResult.rows[0].balance;

    // Validate bid amount
    const minBid = Number(auction.current_price) + Number(auction.min_increment);
    if (bidAmount < minBid) {
      throw new Error(`Minimum bid is Rp ${minBid.toLocaleString()}`);
    }

    // Check if bidder has sufficient balance
    if (bidder_balance < bidAmount) {
      throw new Error("Insufficient balance");
    }

    // Insert bid
    await client.query(
      `INSERT INTO auction_bids (auction_id, bidder_id, bid_amount)
       VALUES ($1, $2, $3)`,
      [auctionId, bidderId, bidAmount]
    );

    // Update auction current price, winner, and reset end_time to +15 seconds
    await client.query(
      `UPDATE auctions 
       SET current_price = $2, 
           winner_id = $3,
           end_time = NOW() + INTERVAL '15 seconds'
       WHERE auction_id = $1`,
      [auctionId, bidAmount, bidderId]
    );

    await client.query("COMMIT");

    // Send outbid notification to previous highest bidder
    if (previousWinnerId && previousWinnerId !== bidderId) {
      const outbidPayload = buildOutbidNotification(
        auction.product_name,
        bidAmount,
        auctionId
      );
      await sendPushNotification(previousWinnerId, outbidPayload);
      console.log(`[AUCTION] Sent outbid notification to user ${previousWinnerId}`);
    }

    // Reset the 15-second timer for this auction
    const timerData = auctionTimers.get(auctionId);
    if (timerData) {
      resetAuctionTimer(auctionId, timerData.io);
    }

    return { bidAmount, currentPrice: bidAmount };
  } catch (error) {
    await client.query("ROLLBACK");
    throw error;
  } finally {
    client.release();
  }
}

async function getAuctionDetails(auctionId) {
  const result = await pool.query(
    `SELECT a.*, p.product_name, p.description, p.main_image_path,
            s.store_name, u.name as winner_name,
            (SELECT COUNT(*) FROM auction_bids WHERE auction_id = a.auction_id) as bid_count,
            (SELECT MAX(bid_time) FROM auction_bids WHERE auction_id = a.auction_id) as last_bid_time,
            EXTRACT(EPOCH FROM (NOW() - COALESCE(
              (SELECT MAX(bid_time) FROM auction_bids WHERE auction_id = a.auction_id),
              a.start_time
            ))) as seconds_since_activity
     FROM auctions a
     JOIN products p ON a.product_id = p.product_id
     JOIN stores s ON p.store_id = s.store_id
     LEFT JOIN users u ON a.winner_id = u.user_id
     WHERE a.auction_id = $1`,
    [auctionId]
  );

  return result.rows[0];
}

async function checkAndEndAuctions(io) {
  const client = await pool.connect();

  try {
    // Only end auctions with explicit end_time (not those with NULL end_time managed by timers)
    const result = await client.query(
      `UPDATE auctions
       SET status = 'ended'
       WHERE status = 'active' AND end_time IS NOT NULL AND end_time <= NOW()
       RETURNING auction_id, winner_id, product_id, current_price, quantity, end_time`
    );

    for (const auction of result.rows) {
      console.log(`[CRON] ⏹️ Ending auction ${auction.auction_id} (scheduled end)`);

      // Clear any existing timer
      clearAuctionTimer(auction.auction_id);

      // Clear ending soon tracking
      clearEndingSoonTracking(auction.auction_id);

      if (auction.winner_id) {
        // Create order automatically
        await createOrderFromAuction(client, auction);

        // Notify winner with proper payload
        const winPayload = buildAuctionWinNotification(
          "produk",
          auction.current_price,
          auction.auction_id
        );
        await sendPushNotification(auction.winner_id, winPayload);
      }

      // Broadcast auction end to all watchers
      if (io) {
        broadcastAuctionEnded(io, auction.auction_id, auction.product_id, "scheduled");
      }
    }
  } catch (error) {
    console.error("Error ending auctions:", error);
  } finally {
    client.release();
  }
}

async function checkAndStartAuctions(io) {
  const client = await pool.connect();
  const { broadcastAuctionStarted } = require("../websocket/auctionSocket");

  try {
    // UPDATE status and set end_time (15 seconds after start_time)
    const result = await client.query(
      `UPDATE auctions
       SET status = 'active',
           end_time = start_time + INTERVAL '15 seconds'
       WHERE status = 'scheduled' AND start_time <= NOW()
       RETURNING auction_id, product_id, end_time`
    );

    for (const auction of result.rows) {
      console.log(`Starting auction ${auction.auction_id}, will end at ${auction.end_time}`);

      // Start 15-second inactivity timer
      if (io) {
        startAuctionTimer(auction.auction_id, io);
        broadcastAuctionStarted(io, auction.auction_id);
      }
    }

    return result.rows.length;
  } catch (error) {
    console.error("Error starting auctions:", error);
    return 0;
  } finally {
    client.release();
  }
}

async function createOrderFromAuction(client, auction) {
  // Get product and store info
  const productResult = await client.query("SELECT store_id FROM products WHERE product_id = $1", [auction.product_id]);

  const storeId = productResult.rows[0].store_id;

  // Get winner's address
  const userResult = await client.query("SELECT address FROM users WHERE user_id = $1", [auction.winner_id]);

  const address = userResult.rows[0].address;

  // Auto accept order
  const orderResult = await client.query(
    `INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, status)
     VALUES ($1, $2, $3, $4, 'approved')
     RETURNING order_id`,
    [auction.winner_id, storeId, auction.current_price * auction.quantity, address]
  );

  const orderId = orderResult.rows[0].order_id;

  // Create order item
  await client.query(
    `INSERT INTO order_items (order_id, product_id, quantity, price_at_order)
     VALUES ($1, $2, $3, $4)`,
    [orderId, auction.product_id, auction.quantity, auction.current_price]
  );

  // Deduct product stock
  await client.query("UPDATE products SET stock = stock - $1 WHERE product_id = $2", [
    auction.quantity,
    auction.product_id,
  ]);

  console.log(`[ORDER] ✓ Created order ${orderId} from auction ${auction.auction_id}`);
}

module.exports = {
  placeBid,
  getAuctionDetails,
  checkAndEndAuctions,
  checkAndStartAuctions,
  startAuctionTimer,
  clearAuctionTimer,
  resetAuctionTimer,
  hasAuctionTimer,
  endAuctionNow,
};

const { pool } = require("../config/database");
const { sendPushNotification } = require("./pushService");

async function placeBid(auctionId, bidderId, bidAmount) {
  const client = await pool.connect();

  try {
    await client.query("BEGIN");

    // Get auction details with lock
    const auctionResult = await client.query(
      `SELECT a.*, u.balance as bidder_balance
       FROM auctions a
       LEFT JOIN users u ON u.user_id = $2
       WHERE a.auction_id = $1 AND a.status = 'active'
       FOR UPDATE`,
      [auctionId, bidderId]
    );

    if (auctionResult.rows.length === 0) {
      throw new Error("Auction not found or not active");
    }

    const auction = auctionResult.rows[0];

    // Validate bid amount
    const minBid = auction.current_price + auction.min_increment;
    if (bidAmount < minBid) {
      throw new Error(`Minimum bid is Rp ${minBid.toLocaleString()}`);
    }

    // Check if bidder has sufficient balance
    if (auction.bidder_balance < bidAmount) {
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
            (SELECT COUNT(*) FROM auction_bids WHERE auction_id = a.auction_id) as bid_count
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
    const result = await client.query(
      `UPDATE auctions
       SET status = 'ended'
       WHERE status = 'active' AND end_time <= NOW()
       RETURNING auction_id, winner_id, product_id, current_price, quantity, end_time`
    );

    for (const auction of result.rows) {
      console.log(`Ending auction ${auction.auction_id}`);

      if (auction.winner_id) {
        // Create order automatically
        await createOrderFromAuction(client, auction);

        // Notify winner
        await sendPushNotification(auction.winner_id, {
          title: "Auction Won!",
          body: `Congratulations! You won the auction.`,
          data: { type: "auction", auctionId: auction.auction_id },
        });
      }

      // Broadcast auction end to all watchers
      if (io) {
        io.to(`auction:${auction.auction_id}`).emit("auction:ended", {
          auctionId: auction.auction_id,
          winnerId: auction.winner_id,
        });
        
        // Broadcast to auction list for buyers
        io.emit("auction_list:update", {
          type: "STATUS_CHANGE",
          auctionId: auction.auction_id,
          newStatus: "ended",
        });
        
        // Broadcast to seller product management
        io.emit("product_auction:status_change", {
          auctionId: auction.auction_id,
          productId: auction.product_id,
          newStatus: "ended",
        });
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

      // Broadcast auction start to all
      if (io) {
        io.emit("auction_list:update", {
          type: "STATUS_CHANGE",
          auctionId: auction.auction_id,
          newStatus: "active",
        });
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

  // Create order
  const orderResult = await client.query(
    `INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, status)
     VALUES ($1, $2, $3, $4, 'waiting_approval')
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

  console.log(`Created order ${orderId} from auction ${auction.auction_id}`);
}

module.exports = {
  placeBid,
  getAuctionDetails,
  checkAndEndAuctions,
  checkAndStartAuctions,
};

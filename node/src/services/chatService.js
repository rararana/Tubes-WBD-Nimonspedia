const { pool } = require("../config/database");

async function saveMessage({
  storeId,
  buyerId,
  senderId,
  messageType,
  content,
  productId,
}) {
  // Update last_messaged_at in chat_room
  await pool.query(
    `INSERT INTO chat_room (store_id, buyer_id, last_messaged_at)
      VALUES ($1, $2, NOW())
      ON CONFLICT (store_id, buyer_id)
      DO UPDATE SET last_messaged_at = NOW()`,
    [storeId, buyerId]
  );

  const result = await pool.query(
    `INSERT INTO chat_messages 
     (store_id, buyer_id, sender_id, message_type, content, product_id)
     VALUES ($1, $2, $3, $4, $5, $6)
     RETURNING *`,
    [storeId, buyerId, senderId, messageType, content, productId || null]
  );

  return result.rows[0];
}

async function getChatHistory(storeId, buyerId, limit = 50, beforeId = null) {
  let query = `
  SELECT cm.*, u.name as sender_name, 
         p.product_name, p.product_id, p.main_image_path, p.price
  FROM chat_messages cm
  JOIN users u ON cm.sender_id = u.user_id
  LEFT JOIN products p ON cm.product_id = p.product_id
  WHERE cm.store_id = $1 AND cm.buyer_id = $2
`;
  const params = [storeId, buyerId, limit];

  if (beforeId) {
    query += ` AND cm.message_id < $4`;
    params.push(beforeId);
  }
  query += ` ORDER BY cm.message_id DESC LIMIT $3`;
  const result = await pool.query(query, params);

  return result.rows.reverse();
}

async function markMessagesAsRead(storeId, buyerId, userId) {
  await pool.query(
    `UPDATE chat_messages
     SET is_read = true
     WHERE store_id = $1 AND buyer_id = $2 AND sender_id != $3 AND is_read = false`,
    [storeId, buyerId, userId]
  );
}

async function getChatRoomsForUser(userId, userRole) {
  let query;
  const lastMessageSubquery = `
    (SELECT 
       CASE 
         WHEN message_type = 'image' THEN '📷 Foto'
         WHEN message_type = 'item_preview' THEN CONCAT('📦 ', product_name)
         ELSE content 
       END
     FROM chat_messages cm2
     LEFT JOIN products p ON cm2.product_id = p.product_id
     WHERE cm2.store_id = cr.store_id AND cm2.buyer_id = cr.buyer_id 
     ORDER BY cm2.created_at DESC 
     LIMIT 1) as last_message
  `;

  if (userRole === "BUYER") {
    query = `
      SELECT cr.*, s.store_name, s.store_logo_path,
              ${lastMessageSubquery},
             (SELECT COUNT(*) FROM chat_messages 
              WHERE store_id = cr.store_id AND buyer_id = cr.buyer_id 
              AND sender_id != $1 AND is_read = false) as unread_count
      FROM chat_room cr
      JOIN stores s ON cr.store_id = s.store_id
      WHERE cr.buyer_id = $1
      ORDER BY cr.last_messaged_at DESC NULLS LAST`;
  } else {
    // Seller - get rooms for their store
    query = `
      SELECT cr.*, u.name as buyer_name,
              ${lastMessageSubquery},
             (SELECT COUNT(*) FROM chat_messages 
              WHERE store_id = cr.store_id AND buyer_id = cr.buyer_id 
              AND sender_id != $1 AND is_read = false) as unread_count
      FROM chat_room cr
      JOIN stores s ON cr.store_id = s.store_id
      JOIN users u ON cr.buyer_id = u.user_id
      WHERE s.user_id = $1
      ORDER BY cr.last_messaged_at DESC NULLS LAST`;
  }

  const result = await pool.query(query, [userId]);
  return result.rows;
}

async function getProductDetails(productId) {
  const result = await pool.query(
    `SELECT product_id, product_name, main_image_path, price, stock
     FROM products 
     WHERE product_id = $1 AND deleted_at IS NULL`,
    [productId]
  );
  return result.rows[0] || null;
}

module.exports = {
  saveMessage,
  getChatHistory,
  markMessagesAsRead,
  getChatRoomsForUser,
  getProductDetails,
};

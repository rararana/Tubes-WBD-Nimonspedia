/**
 * Payload builders for different notification types
 * Each builder creates a standardized notification payload
 */

/**
 * Build chat notification payload
 * @param {string} senderName - Name of the message sender
 * @param {string} messagePreview - Preview of the message content
 * @param {string} roomId - Chat room identifier (format: "storeId:buyerId")
 * @param {number} storeId - Store ID
 * @param {number} buyerId - Buyer ID
 */
function buildChatNotification(senderName, messagePreview, storeId, buyerId) {
  return {
    title: `Pesan baru dari ${senderName}`,
    body: messagePreview,
    data: {
      type: "chat",
      storeId: String(storeId),
      buyerId: String(buyerId),
      url: `/chat?store=${storeId}&buyer=${buyerId}`,
    },
  };
}

/**
 * Build auction outbid notification
 * @param {string} productName - Name of the product being auctioned
 * @param {number} newBidAmount - The new highest bid amount
 * @param {number} auctionId - Auction ID
 */
function buildOutbidNotification(productName, newBidAmount, auctionId) {
  return {
    title: "Anda Telah Dilewati!",
    body: `Lelang untuk ${productName} sekarang memiliki bid Rp ${newBidAmount.toLocaleString("id-ID")}. Tingkatkan bid Anda!`,
    data: {
      type: "auction",
      subtype: "outbid",
      auctionId: String(auctionId),
      url: `/auction/${auctionId}`,
    },
  };
}

/**
 * Build auction win notification
 * @param {string} productName - Name of the product won
 * @param {number} winningBid - The winning bid amount
 * @param {number} auctionId - Auction ID
 */
function buildAuctionWinNotification(productName, winningBid, auctionId) {
  return {
    title: "🎉 Selamat! Anda Menang Lelang!",
    body: `Anda memenangkan lelang ${productName} dengan bid Rp ${winningBid.toLocaleString("id-ID")}!`,
    data: {
      type: "auction",
      subtype: "win",
      auctionId: String(auctionId),
      url: `/auction/${auctionId}`,
    },
  };
}

/**
 * Build auction ending soon notification
 * @param {string} productName - Name of the product being auctioned
 * @param {number} remainingSeconds - Seconds remaining until auction ends
 * @param {number} auctionId - Auction ID
 */
function buildEndingSoonNotification(productName, remainingSeconds, auctionId) {
  const remainingMinutes = Math.ceil(remainingSeconds / 60);
  return {
    title: "⏰ Lelang Akan Berakhir!",
    body: `Lelang ${productName} akan berakhir dalam ${remainingMinutes} menit. Jangan sampai terlewat!`,
    data: {
      type: "auction",
      subtype: "ending_soon",
      auctionId: String(auctionId),
      url: `/auction/${auctionId}`,
    },
  };
}

/**
 * Build order status change notification
 * @param {number} orderId - Order ID
 * @param {string} newStatus - New order status
 * @param {string} storeName - Store name (optional, for buyer notifications)
 */
function buildOrderNotification(orderId, newStatus, storeName = null) {
  const statusMessages = {
    approved: `Pesanan #${orderId} telah disetujui${storeName ? ` oleh ${storeName}` : ""}. Tunggu pengiriman!`,
    rejected: `Pesanan #${orderId} ditolak${storeName ? ` oleh ${storeName}` : ""}. Dana Anda akan dikembalikan.`,
    on_delivery: `Pesanan #${orderId} sedang dalam pengiriman. Segera tiba!`,
    received: `Pesanan #${orderId} telah diterima. Terima kasih!`,
  };

  return {
    title: "Status Pesanan Berubah",
    body: statusMessages[newStatus] || `Status pesanan #${orderId} berubah menjadi ${newStatus}`,
    data: {
      type: "order",
      orderId: String(orderId),
      status: newStatus,
      url: `/orders/${orderId}`,
    },
  };
}

module.exports = {
  buildChatNotification,
  buildOutbidNotification,
  buildAuctionWinNotification,
  buildEndingSoonNotification,
  buildOrderNotification,
};

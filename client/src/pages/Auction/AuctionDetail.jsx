import { useState, useEffect, useRef } from "react";
import { useParams } from "react-router-dom";
import { useSocket } from "../../context/SocketContext";
import { useAuth } from "../../context/AuthContext";
import { nodeApi } from "../../services/api";
import Navbar from "../../components/common/Navbar";
import "./AuctionDetail.css";

export default function AuctionDetail() {
  const { id } = useParams();
  const { socket, connected } = useSocket();
  const { user, updateBalance } = useAuth();
  const [auction, setAuction] = useState(null);
  const [bids, setBids] = useState([]);
  const [bidAmount, setBidAmount] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const [timeUntilStart, setTimeUntilStart] = useState(null);
  const [showCancelModal, setShowCancelModal] = useState(false);
  const [cancelReason, setCancelReason] = useState("");
  const [actionLoading, setActionLoading] = useState(false);

  const [currentTime, setCurrentTime] = useState(null);
  const [endTime, setEndTime] = useState(null);

  const auctionIdRef = useRef(null);
  const syncIntervalRef = useRef(null);

  // Debug connection state
  useEffect(() => {
    console.log("Socket connection state:", { socket: !!socket, connected, user: !!user });
  }, [socket, connected, user]);

  useEffect(() => {
    loadAuctionDetails();
    loadBids();
  }, [id]);

  useEffect(() => {
    if (!socket || !connected || !auction?.auction_id) {
      console.log("[AUCTION DETAIL] Cannot join room:", {
        socket: !!socket,
        connected,
        auctionId: auction?.auction_id,
      });
      return;
    }

    // Only join if we haven't joined this auction ID yet OR if socket reconnected
    if (auctionIdRef.current === auction.auction_id && socket.connected) {
      console.log("[AUCTION DETAIL] Already joined auction:", auction.auction_id);
      return;
    }

    console.log("[AUCTION DETAIL] Joining auction room:", auction.auction_id);
    const auctionId = auction.auction_id;
    auctionIdRef.current = auctionId;

    // Join auction room
    socket.emit("auction:join", auctionId);

    // Listen for auction state updates
    const handleAuctionState = (state) => {
      console.log("Received auction:state:", state);

      // Check if auction is transitioning from scheduled to active
      const wasScheduled = auction?.status === "scheduled";
      const isNowActive = state.status === "active";

      setAuction((prev) => ({
        ...prev,
        ...state,
        starting_price: Number(state.starting_price),
        current_price: Number(state.current_price),
        min_increment: Number(state.min_increment),
        quantity: Number(state.quantity),
        bid_count: Number(state.bid_count),
      }));

      // Update timer data when auction becomes active
      if (state.status === "active" && state.end_time) {
        setCurrentTime(new Date());
        setEndTime(new Date(state.end_time));
      }

      // If transitioning from scheduled to active, reload full data
      if (wasScheduled && isNowActive) {
        console.log("Auction transitioned to active, reloading full details");
        setTimeout(() => {
          loadAuctionDetails();
          loadBids();
        }, 100);
      }
    };

    // Listen for new bids
    const handleNewBid = (bid) => {
      console.log("Received auction:newBid event:", bid);

      // Add new bid to history (format untuk konsistensi dengan API)
      const newBid = {
        bid_id: bid.bid_id || Date.now(),
        bidder_name: bid.bidderName || bid.bidder_name || "Anonymous",
        bid_amount: Number(bid.bidAmount || bid.bid_amount || bid.currentPrice),
        bid_time: bid.timestamp || bid.bid_time || new Date().toISOString(),
        timestamp: bid.timestamp || new Date().toISOString(),
      };

      console.log("Adding bid to history:", newBid);
      setBids((prev) => {
        const updated = [newBid, ...prev];
        console.log("Updated bids list:", updated);
        return updated;
      });

      // Update auction data
      setAuction((prev) => ({
        ...prev,
        current_price: Number(bid.currentPrice || bid.bid_amount),
        bid_count: bid.bidderCount !== undefined ? bid.bidderCount : prev.bid_count, // Use server unique bidder count
      }));

      // Reset end_time to 15 seconds from now on new bid
      const now = new Date();
      const newEndTime = new Date(now.getTime() + 15000);

      // Sync currentTime with actual time to avoid delay
      setCurrentTime(now);
      setEndTime(newEndTime);

      // If backend sends newEndTime, use that instead
      if (bid.newEndTime) {
        setEndTime(new Date(bid.newEndTime));
      }
    };

    // Listen for auction end
    const handleAuctionEnded = ({ winnerId, endTime: auctionEndTime }) => {
      setAuction((prev) => ({ ...prev, status: "ended", winner_id: winnerId }));
      if (auctionEndTime) {
        setEndTime(new Date(auctionEndTime));
      }
    };

    // Listen for errors
    const handleError = ({ message }) => {
      setError(message);
      setTimeout(() => setError(""), 5000);
    };

    // Listen for cancellation
    const handleCancelled = ({ reason }) => {
      setAuction((prev) => ({ ...prev, status: "cancelled" }));
      setError(reason || "Auction has been cancelled by the seller");
    };

    // Listen for balance updates
    const handleBalanceUpdate = ({ newBalance }) => {
      console.log("Balance updated:", newBalance);
      updateBalance(newBalance);
    };

    // Listen for auction status changes (broadcast events)
    const handleAuctionListUpdate = (data) => {
      console.log("Received auction_list:update:", data);
      if (data.type === "STATUS_CHANGE" && data.auctionId === auctionId) {
        if (data.newStatus === "active") {
          console.log("Auction started via broadcast, reloading details");
          // Reload auction details to get the active state
          setTimeout(() => {
            loadAuctionDetails();
            loadBids();
          }, 100);
        } else if (data.newStatus === "ended") {
          console.log("Auction ended via broadcast");
          setAuction((prev) => ({ ...prev, status: "ended" }));
        }
      }
    };

    socket.on("auction:state", handleAuctionState);
    socket.on("auction:newBid", handleNewBid);
    socket.on("auction:ended", handleAuctionEnded);
    socket.on("auction:cancelled", handleCancelled);
    socket.on("auction:error", handleError);
    socket.on("balance:updated", handleBalanceUpdate);
    socket.on("auction_list:update", handleAuctionListUpdate);

    return () => {
      console.log("[AUCTION DETAIL] Cleanup: Leaving auction room:", auctionId);
      if (socket && socket.connected) {
        socket.emit("auction:leave", auctionId);
      }
      socket.off("auction:state", handleAuctionState);
      socket.off("auction:newBid", handleNewBid);
      socket.off("auction:ended", handleAuctionEnded);
      socket.off("auction:cancelled", handleCancelled);
      socket.off("auction:error", handleError);
      socket.off("balance:updated", handleBalanceUpdate);
      socket.off("auction_list:update", handleAuctionListUpdate);
      auctionIdRef.current = null;
    };
  }, [socket, connected, auction?.auction_id]); // Add connected to dependencies

  // Countdown timer for scheduled auctions
  useEffect(() => {
    if (auction?.status !== "scheduled" || !auction?.start_time) {
      return;
    }

    const updateCountdown = () => {
      const now = new Date().getTime();
      const startTime = new Date(auction.start_time).getTime();
      const diff = Math.floor((startTime - now) / 1000);
      setTimeUntilStart(Math.max(0, diff));
    };

    updateCountdown();
    const timer = setInterval(updateCountdown, 1000);

    return () => clearInterval(timer);
  }, [auction?.status, auction?.start_time]);

  // Update current time every second for active auctions
  useEffect(() => {
    if (!auction || auction.status !== "active" || !endTime) return;

    const timer = setInterval(() => {
      setCurrentTime(new Date());
    }, 1000);

    return () => clearInterval(timer);
  }, [auction?.status, endTime]);

  // Auto-sync with server every 30 seconds to correct drift
  useEffect(() => {
    if (!auction || auction.status !== "active") return;

    syncIntervalRef.current = setInterval(async () => {
      try {
        const response = await nodeApi.get(`/auction/${id}`);
        const serverAuction = response.data.auction;

        // Sync current_price and end_time
        setAuction((prev) => ({
          ...prev,
          current_price: Number(serverAuction.current_price),
          bid_count: Number(serverAuction.bid_count),
        }));

        if (serverAuction.end_time) {
          setEndTime(new Date(serverAuction.end_time));
        }

        // Sync current time
        setCurrentTime(new Date());

        console.log("[SYNC] Synced with server");
      } catch (error) {
        console.error("[SYNC] Failed to sync:", error);
      }
    }, 30000); // Every 30 seconds

    return () => {
      if (syncIntervalRef.current) {
        clearInterval(syncIntervalRef.current);
      }
    };
  }, [auction?.status, id]);

  const loadAuctionDetails = async () => {
    try {
      const response = await nodeApi.get(`/auction/${id}`);
      const auctionData = response.data.auction;
      // Ensure numeric fields are numbers
      setAuction({
        ...auctionData,
        starting_price: Number(auctionData.starting_price),
        current_price: Number(auctionData.current_price),
        min_increment: Number(auctionData.min_increment),
        quantity: Number(auctionData.quantity),
        bid_count: Number(auctionData.bid_count),
      });

      // Set timing data
      if (auctionData.end_time) {
        setCurrentTime(new Date());
        setEndTime(new Date(auctionData.end_time));
      }
    } catch (error) {
      console.error("Failed to load auction:", error);
    } finally {
      setLoading(false);
    }
  };

  const loadBids = async (offset = 0, append = false) => {
    try {
      const response = await nodeApi.get(`/auction/${id}/bids`, {
        params: { limit: 10, offset },
      });

      if (append) {
        setBids((prev) => [...prev, ...response.data.bids]);
      } else {
        setBids(response.data.bids);
      }
    } catch (error) {
      console.error("Failed to load bids:", error);
    }
  };

  const handleCancelAuction = async () => {
    setError("");
    setSuccess("");
    setActionLoading(true);

    try {
      await nodeApi.post(`/auction/${auction.auction_id}/cancel`, {
        reason: cancelReason || "Cancelled by seller",
      });

      setSuccess("Auction cancelled successfully");
      setShowCancelModal(false);
      setCancelReason("");

      // Reload auction details to reflect new status
      setTimeout(() => {
        loadAuctionDetails();
      }, 1000);
    } catch (error) {
      setError(error.response?.data?.error || "Failed to cancel auction");
    } finally {
      setActionLoading(false);
    }
  };

  const handleStopAuction = async () => {
    if (!window.confirm("Hentikan lelang sekarang? Pemenang akan ditentukan berdasarkan bid tertinggi saat ini.")) {
      return;
    }

    setError("");
    setSuccess("");
    setActionLoading(true);

    try {
      await nodeApi.post(`/auction/${auction.auction_id}/stop`);

      setSuccess("Auction stopped successfully. Winner has been determined.");

      // Reload auction details to reflect new status
      setTimeout(() => {
        loadAuctionDetails();
      }, 1000);
    } catch (error) {
      setError(error.response?.data?.error || "Failed to stop auction");
    } finally {
      setActionLoading(false);
    }
  };

  const placeBid = (e) => {
    e.preventDefault();
    setError("");
    setSuccess("");

    if (!socket || !connected) {
      setError("Not connected to server");
      return;
    }

    const amount = Number(bidAmount);
    const currentPrice = Number(auction.current_price);
    const minIncrement = Number(auction.min_increment);
    const minBid = currentPrice + minIncrement;

    // Validate bid amount is a number
    if (isNaN(amount) || amount <= 0) {
      setError("Please enter a valid bid amount");
      return;
    }

    // Validate bid is higher than current price
    if (amount < minBid) {
      setError(`Bid must be at least Rp ${minBid.toLocaleString()} (current price + minimum increment)`);
      return;
    }

    // Validate user has sufficient balance
    const userBalance = user?.balance || 0;
    if (amount > userBalance) {
      setError(`Insufficient balance. Your balance: Rp ${userBalance.toLocaleString()}`);
      return;
    }

    // Send bid via WebSocket
    socket.emit("auction:bid", {
      auctionId: auction.auction_id,
      bidAmount: amount,
    });

    // Reset timer immediately
    const now = new Date();
    const newEndTime = new Date(now.getTime() + 15000);
    setCurrentTime(now);
    setEndTime(newEndTime);

    setSuccess("Bid placed successfully!");
    setTimeout(() => setSuccess(""), 3000);
    setBidAmount("");
  };

  // Calculate remaining time for active auction
  const calculateRemainingTime = () => {
    if (!currentTime || !endTime) return null;

    const diff = endTime.getTime() - currentTime.getTime();
    if (diff <= 0) return { expired: true, seconds: 0 };

    const totalSeconds = Math.floor(diff / 1000);
    return { expired: false, seconds: totalSeconds };
  };

  // Format remaining time for display
  const formatRemainingTime = (time) => {
    if (!time) return "--";
    if (time.expired) return "Berakhir";

    const seconds = time.seconds;
    if (seconds < 60) {
      return `${seconds}s`;
    }

    const minutes = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${minutes}m ${secs}s`;
  };

  if (loading) {
    return <div className="loading-container">Loading auction details...</div>;
  }

  if (!auction) {
    return <div className="error-container">Auction not found</div>;
  }

  const minBid = Number(auction.current_price) + Number(auction.min_increment);
  const isSeller = user?.user_id === parseInt(auction.seller_user_id);
  const canBid = user?.role === "BUYER" && auction.status === "active" && !isSeller;
  const activeRemainingTime = calculateRemainingTime();

  return (
    <div className="auction-detail-page">
      <Navbar />

      <div className="auction-detail-container">
        <div className="auction-main">
          <div className="auction-image-large">
            {auction.main_image_path ? (
              <img src={auction.main_image_path} alt={auction.product_name} />
            ) : (
              <div className="no-image">No Image</div>
            )}
          </div>

          <div className="auction-info-section">
            <h1>{auction.product_name}</h1>
            <p className="store-name">Sold by: {auction.store_name}</p>
            <div className="description" dangerouslySetInnerHTML={{ __html: auction.description }}></div>

            <div className="auction-stats">
              <div className="stat">
                <span className="label">Status:</span>
                <span className={`value status-${auction.status}`}>{auction.status}</span>
              </div>

              <div className="stat">
                <span className="label">Current Bid:</span>
                <span className="value current-price">Rp {auction.current_price.toLocaleString()}</span>
              </div>

              {auction.quantity > 1 && (
                <div className="stat">
                  <span className="label">Price Per Item:</span>
                  <span className="value">
                    Rp {Math.floor(auction.current_price / auction.quantity).toLocaleString()}
                  </span>
                </div>
              )}

              {auction.status === "active" && activeRemainingTime && (
                <div className="stat timer-stat">
                  <span className="label">Berakhir dalam:</span>
                  <span className={`value timer ${activeRemainingTime.seconds <= 5 ? "timer-warning" : ""}`}>
                    {formatRemainingTime(activeRemainingTime)}
                  </span>
                </div>
              )}

              {auction.status === "active" && endTime && (
                <div className="stat">
                  <span className="label">Perkiraan waktu selesai:</span>
                  <span className="value">{new Date(endTime).toLocaleTimeString("id-ID")}</span>
                </div>
              )}

              {auction.status === "scheduled" && timeUntilStart !== null && (
                <div className="stat timer-stat">
                  <span className="label">Mulai dalam:</span>
                  <span className="value timer">
                    {Math.floor(timeUntilStart / 3600)}h {Math.floor((timeUntilStart % 3600) / 60)}m{" "}
                    {timeUntilStart % 60}s
                  </span>
                </div>
              )}

              {auction.status === "ended" && endTime && (
                <div className="stat">
                  <span className="label">Berakhir pada:</span>
                  <span className="value">{new Date(endTime).toLocaleString("id-ID")}</span>
                </div>
              )}

              <div className="stat">
                <span className="label">Quantity:</span>
                <span className="value">{auction.quantity}</span>
              </div>
              <div className="stat">
                <span className="label">Total Bids:</span>
                <span className="value">{auction.bid_count}</span>
              </div>
            </div>

            {canBid && (
              <div className="bid-section">
                <div className="user-balance">
                  <span className="label">Your Balance:</span>
                  <span className="value">Rp {(user?.balance || 0).toLocaleString()}</span>
                </div>
                <div className="bid-info">
                  <p>
                    You are bidding for <strong>{auction.quantity}</strong> {auction.quantity > 1 ? "items" : "item"}.
                  </p>
                  <p>
                    <strong>Enter the total amount</strong> you want to bid for all items.
                  </p>
                  <p>Your balance will be held until you are outbid or win the auction.</p>
                </div>
                <form className="bid-form" onSubmit={placeBid}>
                  <input
                    type="number"
                    value={bidAmount}
                    onChange={(e) => setBidAmount(e.target.value)}
                    placeholder={`Minimum: Rp ${minBid.toLocaleString()}`}
                    min={minBid}
                    step={auction.min_increment}
                    disabled={!connected}
                  />
                  <button type="submit" disabled={!connected}>
                    Place Bid
                  </button>
                </form>
              </div>
            )}

            {isSeller && (auction.status === "scheduled" || auction.status === "active") && (
              <div className="seller-actions">
                {auction.bid_count === 0 ? (
                  <button className="btn-cancel" onClick={() => setShowCancelModal(true)} disabled={actionLoading}>
                    Cancel Lelang
                  </button>
                ) : (
                  <button className="btn-stop" onClick={handleStopAuction} disabled={actionLoading}>
                    Hentikan Lelang
                  </button>
                )}
              </div>
            )}

            {error && <div className="error-message">{error}</div>}
            {success && <div className="success-message">{success}</div>}

            {!connected && <div className="warning">Disconnected from server</div>}
          </div>
        </div>

        <div className="bids-section">
          <h2>Bid History</h2>
          {bids.length === 0 ? (
            <p className="no-bids">No bids yet</p>
          ) : (
            <div className="bids-list">
              {bids.map((bid, index) => (
                <div key={bid.bid_id || index} className="bid-item">
                  <div className="bid-user">{bid.bidderName || bid.bidder_name}</div>
                  <div className="bid-amount">Rp {bid.bid_amount.toLocaleString()}</div>
                  <div className="bid-time">{new Date(bid.bid_time || bid.timestamp).toLocaleString()}</div>
                </div>
              ))}
            </div>
          )}
        </div>
      </div>

      {/* Cancel Confirmation Modal */}
      {showCancelModal && (
        <div className="modal-overlay" onClick={() => setShowCancelModal(false)}>
          <div className="modal-content" onClick={(e) => e.stopPropagation()}>
            <h2>Cancel Auction</h2>
            <p>Are you sure you want to cancel this auction? This action cannot be undone.</p>
            <div className="modal-form">
              <label>Reason (optional):</label>
              <textarea
                value={cancelReason}
                onChange={(e) => setCancelReason(e.target.value)}
                placeholder="Enter reason for cancellation..."
                rows="4"
              />
            </div>
            <div className="modal-actions">
              <button
                className="btn-secondary"
                onClick={() => {
                  setShowCancelModal(false);
                  setCancelReason("");
                }}
                disabled={actionLoading}
              >
                Batal
              </button>
              <button className="btn-danger" onClick={handleCancelAuction} disabled={actionLoading}>
                {actionLoading ? "Cancelling..." : "Ya, Cancel Lelang"}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

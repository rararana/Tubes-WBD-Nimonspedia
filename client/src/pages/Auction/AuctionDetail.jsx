import { useState, useEffect } from "react";
import { useParams } from "react-router-dom";
import { useSocket } from "../../context/SocketContext";
import { useAuth } from "../../context/AuthContext";
import { nodeApi } from "../../services/api";
import Navbar from "../../components/common/Navbar";
import "./AuctionDetail.css";

export default function AuctionDetail() {
  const { id } = useParams();
  const { socket, connected } = useSocket();
  const { user } = useAuth();
  const [auction, setAuction] = useState(null);
  const [bids, setBids] = useState([]);
  const [bidAmount, setBidAmount] = useState("");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [hasJoined, setHasJoined] = useState(false);
  const [remainingTime, setRemainingTime] = useState(null);
  const [timeUntilStart, setTimeUntilStart] = useState(null);
  
  const [serverTime, setServerTime] = useState(null);
  const [currentTime, setCurrentTime] = useState(null);
  const [endTime, setEndTime] = useState(null);

  useEffect(() => {
    loadAuctionDetails();
    loadBids();
  }, [id]);

  // Initialize currentTime from serverTime and update every second
  useEffect(() => {
    if (!serverTime) return;
    
    setCurrentTime(new Date(serverTime));
    
    const timer = setInterval(() => {
      setCurrentTime(prev => new Date(prev.getTime() + 1000));
    }, 1000);
    
    return () => clearInterval(timer);
  }, [serverTime]);

  useEffect(() => {
    if (!socket || !auction?.auction_id || hasJoined) return;

    console.log('Joining auction room:', auction.auction_id);
    const auctionId = auction.auction_id;
    
    // Join auction room
    socket.emit("auction:join", auctionId);
    setHasJoined(true);

    // Listen for auction state updates
    const handleAuctionState = (state) => {
      console.log('Received auction:state:', state);
      setAuction((prev) => ({
        ...prev,
        ...state,
        starting_price: Number(state.starting_price),
        current_price: Number(state.current_price),
        min_increment: Number(state.min_increment),
        quantity: Number(state.quantity),
        bid_count: Number(state.bid_count),
      }));
      if (state.remaining_seconds !== undefined) {
        setRemainingTime(state.remaining_seconds);
      }
      
      // Update timer data when auction becomes active
      if (state.status === 'active') {
        if (state.server_time) {
          setServerTime(state.server_time);
          setCurrentTime(new Date(state.server_time));
        } else {
          const now = new Date().toISOString();
          setServerTime(now);
          setCurrentTime(new Date(now));
        }
        
        if (state.end_time) {
          setEndTime(new Date(state.end_time));
        }
      }
    };

    // Listen for new bids
    const handleNewBid = (bid) => {
      console.log('Received auction:newBid event:', bid);
      
      // Add new bid to history (format untuk konsistensi dengan API)
      const newBid = {
        bid_id: bid.bid_id || Date.now(),
        bidder_name: bid.bidderName || bid.bidder_name || 'Anonymous',
        bid_amount: Number(bid.bidAmount || bid.bid_amount || bid.currentPrice),
        bid_time: bid.timestamp || bid.bid_time || new Date().toISOString(),
        timestamp: bid.timestamp || new Date().toISOString()
      };
      
      console.log('Adding bid to history:', newBid);
      setBids((prev) => {
        const updated = [newBid, ...prev];
        console.log('Updated bids list:', updated);
        return updated;
      });
      
      // Update auction data
      setAuction((prev) => ({
        ...prev,
        current_price: Number(bid.currentPrice || bid.bid_amount),
        bid_count: (prev.bid_count || 0) + 1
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

    socket.on("auction:state", handleAuctionState);
    socket.on("auction:newBid", handleNewBid);
    socket.on("auction:ended", handleAuctionEnded);
    socket.on("auction:error", handleError);

    return () => {
      console.log('Leaving auction room:', auctionId);
      socket.emit("auction:leave", auctionId);
      socket.off("auction:state", handleAuctionState);
      socket.off("auction:newBid", handleNewBid);
      socket.off("auction:ended", handleAuctionEnded);
      socket.off("auction:error", handleError);
      setHasJoined(false);
    };
  }, [socket, auction?.auction_id, hasJoined]);

  // Live timer countdown for active auctions
  useEffect(() => {
    if (auction?.status !== "active" || remainingTime === null || remainingTime <= 0) {
      return;
    }

    const timer = setInterval(() => {
      setRemainingTime((prev) => {
        if (prev === null || prev <= 0) return 0;
        return prev - 1;
      });
    }, 1000);

    return () => clearInterval(timer);
  }, [auction?.status, remainingTime]);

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
      if (response.data.server_time) {
        setServerTime(response.data.server_time);
      } else {
        setServerTime(new Date().toISOString());
      }
      
      if (auctionData.end_time) {
        setEndTime(new Date(auctionData.end_time));
      }
    } catch (error) {
      console.error("Failed to load auction:", error);
    } finally {
      setLoading(false);
    }
  };

  const loadBids = async () => {
    try {
      const response = await nodeApi.get(`/auction/${id}/bids`);
      setBids(response.data.bids);
    } catch (error) {
      console.error("Failed to load bids:", error);
    }
  };

  useEffect(() => {
    if (!auction || auction.status !== 'active') return;
    
    const refreshInterval = setInterval(() => {
      loadBids();
    }, 1000); // Refresh setiap 1 detik, ini cek aja kalo perlu lebih sering ganti aja misal 500
    
    return () => clearInterval(refreshInterval);
  }, [auction?.status, id]);

  const placeBid = (e) => {
    e.preventDefault();
    setError("");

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
    return <div>Loading...</div>;
  }

  if (!auction) {
    return <div>Auction not found</div>;
  }

  const minBid = Number(auction.current_price) + Number(auction.min_increment);
  const canBid = user?.role === "BUYER" && auction.status === "active";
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
                  <span className="value">{new Date(endTime).toLocaleTimeString('id-ID')}</span>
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
                  <span className="value">{new Date(endTime).toLocaleString('id-ID')}</span>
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

            {error && <div className="error-message">{error}</div>}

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
    </div>
  );
}

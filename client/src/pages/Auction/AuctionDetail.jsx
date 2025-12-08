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

  useEffect(() => {
    loadAuctionDetails();
    loadBids();
  }, [id]);

  useEffect(() => {
    if (!socket || !auction) return;

    // Join auction room
    socket.emit("auction:join", auction.auction_id);

    // Listen for auction state
    socket.on("auction:state", (state) => {
      setAuction(state);
    });

    // Listen for new bids
    socket.on("auction:newBid", (bid) => {
      setBids((prev) => [bid, ...prev]);
      setAuction((prev) => ({
        ...prev,
        current_price: bid.currentPrice,
      }));
    });

    // Listen for auction end
    socket.on("auction:ended", ({ winnerId }) => {
      setAuction((prev) => ({ ...prev, status: "ended", winner_id: winnerId }));
    });

    // Listen for errors
    socket.on("auction:error", ({ message }) => {
      setError(message);
      setTimeout(() => setError(""), 5000);
    });

    return () => {
      socket.emit("auction:leave", auction.auction_id);
      socket.off("auction:state");
      socket.off("auction:newBid");
      socket.off("auction:ended");
      socket.off("auction:error");
    };
  }, [socket, auction]);

  const loadAuctionDetails = async () => {
    try {
      const response = await nodeApi.get(`/auction/${id}`);
      setAuction(response.data.auction);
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

  const placeBid = (e) => {
    e.preventDefault();

    if (!socket || !connected) {
      setError("Not connected to server");
      return;
    }

    const amount = parseInt(bidAmount);
    if (isNaN(amount) || amount <= auction.current_price) {
      setError(`Bid must be higher than current price`);
      return;
    }

    socket.emit("auction:bid", {
      auctionId: auction.auction_id,
      bidAmount: amount,
    });

    setBidAmount("");
  };

  if (loading) {
    return <div>Loading...</div>;
  }

  if (!auction) {
    return <div>Auction not found</div>;
  }

  const minBid = auction.current_price + auction.min_increment;
  const canBid = user?.role === "BUYER" && auction.status === "active";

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
            <p className="description">{auction.description}</p>

            <div className="auction-stats">
              <div className="stat">
                <span className="label">Starting Price:</span>
                <span className="value">Rp {auction.starting_price.toLocaleString()}</span>
              </div>
              <div className="stat">
                <span className="label">Current Price:</span>
                <span className="value current-price">Rp {auction.current_price.toLocaleString()}</span>
              </div>
              <div className="stat">
                <span className="label">Minimum Increment:</span>
                <span className="value">Rp {auction.min_increment.toLocaleString()}</span>
              </div>
              <div className="stat">
                <span className="label">Quantity:</span>
                <span className="value">{auction.quantity}</span>
              </div>
              <div className="stat">
                <span className="label">Total Bids:</span>
                <span className="value">{auction.bid_count}</span>
              </div>
              <div className="stat">
                <span className="label">Status:</span>
                <span className={`value status-${auction.status}`}>{auction.status}</span>
              </div>
            </div>

            {canBid && (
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

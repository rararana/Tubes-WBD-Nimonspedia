import { useState, useEffect } from "react";
import { Link } from "react-router-dom";
import { nodeApi } from "../../services/api";
import Navbar from "../../components/common/Navbar";
import "./AuctionList.css";

export default function AuctionList() {
  const [auctions, setAuctions] = useState([]);
  const [filter, setFilter] = useState("active");
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadAuctions();
  }, [filter]);

  const loadAuctions = async () => {
    try {
      setLoading(true);
      const response = await nodeApi.get("/auction", {
        params: { status: filter },
      });
      setAuctions(response.data.auctions);
    } catch (error) {
      console.error("Failed to load auctions:", error);
    } finally {
      setLoading(false);
    }
  };

  const getStatusBadge = (status) => {
    const badges = {
      scheduled: "badge-scheduled",
      active: "badge-active",
      ended: "badge-ended",
      cancelled: "badge-cancelled",
    };
    return badges[status] || "";
  };

  return (
    <div className="auction-page">
      <Navbar />

      <div className="auction-container">
        <div className="auction-header">
          <h1>Auctionssss</h1>

          <div className="filter-buttons">
            <button className={filter === "active" ? "active" : ""} onClick={() => setFilter("active")}>
              Active
            </button>
            <button className={filter === "scheduled" ? "active" : ""} onClick={() => setFilter("scheduled")}>
              Upcoming
            </button>
            <button className={filter === "ended" ? "active" : ""} onClick={() => setFilter("ended")}>
              Ended
            </button>
          </div>
        </div>

        {loading ? (
          <div className="loading">Loading auctions...</div>
        ) : auctions.length === 0 ? (
          <div className="no-auctions">No auctions found</div>
        ) : (
          <div className="auction-grid">
            {auctions.map((auction) => (
              <Link key={auction.auction_id} to={`/auctions/${auction.auction_id}`} className="auction-card">
                <div className="auction-image">
                  {auction.main_image_path ? (
                    <img src={auction.main_image_path} alt={auction.product_name} />
                  ) : (
                    <div className="no-image">No Image</div>
                  )}
                  <span className={`status-badge ${getStatusBadge(auction.status)}`}>{auction.status}</span>
                </div>

                <div className="auction-info">
                  <h3>{auction.product_name}</h3>
                  <p className="store-name">{auction.store_name}</p>

                  <div className="auction-details">
                    <div className="price">
                      <span className="label">Current Price:</span>
                      <span className="value">Rp {auction.current_price.toLocaleString()}</span>
                    </div>

                    <div className="bids">
                      <span className="label">Bids:</span>
                      <span className="value">{auction.bid_count}</span>
                    </div>

                    <div className="quantity">
                      <span className="label">Quantity:</span>
                      <span className="value">{auction.quantity}</span>
                    </div>
                  </div>

                  {auction.status === "active" && (
                    <div className="time-remaining">Ends at: {new Date(auction.start_time).toLocaleString()}</div>
                  )}
                </div>
              </Link>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}

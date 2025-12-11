import { useState, useEffect, useRef } from "react";
import { useNavigate } from "react-router-dom";
import { phpApi } from "../../services/api";
import { auctionService } from "../../services/auction";
import { useSocket } from "../../context/SocketContext";
import Navbar from "../../components/common/Navbar";
import "./AuctionList.css";

export default function AuctionList() {
  const [auctions, setAuctions] = useState([]);
  const [activeTab, setActiveTab] = useState("active"); // Start with scheduled to show available auctions
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [searchTerm, setSearchTerm] = useState("");
  const [pagination, setPagination] = useState({ next_cursor: null, prev_cursor: null });
  const [currentCursor, setCurrentCursor] = useState(null);
  const [serverTime, setServerTime] = useState(null);
  const [currentTime, setCurrentTime] = useState(null);
  const [featureEnabled, setFeatureEnabled] = useState(true);
  const [featureReason, setFeatureReason] = useState("");
  const [auctionTimers, setAuctionTimers] = useState({}); // Track remaining time for auto-end auctions

  const searchDebounceTimer = useRef(null);
  const activeTabRef = useRef(activeTab); // Keep ref to current active tab
  const { socket, connected } = useSocket();
  const navigate = useNavigate();

  // Update ref when activeTab changes
  useEffect(() => {
    activeTabRef.current = activeTab;
  }, [activeTab]);

  // Initialize current time based on server time
  useEffect(() => {
    if (serverTime) {
      setCurrentTime(new Date(serverTime));
    }
  }, [serverTime]);

  // Update auto-end timers every second for active auctions
  useEffect(() => {
    const interval = setInterval(() => {
      setAuctionTimers((prev) => {
        const updated = { ...prev };
        let hasChanges = false;

        Object.keys(updated).forEach((auctionId) => {
          if (updated[auctionId] > 0) {
            updated[auctionId] -= 1;
            hasChanges = true;
          } else if (updated[auctionId] === 0) {
            // Timer expired, remove from list
            setAuctions((prevAuctions) => prevAuctions.filter((a) => a.auction_id !== parseInt(auctionId)));
            delete updated[auctionId];
            hasChanges = true;
          }
        });

        return hasChanges ? updated : prev;
      });
    }, 1000);

    return () => clearInterval(interval);
  }, []);

  // Initialize timers for active auctions with null end_time
  useEffect(() => {
    auctions.forEach((auction) => {
      if (auction.status === "active" && !auction.end_time && !auctionTimers[auction.auction_id]) {
        // Calculate remaining time based on server's seconds_since_activity
        const elapsed = Math.floor(auction.seconds_since_activity || 0);
        const remaining = Math.max(0, 15 - elapsed);
        console.log(
          `Initializing timer for auction ${auction.auction_id}: ${remaining}s remaining (elapsed: ${elapsed}s)`
        );
        setAuctionTimers((prev) => ({ ...prev, [auction.auction_id]: remaining }));
      }
    });
  }, [auctions]);

  // Update current time every second
  useEffect(() => {
    if (!currentTime) return;

    const timer = setInterval(() => {
      setCurrentTime((prev) => new Date(prev.getTime() + 1000));
    }, 1000);

    return () => clearInterval(timer);
  }, [currentTime]);

  // Load auctions when tab changes or search changes
  useEffect(() => {
    loadAuctions();
  }, [activeTab, currentCursor]);

  // Check feature flag on mount
  useEffect(() => {
    checkFeatureFlag();
  }, []);

  // Join/leave auction list room based on active tab
  useEffect(() => {
    if (!socket || !connected) {
      console.log("[AUCTION LIST] Cannot join room:", { socket: !!socket, connected, activeTab });
      return;
    }

    // Join the appropriate room
    socket.emit("auctionList:join", activeTab);
    console.log(`[AUCTION LIST] Joined auction list room: ${activeTab}`);

    return () => {
      // Leave room on cleanup
      if (socket && socket.connected) {
        socket.emit("auctionList:leave", activeTab);
        console.log(`[AUCTION LIST] Left auction list room: ${activeTab}`);
      }
    };
  }, [socket, connected, activeTab]);

  // WebSocket: Listen for auction updates
  useEffect(() => {
    if (!socket || !connected) return;

    const handleAuctionUpdate = (data) => {
      console.log("[AUCTION LIST] Auction update received:", data, "Current tab:", activeTab);

      if (data.type === "NEW") {
        // Add new auction to list if it matches current filter
        const auctionStatus = data.auction?.status || data.newStatus || "scheduled";
        console.log(`[AUCTION LIST] NEW auction, status: ${auctionStatus}, activeTab: ${activeTab}`);
        if (auctionStatus === activeTab) {
          // Reload to get full auction data from API
          console.log("[AUCTION LIST] Reloading auctions for NEW event");
          loadAuctions();
        }
      } else if (data.type === "UPDATE") {
        // Update existing auction
        setAuctions((prev) =>
          prev.map((a) => (a.auction_id === data.auction.auction_id ? { ...a, ...data.auction } : a))
        );
      } else if (data.type === "STATUS_CHANGE") {
        const currentTab = activeTabRef.current; // Get current tab from ref
        console.log(
          `[AUCTION LIST] STATUS_CHANGE: auction ${data.auctionId} -> ${data.newStatus}, Current tab: ${currentTab}`
        );

        if (data.newStatus === "active") {
          // Auction just started
          if (currentTab === "active") {
            // On active tab - reload to show the new active auction
            console.log("[AUCTION LIST] On active tab, reloading to show new auction");
            loadAuctions();
          } else if (currentTab === "scheduled") {
            // On scheduled tab - remove it since it's no longer scheduled
            console.log("[AUCTION LIST] On scheduled tab, removing auction that became active");
            setAuctions((prev) => prev.filter((a) => a.auction_id !== data.auctionId));
          }
        } else if (data.newStatus === "ended") {
          // Remove ended auction from any tab
          console.log("[AUCTION LIST] Auction ended, removing from list");
          setAuctions((prev) => prev.filter((a) => a.auction_id !== data.auctionId));
          setAuctionTimers((prev) => {
            const updated = { ...prev };
            delete updated[data.auctionId];
            return updated;
          });
        }
      } else if (data.type === "DELETE") {
        // Remove from list if deleted
        setAuctions((prev) => prev.filter((a) => a.auction_id !== data.auctionId));
      }
    };

    const handleAuctionEnded = (data) => {
      console.log("Auction ended:", data);
      // Remove ended auction from list
      setAuctions((prev) => prev.filter((a) => a.auction_id !== data.auctionId));
      // Clean up timer
      setAuctionTimers((prev) => {
        const updated = { ...prev };
        delete updated[data.auctionId];
        return updated;
      });
    };

    const handleNewBid = (data) => {
      console.log("[AUCTION LIST] New bid received:", data);

      // Only update if we're on the active tab
      if (activeTabRef.current !== "active") {
        console.log("[AUCTION LIST] Not on active tab, ignoring bid update");
        return;
      }

      // Update auction with new bid information
      setAuctions((prev) =>
        prev.map((a) =>
          a.auction_id === data.auctionId
            ? {
                ...a,
                current_price: data.currentPrice,
                winner_id: data.bidderId,
                bidder_count: (a.bidder_count || 0) + 1,
              }
            : a
        )
      );

      // Reset timer to 15 seconds for this auction
      const remainingSeconds = data.remainingSeconds || 15;
      console.log(`[AUCTION LIST] Resetting timer for auction ${data.auctionId} to ${remainingSeconds}s`);
      setAuctionTimers((prev) => ({ ...prev, [data.auctionId]: remainingSeconds }));
    };

    // Listen to multiple events
    socket.on("auction_list:update", handleAuctionUpdate);
    socket.on("auction:ended", handleAuctionEnded);
    socket.on("auction:newBid", handleNewBid);

    return () => {
      socket.off("auction_list:update", handleAuctionUpdate);
      socket.off("auction:ended", handleAuctionEnded);
      socket.off("auction:newBid", handleNewBid);
    };
  }, [socket, connected, activeTab]);

  const checkFeatureFlag = async () => {
    try {
      // Check if auction feature is enabled for this user
      const response = await phpApi.get("/feature-flags/check", {
        params: { feature: "auction_enabled" },
      });

      if (!response.data.enabled) {
        setFeatureEnabled(false);
        setFeatureReason(response.data.reason || "Fitur lelang sedang tidak tersedia");
      }
    } catch (error) {
      console.error("Failed to check feature flag:", error);
      // Default to enabled if check fails
    }
  };

  const loadAuctions = async (cursor = null) => {
    try {
      setLoading(true);
      setError(null);

      // Fetch both active and scheduled auctions
      const [activeResponse, scheduledResponse] = await Promise.all([
        auctionService.getAuctionList({
          status: "active",
          search: searchTerm || undefined,
          cursor: cursor || undefined,
        }),
        auctionService.getAuctionList({
          status: "scheduled",
          search: searchTerm || undefined,
          cursor: cursor || undefined,
        }),
      ]);

      console.log("Active response:", activeResponse);
      console.log("Scheduled response:", scheduledResponse);

      // Combine results based on active tab
      if (activeTab === "active") {
        setAuctions(activeResponse.data || []);
        setPagination(activeResponse.pagination || { next_cursor: null, prev_cursor: null });
        setServerTime(activeResponse.server_time);
      } else if (activeTab === "scheduled") {
        setAuctions(scheduledResponse.data || []);
        setPagination(scheduledResponse.pagination || { next_cursor: null, prev_cursor: null });
        setServerTime(scheduledResponse.server_time);
      } else {
        // 'all' tab - combine both
        const combinedAuctions = [...(activeResponse.data || []), ...(scheduledResponse.data || [])];
        setAuctions(combinedAuctions);
        setPagination(activeResponse.pagination || { next_cursor: null, prev_cursor: null });
        setServerTime(activeResponse.server_time);
      }
    } catch (err) {
      console.error("Failed to load auctions:", err);
      setError(err.response?.data?.message || "Gagal memuat data lelang");
    } finally {
      setLoading(false);
    }
  };

  const handleSearch = (value) => {
    setSearchTerm(value);

    // Debounce search
    if (searchDebounceTimer.current) {
      clearTimeout(searchDebounceTimer.current);
    }

    searchDebounceTimer.current = setTimeout(() => {
      setCurrentCursor(null); // Reset pagination on new search
      loadAuctions();
    }, 300);
  };

  const handleNextPage = () => {
    if (pagination.next_cursor) {
      setCurrentCursor(pagination.next_cursor);
    }
  };

  const handlePrevPage = () => {
    if (pagination.prev_cursor) {
      setCurrentCursor(pagination.prev_cursor);
    }
  };

  const calculateRemainingTime = (auction) => {
    if (!currentTime) return null;

    // For active auctions with null end_time (15-second auto-end), use local timer
    if (auction.status === "active" && !auction.end_time) {
      const remainingSeconds = auctionTimers[auction.auction_id] || 15;
      return {
        expired: remainingSeconds === 0,
        hours: 0,
        minutes: 0,
        seconds: remainingSeconds,
        autoEnd: true,
      };
    }

    // For scheduled auctions or active with explicit end_time
    const targetTime = auction.status === "active" ? new Date(auction.end_time) : new Date(auction.start_time);

    const diff = targetTime.getTime() - currentTime.getTime();

    if (diff <= 0) {
      setAuctions((prev) => prev.filter((a) => a.auction_id !== auction.auction_id));
      return { expired: true, hours: 0, minutes: 0, seconds: 0 };
    }

    const hours = Math.floor(diff / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((diff % (1000 * 60)) / 1000);

    return { expired: false, hours, minutes, seconds };
  };

  const formatRemainingTime = (time) => {
    if (!time) return "--:--:--";
    if (time.expired) return "Berakhir";

    const h = String(time.hours).padStart(2, "0");
    const m = String(time.minutes).padStart(2, "0");
    const s = String(time.seconds).padStart(2, "0");

    // For auto-end timers, show seconds only if less than 1 minute
    if (time.autoEnd && time.hours === 0 && time.minutes === 0) {
      return `${s}s`;
    }

    return `${h}:${m}:${s}`;
  };

  const formatCurrency = (amount) => {
    return new Intl.NumberFormat("id-ID", {
      style: "currency",
      currency: "IDR",
      minimumFractionDigits: 0,
    }).format(amount);
  };

  const getStatusBadge = (status) => {
    const badges = {
      scheduled: { class: "badge-scheduled", text: "Akan Datang" },
      active: { class: "badge-active", text: "Aktif" },
      ended: { class: "badge-ended", text: "Berakhir" },
      cancelled: { class: "badge-cancelled", text: "Dibatalkan" },
    };
    return badges[status] || { class: "", text: status };
  };

  if (!featureEnabled) {
    return (
      <div className="auction-page">
        <Navbar />
        <div className="auction-container">
          <div className="feature-disabled">
            <h2>Fitur Lelang Tidak Tersedia</h2>
            <p>{featureReason}</p>
            <button className="btn-primary" onClick={() => navigate("/")}>
              Kembali ke Beranda
            </button>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="auction-page">
      <Navbar />

      <div className="auction-container">
        <div className="auction-header">
          <div className="header-title">
            <h1>Lelang</h1>
            {connected && (
              <span className="connection-status connected">
                <span className="status-dot"></span>
                Terhubung
              </span>
            )}
          </div>

          <div className="search-bar">
            <input
              type="text"
              placeholder="Cari berdasarkan nama produk atau toko..."
              value={searchTerm}
              onChange={(e) => handleSearch(e.target.value)}
              className="search-input"
            />
          </div>

          <div className="filter-tabs">
            <button
              className={`tab-button ${activeTab === "active" ? "active" : ""}`}
              onClick={() => {
                setActiveTab("active");
                setCurrentCursor(null);
              }}
            >
              Lelang Aktif
            </button>
            <button
              className={`tab-button ${activeTab === "scheduled" ? "active" : ""}`}
              onClick={() => {
                setActiveTab("scheduled");
                setCurrentCursor(null);
              }}
            >
              Lelang Akan Datang
            </button>
          </div>
        </div>

        {loading ? (
          <div className="auction-loading">
            <div className="loading-spinner"></div>
            <p>Memuat data lelang...</p>
          </div>
        ) : error ? (
          <div className="auction-error">
            <h3>Gagal Memuat Data</h3>
            <p>{error}</p>
            <button className="btn-retry" onClick={() => loadAuctions()}>
              Coba Lagi
            </button>
          </div>
        ) : auctions.length === 0 ? (
          <div className="auction-empty">
            <h3>Tidak Ada Lelang</h3>
            <p>
              {searchTerm
                ? "Tidak ada lelang yang sesuai dengan pencarian Anda"
                : `Tidak ada lelang ${activeTab === "active" ? "aktif" : "yang akan datang"} saat ini`}
            </p>
          </div>
        ) : (
          <>
            <div className="auction-grid">
              {auctions.map((auction) => {
                const remainingTime = calculateRemainingTime(auction);

                const currentAuction = auctions.find((a) => a.auction_id === auction.auction_id) || auction;
                const statusBadge = getStatusBadge(currentAuction.status);

                return (
                  <div
                    key={auction.auction_id}
                    className="auction-card"
                    onClick={() => navigate(`/auctions/${auction.auction_id}`)}
                  >
                    <div className="auction-image">
                      {auction.product_image_url ? (
                        <img src={auction.product_image_url} alt={auction.product_name} />
                      ) : (
                        <div className="no-image">Tidak ada gambar</div>
                      )}
                      <span className={`status-badge ${statusBadge.class}`}>{statusBadge.text}</span>
                    </div>

                    <div className="auction-info">
                      <h3 className="product-name">{auction.product_name}</h3>
                      <p className="store-name">{auction.store_name}</p>

                      <div className="auction-stats">
                        <div className="stat-item">
                          <span className="stat-label">
                            {currentAuction.status === "active" ? "Bid Saat Ini" : "Harga Awal"}
                          </span>
                          <span className="stat-value price">
                            {formatCurrency(auction.current_price || auction.starting_price)}
                          </span>
                        </div>

                        <div className="stat-row">
                          <div className="stat-item">
                            <span className="stat-label">Bidder</span>
                            <span className="stat-value">{auction.bidder_count || 0}</span>
                          </div>
                          <div className="stat-item">
                            <span className="stat-label">Kuantitas</span>
                            <span className="stat-value">{auction.quantity}</span>
                          </div>
                        </div>
                      </div>

                      <div className="auction-timer">
                        <span className="timer-label">
                          {currentAuction.status === "active" ? "Berakhir dalam" : "Mulai dalam"}
                        </span>
                        <span className={`timer-value ${remainingTime?.expired ? "expired" : ""}`}>
                          {formatRemainingTime(remainingTime)}
                        </span>
                      </div>
                    </div>
                  </div>
                );
              })}
            </div>

            {(pagination.next_cursor || pagination.prev_cursor) && (
              <div className="auction-pagination">
                <button className="btn-pagination" onClick={handlePrevPage} disabled={!pagination.prev_cursor}>
                  ← Sebelumnya
                </button>
                <button className="btn-pagination" onClick={handleNextPage} disabled={!pagination.next_cursor}>
                  Selanjutnya →
                </button>
              </div>
            )}
          </>
        )}
      </div>
    </div>
  );
}

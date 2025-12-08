import { useState, useEffect, useCallback, useRef } from "react";
import { useNavigate } from "react-router-dom";
import { phpApi } from "../../services/api";
import { useSocket } from "../../context/SocketContext";
import Navbar from "../../components/common/Navbar";
import "./AuctionList.css";

export default function AuctionList() {
  const [auctions, setAuctions] = useState([]);
  const [activeTab, setActiveTab] = useState("active");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [searchTerm, setSearchTerm] = useState("");
  const [pagination, setPagination] = useState({ next_cursor: null, prev_cursor: null });
  const [currentCursor, setCurrentCursor] = useState(null);
  const [serverTime, setServerTime] = useState(null);
  const [currentTime, setCurrentTime] = useState(null);
  const [featureEnabled, setFeatureEnabled] = useState(true);
  const [featureReason, setFeatureReason] = useState("");
  
  const searchDebounceTimer = useRef(null);
  const refreshTimerRef = useRef(null);
  const { socket, connected } = useSocket();
  const navigate = useNavigate();

  // Initialize current time based on server time
  useEffect(() => {
    if (serverTime) {
      setCurrentTime(new Date(serverTime));
    }
  }, [serverTime]);

  // Update current time every second
  useEffect(() => {
    if (!currentTime) return;
    
    const timer = setInterval(() => {
      setCurrentTime(prev => new Date(prev.getTime() + 1000));
    }, 1000);

    return () => clearInterval(timer);
  }, [currentTime]);

  // Load auctions when tab changes or search changes
  useEffect(() => {
    loadAuctions();
  }, [activeTab, currentCursor]);

  // Auto Refresh untuk update lelang
  useEffect(() => {
    if (refreshTimerRef.current) {
      clearInterval(refreshTimerRef.current);
    }

    // Refresh tiap 10 detik
    if (activeTab === 'active') {
      refreshTimerRef.current = setInterval(() => {
        loadAuctions();
      }, 1000 * 10);
    }

    return () => {
      if (refreshTimerRef.current) {
        clearInterval(refreshTimerRef.current);
      }
    };
  }, [activeTab]);

  // Check feature flag on mount
  useEffect(() => {
    checkFeatureFlag();
  }, []);

  // WebSocket: Listen for auction updates
  useEffect(() => {
    if (!socket || !connected) return;

    const handleAuctionUpdate = (data) => {
      console.log('Auction update received:', data);
      
      if (data.type === 'NEW') {
        // Add new auction to list if it matches current filter
        if (data.auction.status === activeTab) {
          setAuctions(prev => [data.auction, ...prev]);
        }
      } else if (data.type === 'UPDATE') {
        // Update existing auction
        setAuctions(prev => prev.map(a => 
          a.auction_id === data.auction.auction_id ? { ...a, ...data.auction } : a
        ));
      } else if (data.type === 'DELETE' || data.type === 'STATUS_CHANGE') {
        // Remove from list if status changed or deleted
        setAuctions(prev => prev.filter(a => a.auction_id !== data.auctionId));
      }
    };

    socket.on('auction_list:update', handleAuctionUpdate);

    return () => {
      socket.off('auction_list:update', handleAuctionUpdate);
    };
  }, [socket, connected, activeTab]);

  const checkFeatureFlag = async () => {
    try {
      // Check if auction feature is enabled for this user
      const response = await phpApi.get('/feature-flags/check', {
        params: { feature: 'auction_enabled' }
      });
      
      if (!response.data.enabled) {
        setFeatureEnabled(false);
        setFeatureReason(response.data.reason || 'Fitur lelang sedang tidak tersedia');
      }
    } catch (error) {
      console.error('Failed to check feature flag:', error);
      // Default to enabled if check fails
    }
  };

  const loadAuctions = async (cursor = null) => {
    try {
      setLoading(true);
      setError(null);
      
      const response = await phpApi.get('/auctions/list', {
        params: {
          status: activeTab,
          search: searchTerm || undefined,
          cursor: cursor || undefined,
        },
      });

      setAuctions(response.data.data || []);
      setPagination(response.data.pagination || { next_cursor: null, prev_cursor: null });
      setServerTime(response.data.server_time);
    } catch (err) {
      console.error('Failed to load auctions:', err);
      setError(err.response?.data?.message || 'Gagal memuat data lelang');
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
    
    const targetTime = auction.status === 'active' 
      ? new Date(auction.end_time)
      : new Date(auction.start_time);
    
    const diff = targetTime.getTime() - currentTime.getTime();
    
    if (diff <= 0) {
      setAuctions(prev => prev.filter(a => a.auction_id !== auction.auction_id));
      return { expired: true, hours: 0, minutes: 0, seconds: 0 };
    }
    
    const hours = Math.floor(diff / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((diff % (1000 * 60)) / 1000);
    
    return { expired: false, hours, minutes, seconds };
  };

  const formatRemainingTime = (time) => {
    if (!time) return '--:--:--';
    if (time.expired) return 'Berakhir';
    
    const h = String(time.hours).padStart(2, '0');
    const m = String(time.minutes).padStart(2, '0');
    const s = String(time.seconds).padStart(2, '0');
    
    return `${h}:${m}:${s}`;
  };

  const formatCurrency = (amount) => {
    return new Intl.NumberFormat('id-ID', {
      style: 'currency',
      currency: 'IDR',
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
            <button className="btn-primary" onClick={() => navigate('/')}>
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
              className={`tab-button ${activeTab === 'active' ? 'active' : ''}`}
              onClick={() => {
                setActiveTab('active');
                setCurrentCursor(null);
              }}
            >
              Lelang Aktif
            </button>
            <button
              className={`tab-button ${activeTab === 'scheduled' ? 'active' : ''}`}
              onClick={() => {
                setActiveTab('scheduled');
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
                ? 'Tidak ada lelang yang sesuai dengan pencarian Anda' 
                : `Tidak ada lelang ${activeTab === 'active' ? 'aktif' : 'yang akan datang'} saat ini`
              }
            </p>
          </div>
        ) : (
          <>
            <div className="auction-grid">
              {auctions.map((auction) => {
                const remainingTime = calculateRemainingTime(auction);
                
                const currentAuction = auctions.find(a => a.auction_id === auction.auction_id) || auction;
                const statusBadge = getStatusBadge(currentAuction.status);
                
                return (
                  <div
                    key={auction.auction_id}
                    className="auction-card"
                    onClick={() => navigate(`/auction/${auction.auction_id}`)}
                  >
                    <div className="auction-image">
                      {auction.product_image_url ? (
                        <img src={auction.product_image_url} alt={auction.product_name} />
                      ) : (
                        <div className="no-image">Tidak ada gambar</div>
                      )}
                      <span className={`status-badge ${statusBadge.class}`}>
                        {statusBadge.text}
                      </span>
                    </div>

                    <div className="auction-info">
                      <h3 className="product-name">{auction.product_name}</h3>
                      <p className="store-name">{auction.store_name}</p>

                      <div className="auction-stats">
                        <div className="stat-item">
                          <span className="stat-label">
                            {currentAuction.status === 'active' ? 'Bid Saat Ini' : 'Harga Awal'}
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
                          {currentAuction.status === 'active' ? 'Berakhir dalam' : 'Mulai dalam'}
                        </span>
                        <span className={`timer-value ${remainingTime?.expired ? 'expired' : ''}`}>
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
                <button
                  className="btn-pagination"
                  onClick={handlePrevPage}
                  disabled={!pagination.prev_cursor}
                >
                  ← Sebelumnya
                </button>
                <button
                  className="btn-pagination"
                  onClick={handleNextPage}
                  disabled={!pagination.next_cursor}
                >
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

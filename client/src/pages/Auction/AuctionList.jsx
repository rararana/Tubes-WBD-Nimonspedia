/*
GitHub Copilot – TASK: Implement or fix Auction List Page (Buyer) in React
Milestone 2 – Nimonspedia (Auction Feature)

CONTEXT & ARCHITECTURE
- This file is the React SPA page for Buyer "Lelang" / Auction List.
- Architecture:
  - Nginx serves this React app and proxies API requests.
  - PHP backend:
    - Session-based auth for buyer/seller.
    - Exposes REST API endpoints to fetch auction list data.
  - Node.js backend:
    - WebSocket server (Socket.io or ws).
    - Handles real-time auction logic (start/stop, countdown, winner) and broadcasts updates.
  - React:
    - Communicates with PHP via REST (HTTP).
    - Communicates with Node.js via WebSocket (for real-time updates).
- Database (shared by PHP and Node) has at least:
  - Auctions:
    - auction_id (int, PK)
    - product_id (int, FK)
    - starting_price (int)
    - current_price (int)
    - min_increment (int)
    - quantity (int)
    - start_time (datetime)
    - end_time (datetime, nullable or when auction ends)
    - status (enum: "scheduled", "active", "ended", "cancelled")
    - created_at (datetime)
  - Auction_Bids (to compute bidders count, etc.)

PAGE SPEC FROM MILESTONE 2 (Auction List – Buyer):
- This page must show a list of auctions that are:
  - ACTIVE (sedang berlangsung)
  - SCHEDULED (akan datang)
- Acceptance Criteria (must all be satisfied):
  1. There are tabs/sections for:
     - "Lelang Aktif" (active auctions)
     - "Lelang Akan Datang" (scheduled auctions)
  2. There is a countdown timer on each auction card that updates every second on the client:
     - For ACTIVE auctions: shows how long until the auction closes.
     - For SCHEDULED auctions: shows how long until the auction opens.
     - Timer must update without page refresh using setInterval on the client.
  3. There is pagination for the auction list.
     - Can be normal page-based or cursor-based, but at least:
       - "Next" / "Previous" or "Load More" handling.
  4. There is a search input that filters auctions by:
     - Store name
     - Product name
     - Search should use debounce (e.g. 300–500ms) before refetching.
  5. Each auction card MUST show at least:
     - Product image
     - Product name
     - Current bid (for active auctions) OR starting price (for scheduled)
     - Countdown timer (for active) OR start time (for scheduled)
     - Number of bidders (total distinct bidders or total bids, based on API response)
  6. When a new auction becomes ACTIVE while the user is already on this page:
     - UI must update automatically without manual refresh.
     - This is done via WebSocket events (Node.js broadcast) that update the list in React.
  7. Clicking an auction card:
     - Redirects to the Auction Detail page (e.g. `/auction/:auctionId`).

FEATURE FLAGS & DISABLED STATE:
- There is a feature flag "auction_enabled", both globally and per user.
- Before showing the list:
  - We should call some endpoint (e.g. `/api/php/feature-flags` or similar) or rely on a prop that tells us if auctions are enabled for this user.
  - If auction feature is disabled:
    - Redirect to a "Feature Disabled" page or show a dedicated disabled state with the reason.
- Do not just hide UI; feature must be enforced based on data from backend.

BACKEND ENDPOINTS (ADAPT TO ACTUAL ROUTES USED IN THIS PROJECT):
- Assume PHP exposes a REST endpoint for auction list, for example:
  - GET `/api/php/auctions`
    - Query params:
      - `status=active` or `status=scheduled`
      - `search` (search by store name or product name)
      - `cursor` or `page` for pagination
    - Response shape example:
      {
        "data": [
          {
            "auction_id": number,
            "product_id": number,
            "product_name": string,
            "product_image_url": string,
            "store_name": string,
            "status": "active" | "scheduled",
            "starting_price": number,
            "current_price": number | null,
            "start_time": string,   // ISO datetime from server
            "end_time": string|null,// ISO datetime, when auction ends
            "bidder_count": number
          },
          ...
        ],
        "pagination": {
          "next_cursor": string | null,
          "prev_cursor": string | null
        },
        "server_time": string     // current server time, ISO, used as reference for countdown
      }

- Node.js WebSocket (Socket.io) for real-time updates, e.g. at `/ws/auction` or `/socket.io`.
  - Client connects using session cookie (handled by browser).
  - There should be events such as:
    - `auction_list:update` with payload:
      - New auctions started
      - Auctions whose status changed
      - Updated current_price / bidder_count
  - We should subscribe once and update the React state when events arrive.

GOALS FOR THIS COMPONENT:
1. If an AuctionListPage component already exists:
   - Refactor / extend it to fully satisfy all acceptance criteria above.
   - Replace any placeholder or hardcoded mock data with real data from PHP REST API.
   - Ensure countdown timers and WebSocket updates are implemented correctly.
2. If it does not exist:
   - Create a new functional React component:
     - `export default function AuctionListPage() { ... }`
   - Use React Hooks (useState, useEffect) and React Router hooks (if needed).
   - Use Fetch API or Axios for HTTP requests (consistent with project).
   - Use socket.io-client (or the project’s WebSocket client) for real-time updates.

REQUIRED UI & STATE STRUCTURE:
- Top-level layout:
  - Page title: "Lelang" or "Auction".
  - Tabs:
    - Tab buttons for "Lelang Aktif" and "Lelang Akan Datang".
    - Tab state controls which list is visible.
  - Search bar:
    - Input field with placeholder like "Cari berdasarkan nama produk atau toko".
    - Implement debounced search: when user types, wait ~300ms before triggering new fetch with `search` query.
  - List area:
    - For the active tab, render a grid/list of cards.
    - Show skeletons or loading state while fetching.
    - Show an empty state message if there are no auctions.
    - Pagination controls at bottom (e.g. "Previous", "Next", or "Load More").

- Each auction card:
  - Clickable (e.g. onClick navigates to `/auction/${auction.auction_id}` using React Router).
  - Shows:
    - Product image (img tag).
    - Product name.
    - Store name.
    - Price:
      - If status === "active": label "Current Bid" with current_price (fallback to starting_price if no bids).
      - If status === "scheduled": label "Starting Price" with starting_price.
    - Countdown:
      - If status === "scheduled": "Mulai dalam: hh:mm:ss"
      - If status === "active": "Berakhir dalam: hh:mm:ss"
    - Bidder count (e.g. "5 bidders").
  - Visual distinction between active vs scheduled (colors / badges).

COUNTDOWN IMPLEMENTATION DETAILS:
- Use `server_time`, `start_time`, and `end_time` from the API response so the countdown uses server time as reference, not purely local time.
- On initial fetch:
  - Compute `serverNow = new Date(server_time)` and per-item target times.
- Use a single `setInterval` (e.g. 1s) in a `useEffect` at the page level:
  - Keep a `currentTime` state that increments every second.
  - For each auction card, compute remaining time as:
    - For scheduled: remaining = start_time - currentTime
    - For active: remaining = end_time - currentTime (or next auto-close time calculated on backend)
  - When remaining <= 0:
    - For scheduled: treat it as active (or wait for WebSocket event to flip status).
    - For active: treat it as ended, or wait for WebSocket event to flip status and remove from the list.
- Clean up intervals in `useEffect` cleanup to avoid memory leaks.

WEBSOCKET INTEGRATION (REAL-TIME UPDATES):
- Use a custom hook like `useAuctionListSocket` or inline logic in this component:
  - On mount:
    - Connect to WebSocket server.
    - Join a room for auction list if needed (e.g. `socket.emit('join', { room: 'auction-list' })`).
  - Listen for events like `auction_list:update`:
    - Payload could be:
      { type: 'NEW', auction: {...} }
      { type: 'UPDATE', auction: {...} }
      { type: 'DELETE', auctionId: number }
    - Merge or update the current auction list state without full refetch.
  - Optionally, periodically sync with server (refetch) to correct drift.
- On unmount:
  - Disconnect or remove event listeners.

ERROR & LOADING STATES (from general spec):
- Show loading indicator while initial data is being fetched.
- Show error message and retry button if fetch fails.
- Optionally show WebSocket connection status (e.g. pill that says "Connected"/"Reconnecting").

ROUTING & ACCESS:
- This page must be accessible for logged-in Buyers via the navbar link "Lelang".
- Routing guideline:
  - Define route in React Router:
    - `<Route path="/auction" element={<AuctionListPage />} />`
  - Navbar (in PHP or React) should have a "Lelang" link pointing to `/auction`.
- Auction Detail page should be on a separate route like `/auction/:auctionId` so clicking a card uses:
  - `navigate("/auction/" + auction.auction_id)`.

IMPLEMENTATION RULES:
- Use React function components and hooks only.
- Use modern JavaScript/TypeScript style, clean and readable.
- Do NOT use any UI library unless this project already uses one.
- Prefer small helper functions (e.g. `formatCurrency`, `formatRemainingTime`) but define them in this file or import from existing utils.
- If an old placeholder implementation exists (e.g. static cards, no real API calls, no countdown, no WebSocket):
  - Replace it with the full implementation described above.

Now, implement (or fix) `AuctionListPage` in this file according to this specification.
*/

import { useState, useEffect, useCallback, useRef } from "react";
import { useNavigate } from "react-router-dom";
import { phpApi } from "../../services/api";
import { useSocket } from "../../context/SocketContext";
import Navbar from "../../components/common/Navbar";
import "./AuctionList.css";

export default function AuctionList() {
  const [auctions, setAuctions] = useState([]);
  const [activeTab, setActiveTab] = useState("active"); // 'active' or 'scheduled'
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
    
    if (diff <= 0) return { expired: true, hours: 0, minutes: 0, seconds: 0 };
    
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
                const statusBadge = getStatusBadge(auction.status);
                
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
                            {auction.status === 'active' ? 'Bid Saat Ini' : 'Harga Awal'}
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
                          {auction.status === 'active' ? 'Berakhir dalam' : 'Mulai dalam'}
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

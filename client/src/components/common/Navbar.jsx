import { useState, useEffect } from "react";
import { Link, useLocation } from "react-router-dom";
import { useAuth } from "../../context/AuthContext";
import { phpApi } from "../../services/api";
import "./Navbar.css";

export default function Navbar() {
  const { user, isAdmin, adminUser, logout, adminLogout } = useAuth();
  const [menuOpen, setMenuOpen] = useState(false);
  const [topupModalOpen, setTopupModalOpen] = useState(false);
  const [logoutModalOpen, setLogoutModalOpen] = useState(false);
  const [topupAmount, setTopupAmount] = useState("");
  const [topupMessage, setTopupMessage] = useState({ text: "", type: "" });
  const [balance, setBalance] = useState(user?.balance || 0);
  const [cartCount, setCartCount] = useState(0);
  
  const location = useLocation();
  const [isSubmitting, setIsSubmitting] = useState(false);

  const isActive = (path) => location.pathname === path;

  useEffect(() => {
    if (user?.role === "BUYER") {
      setBalance(user.balance || 0);
      fetchCartCount();
    }
  }, [user, location.pathname]);

  const fetchCartCount = async () => {
    try {
      const response = await phpApi.get("/cart/cart");
      
      const data = response.data;
      if (data.success) {
        const items = data.items || data.data || [];
        const totalQty = items.reduce((sum, item) => sum + parseInt(item.quantity || 0), 0);
        setCartCount(totalQty);
      }
    } catch (error) {
      if (error.response?.status !== 401) {
        console.error("Gagal ambil keranjang:", error);
      }
    }
  };

  const handleTopupSubmit = async (e) => {
    e.preventDefault();

    if (isSubmitting) {
      console.log("Submit already in progress");
      return;
    }

    const amount = parseInt(topupAmount);
    
    if (amount < 10000) {
      setTopupMessage({ text: "Minimal top-up Rp 10.000", type: "error" });
      return;
    }

    setIsSubmitting(true);
    setTopupMessage({ text: "Memproses...", type: "success" });

    try {
      const response = await phpApi.post("/balance/balance", { 
        action: "topup",
        amount: amount
      });

      const data = response.data || response;
      if (data.success === true) {
        setTopupMessage({ text: "Top-up berhasil!", type: "success" });
        const newBalance = data.newBalance;
        setBalance(newBalance);
        setTopupAmount("");
        
        setTimeout(() => {
          setTopupModalOpen(false);
          setTopupMessage({ text: "", type: "" });
          setIsSubmitting(false);
        }, 1500);
      } else {
        setTopupMessage({ 
          text: data.message || "Gagal melakukan top-up", 
          type: "error" 
        });
        setIsSubmitting(false);
      }
    } catch (error) {
      if (error.response && error.response.data) {
        const errorData = error.response.data;

        if (errorData.success === true) {
          setTopupMessage({ text: "Top-up berhasil!", type: "success" });
          setBalance(errorData.newBalance);
          setTopupAmount("");
          
          setTimeout(() => {
            setTopupModalOpen(false);
            setTopupMessage({ text: "", type: "" });
            setIsSubmitting(false);
          }, 1500);
          return;
        }
        
        setTopupMessage({ 
          text: errorData.message || "Terjadi kesalahan", 
          type: "error" 
        });
      } else {
        setTopupMessage({ 
          text: "Tidak dapat terhubung ke server", 
          type: "error" 
        });
      }
      
      setIsSubmitting(false);
    }
  };

const handleLogout = async () => {
    try {
      await phpApi.post('/auth/logout');
    } catch (error) {
      console.error("Logout server error:", error);
    } finally {
      logout();
      setLogoutModalOpen(false);
    }
  };

  if (!user && !adminUser) return null;

  // Admin navbar
  if (isAdmin) {
    return (
      <nav className="navbar">
        <div className="nav-container">
          <div className="nav-brand">
            <span className="nav-brand-text">Nimonspedia Admin</span>
          </div>

          <div className="nav-actions-group">
            <span className="nav-user-name">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                <circle cx="12" cy="7" r="4"></circle>
              </svg>
              <span>{adminUser.name}</span>
            </span>
            <button onClick={adminLogout} className="nav-link btn-logout">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
              </svg>
              <span>Keluar</span>
            </button>
          </div>
        </div>
      </nav>
    );
  }

  return (
    <>
      <nav className="navbar">
        <div className="nav-container">
          <div className="nav-brand">
            <a href="/product-discovery.php">
              <img src="/images/nimonspedia-logo2.png" alt="Nimonspedia Logo" className="nav-logo" />
              <span className="nav-brand-text">nimonspedia</span>
            </a>
          </div>

          <button className="nav-toggle" onClick={() => setMenuOpen(!menuOpen)} aria-label="Toggle navigation">
            {menuOpen ? (
              <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
            ) : (
              <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
              </svg>
            )}
          </button>

          <div className={`nav-links ${menuOpen ? "active" : ""}`}>
            {/* Buyer links */}
            {user?.role === "BUYER" && (
              <>
                <a href="/product-discovery.php" className="nav-link">
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="m7.5 4.27 9 5.15"></path>
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path>
                    <path d="m3.3 7 8.7 5 8.7-5"></path>
                    <path d="M12 22V12"></path>
                  </svg>
                  <span>Produk</span>
                </a>
                <Link to="/auctions" className={`nav-link ${isActive("/auctions") ? "active" : ""}`}>
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="m9.06 11.9 8.07-8.06a2.85 2.85 0 1 1 4.03 4.03l-8.06 8.08"></path>
                    <path d="M7.07 14.94c-1.66 0-3 1.35-3 3.02 0 1.33-2.5 1.52-2 2.02 1.08 1.1 2.49 2.02 4 2.02 2.2 0 4-1.8 4-4.04a3.01 3.01 0 0 0-3-3.02z"></path>
                  </svg>
                  <span>Lelang</span>
                </Link>
                <a href="/order-history.php" className="nav-link">
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path>
                    <path d="M12 8v4l4 2"></path>
                  </svg>
                  <span>Riwayat</span>
                </a>
                <a href="/cart.php" className="nav-link nav-cart-link">
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <circle cx="8" cy="21" r="1"></circle>
                    <circle cx="19" cy="21" r="1"></circle>
                    <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                  </svg>
                  <span>Keranjang</span>
                  {cartCount > 0 && <span className="cart-badge">{cartCount}</span>}
                </a>
                <Link to="/chat" className={`nav-link ${isActive("/chat") ? "active" : ""}`}>
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                  </svg>
                  <span>Chat</span>
                </Link>
              </>
            )}

            {/* Seller links */}
            {user?.role === "SELLER" && (
              <>
                <a href="/seller-dashboard.php" className="nav-link">
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <rect width="7" height="9" x="3" y="3" rx="1"></rect>
                    <rect width="7" height="5" x="14" y="3" rx="1"></rect>
                    <rect width="7" height="9" x="14" y="12" rx="1"></rect>
                    <rect width="7" height="5" x="3" y="16" rx="1"></rect>
                  </svg>
                  <span>Dashboard</span>
                </a>
                <a href="/seller-product-management.php" className="nav-link">
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M16 16h6"></path>
                    <path d="M19 13v6"></path>
                    <path d="M21 10V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l2-1.14"></path>
                    <path d="m7.5 4.27 9 5.15"></path>
                    <path d="m3.3 7 8.7 5 5.3-3.03"></path>
                    <path d="M12 22V12"></path>
                  </svg>
                  <span>Kelola Produk</span>
                </a>
                <a href="/order-management.php" className="nav-link">
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <rect width="8" height="4" x="8" y="2" rx="1" ry="1"></rect>
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                    <path d="M12 11h4"></path>
                    <path d="M12 16h4"></path>
                    <path d="M8 11h.01"></path>
                    <path d="M8 16h.01"></path>
                  </svg>
                  <span>Kelola Pesanan</span>
                </a>
                <Link to="/chat" className={`nav-link ${isActive("/chat") ? "active" : ""}`}>
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                  </svg>
                  <span>Chat</span>
                </Link>
              </>
            )}

            <div className="nav-actions-group">
              <a href={user?.role === "BUYER" ? "/profile.php" : "/set-notification.php"} className="nav-user-name nav-link">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
                <span>{user?.name}</span>
              </a>
              
              <span className="nav-balance">
                Saldo: <strong id="navbar-balance">Rp {balance.toLocaleString("id-ID")}</strong>
              </span>

              {user?.role === "BUYER" && (
                <button onClick={() => setTopupModalOpen(true)} className="nav-link btn-topup" aria-label="Tambah Saldo">
                  <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="16"></line>
                    <line x1="8" y1="12" x2="16" y2="12"></line>
                  </svg>
                  <span>Tambah Saldo</span>
                </button>
              )}

              <button onClick={() => setLogoutModalOpen(true)} className="nav-link btn-logout">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                  <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                  <polyline points="16 17 21 12 16 7"></polyline>
                  <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span>Keluar</span>
              </button>
            </div>
          </div>
        </div>
      </nav>

      {/* Topup Modal */}
      {user?.role === "BUYER" && (
        <div 
          className={`modal ${topupModalOpen ? "active" : ""}`} 
          onClick={(e) => {
            if (e.target.classList.contains("modal")) {
              setTopupModalOpen(false);
            }
          }}
        >
          <div className="modal-content">
            <h3>Tambah Saldo</h3>
            <form onSubmit={handleTopupSubmit}>
              <div className="form-group">
                <label htmlFor="topupAmount">Jumlah Top-up (Rp)</label>
                <input
                  type="number"
                  id="topupAmount"
                  name="amount"
                  min="10000"
                  step="1000"
                  placeholder="Minimal Rp 10.000"
                  value={topupAmount}
                  onChange={(e) => setTopupAmount(e.target.value)}
                  required
                />
              </div>
              {topupMessage.text && (
                <div className={`modal-message ${topupMessage.type}`}>
                  {topupMessage.text}
                </div>
              )}
              <div className="modal-actions">
                <button type="button" className="btn-cancel" onClick={() => setTopupModalOpen(false)}>
                  Batal
                </button>
                <button type="submit" className="btn-confirm-topup">
                  Konfirmasi
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Logout Modal */}
      <div 
        className={`modal ${logoutModalOpen ? "active" : ""}`} 
        onClick={(e) => {
          if (e.target.classList.contains("modal")) {
            setLogoutModalOpen(false);
          }
        }}
      >
        <div className="modal-content">
          <h3>Konfirmasi Keluar</h3>
          <p>Apakah Anda yakin ingin keluar dari akun Anda?</p>
          <div className="modal-actions">
            <button type="button" className="btn-cancel" onClick={() => setLogoutModalOpen(false)}>
              Batal
            </button>
            <button onClick={handleLogout} className="btn-confirm btn-danger">
              Ya, Keluar
            </button>
          </div>
        </div>
      </div>
    </>
  );
}

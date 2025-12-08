import { useState } from "react";
import { Link, useLocation } from "react-router-dom";
import { useAuth } from "../../context/AuthContext";

export default function Navbar() {
  const { user, isAdmin, adminUser, logout, adminLogout } = useAuth();
  const [menuOpen, setMenuOpen] = useState(false);
  const location = useLocation();

  const isActive = (path) => location.pathname === path;

  const handleLogout = () => {
    logout();
    window.location.href = "/";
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
            <span className="nav-user-name">{adminUser.name}</span>
            <button onClick={adminLogout} className="btn-logout">
              Logout
            </button>
          </div>
        </div>
      </nav>
    );
  }

  // Regular user navbar (similar to PHP version)
  return (
    <nav className="navbar">
      <div className="nav-container">
        <div className="nav-brand">
          <a href="/product-discovery.php">
            <img src="/images/nimonspedia-logo2.png" alt="Nimonspedia Logo" className="nav-logo" />
            <span className="nav-brand-text">nimonspedia</span>
          </a>
        </div>

        <button className="nav-toggle" onClick={() => setMenuOpen(!menuOpen)} aria-label="Toggle navigation">
          {menuOpen ? "✕" : "☰"}
        </button>

        <div className={`nav-links ${menuOpen ? "active" : ""}`}>
          {/* Buyer links */}
          {user?.role === "BUYER" && (
            <>
              <Link to="/auctions" className={`nav-link ${isActive("/auctions") ? "active" : ""}`}>
                <span>Auctions</span>
              </Link>
              <Link to="/chat" className={`nav-link ${isActive("/chat") ? "active" : ""}`}>
                <span>Chat</span>
              </Link>
              <a href="/product-discovery.php" className="nav-link">
                <span>Products</span>
              </a>
              <a href="/cart.php" className="nav-link">
                <span>Cart</span>
              </a>
              <a href="/order-history.php" className="nav-link">
                <span>Orders</span>
              </a>
            </>
          )}

          {/* Seller links */}
          {user?.role === "SELLER" && (
            <>
              <Link to="/auctions" className={`nav-link ${isActive("/auctions") ? "active" : ""}`}>
                <span>Auctions</span>
              </Link>
              <Link to="/chat" className={`nav-link ${isActive("/chat") ? "active" : ""}`}>
                <span>Chat</span>
              </Link>
              <a href="/seller-dashboard.php" className="nav-link">
                <span>Dashboard</span>
              </a>
              <a href="/seller-product-management.php" className="nav-link">
                <span>Products</span>
              </a>
              <a href="/order-management.php" className="nav-link">
                <span>Orders</span>
              </a>
            </>
          )}

          <div className="nav-actions-group">
            <span className="nav-user-name">{user?.name}</span>
            {user?.role === "BUYER" && (
              <span className="nav-balance">
                Saldo: <strong>Rp {user?.balance?.toLocaleString() || 0}</strong>
              </span>
            )}
            <button onClick={handleLogout} className="nav-link btn-logout">
              <span>Logout</span>
            </button>
          </div>
        </div>
      </div>
    </nav>
  );
}

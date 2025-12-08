import { Routes, Route, Link } from "react-router-dom";
import Navbar from "../../components/common/Navbar";
import UserManagement from "./UserManagement";
import FeatureFlags from "./FeatureFlags";
import "./AdminDashboard.css";

export default function AdminDashboard() {
  return (
    <div className="admin-dashboard">
      <Navbar />

      <div className="admin-container">
        <aside className="admin-sidebar">
          <nav>
            <Link to="/admin" className="nav-item">
              Dashboard
            </Link>
            <Link to="/admin/users" className="nav-item">
              User Management
            </Link>
            <Link to="/admin/features" className="nav-item">
              Feature Flags
            </Link>
          </nav>
        </aside>

        <main className="admin-content">
          <Routes>
            <Route path="/" element={<DashboardHome />} />
            <Route path="/users" element={<UserManagement />} />
            <Route path="/features" element={<FeatureFlags />} />
          </Routes>
        </main>
      </div>
    </div>
  );
}

function DashboardHome() {
  return (
    <div>
      <h1>Admin Dashboard</h1>
      <p>Welcome to the admin panel. Select a section from the sidebar.</p>
    </div>
  );
}

import { Navigate } from "react-router-dom";
import { useAuth } from "../../context/AuthContext";

export default function ProtectedRoute({ children, requireAdmin = false }) {
  const { user, adminUser, loading } = useAuth();

  if (loading) {
    return <div>Loading...</div>;
  }

  if (requireAdmin) {
    if (!adminUser) {
      return <Navigate to="/admin/login" replace />;
    }
  } else {
    if (!user) {
      // Redirect to PHP login page
      window.location.href = "/login.php";
      return null;
    }
  }

  return children;
}

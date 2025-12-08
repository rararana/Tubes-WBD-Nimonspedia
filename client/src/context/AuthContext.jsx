import { createContext, useContext, useState, useEffect } from "react";
import { phpApi, nodeApi } from "../services/api";

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [adminUser, setAdminUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    checkAuth();
  }, []);

  const checkAuth = async () => {
    try {
      // Check for admin token first
      const adminToken = localStorage.getItem("adminToken");
      if (adminToken) {
        try {
          // Verify admin token by making a request to a protected endpoint
          const adminResponse = await nodeApi.get("/admin/users", { params: { limit: 1 } });
          // If successful, we need to get admin user info
          // For now, we'll decode the token or make another call
          // Let's extract user info from the token (if using JWT)
          const tokenParts = adminToken.split('.');
          if (tokenParts.length === 3) {
            const payload = JSON.parse(atob(tokenParts[1]));
            setAdminUser({
              user_id: payload.user_id,
              email: payload.email,
              role: payload.role,
              name: payload.name || payload.email.split('@')[0] // Fallback to email prefix
            });
          }
        } catch (adminError) {
          // Token is invalid, remove it
          localStorage.removeItem("adminToken");
          setAdminUser(null);
        }
      }

      // Check PHP session for regular users
      const response = await phpApi.get("/auth/session");
      if (response.data.authenticated) {
        setUser(response.data.user);
      }
    } catch (error) {
      console.error("Auth check failed:", error);
    } finally {
      setLoading(false);
    }
  };

  const adminLogin = async (email, password) => {
    const response = await nodeApi.post(
      "/admin/login",
      { email, password },
      {
        withCredentials: false, // Login endpoint doesn't need credentials
      }
    );

    const { token, user } = response.data;

    localStorage.setItem("adminToken", token);
    setAdminUser(user);

    return user;
  };

  const adminLogout = () => {
    localStorage.removeItem("adminToken");
    setAdminUser(null);
  };

  const logout = async () => {
    await phpApi.get("/auth/logout");
    setUser(null);
  };

  const value = {
    user,
    adminUser,
    loading,
    isAuthenticated: !!user,
    isAdmin: !!adminUser,
    adminLogin,
    adminLogout,
    logout,
    checkAuth,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error("useAuth must be used within AuthProvider");
  }
  return context;
}

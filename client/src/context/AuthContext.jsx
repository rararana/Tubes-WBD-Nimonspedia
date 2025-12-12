import { createContext, useContext, useState, useEffect } from "react";
import { phpApi, nodeApi } from "../services/api";
import {
  registerServiceWorker,
  requestNotificationPermission,
  subscribeToPush,
  getExistingSubscription,
  sendSubscriptionToServer,
  isPushSupported,
} from "../utils/pushNotifications";

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [adminUser, setAdminUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    checkAuth();
  }, []);

  const initializePushNotifications = async () => {
    try {
      // Check if push is supported
      if (!isPushSupported()) {
        console.log("[Push] Push notifications not supported in this browser");
        return;
      }

      // Request notification permission if not already granted
      const permission = await requestNotificationPermission();
      if (permission !== "granted") {
        console.log("[Push] Notification permission not granted");
        return;
      }

      // Register service worker
      const registration = await registerServiceWorker();
      
      // Check if already subscribed
      let subscription = await getExistingSubscription(registration);
      
      if (!subscription) {
        // Get VAPID public key from server
        const configResponse = await nodeApi.get("/push/vapid-public-key");
        const vapidPublicKey = configResponse.data.publicKey;
        
        console.log("[Push] Subscribing with VAPID key:", vapidPublicKey.substring(0, 20) + "...");
        
        // Subscribe to push
        subscription = await subscribeToPush(registration, vapidPublicKey);
        console.log("[Push] New subscription created");
      } else {
        console.log("[Push] Using existing subscription");
      }

      // Send subscription to server
      await sendSubscriptionToServer(subscription);
      console.log("[Push] ✓ Push notifications initialized successfully");
    } catch (error) {
      console.error("[Push] Failed to initialize push notifications:", error);
      console.error("[Push] Error details:", {
        name: error.name,
        message: error.message,
        code: error.code
      });
      
      // Show user-friendly message based on error
      if (error.name === "AbortError" || error.message.includes("push service error")) {
        console.warn("[Push] ⚠️  Push notifications are not available on localhost HTTP in some browsers.");
        console.warn("[Push] ⚠️  This is expected behavior. Push notifications will work on HTTPS in production.");
        console.warn("[Push] ⚠️  You can still test other features. Outbid notifications will work once deployed to HTTPS.");
      }
    }
  };

  const checkAuth = async () => {
    try {
      // Check for admin token first
      const adminToken = localStorage.getItem("adminToken");
      if (adminToken) {
        try {
          // Verify admin token by making a request to a protected endpoint
          const adminResponse = await nodeApi.get("/admin/users", {
            params: { limit: 1 },
          });

          // Decode JWT token to get admin user info
          const tokenParts = adminToken.split(".");
          if (tokenParts.length === 3) {
            const payload = JSON.parse(atob(tokenParts[1]));
            setAdminUser({
              user_id: payload.user_id,
              email: payload.email,
              role: payload.role,
              name: payload.name || payload.email.split("@")[0],
            });
            console.log("Admin authenticated:", payload.email);
          }
        } catch (adminError) {
          console.warn("Admin token invalid, removing...");
          // Token is invalid, remove it
          localStorage.removeItem("adminToken");
          setAdminUser(null);
        }
      }

      // Check PHP session for regular users (buyer/seller)
      try {
        console.log("Checking PHP session at:", "/auth/session");
        const response = await phpApi.get("/auth/session");

        console.log("Session response status:", response.status);
        console.log("Session response data:", response.data);

        if (response.data.authenticated) {
          setUser(response.data.user);
          console.log("User authenticated:", response.data.user.name);
          
          // Initialize push notifications for authenticated user
          initializePushNotifications();
        } else {
          setUser(null);
          console.log("No active PHP session");
        }
      } catch (phpError) {
        console.error("PHP session check failed:", {
          status: phpError.response?.status,
          statusText: phpError.response?.statusText,
          url: phpError.config?.url,
          baseURL: phpError.config?.baseURL,
          fullURL: phpError.config?.baseURL + phpError.config?.url,
          message: phpError.message,
        });
        setUser(null);
      }
    } catch (error) {
      console.error("Auth check failed:", error);
      setUser(null);
      setAdminUser(null);
    } finally {
      setLoading(false);
    }
  };

  const adminLogin = async (email, password) => {
    try {
      const response = await nodeApi.post(
        "/admin/login",
        { email, password },
        {
          withCredentials: false,
        }
      );

      const { token, user } = response.data;
      localStorage.setItem("adminToken", token);
      setAdminUser(user);

      console.log("Admin login successful:", user.email);
      return user;
    } catch (error) {
      console.error("Admin login failed:", error);
      throw error;
    }
  };

  const adminLogout = () => {
    localStorage.removeItem("adminToken");
    setAdminUser(null);
    console.log("Admin logged out");
  };

  const logout = async () => {
    try {
      await phpApi.get("/auth/logout.php");
      setUser(null);
      console.log("User logged out");
    } catch (error) {
      console.error("Logout failed:", error);
      // Force logout locally even if API call fails
      setUser(null);
    }
  };

  const updateBalance = (newBalance) => {
    setUser((prev) => (prev ? { ...prev, balance: newBalance } : null));
    console.log("Balance updated to:", newBalance);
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
    updateBalance,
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

import axios from "axios";

// PHP API client
export const phpApi = axios.create({
  baseURL: import.meta.env.VITE_API_PHP_URL || "http://localhost",
  withCredentials: true,
  headers: {
    "Content-Type": "application/json",
  },
});

// Node API client
export const nodeApi = axios.create({
  baseURL: import.meta.env.VITE_API_NODE_URL || "http://localhost",
  withCredentials: true,
  headers: {
    "Content-Type": "application/json",
  },
});

// REQUEST INTERCEPTORS
phpApi.interceptors.request.use(
  (config) => {
    if (import.meta.env.DEV) {
      console.log(`HP API: ${config.method.toUpperCase()} ${config.url}`);
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Node API - forward PHPSESSID + admin token
nodeApi.interceptors.request.use(
  (config) => {
    const cookies = document.cookie.split("; ");
    const phpSession = cookies.find((c) => c.startsWith("PHPSESSID="));
    if (phpSession) {
      const sessionId = phpSession.split("=")[1];
      config.headers["X-Session-Id"] = sessionId;
    }

    const token = localStorage.getItem("adminToken");
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }

    if (import.meta.env.DEV) {
      console.log(`Node API: ${config.method.toUpperCase()} ${config.url}`);
      console.log("Session:", phpSession ? "Yes" : "No");
      console.log("Admin Token:", token ? "Yes" : "No");
    }

    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// RESPONSE INTERCEPTORS
phpApi.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      const currentPath = window.location.pathname;
      if (
        !currentPath.includes("/login") &&
        !currentPath.includes("/register") &&
        !currentPath.includes("/admin")
      ) {
        console.warn("PHP Session expired, redirecting to login...");
        window.location.href = "/login.php";
      }
    }

    if (import.meta.env.DEV) {
      console.error("PHP API Error:", {
        url: error.config?.url,
        status: error.response?.status,
        message: error.response?.data?.error || error.message,
      });
    }

    return Promise.reject(error);
  }
);

nodeApi.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      const isAdminRoute = error.config?.url?.includes("/admin/");
      const isLoginRoute = error.config?.url?.includes("/admin/login");
      if (isAdminRoute && !isLoginRoute) {
        console.warn("Admin session expired, redirecting to admin login...");
        localStorage.removeItem("adminToken");
        window.location.href = "/admin/login";
      } else if (!isAdminRoute) {
        const currentPath = window.location.pathname;
        if (
          !currentPath.includes("/login") &&
          !currentPath.includes("/register")
        ) {
          console.warn("User session expired, redirecting to login...");
          window.location.href = "/login.php";
        }
      }
    }

    if (import.meta.env.DEV) {
      console.error("Node API Error:", {
        url: error.config?.url,
        status: error.response?.status,
        message: error.response?.data?.error || error.message,
      });
    }

    return Promise.reject(error);
  }
);

// HELPER FUNCTIONS
/**
 * Check authentication status
 * @returns {Promise<Object>} { authenticated: boolean, user?: Object }
 */
export const checkAuth = async () => {
  try {
    const response = await phpApi.get("/api/auth/validate-session.php");
    return response.data;
  } catch (error) {
    console.error("Auth check failed:", error);
    return { authenticated: false };
  }
};

/**
 * Get current user data
 * @returns {Promise<Object|null>} User object or null
 */
export const getCurrentUser = async () => {
  try {
    const authResponse = await checkAuth();
    if (authResponse.authenticated) {
      return authResponse.user;
    }
    return null;
  } catch (error) {
    console.error("Get user failed:", error);
    return null;
  }
};

/**
 * Check if user is admin
 * @returns {Promise<boolean>}
 */
export const isAdmin = async () => {
  try {
    const user = await getCurrentUser();
    return user?.role === "ADMIN";
  } catch (error) {
    return false;
  }
};

/**
 * Set admin token
 * @param {string} token
 */
export const setAdminToken = (token) => {
  localStorage.setItem("adminToken", token);
};

/**
 * Remove admin token
 */
export const removeAdminToken = () => {
  localStorage.removeItem("adminToken");
};

/**
 * Get admin token
 * @returns {string|null}
 */
export const getAdminToken = () => {
  return localStorage.getItem("adminToken");
};

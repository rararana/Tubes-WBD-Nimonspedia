import axios from "axios";

// PHP API client
export const phpApi = axios.create({
  baseURL: import.meta.env.VITE_API_PHP_URL || "/api/php",
  withCredentials: true,
  headers: {
    "Content-Type": "application/json",
  },
});

// Node API client
export const nodeApi = axios.create({
  baseURL: import.meta.env.VITE_API_NODE_URL || "/api/node",
  withCredentials: true,
  headers: {
    "Content-Type": "application/json",
  },
});

// Add admin token to Node API requests
nodeApi.interceptors.request.use((config) => {
  // Forward PHPSESSID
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

  return config;
});

// Handle 401 errors
const handle401 = (error) => {
  if (error.response?.status === 401) {
    // Don't redirect if it's the login endpoint itself
    if (
      error.config.url?.includes("/admin/") &&
      !error.config.url?.includes("/admin/login")
    ) {
      localStorage.removeItem("adminToken");
      window.location.href = "/admin/login";
    }
  }
  return Promise.reject(error);
};

phpApi.interceptors.response.use((response) => response, handle401);
nodeApi.interceptors.response.use((response) => response, handle401);

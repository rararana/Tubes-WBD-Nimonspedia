import { nodeApi } from "./api";

// ==================== User Management ====================

/**
 * Get all users with optional filtering and search
 * @param {Object} params - Query parameters
 * @param {string} params.role - Filter by role: 'BUYER', 'SELLER', or 'ADMIN'
 * @param {string} params.search - Search by name or email
 * @param {number} params.page - Page number (default: 1)
 * @param {number} params.limit - Items per page (default: 20)
 */
export const getUsers = async (params = {}) => {
  const response = await nodeApi.get("/admin/users", { params });
  return response.data;
};

// ==================== User Feature Flags ====================

/**
 * Get all feature flags for a specific user
 * @param {number} userId - User ID
 */
export const getUserFeatures = async (userId) => {
  const response = await nodeApi.get(`/admin/user/${userId}/features`);
  return response.data;
};

/**
 * Get feature flags (optionally filtered by user)
 * @param {number} userId - Optional user ID to filter
 */
export const getFeatureFlags = async (userId = null) => {
  const params = userId ? { userId } : {};
  const response = await nodeApi.get("/admin/feature-flags", { params });
  return response.data;
};

/**
 * Update feature access for a specific user
 * @param {Object} data - Feature access data
 * @param {number} data.userId - User ID
 * @param {string} data.featureName - Feature name: 'checkout_enabled', 'chat_enabled', or 'auction_enabled'
 * @param {boolean} data.isEnabled - Enable or disable the feature
 * @param {string} data.reason - Reason (required when disabling)
 */
export const updateFeatureAccess = async (data) => {
  const response = await nodeApi.post("/admin/feature-access", data);
  return response.data;
};

// ==================== Global Feature Flags ====================

/**
 * Get all global feature flags
 */
export const getGlobalFeatures = async () => {
  const response = await nodeApi.get("/admin/global-features");
  return response.data;
};

/**
 * Update a global feature flag
 * @param {Object} data - Global feature data
 * @param {string} data.featureName - Feature name: 'checkout_enabled', 'chat_enabled', or 'auction_enabled'
 * @param {boolean} data.isEnabled - Enable or disable the feature
 * @param {string} data.reason - Reason (required when disabling)
 */
export const updateGlobalFeature = async (data) => {
  const response = await nodeApi.post("/admin/global-features", data);
  return response.data;
};

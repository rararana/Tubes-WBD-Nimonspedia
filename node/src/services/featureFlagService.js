const { pool } = require("../config/database");

async function checkFeatureAccess(userId, featureName) {
  // Check global flag first (where user_id is NULL)
  const globalResult = await pool.query(
    `SELECT is_enabled FROM user_feature_access
     WHERE user_id IS NULL AND feature_name = $1
     ORDER BY updated_at DESC
     LIMIT 1`,
    [featureName]
  );

  // If global flag exists and is disabled, return false
  if (globalResult.rows.length > 0 && !globalResult.rows[0].is_enabled) {
    return false;
  }

  // Check user-specific flag
  const userResult = await pool.query(
    `SELECT is_enabled FROM user_feature_access
     WHERE user_id = $1 AND feature_name = $2
     ORDER BY updated_at DESC
     LIMIT 1`,
    [userId, featureName]
  );

  // If user-specific flag exists, use it; otherwise default to true
  if (userResult.rows.length > 0) {
    return userResult.rows[0].is_enabled;
  }

  // Default: feature is enabled
  return true;
}

async function setFeatureAccess(userId, featureName, isEnabled, reason = null) {
  await pool.query(
    `INSERT INTO user_feature_access (user_id, feature_name, is_enabled, reason)
     VALUES ($1, $2, $3, $4)`,
    [userId, featureName, isEnabled, reason]
  );
}

async function getFeatureFlags(userId = null) {
  let query;
  let params;

  if (userId) {
    query = `
      SELECT feature_name, is_enabled, reason, updated_at
      FROM user_feature_access
      WHERE user_id = $1 OR user_id IS NULL
      ORDER BY feature_name, user_id NULLS LAST, updated_at DESC`;
    params = [userId];
  } else {
    query = `
      SELECT feature_name, is_enabled, reason, updated_at
      FROM user_feature_access
      WHERE user_id IS NULL
      ORDER BY feature_name, updated_at DESC`;
    params = [];
  }

  const result = await pool.query(query, params);
  return result.rows;
}

module.exports = {
  checkFeatureAccess,
  setFeatureAccess,
  getFeatureFlags,
};

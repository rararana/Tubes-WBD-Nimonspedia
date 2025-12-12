import { useState, useEffect } from "react";

const API_BASE_URL = import.meta.env.VITE_NODE_API_URL || "http://localhost:3000";

/**
 * Hook for managing push notification preferences
 */
export function usePushSettings() {
  const [preferences, setPreferences] = useState({
    chat_enabled: true,
    auction_enabled: true,
    order_enabled: true,
  });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Fetch preferences from server
  const fetchPreferences = async () => {
    try {
      setLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/push/preferences`, {
        credentials: "include",
      });

      if (!response.ok) {
        throw new Error("Failed to fetch preferences");
      }

      const data = await response.json();
      setPreferences(data.preferences);
      setError(null);
    } catch (err) {
      console.error("[Push] Error fetching preferences:", err);
      setError(err.message);
    } finally {
      setLoading(false);
    }
  };

  // Update preferences on server
  const updatePreferences = async (newPreferences) => {
    try {
      setLoading(true);
      const response = await fetch(`${API_BASE_URL}/api/push/preferences`, {
        method: "PUT",
        headers: {
          "Content-Type": "application/json",
        },
        credentials: "include",
        body: JSON.stringify(newPreferences),
      });

      if (!response.ok) {
        throw new Error("Failed to update preferences");
      }

      setPreferences(newPreferences);
      setError(null);
      return true;
    } catch (err) {
      console.error("[Push] Error updating preferences:", err);
      setError(err.message);
      return false;
    } finally {
      setLoading(false);
    }
  };

  // Update individual preference
  const updatePreference = async (key, value) => {
    const newPreferences = {
      ...preferences,
      [key]: value,
    };
    return await updatePreferences(newPreferences);
  };

  useEffect(() => {
    fetchPreferences();
  }, []);

  return {
    preferences,
    loading,
    error,
    updatePreferences,
    updatePreference,
    refetch: fetchPreferences,
  };
}

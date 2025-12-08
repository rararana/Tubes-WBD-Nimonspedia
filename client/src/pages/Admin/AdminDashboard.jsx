import { useState, useEffect, useCallback } from "react";
import { useNavigate } from "react-router-dom";
import { useAuth } from "../../context/AuthContext";
import {
  getUsers,
  getUserFeatures,
  updateFeatureAccess,
  getGlobalFeatures,
  updateGlobalFeature,
} from "../../services/admin";
import "./AdminDashboard.css";

export default function AdminDashboard() {
  const { adminUser, adminLogout, isAdmin } = useAuth();
  const navigate = useNavigate();

  // User management state
  const [users, setUsers] = useState([]);
  const [search, setSearch] = useState("");
  const [roleFilter, setRoleFilter] = useState("");
  const [page, setPage] = useState(1);
  const [total, setTotal] = useState(0);
  const [limit] = useState(10);
  const [loading, setLoading] = useState(false);

  // User flags modal state
  const [selectedUser, setSelectedUser] = useState(null);
  const [userFeatures, setUserFeatures] = useState([]);
  const [featureChanges, setFeatureChanges] = useState({});
  const [userFlagReasons, setUserFlagReasons] = useState({}); // Store reasons per feature for user
  const [savingUserFlags, setSavingUserFlags] = useState(false);
  const [editingUserReasonFor, setEditingUserReasonFor] = useState(null); // Track which user feature reason is being edited

  // Global flags state
  const [globalFeatures, setGlobalFeatures] = useState([
    { featureName: "checkout_enabled", isEnabled: true, reason: null },
    { featureName: "chat_enabled", isEnabled: true, reason: null },
    { featureName: "auction_enabled", isEnabled: true, reason: null },
  ]);
  const [globalChanges, setGlobalChanges] = useState({});
  const [globalReasons, setGlobalReasons] = useState({}); // Store reasons per feature
  const [showGlobalConfirm, setShowGlobalConfirm] = useState(false);
  const [savingGlobalFlags, setSavingGlobalFlags] = useState(false);
  const [editingReasonFor, setEditingReasonFor] = useState(null); // Track which feature reason is being edited

  // Toast notification state
  const [toast, setToast] = useState(null);

  // Check admin authentication
  useEffect(() => {
    if (!isAdmin) {
      navigate("/admin/login");
    }
  }, [isAdmin, navigate]);

  // Fetch global features on mount
  useEffect(() => {
    fetchGlobalFeatures();
  }, []);

  // Fetch users with debounce
  useEffect(() => {
    const timer = setTimeout(() => {
      fetchUsers();
    }, 300);

    return () => clearTimeout(timer);
  }, [search, roleFilter, page]);

  const fetchGlobalFeatures = async () => {
    try {
      const data = await getGlobalFeatures();
      setGlobalFeatures(data.features);
    } catch (error) {
      showToast("Failed to fetch global features, using defaults", "error");
    }
  };

  const fetchUsers = async () => {
    setLoading(true);
    try {
      const data = await getUsers({ search, role: roleFilter, page, limit });
      setUsers(data.users);
      setTotal(data.total);
    } catch (error) {
      showToast("Failed to fetch users", "error");
    } finally {
      setLoading(false);
    }
  };

  const handleManageFlags = async (user) => {
    // Prevent managing admin users
    if (user.role === "ADMIN") {
      showToast("Cannot manage admin user features", "error");
      return;
    }

    setSelectedUser(user);
    setFeatureChanges({});
    setUserFlagReasons({});
    setEditingUserReasonFor(null);

    // Set default features in case API call fails or returns empty
    const defaultFeatures = [
      { featureName: "checkout_enabled", isEnabled: true, reason: null, updatedAt: null },
      { featureName: "chat_enabled", isEnabled: true, reason: null, updatedAt: null },
      { featureName: "auction_enabled", isEnabled: true, reason: null, updatedAt: null },
    ];

    try {
      console.log("called");
      const data = await getUserFeatures(user.user_id);
      console.log(data);
      // Use fetched features if available, otherwise use defaults
      setUserFeatures(data.features && data.features.length > 0 ? data.features : defaultFeatures);
    } catch (error) {
      // On error, set default features so user can still manage flags
      setUserFeatures(defaultFeatures);
      showToast(error.response?.data?.error || "Failed to fetch user features, using defaults", "error");
    }
  };

  const handleUserFeatureToggle = (featureName, currentValue) => {
    setFeatureChanges({
      ...featureChanges,
      [featureName]: !currentValue,
    });
  };

  const handleSaveUserFlags = async () => {
    const changedFeatures = Object.keys(featureChanges);
    const reasonsToUpdate = Object.keys(userFlagReasons);

    if (changedFeatures.length === 0 && reasonsToUpdate.length === 0) {
      setSelectedUser(null);
      return;
    }

    // Check if any feature is being disabled and reason is required
    const hasDisabled = changedFeatures.some((feature) => {
      const originalFeature = userFeatures.find((f) => f.featureName === feature);
      return featureChanges[feature] === false && originalFeature?.isEnabled !== false;
    });

    const hasReasonUpdates = reasonsToUpdate.length > 0;

    if (hasDisabled || hasReasonUpdates) {
      // Validate that all disabled features or reason updates have valid reasons
      const featuresToValidate = [
        ...new Set([...changedFeatures.filter((f) => featureChanges[f] === false), ...reasonsToUpdate]),
      ];

      for (const feature of featuresToValidate) {
        const reason = userFlagReasons[feature] || "";
        if (reason.trim().length < 10) {
          showToast(`Reason for ${feature.replace(/_/g, " ")} must be at least 10 characters`, "error");
          return;
        }
      }
    }

    setSavingUserFlags(true);
    try {
      // Handle toggle changes
      for (const featureName of changedFeatures) {
        await updateFeatureAccess({
          userId: selectedUser.user_id,
          featureName,
          isEnabled: featureChanges[featureName],
          reason: !featureChanges[featureName] ? userFlagReasons[featureName] : null,
        });
      }

      // Handle reason-only updates for already-disabled features
      const reasonOnlyUpdates = Object.keys(userFlagReasons).filter((f) => !featureChanges.hasOwnProperty(f));
      for (const featureName of reasonOnlyUpdates) {
        const feature = userFeatures.find((f) => f.featureName === featureName);
        if (feature && !feature.isEnabled) {
          await updateFeatureAccess({
            userId: selectedUser.user_id,
            featureName,
            isEnabled: false,
            reason: userFlagReasons[featureName],
          });
        }
      }

      showToast("User features updated successfully", "success");
      setSelectedUser(null);
      fetchUsers(); // Refresh user list
    } catch (error) {
      showToast(error.response?.data?.error || "Failed to update features", "error");
    } finally {
      setSavingUserFlags(false);
    }
  };

  const handleGlobalFeatureToggle = (featureName, currentValue) => {
    setGlobalChanges({
      ...globalChanges,
      [featureName]: !currentValue,
    });
  };

  const handleSaveGlobalFlags = () => {
    const changedFeatures = Object.keys(globalChanges);
    const reasonsToUpdate = Object.keys(globalReasons);

    if (changedFeatures.length === 0 && reasonsToUpdate.length === 0) {
      showToast("No changes to save", "info");
      return;
    }

    // Check if any feature is being disabled and needs a reason
    const hasDisabled = changedFeatures.some((feature) => globalChanges[feature] === false);
    const hasReasonUpdates = reasonsToUpdate.length > 0;

    if (hasDisabled || hasReasonUpdates) {
      // Validate that all disabled features or reason updates have valid reasons
      const featuresToValidate = [
        ...new Set([...changedFeatures.filter((f) => globalChanges[f] === false), ...reasonsToUpdate]),
      ];

      for (const feature of featuresToValidate) {
        const reason = globalReasons[feature] || "";
        if (reason.trim().length < 20) {
          showToast(`Reason for ${feature.replace(/_/g, " ")} must be at least 20 characters`, "error");
          return;
        }
      }
    }

    setShowGlobalConfirm(true);
  };

  const confirmGlobalFlagsSave = async () => {
    setSavingGlobalFlags(true);
    setShowGlobalConfirm(false);
    try {
      // Handle toggle changes
      for (const featureName of Object.keys(globalChanges)) {
        await updateGlobalFeature({
          featureName,
          isEnabled: globalChanges[featureName],
          reason: !globalChanges[featureName] ? globalReasons[featureName] : null,
        });
      }

      // Handle reason-only updates for already-disabled features
      const reasonOnlyUpdates = Object.keys(globalReasons).filter((f) => !globalChanges.hasOwnProperty(f));
      for (const featureName of reasonOnlyUpdates) {
        const feature = globalFeatures.find((f) => f.featureName === featureName);
        if (feature && !feature.isEnabled) {
          await updateGlobalFeature({
            featureName,
            isEnabled: false,
            reason: globalReasons[featureName],
          });
        }
      }

      showToast("Global features updated successfully", "success");
      setGlobalChanges({});
      setGlobalReasons({});
      setEditingReasonFor(null);
      await fetchGlobalFeatures(); // Refresh to show updated data
    } catch (error) {
      showToast(error.response?.data?.error || "Failed to update global features", "error");
    } finally {
      setSavingGlobalFlags(false);
    }
  };

  const showToast = (message, type = "info") => {
    setToast({ message, type });
    setTimeout(() => setToast(null), 3000);
  };

  const handleLogout = () => {
    adminLogout();
    navigate("/admin/login");
  };

  const totalPages = Math.ceil(total / limit);

  const getFeatureDisplayValue = (featureName, originalFeatures, changes) => {
    if (changes.hasOwnProperty(featureName)) {
      return changes[featureName];
    }
    const feature = originalFeatures.find((f) => f.featureName === featureName);
    return feature?.isEnabled ?? true;
  };

  return (
    <div className="admin-dashboard">
      {/* Header */}
      <header className="admin-header">
        <div className="admin-header-content">
          <h1>Admin Dashboard</h1>
          <div className="admin-header-right">
            <span className="admin-info">
              {adminUser?.name} ({adminUser?.email})
            </span>
            <button onClick={handleLogout} className="btn-logout">
              Logout
            </button>
          </div>
        </div>
      </header>

      <div className="admin-container">
        {/* Global Feature Flags Section */}
        <section className="global-flags-section">
          <h2>Global Feature Flags</h2>
          <div className="warning-banner">⚠️ Warning: Changes will affect all users system-wide</div>

          <div className="global-flags-grid">
            {globalFeatures.map((feature) => {
              const currentValue = getFeatureDisplayValue(feature.featureName, globalFeatures, globalChanges);
              const isEditingReason = editingReasonFor === feature.featureName;
              return (
                <div key={feature.featureName} className="global-flag-card">
                  <div className="flag-header">
                    <span className="flag-name">{feature.featureName.replace(/_/g, " ").toUpperCase()}</span>
                    <div className={`flag-status ${currentValue ? "enabled" : "disabled"}`}>
                      {currentValue ? "✓ Enabled" : "✗ Disabled"}
                    </div>
                  </div>
                  <label className="toggle-switch">
                    <input
                      type="checkbox"
                      checked={currentValue}
                      onChange={() => handleGlobalFeatureToggle(feature.featureName, currentValue)}
                    />
                    <span className="toggle-slider"></span>
                  </label>
                  {!currentValue && (
                    <div className="flag-reason">
                      {isEditingReason ? (
                        <div className="reason-edit">
                          <textarea
                            value={globalReasons[feature.featureName] || feature.reason || ""}
                            onChange={(e) =>
                              setGlobalReasons({ ...globalReasons, [feature.featureName]: e.target.value })
                            }
                            placeholder="Enter reason (min 20 characters)..."
                            rows="2"
                            className="reason-textarea-small"
                          />
                          <div className="reason-edit-buttons">
                            <button
                              onClick={async () => {
                                const reason = globalReasons[feature.featureName] || "";
                                if (reason.trim().length < 20) {
                                  showToast("Reason must be at least 20 characters", "error");
                                  return;
                                }
                                setSavingGlobalFlags(true);
                                try {
                                  await updateGlobalFeature({
                                    featureName: feature.featureName,
                                    isEnabled: false,
                                    reason: reason,
                                  });
                                  showToast("Reason updated successfully", "success");
                                  setEditingReasonFor(null);
                                  setGlobalReasons({});
                                  await fetchGlobalFeatures();
                                } catch (error) {
                                  showToast(error.response?.data?.error || "Failed to update reason", "error");
                                } finally {
                                  setSavingGlobalFlags(false);
                                }
                              }}
                              className="btn-small btn-save"
                              disabled={savingGlobalFlags}
                            >
                              {savingGlobalFlags ? "Saving..." : "Save"}
                            </button>
                            <button
                              onClick={() => {
                                setEditingReasonFor(null);
                                setGlobalReasons((prev) => {
                                  const newReasons = { ...prev };
                                  delete newReasons[feature.featureName];
                                  return newReasons;
                                });
                              }}
                              className="btn-small btn-cancel"
                              disabled={savingGlobalFlags}
                            >
                              Cancel
                            </button>
                          </div>
                        </div>
                      ) : (
                        <>
                          <strong>Reason:</strong> {feature.reason || "No reason provided"}
                          <button
                            onClick={() => {
                              setEditingReasonFor(feature.featureName);
                              setGlobalReasons({ ...globalReasons, [feature.featureName]: feature.reason || "" });
                            }}
                            className="btn-edit-reason"
                          >
                            Edit Reason
                          </button>
                        </>
                      )}
                    </div>
                  )}
                </div>
              );
            })}
          </div>

          {(Object.keys(globalChanges).length > 0 || Object.keys(globalReasons).length > 0) && (
            <div className="global-changes-section">
              {Object.keys(globalChanges)
                .filter((f) => globalChanges[f] === false)
                .map((featureName) => (
                  <div key={featureName} className="form-group">
                    <label>Reason for disabling {featureName.replace(/_/g, " ")} (min 20 characters) *</label>
                    <textarea
                      value={globalReasons[featureName] || ""}
                      onChange={(e) => setGlobalReasons({ ...globalReasons, [featureName]: e.target.value })}
                      placeholder="Explain why you are disabling this feature..."
                      rows="3"
                      className="reason-textarea"
                    />
                  </div>
                ))}
              {Object.keys(globalReasons).filter((f) => !globalChanges.hasOwnProperty(f)).length > 0 && (
                <div className="info-message">
                  📝 You have {Object.keys(globalReasons).filter((f) => !globalChanges.hasOwnProperty(f)).length} reason
                  update(s) pending
                </div>
              )}
              <button onClick={handleSaveGlobalFlags} className="btn-primary" disabled={savingGlobalFlags}>
                {savingGlobalFlags ? "Saving..." : "Save Global Changes"}
              </button>
            </div>
          )}
        </section>

        {/* User Management Section */}
        <section className="user-management-section">
          <h2>User Management</h2>

          {/* Search and Filters */}
          <div className="search-filters">
            <input
              type="text"
              placeholder="Search by name or email..."
              value={search}
              onChange={(e) => {
                setSearch(e.target.value);
                setPage(1);
              }}
              className="search-input"
            />
            <select
              value={roleFilter}
              onChange={(e) => {
                setRoleFilter(e.target.value);
                setPage(1);
              }}
              className="role-filter"
            >
              <option value="">All Roles</option>
              <option value="BUYER">Buyer</option>
              <option value="SELLER">Seller</option>
            </select>
          </div>

          {/* Users Table */}
          {loading ? (
            <div className="loading-state">Loading users...</div>
          ) : users.length === 0 ? (
            <div className="empty-state">No users found</div>
          ) : (
            <div className="table-container">
              <table className="users-table">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Balance</th>
                    <th>Registered</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {users.map((user) => (
                    <tr key={user.user_id}>
                      <td>{user.user_id}</td>
                      <td>{user.name}</td>
                      <td>{user.email}</td>
                      <td>
                        <span className={`role-badge role-${user.role.toLowerCase()}`}>{user.role}</span>
                      </td>
                      <td>Rp {user.balance.toLocaleString()}</td>
                      <td>{new Date(user.created_at).toLocaleDateString()}</td>
                      <td>
                        <button onClick={() => handleManageFlags(user)} className="btn-manage">
                          Kelola Flags
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {/* Pagination */}
          {totalPages > 1 && (
            <div className="pagination">
              <button onClick={() => setPage((p) => Math.max(1, p - 1))} disabled={page === 1} className="btn-page">
                Previous
              </button>
              <span className="page-info">
                Page {page} of {totalPages}
              </span>
              <button
                onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
                disabled={page === totalPages}
                className="btn-page"
              >
                Next
              </button>
            </div>
          )}
        </section>
      </div>

      {/* User Flags Modal */}
      {selectedUser && (
        <div className="modal-overlay" onClick={() => !savingUserFlags && setSelectedUser(null)}>
          <div className="modal-content" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>Manage Feature Flags - {selectedUser.name}</h3>
              <button onClick={() => setSelectedUser(null)} className="modal-close" disabled={savingUserFlags}>
                ×
              </button>
            </div>
            <div className="modal-body">
              <p className="user-info">
                {selectedUser.email} ({selectedUser.role})
              </p>

              <div className="features-list">
                {userFeatures.map((feature) => {
                  const currentValue = getFeatureDisplayValue(feature.featureName, userFeatures, featureChanges);
                  const isEditingReason = editingUserReasonFor === feature.featureName;
                  return (
                    <div key={feature.featureName} className="feature-item">
                      <label className="feature-checkbox">
                        <input
                          type="checkbox"
                          checked={currentValue}
                          onChange={() => handleUserFeatureToggle(feature.featureName, currentValue)}
                        />
                        <span className={`feature-label ${!currentValue ? "disabled" : ""}`}>
                          {feature.featureName.replace(/_/g, " ").toUpperCase()}
                        </span>
                      </label>
                      {!currentValue && (
                        <div className="current-reason">
                          {isEditingReason ? (
                            <div className="reason-edit">
                              <textarea
                                value={userFlagReasons[feature.featureName] || feature.reason || ""}
                                onChange={(e) =>
                                  setUserFlagReasons({ ...userFlagReasons, [feature.featureName]: e.target.value })
                                }
                                placeholder="Enter reason (min 10 characters)..."
                                rows="2"
                                className="reason-textarea-small"
                              />
                              <div className="reason-edit-buttons">
                                <button
                                  onClick={async () => {
                                    const reason = userFlagReasons[feature.featureName] || "";
                                    if (reason.trim().length < 10) {
                                      showToast("Reason must be at least 10 characters", "error");
                                      return;
                                    }
                                    setSavingUserFlags(true);
                                    try {
                                      await updateFeatureAccess({
                                        userId: selectedUser.user_id,
                                        featureName: feature.featureName,
                                        isEnabled: false,
                                        reason: reason,
                                      });
                                      showToast("Reason updated successfully", "success");
                                      setEditingUserReasonFor(null);
                                      setUserFlagReasons({});
                                      // Refresh user features
                                      const data = await getUserFeatures(selectedUser.user_id);
                                      setUserFeatures(data.features);
                                    } catch (error) {
                                      showToast(error.response?.data?.error || "Failed to update reason", "error");
                                    } finally {
                                      setSavingUserFlags(false);
                                    }
                                  }}
                                  className="btn-small btn-save"
                                  disabled={savingUserFlags}
                                >
                                  {savingUserFlags ? "Saving..." : "Save"}
                                </button>
                                <button
                                  onClick={() => {
                                    setEditingUserReasonFor(null);
                                    setUserFlagReasons((prev) => {
                                      const newReasons = { ...prev };
                                      delete newReasons[feature.featureName];
                                      return newReasons;
                                    });
                                  }}
                                  className="btn-small btn-cancel"
                                  disabled={savingUserFlags}
                                >
                                  Cancel
                                </button>
                              </div>
                            </div>
                          ) : (
                            <>
                              <strong>Current reason:</strong> {feature.reason || "No reason provided"}
                              <button
                                onClick={() => {
                                  setEditingUserReasonFor(feature.featureName);
                                  setUserFlagReasons({
                                    ...userFlagReasons,
                                    [feature.featureName]: feature.reason || "",
                                  });
                                }}
                                className="btn-edit-reason"
                              >
                                Edit Reason
                              </button>
                            </>
                          )}
                        </div>
                      )}
                    </div>
                  );
                })}
              </div>

              {Object.keys(featureChanges)
                .filter((f) => featureChanges[f] === false)
                .map((featureName) => (
                  <div key={featureName} className="form-group">
                    <label>Reason for disabling {featureName.replace(/_/g, " ")} (min 10 characters) *</label>
                    <textarea
                      value={userFlagReasons[featureName] || ""}
                      onChange={(e) => setUserFlagReasons({ ...userFlagReasons, [featureName]: e.target.value })}
                      placeholder="Explain why you are disabling this feature for this user..."
                      rows="3"
                      className="reason-textarea"
                    />
                  </div>
                ))}
              {Object.keys(userFlagReasons).filter((f) => !featureChanges.hasOwnProperty(f)).length > 0 && (
                <div className="info-message">
                  📝 You have {Object.keys(userFlagReasons).filter((f) => !featureChanges.hasOwnProperty(f)).length}{" "}
                  reason update(s) pending
                </div>
              )}
            </div>
            <div className="modal-footer">
              <button onClick={() => setSelectedUser(null)} className="btn-secondary" disabled={savingUserFlags}>
                Cancel
              </button>
              <button onClick={handleSaveUserFlags} className="btn-primary" disabled={savingUserFlags}>
                {savingUserFlags ? "Saving..." : "Save Changes"}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Global Confirmation Modal */}
      {showGlobalConfirm && (
        <div className="modal-overlay" onClick={() => setShowGlobalConfirm(false)}>
          <div className="modal-content confirmation-modal" onClick={(e) => e.stopPropagation()}>
            <div className="modal-header">
              <h3>⚠️ Confirm Global Changes</h3>
            </div>
            <div className="modal-body">
              <p>Are you sure you want to apply these changes to all users?</p>
              <ul className="changes-list">
                {Object.entries(globalChanges).map(([feature, enabled]) => (
                  <li key={feature}>
                    {feature.replace(/_/g, " ").toUpperCase()}: {enabled ? "Enable" : "Disable"}
                  </li>
                ))}
                {Object.keys(globalReasons)
                  .filter((f) => !globalChanges.hasOwnProperty(f))
                  .map((feature) => (
                    <li key={feature}>{feature.replace(/_/g, " ").toUpperCase()}: Update reason</li>
                  ))}
              </ul>
            </div>
            <div className="modal-footer">
              <button onClick={() => setShowGlobalConfirm(false)} className="btn-secondary">
                Cancel
              </button>
              <button onClick={confirmGlobalFlagsSave} className="btn-danger">
                Confirm Changes
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Toast Notification */}
      {toast && <div className={`toast toast-${toast.type}`}>{toast.message}</div>}
    </div>
  );
}

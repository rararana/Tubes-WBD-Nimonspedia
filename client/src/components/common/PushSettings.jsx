import { useState, useEffect } from "react";
import { usePushSettings } from "../../hooks/usePushSettings";
import { setupPushNotifications, isPushSupported } from "../../utils/pushNotifications";
import "./PushSettings.css";

export default function PushSettings() {
  const { preferences, loading, updatePreference } = usePushSettings();
  const [notificationPermission, setNotificationPermission] = useState("default");
  const [isSettingUp, setIsSettingUp] = useState(false);
  const [setupMessage, setSetupMessage] = useState("");

  useEffect(() => {
    if ("Notification" in window) {
      setNotificationPermission(Notification.permission);
    }
  }, []);

  const handleEnableNotifications = async () => {
    setIsSettingUp(true);
    setSetupMessage("");

    try {
      const success = await setupPushNotifications();

      if (success) {
        setNotificationPermission("granted");
        setSetupMessage("✓ Notifikasi berhasil diaktifkan!");
      } else {
        setSetupMessage("⚠ Gagal mengaktifkan notifikasi. Cek izin browser Anda.");
      }
    } catch (error) {
      console.error("Error setting up push:", error);
      setSetupMessage("✗ Terjadi kesalahan saat mengaktifkan notifikasi.");
    } finally {
      setIsSettingUp(false);
    }
  };

  const handleTogglePreference = async (key, currentValue) => {
    const success = await updatePreference(key, !currentValue);
    if (!success) {
      alert("Gagal mengubah preferensi notifikasi");
    }
  };

  if (!isPushSupported()) {
    return (
      <div className="push-settings">
        <h3>🔔 Notifikasi Push</h3>
        <div className="push-not-supported">
          <p>⚠️ Browser Anda tidak mendukung push notification.</p>
          <p>Gunakan browser modern seperti Chrome, Firefox, atau Edge.</p>
        </div>
      </div>
    );
  }

  return (
    <div className="push-settings">
      <h3>🔔 Pengaturan Notifikasi Push</h3>

      {notificationPermission === "default" && (
        <div className="push-setup">
          <p>Aktifkan notifikasi untuk mendapatkan update real-time tentang:</p>
          <ul>
            <li>Pesan chat baru</li>
            <li>Status lelang (outbid, menang, akan berakhir)</li>
            <li>Perubahan status pesanan</li>
          </ul>
          <button onClick={handleEnableNotifications} disabled={isSettingUp} className="btn-primary">
            {isSettingUp ? "Mengaktifkan..." : "🔔 Aktifkan Notifikasi"}
          </button>
          {setupMessage && <div className="setup-message">{setupMessage}</div>}
        </div>
      )}

      {notificationPermission === "denied" && (
        <div className="push-denied">
          <p>❌ Notifikasi diblokir oleh browser Anda.</p>
          <p>Untuk mengaktifkan:</p>
          <ol>
            <li>Klik ikon kunci/info di address bar</li>
            <li>Ubah pengaturan "Notifications" menjadi "Allow"</li>
            <li>Reload halaman ini</li>
          </ol>
        </div>
      )}

      {notificationPermission === "granted" && (
        <div className="push-preferences">
          <div className="preference-status">
            <span className="status-badge success">✓ Notifikasi Aktif</span>
          </div>

          {setupMessage && <div className="setup-message success">{setupMessage}</div>}

          <p className="preference-description">
            Pilih jenis notifikasi yang ingin Anda terima:
          </p>

          {loading ? (
            <div className="loading">Memuat preferensi...</div>
          ) : (
            <div className="preference-list">
              <label className="preference-item">
                <input
                  type="checkbox"
                  checked={preferences.chat_enabled}
                  onChange={() => handleTogglePreference("chat_enabled", preferences.chat_enabled)}
                />
                <div className="preference-info">
                  <span className="preference-title">💬 Notifikasi Chat</span>
                  <span className="preference-desc">Dapatkan notifikasi saat ada pesan baru</span>
                </div>
              </label>

              <label className="preference-item">
                <input
                  type="checkbox"
                  checked={preferences.auction_enabled}
                  onChange={() =>
                    handleTogglePreference("auction_enabled", preferences.auction_enabled)
                  }
                />
                <div className="preference-info">
                  <span className="preference-title">🔨 Notifikasi Lelang</span>
                  <span className="preference-desc">
                    Update tentang bid, kemenangan, dan lelang akan berakhir
                  </span>
                </div>
              </label>

              <label className="preference-item">
                <input
                  type="checkbox"
                  checked={preferences.order_enabled}
                  onChange={() => handleTogglePreference("order_enabled", preferences.order_enabled)}
                />
                <div className="preference-info">
                  <span className="preference-title">📦 Notifikasi Pesanan</span>
                  <span className="preference-desc">
                    Update status pesanan (disetujui, dikirim, diterima)
                  </span>
                </div>
              </label>
            </div>
          )}

          <div className="push-info">
            <p>
              💡 <strong>Tip:</strong> Notifikasi akan tetap dikirim walaupun tab browser tidak
              aktif!
            </p>
          </div>
        </div>
      )}
    </div>
  );
}

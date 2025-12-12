<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication BEFORE including header
require_once __DIR__ . '/utils/auth.php';
requireAuth();

$pageTitle = 'Profile';
$pageCSS = ['profile'];
require_once __DIR__ . '/components/header.php';

$user = getCurrentUser();
?>

<html>
    <div class="page-container">
        <h2 class="page-title">Pengaturan</h2>
        <?php if ($user['role'] === 'BUYER'): ?>
        <div class="profile-tabs">
            <a href="profile.php" class="tab-item">Profil Saya</a>
            <a href="reset-password.php" class="tab-item">Ubah Password</a>
            <a href="set-notification.php" class="tab-item active">Atur Notifikasi</a>
        </div>
        <?php endif; ?>
        <div class="profile-layout">
            <div class="profile-card role-<?= strtolower($user['role'])?>">
                <h3>🔔 Pengaturan Notifikasi Push</h3>
                
                <!-- Push Notification Status -->
                <div id="push-status-container" class="profile-content">
                    <div class="loading-state" id="loading-state">
                        <p>⏳ Memuat pengaturan notifikasi...</p>
                    </div>
                    
                    <!-- Not supported -->
                    <div class="push-not-supported" id="not-supported" style="display: none;">
                        <p>Browser Anda tidak mendukung push notification.</p>
                        <p>Gunakan browser modern seperti Chrome, Firefox, atau Edge.</p>
                    </div>
                    
                    <!-- Need permission -->
                    <div class="push-setup" id="need-permission" style="display: none;">
                        <p>Aktifkan notifikasi untuk mendapatkan update real-time tentang:</p>
                        <ul style="text-align: left; max-width: 400px; margin: 16px auto 24px;">
                            <li>Pesan chat baru</li>
                            <li>Status lelang (outbid, menang, akan berakhir)</li>
                            <li>Perubahan status pesanan</li>
                        </ul>
                        <button onclick="enablePushNotifications()" id="enable-btn" class="btn-primary" style="padding: 12px 32px; font-size: 16px;">
                            🔔 Aktifkan Notifikasi
                        </button>
                        <div id="setup-message" style="margin-top: 16px;"></div>
                    </div>
                    
                    <!-- Permission denied -->
                    <div class="push-denied" id="permission-denied" style="display: none; background: #f8d7da; border: 1px solid #f5c6cb; border-radius: 6px; padding: 16px; color: #721c24;">
                        <p>❌ Notifikasi diblokir oleh browser Anda.</p>
                        <p>Untuk mengaktifkan:</p>
                        <ol style="margin: 12px 0; padding-left: 20px;">
                            <li>Klik ikon kunci/info di address bar</li>
                            <li>Ubah pengaturan "Notifications" menjadi "Allow"</li>
                            <li>Reload halaman ini</li>
                        </ol>
                    </div>
                    
                    <!-- Permission granted - show preferences -->
                    <div class="notification-list" id="notification-preferences" style="display: none;">
                        <div class="preference-status" style="margin-bottom: 16px;">
                            <span class="status-badge success" style="background: #d4edda; color: #155724; padding: 6px 16px; border-radius: 20px; font-size: 14px;">✓ Notifikasi Aktif</span>
                        </div>
                        
                        <p style="color: #666; margin-bottom: 16px; font-size: 14px;">
                            Pilih jenis notifikasi yang ingin Anda terima:
                        </p>
                        
                        <div class="notification-item">
                            <div class="notif-info">
                                <h4>💬 Notifikasi Chat</h4>
                                <p>Dapatkan notifikasi saat ada pesan baru</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="chat_enabled" onchange="updatePreference('chat_enabled', this.checked)">
                                <span class="slider round"></span>
                            </label>
                        </div>
                        <div class="notification-item">
                            <div class="notif-info">
                                <h4>🔨 Notifikasi Lelang</h4>
                                <p>Update tentang bid, kemenangan, dan lelang akan berakhir</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="auction_enabled" onchange="updatePreference('auction_enabled', this.checked)">
                                <span class="slider round"></span>
                            </label>
                        </div>
                        <div class="notification-item">
                            <div class="notif-info">
                                <h4>📦 Notifikasi Pesanan</h4>
                                <p>Update status pesanan (disetujui, dikirim, diterima)</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" id="order_enabled" onchange="updatePreference('order_enabled', this.checked)">
                                <span class="slider round"></span>
                            </label>
                        </div>
                        
                        <div class="push-info" style="margin-top: 24px; padding: 16px; background: #e3f2fd; border-left: 4px solid #2196f3; border-radius: 4px;">
                            <p style="margin: 0; color: #0d47a1; font-size: 14px;">
                                💡 <strong>Tip:</strong> Notifikasi akan tetap dikirim walaupun tab browser tidak aktif!
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</html>

<?php
$additionalJS = ['/public/js/main.js', '/public/js/notification.js'];
require_once __DIR__ . '/components/footer.php';
?>
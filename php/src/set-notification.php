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
                <h3>Pengaturan Notifikasi</h3>
                <div class="profile-content">
                    <div class="notification-list">
                        <div class="notification-item">
                            <div class="notif-info">
                                <h4>Notifikasi Chat</h4>
                                <p>Info pesan masuk dari penjual/pembeli</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" onchange="toggleChanged(this)">
                                <span class="slider round"></span>
                            </label>
                        </div>
                        <div class="notification-item">
                            <div class="notif-info">
                                <h4>Notifikasi Lelang</h4>
                                <p>Update status lelang dan tawaran baru</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" onchange="toggleChanged(this)">
                                <span class="slider round"></span>
                            </label>
                        </div>
                        <div class="notification-item">
                            <div class="notif-info">
                                <h4>Notifikasi Pesanan</h4>
                                <p>Status pembayaran dan pengiriman barang</p>
                            </div>
                            <label class="switch">
                                <input type="checkbox" onchange="toggleChanged(this)">
                                <span class="slider round"></span>
                            </label>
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
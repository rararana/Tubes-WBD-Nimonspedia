<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication BEFORE including header
require_once __DIR__ . '/utils/auth.php';
requireAuth();

// Now safe to set page variables and include header
$pageTitle = 'Profile';
$pageCSS = ['profile'];
require_once __DIR__ . '/components/header.php';

$user = getCurrentUser();
?>

<html>
    <div class="page-container">
    <h2 class="page-title">Profil Saya</h2>
        <?php if ($user['role'] === 'BUYER'): ?>
        <div class="profile-tabs">
            <a href="profile.php" class="tab-item active">Profil Saya</a>
            <a href="reset-password.php" class="tab-item">Ubah Password</a>
            <a href="set-notification.php" class="tab-item">Atur Notifikasi</a>
        </div>
        <?php endif; ?>
        <div class="profile-layout">
            <div class="profile-card">
                <h3>Informasi Profil</h3>
                <form id="profile-form" method="POST" action="/api/user/update-profile.php">
                    <div class="form-group">
                        <label for="name">Nama Lengkap</label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" readonly disabled>
                    </div>

                    <div class="form-group">
                        <label for="address">Alamat</label>
                        <textarea id="address" name="address" rows="4"><?= htmlspecialchars($user['address']) ?></textarea>
                    </div>

                    <div class="form-actions">
                        <a href="/reset-password.php" class="link-to-password">Ubah Password?</a>
                        <button type="submit" class="btn btn-primary" id="save-profile-btn">
                            <span class="btn-text">Simpan Perubahan</span>
                            <div class="loading-spinner"></div>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="confirmation-modal" class="modal">
        <div class="modal-content">
            <p id="modal-message">Anda yakin ingin menyimpan perubahan?</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" id="confirm-no-btn">Batal</button>
                <button type="button" class="btn btn-primary" id="confirm-yes-btn">Ya, Simpan</button>
            </div>
        </div>
    </div>
    <div id="toast-container"></div>
</html>

<?php
$additionalJS = ['/public/js/main.js', '/public/js/update-profile.js'];
require_once __DIR__ . '/components/footer.php';
?>
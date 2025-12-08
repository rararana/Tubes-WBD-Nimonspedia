<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication BEFORE including header
require_once __DIR__ . '/utils/auth.php';
requireRole('BUYER');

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
            <a href="profile.php" class="tab-item">Profil Saya</a>
            <a href="reset-password.php" class="tab-item active">Ubah Password</a>
            <a href="set-notification.php" class="tab-item">Atur Notifikasi</a>
        </div>
        <?php endif; ?>
        <div class="profile-layout">
            <div class="profile-card" id="password-section">
                <h3>Ubah Password</h3>
                <form id="password-form" method="POST" action="/api/user/update-password.php">
                    <div class="form-group">
                        <label for="old-password">Password Lama</label>
                        <div class="password-wrapper">
                            <input type="password" id="old-password" name="old_password" required autocomplete="current-password">
                            <button type="button" class="toggle-password" aria-label="Tampilkan password">👁️</button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="new-password">Password Baru</label>
                        <div class="password-wrapper">
                            <input type="password" id="new-password" name="new_password" required autocomplete="new-password">
                            <button type="button" class="toggle-password" aria-label="Tampilkan password">👁️</button>
                        </div>
                        
                        <div class="password-rules" id="password-rules">
                            <p>Minimal 8 karakter, harus mengandung:</p>
                            <ul>
                                <li id="rule-length">8 karakter</li>
                                <li id="rule-lower">1 huruf kecil</li>
                                <li id="rule-upper">1 huruf besar</li>
                                <li id="rule-number">1 angka</li>
                                <li id="rule-symbol">1 simbol</li>
                            </ul>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm-password">Konfirmasi Password Baru</label>
                        <div class="password-wrapper">
                            <input type="password" id="confirm-password" name="confirm_password" required autocomplete="new-password">
                            <button type="button" class="toggle-password" aria-label="Tampilkan password">👁️</button>
                        </div>
                        <div class="error-message" id="password-match-error"></div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" id="save-password-btn">
                            <span class="btn-text">Ubah Password</span>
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
$additionalJS = ['/public/js/main.js', '/public/js/update-password.js'];
require_once __DIR__ . '/components/footer.php';
?>
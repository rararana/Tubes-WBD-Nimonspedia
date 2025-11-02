<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication BEFORE including header
require_once __DIR__ . '/utils/auth.php';
requireRole('BUYER');

// Now safe to set page variables and include header
$pageTitle = 'Checkout';
$pageCSS = ['checkout'];
require_once __DIR__ . '/components/header.php';

$user = getCurrentUser();
?>

<main>
    <div class="checkout-container">
        <div class="checkout-header">
            <h1>💳 Checkout</h1>
            <p>Selesaikan pembelian Anda</p>
        </div>

        <div id="alert-message" class="alert"></div>

        <div id="loading-state" class="loading-state">
            <div class="spinner"></div>
            <p>Memuat data checkout...</p>
        </div>

        <div id="checkout-content" class="checkout-content" style="display: none;">
            <!-- Left Column: Order Summary -->
            <div class="checkout-main">
                <!-- Shipping Address -->
                <div class="checkout-section">
                    <div class="section-header">
                        <h2>📍 Alamat Pengiriman</h2>
                        <button class="btn-edit" onclick="window.checkoutManager.toggleAddressEdit()">Edit</button>
                    </div>
                    <div id="address-display" class="address-display">
                        <p class="address-name"><?= htmlspecialchars($user['name']) ?></p>
                        <p class="address-text"><?= nl2br(htmlspecialchars($user['address'])) ?></p>
                    </div>
                    <div id="address-edit" class="address-edit" style="display: none;">
                        <textarea id="shipping-address" rows="4" placeholder="Masukkan alamat lengkap pengiriman..."><?= htmlspecialchars($user['address']) ?></textarea>
                        <div class="address-actions">
                            <button class="btn-cancel-edit" onclick="window.checkoutManager.toggleAddressEdit()">Batal</button>
                            <button class="btn-save-edit" onclick="window.checkoutManager.saveAddress()">Simpan</button>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="checkout-section">
                    <h2>🛍️ Ringkasan Pesanan</h2>
                    <div id="order-items">
                        <!-- Order items will be loaded here -->
                    </div>
                </div>
            </div>

            <!-- Right Column: Payment Summary -->
            <div class="checkout-sidebar">
                <!-- Balance Info -->
                <div class="balance-card">
                    <h3>💰 Informasi Saldo</h3>
                    <div class="balance-row">
                        <span>Saldo Saat Ini:</span>
                        <strong id="current-balance">Rp <?= number_format($user['balance'], 0, ',', '.') ?></strong>
                    </div>
                    <div class="balance-row">
                        <span>Total Belanja:</span>
                        <strong id="total-payment" class="text-primary">Rp 0</strong>
                    </div>
                    <div class="balance-divider"></div>
                    <div class="balance-row">
                        <span>Saldo Setelah Checkout:</span>
                        <strong id="balance-after" class="text-success">Rp <?= number_format($user['balance'], 0, ',', '.') ?></strong>
                    </div>
                    <div id="insufficient-balance-warning" class="balance-warning" style="display: none;">
                        ⚠️ Saldo tidak mencukupi!
                        <button class="btn-topup-link" id="openTopupModal">Top-up Balance</button>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="summary-card">
                    <h3>📋 Ringkasan Pembayaran</h3>
                    <div id="store-summaries">
                        <!-- Store summaries will be loaded here -->
                    </div>
                    <div class="summary-divider"></div>
                    <div class="summary-row grand-total">
                        <span>Total Keseluruhan:</span>
                        <strong id="grand-total">Rp 0</strong>
                    </div>
                    <button class="btn-checkout" id="btn-process-checkout" disabled>
                        <span id="checkout-btn-text">Proses Checkout</span>
                    </button>
                    <p class="checkout-note">Dengan melanjutkan, Anda menyetujui untuk melakukan pembelian</p>
                </div>
            </div>
        </div>

        <div id="empty-checkout" class="empty-checkout" style="display: none;">
            <div class="empty-icon">🛒</div>
            <h2>Tidak Ada Item untuk Checkout</h2>
            <p>Silakan tambahkan produk ke keranjang terlebih dahulu</p>
            <a href="/cart.php" class="btn-back-cart">Kembali ke Keranjang</a>
        </div>
    </div>
</main>

<!-- Checkout Confirmation Modal -->
<div id="checkout-modal" class="modal">
    <div class="modal-content">
        <h3>Konfirmasi Checkout</h3>
        <div id="checkout-modal-body">
            <p>Apakah Anda yakin ingin melanjutkan checkout?</p>
            <div class="modal-summary">
                <div class="modal-summary-row">
                    <span>Total Item:</span>
                    <strong id="modal-total-items">0</strong>
                </div>
                <div class="modal-summary-row">
                    <span>Total Pembayaran:</span>
                    <strong id="modal-total-payment" class="text-primary">Rp 0</strong>
                </div>
                <div class="modal-summary-row">
                    <span>Jumlah Toko:</span>
                    <strong id="modal-total-stores">0</strong>
                </div>
            </div>
            <p class="modal-note">Order akan dibuat terpisah untuk setiap toko dan menunggu persetujuan seller.</p>
        </div>
        <div class="modal-actions">
            <button class="btn-cancel" onclick="window.checkoutManager.closeCheckoutModal()">Batal</button>
            <button class="btn-confirm" onclick="window.checkoutManager.confirmCheckout()">Ya, Checkout</button>
        </div>
    </div>
</div>

<!-- Processing Modal -->
<div id="processing-modal" class="modal" data-backdrop="static">
    <div class="modal-content">
        <div class="processing-content">
            <div class="spinner"></div>
            <h3>Memproses Checkout...</h3>
            <p>Mohon tunggu, jangan tutup halaman ini</p>
        </div>
    </div>
</div>

<script>
// Pass PHP data to JavaScript
window.INITIAL_ADDRESS = <?= json_encode($user['address'] ?? '') ?>;
window.INITIAL_BALANCE = <?= json_encode($user['balance'] ?? 0) ?>;
</script>
<script src="/public/js/checkout.js"></script>

<?php
require_once __DIR__ . '/components/footer.php';
?>

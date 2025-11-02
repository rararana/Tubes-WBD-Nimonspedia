<?php
// Start session before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication BEFORE including header
require_once __DIR__ . '/utils/auth.php';
requireRole('BUYER');

// Now safe to set page variables and include header
$pageTitle = 'Keranjang Belanja';
$pageCSS = ['cart']; // Use cart.css
require_once __DIR__ . '/components/header.php';

$user = getCurrentUser();
?>

<main>
    <div class="cart-container">
        <div class="cart-header">
            <h1>🛒 Keranjang Belanja</h1>
        </div>

        <div id="alert-message" class="alert"></div>

        <div id="loading-state" class="loading-state">
            <div class="spinner"></div>
            <p>Memuat keranjang...</p>
        </div>

        <div id="cart-content" class="cart-content" style="display: none;">
            <div id="cart-items">
                <!-- Cart items will be loaded here -->
            </div>

            <div class="cart-summary">
                <h2>Ringkasan Belanja</h2>
                <div class="summary-row">
                    <span class="summary-label">Total Item</span>
                    <span class="summary-value" id="total-items">0</span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Total Jumlah</span>
                    <span class="summary-value" id="total-quantity">0</span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Total Harga</span>
                    <span class="summary-value summary-total" id="grand-total">Rp 0</span>
                </div>
                <button class="btn-checkout" id="btn-checkout" disabled>
                    Lanjutkan ke Checkout
                </button>
            </div>
        </div>

        <div id="empty-cart" class="empty-cart" style="display: none;">
            <div class="empty-icon">🛒</div>
            <h2>Keranjang Belanja Kosong</h2>
            <p>Belum ada produk di keranjang Anda. Yuk, mulai belanja sekarang!</p>
            <a href="/product-discovery.php" class="btn-shop">Mulai Belanja</a>
        </div>
    </div>
</main>

<!-- Delete Confirmation Modal -->
<div id="delete-modal" class="modal">
    <div class="modal-content">
        <h3>Konfirmasi Hapus</h3>
        <p>Apakah Anda yakin ingin menghapus item ini dari keranjang?</p>
        <div class="modal-actions">
            <button class="btn-cancel" onclick="window.cartManager.closeDeleteModal()">Batal</button>
            <button class="btn-confirm" onclick="window.cartManager.confirmDelete()">Hapus</button>
        </div>
    </div>
</div>

<script src="/public/js/cart.js"></script>

<?php
require_once __DIR__ . '/components/footer.php';
?>

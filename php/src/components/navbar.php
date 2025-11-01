<?php
// Start session if not already started
// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }

// Check authentication
$isAuthenticated = isset($_SESSION['user_id']);
$user = $isAuthenticated ? $_SESSION : null;
$currentPage = basename($_SERVER['PHP_SELF']);

// Helper function to escape HTML
function escapeHtml($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
?>

<nav class="navbar">
    <div class="nav-container">
        <div class="nav-brand">
            <a href="/">🛒 Nimonspedia</a>
        </div>
        
        <div class="nav-links">
            <a href="/" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Beranda</a>
            <?php if (!$isAuthenticated): ?>
                <a href="/product-discovery.php" class="nav-link <?= $currentPage === 'product-discovery.php' ? 'active' : '' ?>">Produk</a>
            <?php endif; ?>    
            
            <?php if ($isAuthenticated): ?>
                <?php if ($user['role'] === 'BUYER'): ?>
                    <a href="/product-discovery.php" class="nav-link <?= $currentPage === 'product-discovery.php' ? 'active' : '' ?>">Produk</a>
                    <a href="/cart.php" class="nav-link nav-cart-link <?= $currentPage === 'cart.php' ? 'active' : '' ?>">
                        Keranjang
                        <span id="cart-badge">0</span>
                    </a>
                    <a href="/order-history.php" class="nav-link <?= $currentPage === 'order-history.php' ? 'active' : '' ?>">Riwayat</a>
                <?php elseif ($user['role'] === 'SELLER'): ?>
                    <a href="/seller-dashboard.php" class="nav-link <?= strpos($currentPage, 'seller-dashboard') !== false ? 'active' : '' ?>">Dashboard</a>
                    <a href="/store.php" class="nav-link <?= $currentPage === 'store.php' ? 'active' : '' ?>">Toko Saya</a>
                    <a href="/products.php" class="nav-link <?= $currentPage === 'products.php' ? 'active' : '' ?>">Kelola Produk</a>
                    <a href="/order-management.php" class="nav-link <?= $currentPage === 'order-management.php' ? 'active' : '' ?>">Kelola Pesanan</a>
                <?php endif; ?>
                
                <div class="nav-user-info">
                    <a href="/profile.php" class="nav-user-name">👤 <?= escapeHtml($user['name']) ?></a>
                    
                    <?php if ($user['role'] === 'BUYER'): ?>
                        <span class="nav-balance">
                            Saldo: <strong id="navbar-balance">Rp <?= number_format($user['balance'] ?? 0, 0, ',', '.') ?></strong>
                        </span>
                        <button id="openTopupModal" class="nav-link btn-topup">➕ Tambah Saldo</button>
                    <?php endif; ?>
                    
                    <a href="/api/auth/logout.php" class="nav-link btn-logout" onclick="return confirm('Apakah Anda yakin ingin keluar?')">Keluar</a>
                </div>
            <?php else: ?>
                <a href="/login.php" class="nav-link btn-login <?= $currentPage === 'login.php' ? 'active' : '' ?>">Masuk</a>
                <a href="/register.php" class="nav-link btn-register <?= $currentPage === 'register.php' ? 'active' : '' ?>">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php if ($isAuthenticated && $user['role'] === 'BUYER'): ?>
<div id="topupOverlay" class="modal-overlay"></div>
<div id="topupModal" class="modal">
    <div class="modal-header">
        <h2>Tambah Saldo</h2>
        <button id="closeTopupModal" class="modal-close">&times;</button>
    </div>
    <div class="modal-body">
        <form id="topupForm">
            <div class="form-group">
                <label for="topupAmount">Jumlah Top-up (Rp)</label>
                <input type="number" id="topupAmount" name="amount" min="10000" step="1000" placeholder="Minimal Rp 10.000" required>
            </div>
            <button type="submit" class="btn-submit">Konfirmasi</button>
            <div id="topupMessage" class="modal-message"></div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php
$additionalJS = ['/public/js/balance.js'];
?>
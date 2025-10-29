<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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
            
            <?php if ($isAuthenticated): ?>
                <!-- Authenticated User Navigation -->
                <?php if ($user['role'] === 'BUYER'): ?>
                    <a href="/buyer-dashboard.php" class="nav-link <?= strpos($currentPage, 'buyer-dashboard') !== false ? 'active' : '' ?>">Dashboard</a>
                    <a href="/products.php" class="nav-link <?= $currentPage === 'products.php' ? 'active' : '' ?>">Produk</a>
                    <a href="/cart.php" class="nav-link <?= $currentPage === 'cart.php' ? 'active' : '' ?>">Keranjang</a>
                <?php elseif ($user['role'] === 'SELLER'): ?>
                    <a href="/seller-dashboard.php" class="nav-link <?= strpos($currentPage, 'seller-dashboard') !== false ? 'active' : '' ?>">Dashboard</a>
                    <a href="/store.php" class="nav-link <?= $currentPage === 'store.php' ? 'active' : '' ?>">Toko Saya</a>
                    <a href="/products.php" class="nav-link <?= $currentPage === 'products.php' ? 'active' : '' ?>">Kelola Produk</a>
                <?php endif; ?>
                
                <div class="nav-user-info">
                    <span class="nav-user-name">👤 <?= escapeHtml($user['name']) ?></span>
                    <a href="/api/auth/logout.php" class="nav-link btn-logout" onclick="return confirm('Apakah Anda yakin ingin keluar?')">Keluar</a>
                </div>
            <?php else: ?>
                <!-- Guest Navigation -->
                <a href="/login.php" class="nav-link btn-login <?= $currentPage === 'login.php' ? 'active' : '' ?>">Masuk</a>
                <a href="/register.php" class="nav-link btn-register <?= $currentPage === 'register.php' ? 'active' : '' ?>">Daftar</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

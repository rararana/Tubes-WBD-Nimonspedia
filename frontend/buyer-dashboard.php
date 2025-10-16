<?php
$pageTitle = 'Dashboard Buyer';
$pageCSS = ['dashboard']; // Load dashboard CSS
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/utils/auth.php';

// Require buyer authentication
requireRole('BUYER');

$user = getCurrentUser();
?>

<main>
    <div class="container">
        <div class="dashboard-header">
            <h1>Dashboard Buyer</h1>
            <p>Selamat datang, <strong><?= htmlspecialchars($user['name']) ?></strong>!</p>
        </div>

        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon">🛒</div>
                <div class="stat-info">
                    <h3>Keranjang</h3>
                    <p class="stat-value">0 item</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-info">
                    <h3>Pesanan Aktif</h3>
                    <p class="stat-value">0 pesanan</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3>Saldo</h3>
                    <p class="stat-value">Rp 0</p>
                </div>
            </div>
        </div>

        <div class="dashboard-content">
            <div class="dashboard-card">
                <h2>🛍️ Mulai Belanja</h2>
                <p>Jelajahi berbagai produk berkualitas dari penjual terpercaya</p>
                <a href="/frontend/products.php" class="btn btn-primary">Lihat Produk</a>
            </div>

            <div class="dashboard-card">
                <h2>📋 Pesanan Saya</h2>
                <p>Kelola dan lacak pesanan yang telah Anda buat</p>
                <a href="/frontend/orders.php" class="btn btn-primary">Lihat Pesanan</a>
            </div>

            <div class="dashboard-card">
                <h2>🛒 Keranjang Belanja</h2>
                <p>Item yang menunggu untuk dibeli</p>
                <a href="/frontend/cart.php" class="btn btn-primary">Lihat Keranjang</a>
            </div>

            <div class="dashboard-card">
                <h2>⚙️ Pengaturan Akun</h2>
                <p>Ubah profil dan pengaturan akun Anda</p>
                <a href="/frontend/settings.php" class="btn btn-primary">Pengaturan</a>
            </div>
        </div>
    </div>
</main>

<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/footer.php';
?>

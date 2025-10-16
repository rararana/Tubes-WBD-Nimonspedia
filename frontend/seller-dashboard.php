<?php
$pageTitle = 'Dashboard Seller';
$pageCSS = ['dashboard']; // Load dashboard CSS
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/utils/auth.php';

// Require seller authentication
requireRole('SELLER');

$user = getCurrentUser();
?>

<main>
    <div class="container">
        <div class="dashboard-header">
            <h1>Dashboard Seller</h1>
            <p>Selamat datang, <strong><?= htmlspecialchars($user['name']) ?></strong>!</p>
        </div>

        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-info">
                    <h3>Total Produk</h3>
                    <p class="stat-value">0 produk</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🛍️</div>
                <div class="stat-info">
                    <h3>Pesanan Baru</h3>
                    <p class="stat-value">0 pesanan</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3>Total Penjualan</h3>
                    <p class="stat-value">Rp 0</p>
                </div>
            </div>
        </div>

        <div class="dashboard-content">
            <div class="dashboard-card">
                <h2>🏪 Toko Saya</h2>
                <p>Kelola informasi toko dan tampilan profil toko Anda</p>
                <a href="/frontend/store.php" class="btn btn-primary">Kelola Toko</a>
            </div>

            <div class="dashboard-card">
                <h2>📦 Produk</h2>
                <p>Tambah, edit, dan kelola produk yang Anda jual</p>
                <a href="/frontend/products.php" class="btn btn-primary">Kelola Produk</a>
            </div>

            <div class="dashboard-card">
                <h2>🛍️ Pesanan</h2>
                <p>Lihat dan proses pesanan dari pembeli</p>
                <a href="/frontend/orders.php" class="btn btn-primary">Lihat Pesanan</a>
            </div>

            <div class="dashboard-card">
                <h2>📊 Laporan Penjualan</h2>
                <p>Analisis performa penjualan toko Anda</p>
                <a href="/frontend/reports.php" class="btn btn-primary">Lihat Laporan</a>
            </div>
        </div>
    </div>
</main>

<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/footer.php';
?>

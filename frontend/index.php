<?php
$pageTitle = 'Beranda';
$pageCSS = ['landing']; // Load landing page CSS
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/header.php';
?>

<main>
    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Selamat Datang di Nimonspedia</h1>
                <p class="hero-subtitle">Platform jual beli online terpercaya untuk segala kebutuhan Anda</p>
                <div class="hero-buttons">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php if ($_SESSION['role'] === 'BUYER'): ?>
                            <a href="/frontend/products.php" class="btn btn-primary">Mulai Belanja</a>
                            <a href="/frontend/buyer-dashboard.php" class="btn btn-secondary">Dashboard</a>
                        <?php else: ?>
                            <a href="/frontend/seller-dashboard.php" class="btn btn-primary">Dashboard Toko</a>
                            <a href="/frontend/products.php" class="btn btn-secondary">Produk Saya</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="/frontend/register.php" class="btn btn-primary">Daftar Sekarang</a>
                        <a href="/frontend/login.php" class="btn btn-secondary">Masuk</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">Mengapa Memilih Nimonspedia?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">🛡️</div>
                    <h3>Aman & Terpercaya</h3>
                    <p>Transaksi Anda dijamin aman dengan sistem keamanan terbaik</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🚀</div>
                    <h3>Pengiriman Cepat</h3>
                    <p>Produk sampai dengan cepat ke tangan Anda</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">💰</div>
                    <h3>Harga Terbaik</h3>
                    <p>Dapatkan produk berkualitas dengan harga terjangkau</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🎯</div>
                    <h3>Mudah Digunakan</h3>
                    <p>Interface yang intuitif dan mudah dipahami</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <h2>Siap Memulai?</h2>
            <p>Bergabunglah dengan ribuan pengguna yang telah mempercayai Nimonspedia</p>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="/frontend/register.php" class="btn btn-cta">Daftar Gratis</a>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/footer.php';
?>

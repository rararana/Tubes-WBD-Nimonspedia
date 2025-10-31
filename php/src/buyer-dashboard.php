<?php
$pageTitle = 'Dashboard Buyer';
$pageCSS = ['dashboard']; // Load dashboard CSS
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/utils/auth.php';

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
                    <p class="stat-value" id="balance-display">Rp <?= number_format($user['balance'], 0, ',', '.') ?></p>
                </div>
            </div>
        </div>

        <div class="dashboard-content">
            <div class="dashboard-card">
                <h2>🛍️ Mulai Belanja</h2>
                <p>Jelajahi berbagai produk berkualitas dari penjual terpercaya</p>
                <a href="/products.php" class="btn btn-primary">Lihat Produk</a>
            </div>

            <div class="dashboard-card">
                <h2>📋 Pesanan Saya</h2>
                <p>Kelola dan lacak pesanan yang telah Anda buat</p>
                <a href="/orders.php" class="btn btn-primary">Lihat Pesanan</a>
            </div>

            <div class="dashboard-card">
                <h2>🛒 Keranjang Belanja</h2>
                <p>Item yang menunggu untuk dibeli</p>
                <a href="/cart.php" class="btn btn-primary">Lihat Keranjang</a>
            </div>

            <div class="dashboard-card">
                <h2>⚙️ Pengaturan Akun</h2>
                <p>Ubah profil dan pengaturan akun Anda</p>
                <a href="/settings.php" class="btn btn-primary">Pengaturan</a>
            </div>
        </div>
    </div>
</main>

<script>
// Check for updated balance from checkout
document.addEventListener('DOMContentLoaded', function() {
    const updatedBalance = sessionStorage.getItem('updated_balance_formatted');
    if (updatedBalance) {
        // Update balance display
        const balanceDisplay = document.getElementById('balance-display');
        if (balanceDisplay) {
            balanceDisplay.textContent = updatedBalance;
        }
        
        // Clear session storage
        sessionStorage.removeItem('updated_balance');
        sessionStorage.removeItem('updated_balance_formatted');
    }
    
    // Also refresh balance from server to ensure accuracy
    refreshBalance();
});

function refreshBalance() {
    try {
        const xhttp = new XMLHttpRequest();
        
        xhttp.onload = function() {
            if (xhttp.status === 200) {
                try {
                    const result = JSON.parse(xhttp.responseText);
                    if (result.success) {
                        const balanceDisplay = document.getElementById('balance-display');
                        if (balanceDisplay) {
                            balanceDisplay.textContent = result.formatted_balance;
                        }
                        
                        // Update balance in navbar if present
                        const navbarBalance = document.getElementById('navbar-balance');
                        if (navbarBalance) {
                            navbarBalance.textContent = result.formatted_balance;
                        }
                    }
                } catch (parseError) {
                    console.error('Parse error refreshing balance:', parseError);
                }
            }
        };
        
        xhttp.onerror = function() {
            console.error('Error refreshing balance');
        };
        
        xhttp.open('GET', '/api/user/balance.php');
        xhttp.send();
    } catch (error) {
        console.error('Error refreshing balance:', error);
    }
}
</script>

<?php
require_once __DIR__ . '/components/footer.php';
?>

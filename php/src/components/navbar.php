<?php
// Start session if not already started
// if (session_status() === PHP_SESSION_NONE) {
//     session_start();
// }


// Check authentication
$isAuthenticated = isset($_SESSION['user_id']);
$user = $isAuthenticated ? $_SESSION : null;

if ($isAuthenticated){
    if ($user['role'] === 'SELLER') {
        require_once $_SERVER['DOCUMENT_ROOT'] . '/models/Store.php';
        $storeModel = new Store();
        $store = $storeModel->getStoreForOwner($user['user_id']);
    }
}
$currentPage = basename($_SERVER['PHP_SELF']);

// Helper function to escape HTML
function escapeHtml($text)
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
?>

<nav class="navbar">
    <div class="nav-container">
        <div class="nav-brand">
            <a href="/product-discovery.php">
                <img src="/images/nimonspedia-logo2.png" alt="Nimonspedia Logo" class="nav-logo">
                <span class="nav-brand-text">nimonspedia</span>
            </a>
        </div>

        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
            <svg id="menuIcon" xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
        
        <div class="nav-links" id="navMenu">
            <?php if (!$isAuthenticated): ?>
                <a href="/product-discovery.php" class="nav-link <?= $currentPage === 'product-discovery.php' ? 'active' : '' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"></path><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path><path d="m3.3 7 8.7 5 8.7-5"></path><path d="M12 22V12"></path></svg>
                    <span>Produk</span>
                </a>
            <?php endif; ?>    
            
            <?php if ($isAuthenticated): ?>
                <?php if ($user['role'] === 'BUYER'): ?>
                    <a href="/product-discovery.php" class="nav-link <?= $currentPage === 'product-discovery.php' ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"></path><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"></path><path d="m3.3 7 8.7 5 8.7-5"></path><path d="M12 22V12"></path></svg>
                        <span>Produk</span>
                    </a>
                    <a href="/auctions" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/auctions') !== false ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9.06 11.9 8.07-8.06a2.85 2.85 0 1 1 4.03 4.03l-8.06 8.08"></path><path d="M7.07 14.94c-1.66 0-3 1.35-3 3.02 0 1.33-2.5 1.52-2 2.02 1.08 1.1 2.49 2.02 4 2.02 2.2 0 4-1.8 4-4.04a3.01 3.01 0 0 0-3-3.02z"></path></svg>
                        <span>Lelang</span>
                    </a>
                    <a href="/order-history.php" class="nav-link <?= $currentPage === 'order-history.php' ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><path d="M12 8v4l4 2"></path></svg>
                        <span>Riwayat</span>
                    </a>
                    <a href="/cart.php" class="nav-link nav-cart-link <?= $currentPage === 'cart.php' ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="21" r="1"></circle><circle cx="19" cy="21" r="1"></circle><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path></svg>
                        <span>Keranjang</span>
                        <span id="cart-badge" class="cart-badge">0</span>
                    </a>
                    <a href="/chat" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/chat') !== false ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        <span>Chat</span>
                    </a>
                <?php elseif ($user['role'] === 'SELLER'): ?>
                    <a href="/seller-dashboard.php" class="nav-link <?= strpos($currentPage, 'seller-dashboard') !== false ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="7" height="9" x="3" y="3" rx="1"></rect><rect width="7" height="5" x="14" y="3" rx="1"></rect><rect width="7" height="9" x="14" y="12" rx="1"></rect><rect width="7" height="5" x="3" y="16" rx="1"></rect></svg>
                        <span>Dashboard</span>
                    </a>
                    <a href="/seller-product-management.php" class="nav-link <?= $currentPage === 'seller-product-management.php' ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 16h6"></path><path d="M19 13v6"></path><path d="M21 10V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l2-1.14"></path><path d="m7.5 4.27 9 5.15"></path><path d="m3.3 7 8.7 5 5.3-3.03"></path><path d="M12 22V12"></path></svg>
                        <span>Kelola Produk</span>
                    </a>
                    <a href="/order-management.php" class="nav-link <?= $currentPage === 'order-management.php' ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><path d="M12 11h4"></path><path d="M12 16h4"></path><path d="M8 11h.01"></path><path d="M8 16h.01"></path></svg>
                        <span>Kelola Pesanan</span>
                    </a>
                    <a href="/chat" class="nav-link <?= strpos($_SERVER['REQUEST_URI'], '/chat') !== false ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        <span>Chat</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <div class="nav-actions-group">
                <?php if ($isAuthenticated): ?>
                    <?php if ($user['role'] === 'BUYER'): ?>
                        <a href="/profile.php" class="nav-user-name nav-link">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span><?= escapeHtml($user['name']) ?></span>
                        </a>
                        <span class="nav-balance">
                            Saldo: <strong id="navbar-balance">Rp <?= number_format($user['balance'] ?? 0, 0, ',', '.') ?></strong>
                        </span>
                        <button id="openTopupModal" class="nav-link btn-topup" aria-label="Tambah Saldo">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="16"></line><line x1="8" y1="12" x2="16" y2="12"></line></svg>
                            <span>Tambah Saldo</span>
                        </button>
                    <?php else: ?>
                        <a href="/set-notification.php" class="nav-user-name nav-link">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span><?= escapeHtml($user['name']) ?></span>
                        </a>
                        <span class="nav-balance">
                            Saldo: <strong id="navbar-balance">Rp <?= number_format($store['balance'] ?? 0, 0, ',', '.') ?></strong>
                        </span>
                    <?php endif; ?>
                    
                    <a href="#" id="openLogoutModal" class="nav-link btn-logout">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        <span>Keluar</span>
                    </a>
                <?php else: ?>
                    <a href="/login.php" class="nav-link btn-login <?= $currentPage === 'login.php' ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                        <span>Masuk</span>
                    </a>
                    <a href="/register.php" class="nav-link btn-register <?= $currentPage === 'register.php' ? 'active' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><line x1="19" y1="8" x2="19" y2="14"></line><line x1="22" y1="11" x2="16" y2="11"></line></svg>
                        <span>Daftar</span>
                    </a>
                <?php endif; ?>
            </div>
    </div>
</nav>

<?php if ($isAuthenticated && $user['role'] === 'BUYER'): ?>
<div id="topup-modal" class="modal">
    <div class="modal-content">
        <h3>Tambah Saldo</h3>
        <form id="topupForm">
            <div class="form-group">
                <label for="topupAmount">Jumlah Top-up (Rp)</label>
                <input type="number" id="topupAmount" name="amount" min="10000" step="1000" placeholder="Minimal Rp 10.000" required>
            </div>
            <div id="topupMessage" class="modal-message"></div>
            
            <div class="modal-actions">
                <button type="button" class="btn-cancel" id="closeTopupModal">Batal</button>
                <button type="submit" class="btn-confirm-topup">Konfirmasi</button>
            </div>
        </form>
    </div>
</div><script src="/public/js/balance.js"></script>
<?php endif; ?>

<?php if ($isAuthenticated): ?>
<div id="logout-modal" class="modal">
    <div class="modal-content">
        <h3>Konfirmasi Keluar</h3>
        <p>Apakah Anda yakin ingin keluar dari akun Anda?</p>
        <div class="modal-actions">
            <button type="button" class="btn-cancel" id="cancelLogout">Batal</button>
            <a href="/api/auth/logout.php" class="btn-confirm btn-danger">Ya, Keluar</a>
        </div>
    </div>
</div>
<?php endif; ?>


<script>
document.addEventListener('DOMContentLoaded', function() {
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    
    if (navToggle && navMenu) {
        const menuIconSvg = `
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>`;
        
        const closeIconSvg = `
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>`;

        navToggle.addEventListener('click', function() {
            const isActive = navMenu.classList.toggle('active');
            navToggle.innerHTML = isActive ? closeIconSvg : menuIconSvg;
        });
    }

    const openTopupModalBtn = document.getElementById('openTopupModal');
    const topupModal = document.getElementById('topup-modal');
    const closeTopupModalBtn = document.getElementById('closeTopupModal');

    if (openTopupModalBtn && topupModal && closeTopupModalBtn) {
        openTopupModalBtn.addEventListener('click', function(e) {
            e.preventDefault();
            topupModal.classList.add('active');
        });

        closeTopupModalBtn.addEventListener('click', function() {
            topupModal.classList.remove('active');
        });
        
        topupModal.addEventListener('click', function(e) {
            if (e.target === topupModal) {
                topupModal.classList.remove('active');
            }
        });
    }

    const openLogoutModalBtn = document.getElementById('openLogoutModal');
    const logoutModal = document.getElementById('logout-modal');
    const cancelLogoutBtn = document.getElementById('cancelLogout');

    if (openLogoutModalBtn && logoutModal && cancelLogoutBtn) {
        openLogoutModalBtn.addEventListener('click', function(e) {
            e.preventDefault();
            logoutModal.classList.add('active');
        });

        cancelLogoutBtn.addEventListener('click', function() {
            logoutModal.classList.remove('active');
        });
        
        logoutModal.addEventListener('click', function(e) {
            if (e.target === logoutModal) {
                logoutModal.classList.remove('active');
            }
        });
    }
});
</script>

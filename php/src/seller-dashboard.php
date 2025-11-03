<?php
// Start session before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication BEFORE including header
require_once $_SERVER['DOCUMENT_ROOT'] . '/utils/auth.php';
requireRole('SELLER');

// Now safe to set page variables and include header
$pageTitle = 'Dashboard Seller';
$pageCSS = ['dashboard', 'seller-dashboard'];

require_once $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/components/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/models/Store.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/models/Product.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/models/Order.php';

$user = getCurrentUser();
$storeModel = new Store();
$store = $storeModel->getStoreForOwner($user['user_id']);

// Get total products for this store
$totalProducts = 0;
$pendingOrders = 0;
if ($store) {
    $productModel = new Product();
    $totalProducts = $productModel->getProductCountByStoreId($store['store_id']);
    
    $orderModel = new Order();
    $pendingOrders = $orderModel->getPendingOrdersCount($user['user_id']);
}
?>

<main>
    <div class="container">
        <div class="dashboard-header">
            <h1>Dashboard Seller</h1>
            <p>Selamat datang, <strong><?= htmlspecialchars($user['name']) ?></strong>!</p>
        </div>

        <!-- Store Information Section -->
        <div class="store-section">
            <div class="store-header">
                <h2>Informasi Toko</h2>
                <button id="editStoreBtn" class="btn btn-secondary">Edit Toko</button>
            </div>
            
            <div class="store-info" id="storeInfo">
                <?php if ($store): ?>
                    <div class="store-display">
                        <div class="store-logo">
                            <?php if (!empty($store['store_logo_path'])): ?>
                                <?php 
                                    // Normalize path
                                    $logoPath = $store['store_logo_path'];
                                    if (strpos($logoPath, '/public/') === 0) {
                                        $logoPath = substr($logoPath, 7); // Remove '/public'
                                    }
                                    // Ensure path starts with / for absolute web path
                                    if (substr($logoPath, 0, 1) !== '/' && substr($logoPath, 0, 4) !== 'http') {
                                        $logoPath = '/' . $logoPath;
                                    }
                                ?>
                                <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo Toko" class="logo-img" onerror="this.parentElement.innerHTML='<div class=\'no-logo\'><i class=\'fas fa-store\'></i><span>Gambar tidak ditemukan</span></div>'">
                            <?php else: ?>
                                <div class="no-logo">
                                    <i class="fas fa-store"></i>
                                    <span>Tidak ada logo</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="store-details">
                            <h3><?= htmlspecialchars($store['store_name']) ?></h3>
                            <p class="store-description"><?= nl2br(htmlspecialchars($store['store_description'])) ?></p>
                            <div class="store-meta">
                                <span class="store-balance">Total Penjualan: Rp <?= number_format($store['balance'], 0, ',', '.') ?></span>
                                <span class="store-created">Dibuat: <?= date('d M Y', strtotime($store['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="no-store">
                        <p>Anda belum memiliki toko. Hubungi administrator untuk membuat toko.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Store Edit Form -->
            <div class="store-form" id="storeForm" style="display: none;">
                <form id="editStoreForm">
                    <div class="form-group">
                        <label for="store_name">Nama Toko *</label>
                        <input type="text" id="store_name" name="store_name" class="form-input" required maxlength="100"
                               value="<?= $store ? htmlspecialchars($store['store_name']) : '' ?>">
                        <div class="input-info">
                            <small>Nama toko harus unik dan tidak bisa sama dengan toko lain</small>
                        </div>
                        <div class="error-message" id="store_name_error"></div>
                    </div>

                    <div class="form-group">
                        <label for="store_description">Deskripsi Toko *</label>
                        <textarea id="store_description" name="store_description" class="form-input" required 
                                  rows="4" maxlength="500"><?= $store ? htmlspecialchars($store['store_description']) : '' ?></textarea>
                        <div class="input-info">
                            <small>Ceritakan tentang toko Anda (maksimal 500 karakter)</small>
                        </div>
                        <div class="error-message" id="store_description_error"></div>
                    </div>

                    <div class="form-group">
                        <label for="store_logo">Logo Toko</label>
                        <div class="file-upload-container">
                            <input type="file" id="store_logo" name="store_logo" class="file-input" 
                                   accept="image/jpeg,image/jpg,image/png,image/webp">
                            <label for="store_logo" class="file-upload-label">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <span class="file-upload-text">Pilih logo toko atau drag & drop</span>
                            </label>
                            <div class="file-upload-preview" id="logoPreview" style="display: none;">
                                <img id="previewLogoImg" src="" alt="Preview">
                                <button type="button" class="remove-image" id="removeLogo">&times;</button>
                            </div>
                        </div>
                        <div class="input-info">
                            <small>Format: JPG, JPEG, PNG, WebP. Maksimal 2MB. Ukuran yang disarankan: 200x200px</small>
                        </div>
                        <div class="error-message" id="store_logo_error"></div>
                    </div>

                    <div class="form-actions">
                        <button type="button" id="cancelEditBtn" class="btn btn-secondary">Batal</button>
                        <button type="submit" id="saveStoreBtn" class="btn btn-primary">
                            <span id="save-text">Simpan Perubahan</span>
                            <span class="spinner" id="save-spinner" style="display: none;"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="dashboard-stats">
            <div class="stat-card">
                <svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 16h6"></path><path d="M19 13v6"></path><path d="M21 10V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l2-1.14"></path><path d="m7.5 4.27 9 5.15"></path><path d="m3.3 7 8.7 5 5.3-3.03"></path><path d="M12 22V12"></path></svg>
                <div class="stat-info">
                    <h3>Total Produk</h3>
                    <p class="stat-value"><?= $totalProducts ?> produk</p>
                </div>
            </div>
            <a href="/order-management.php?status=waiting_approval" class="stat-card-link">
                <div class="stat-card <?= $pendingOrders > 0 ? 'stat-card-highlight' : '' ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="8" height="4" x="8" y="2" rx="1" ry="1"></rect><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path><path d="M12 11h4"></path><path d="M12 16h4"></path><path d="M8 11h.01"></path><path d="M8 16h.01"></path></svg>
                    <div class="stat-info">
                        <h3>Pesanan Baru</h3>
                        <p class="stat-value"><?= $pendingOrders ?> pesanan</p>
                        <?php if ($pendingOrders > 0): ?>
                            <small class="stat-action">Klik untuk melihat</small>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Penjualan</h3>
                    <p class="stat-value">Rp <?= $store ? number_format($store['balance'], 0, ',', '.') : '0' ?></p>
                </div>
            </div>
        </div>

        <div class="dashboard-content">
            <div class="dashboard-card">
                <h2>Produk</h2>
                <p>Tambah, edit, dan kelola produk</p>
                <a href="/products.php" class="btn btn-primary">Kelola Produk</a>
            </div>

            <div class="dashboard-card">
                <h2>Pesanan</h2>
                <p>Lihat dan proses pesanan dari pembeli</p>
                <a href="/order-management.php" class="btn btn-primary">Lihat Pesanan</a>
            </div>

            <div class="dashboard-card">
                <h2>Laporan Penjualan</h2>
                <p>Analisis performa penjualan toko Anda</p>
                <a href="/reports.php" class="btn btn-primary">Lihat Laporan</a>
            </div>
        </div>
    </div>

    <!-- Message Container -->
    <div id="messageContainer" class="message-container"></div>
</main>

<script src="/public/js/seller-dashboard-store.js"></script>

<?php
require_once __DIR__ . '/components/footer.php';
?>


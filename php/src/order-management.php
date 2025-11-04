<?php
// Start session before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication BEFORE including header
require_once __DIR__ . '/utils/auth.php';
requireRole('SELLER');

// Now safe to set page variables and include header
$pageTitle = 'Manajemen Pesanan';
$pageCSS = ['dashboard', 'order-management'];
require_once __DIR__ . '/components/header.php';

$user = getCurrentUser();
?>

<main>
    <div class="container">
        <div class="dashboard-header">
            <h1>Manajemen Pesanan</h1>
            <p>Kelola pesanan yang masuk ke toko Anda</p>
            <button id="exportBtn" class="btn-export" onclick="orderManager.exportStatistics()">
                📊 Export Statistics (CSV)
            </button>
        </div>

        <!-- Search and Filter -->
        <div class="dashboard-card">
            <div class="filter-section">
                <div class="filter-row">
                <div class="search-group">
                    <label for="searchInput" class="visually-hidden">Cari Pesanan</label>
                    <input type="text" id="searchInput" placeholder="Cari berdasarkan Order ID atau nama pembeli..." class="search-input">
                    <button id="searchBtn" class="btn btn-secondary">Cari</button>
                    <button id="clearSearchBtn" class="btn btn-outline" style="display: none;">Clear</button>
                </div>

                <div class="filter-group">
                    <label for="statusFilter" class="visually-hidden">Filter Status Pesanan</label>
                    <select id="statusFilter" class="filter-select">
                    <option value="">Semua Status</option>
                    <option value="waiting_approval">Menunggu Persetujuan</option>
                    <option value="approved">Disetujui</option>
                    <option value="on_delivery">Sedang Dikirim</option>
                    <option value="received">Selesai</option>
                    <option value="rejected">Ditolak</option>
                    </select>
                    <button id="refreshBtn" class="btn btn-secondary">Refresh</button>
                </div>
                </div>
            </div>
        </div>

        <!-- Orders List -->
        <div class="dashboard-card">
            <div class="card-header">
                <h2>Daftar Pesanan</h2>
                <div class="orders-stats" id="ordersStats">
                </div>
            </div>
            
            <div id="loadingIndicator" class="loading-state">
                <div class="spinner"></div>
                <p>Memuat pesanan...</p>
            </div>
            
            <div id="ordersList" class="orders-list" style="display: none;">
            </div>
            
            <div id="emptyState" class="empty-state" style="display: none;">
                <h3>Tidak ada pesanan</h3>
                <p>Belum ada pesanan yang masuk ke toko Anda.</p>
            </div>
            
            <!-- Pagination -->
            <div id="pagination" class="pagination-wrapper" style="display: none;">
                <div class="pagination-info-section">
                    <div class="pagination-info" id="paginationInfo">
                    </div>
                    
                    <div class="pagination-settings">
                        <label for="itemsPerPage" class="pagination-label">Items per halaman:</label>
                        <select id="itemsPerPage" class="pagination-select">
                            <option value="5">5</option>
                            <option value="10" selected>10</option>
                            <option value="20">20</option>
                            <option value="50">50</option>
                        </select>
                    </div>
                </div>
                
                <div class="pagination-controls-section">
                    <div class="pagination-navigation">
                        <button id="firstPageBtn" class="pagination-btn" title="Halaman Pertama">
                            <i class="fas fa-angle-double-left"></i>
                        </button>
                        <button id="prevPageBtn" class="pagination-btn" title="Halaman Sebelumnya">
                            <i class="fas fa-angle-left"></i>
                        </button>
                        
                        <div class="pagination-pages" id="paginationPages">
                        </div>
                        
                        <button id="nextPageBtn" class="pagination-btn" title="Halaman Selanjutnya">
                            <i class="fas fa-angle-right"></i>
                        </button>
                        <button id="lastPageBtn" class="pagination-btn" title="Halaman Terakhir">
                            <i class="fas fa-angle-double-right"></i>
                        </button>
                    </div>
                    
                    <div class="pagination-jump">
                        <span class="pagination-label">Ke halaman:</span>
                        <input type="number" id="pageJumpInput" class="pagination-input" min="1" max="1">
                        <button id="pageJumpBtn" class="pagination-btn pagination-btn-primary">Go</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reject -->
    <div id="rejectModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tolak Pesanan</h3>
                <span class="modal-close" onclick="closeRejectModal()">&times;</span>
            </div>
            <div class="modal-body">
                <p>Masukkan alasan penolakan pesanan:</p>
                <textarea id="rejectReason" rows="4" placeholder="Contoh: Stok tidak tersedia, produk rusak, dll..." required></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeRejectModal()">Batal</button>
                <button type="button" class="btn btn-danger" onclick="confirmReject()">Tolak Pesanan</button>
            </div>
        </div>
    </div>

    <!-- Set Delivery Time -->
    <!-- Delivery Modal -->
    <div id="deliveryModal" class="modal" style="display: none;">
        <div class="modal-content">
            <h3>Atur Estimasi Waktu Tiba</h3>
            <span class="close-delivery" onclick="closeDeliveryModal()">&times;</span>
            
            <p>Pilih tanggal dan waktu estimasi barang sampai ke pembeli:</p>
            
            <form onsubmit="event.preventDefault(); orderManager.confirmDelivery();">
                <div class="form-group">
                    <label for="deliveryTime">Estimasi Waktu Tiba:</label>
                    <input type="datetime-local" id="deliveryTime" name="deliveryTime" required>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeDeliveryModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Konfirmasi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Order Detail -->
    <div id="detailModal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h3>Detail Pesanan</h3>
                <span class="modal-close" onclick="closeDetailModal()">&times;</span>
            </div>
            <div class="modal-body" id="detailModalBody">
            </div>
        </div>
    </div>

    <!-- Message Container -->
    <div id="messageContainer" class="message-container"></div>
</main>

<script src="/public/js/order-management.js"></script>

<?php
require_once __DIR__ . '/components/footer.php';
?>
</script>

<?php
require_once __DIR__ . '/components/footer.php';
?>
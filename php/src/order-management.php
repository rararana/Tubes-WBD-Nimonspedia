<?php
$pageTitle = 'Manajemen Pesanan';
$pageCSS = ['dashboard'];
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/utils/auth.php';

requireRole('SELLER');

$user = getCurrentUser();
?>

<main>
    <div class="container">
        <div class="dashboard-header">
            <h1>Manajemen Pesanan</h1>
            <p>Kelola pesanan yang masuk ke toko Anda</p>
        </div>

        <!-- Search and Filter -->
        <div class="dashboard-card">
            <div class="filter-section">
                <div class="filter-row">
                    <div class="search-group">
                        <input type="text" id="searchInput" placeholder="Cari berdasarkan Order ID atau nama pembeli..." class="search-input">
                        <button id="searchBtn" class="btn btn-secondary">Cari</button>
                        <button id="clearSearchBtn" class="btn btn-outline" style="display: none;">Clear</button>
                    </div>
                    <div class="filter-group">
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
    <div id="deliveryModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Atur Waktu Pengiriman</h3>
                <span class="modal-close" onclick="closeDeliveryModal()">&times;</span>
            </div>
            <div class="modal-body">
                <p>Pilih tanggal dan waktu pengiriman:</p>
                <input type="datetime-local" id="deliveryTime" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeDeliveryModal()">Batal</button>
                <button type="button" class="btn btn-primary" onclick="confirmDelivery()">Atur Pengiriman</button>
            </div>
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

<style>
/* Order Management */
.filter-section {
    margin-bottom: 20px;
}

.filter-row {
    display: flex;
    gap: 20px;
    align-items: flex-end;
    flex-wrap: wrap;
}

.search-group {
    display: flex;
    gap: 10px;
    flex: 2;
    min-width: 300px;
}

.filter-group {
    display: flex;
    gap: 10px;
    flex: 1;
    min-width: 200px;
}

.search-input, .filter-select {
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
}

.search-input {
    flex: 1;
    min-width: 250px;
}

.filter-select {
    min-width: 150px;
}

.orders-stats {
    display: flex;
    gap: 20px;
    font-size: 14px;
    color: #666;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 5px;
}

.stat-badge {
    background: #f0f0f0;
    padding: 2px 8px;
    border-radius: 12px;
    font-weight: bold;
}

.stat-badge.waiting { background: #fff3cd; color: #856404; }
.stat-badge.approved { background: #d1ecf1; color: #0c5460; }
.stat-badge.on-delivery { background: #d4edda; color: #155724; }
.stat-badge.received { background: #e2e3e5; color: #383d41; }
.stat-badge.rejected { background: #f8d7da; color: #721c24; }

.orders-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.order-card {
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    background: #fff;
    transition: box-shadow 0.2s ease;
}

.order-card:hover {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.order-header {
    display: flex;
    justify-content: between;
    align-items: flex-start;
    margin-bottom: 15px;
    flex-wrap: wrap;
    gap: 10px;
}

.order-info {
    flex: 1;
}

.order-id {
    font-size: 18px;
    font-weight: bold;
    color: #333;
    margin-bottom: 5px;
}

.order-meta {
    font-size: 14px;
    color: #666;
    margin-bottom: 10px;
}

.order-status {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.status-waiting { background: #fff3cd; color: #856404; }
.status-approved { background: #d1ecf1; color: #0c5460; }
.status-on-delivery { background: #d4edda; color: #155724; }
.status-received { background: #e2e3e5; color: #383d41; }
.status-rejected { background: #f8d7da; color: #721c24; }

.order-summary {
    margin: 15px 0;
}

.products-summary h4 {
    margin: 0 0 10px 0;
    font-size: 14px;
    font-weight: bold;
    color: #333;
}

.products-preview {
    background: #f8f9fa;
    padding: 10px;
    border-radius: 4px;
    margin-bottom: 10px;
}

.product-preview {
    display: flex;
    justify-content: space-between;
    padding: 5px 0;
    border-bottom: 1px solid #e9ecef;
    font-size: 14px;
}

.product-preview:last-child {
    border-bottom: none;
}

.more-products {
    color: #6c757d;
    font-style: italic;
    text-align: center;
    padding: 5px 0;
    font-size: 13px;
}

.order-total {
    text-align: right;
    font-size: 16px;
    color: #2c5282;
    margin-top: 10px;
}

.order-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 15px;
}

.detail-section h4 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 14px;
    font-weight: bold;
}

.buyer-info, .shipping-info {
    background: #f8f9fa;
    padding: 10px;
    border-radius: 5px;
    font-size: 14px;
}

.order-items {
    margin-bottom: 15px;
}

.order-items h4 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 14px;
    font-weight: bold;
}

.items-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.item-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px;
    background: #f8f9fa;
    border-radius: 5px;
    font-size: 14px;
}

.item-info {
    display: flex;
    align-items: center;
    gap: 10px;
}

.item-image {
    width: 40px;
    height: 40px;
    border-radius: 4px;
    object-fit: cover;
}

.item-price {
    font-weight: bold;
    color: #e74c3c;
}

.order-total {
    text-align: right;
    font-size: 16px;
    font-weight: bold;
    color: #333;
    margin-bottom: 15px;
    padding-top: 10px;
    border-top: 1px solid #eee;
}

.order-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    flex-wrap: wrap;
}

.btn {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: background-color 0.2s ease;
}

.btn-primary { background: #007bff; color: white; }
.btn-primary:hover { background: #0056b3; }

.btn-success { background: #28a745; color: white; }
.btn-success:hover { background: #1e7e34; }

.btn-danger { background: #dc3545; color: white; }
.btn-danger:hover { background: #c82333; }

.btn-secondary { background: #6c757d; color: white; }
.btn-secondary:hover { background: #5a6268; }

.btn-outline { background: transparent; color: #6c757d; border: 1px solid #6c757d; }
.btn-outline:hover { background: #6c757d; color: white; }

.btn:disabled {
    background: #e9ecef;
    color: #6c757d;
    cursor: not-allowed;
}

/* Modal */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
}

.modal-content {
    background: white;
    border-radius: 8px;
    max-width: 500px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    padding: 20px;
    border-bottom: 1px solid #eee;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h3 {
    margin: 0;
    color: #333;
}

.modal-close {
    font-size: 24px;
    cursor: pointer;
    color: #999;
}

.modal-close:hover {
    color: #333;
}

.modal-body {
    padding: 20px;
}

.modal-body textarea, .modal-body input {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    margin-top: 10px;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid #eee;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.modal-footer {
    padding: 20px;
    border-top: 1px solid #eee;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

/* Detail Modal Specific */
.detail-order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.detail-order-header h4 {
    margin: 0;
    color: #333;
    font-size: 18px;
}

.detail-sections {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.detail-section h5 {
    margin: 0 0 10px 0;
    color: #333;
    font-size: 14px;
    font-weight: bold;
}

.detail-content {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 4px;
}

.detail-content p {
    margin: 5px 0;
    font-size: 14px;
}

.detail-items {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 4px;
}

.detail-item {
    display: flex;
    gap: 15px;
    padding: 10px 0;
    border-bottom: 1px solid #e9ecef;
}

.detail-item:last-child {
    border-bottom: none;
}

.item-details {
    flex: 1;
}

.item-name {
    font-weight: bold;
    color: #333;
    margin-bottom: 5px;
}

.item-info {
    font-size: 13px;
    color: #666;
}

.detail-total {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid #e9ecef;
    text-align: right;
    font-size: 16px;
    color: #2c5282;
}

.status-history {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 4px;
}

.history-item {
    display: flex;
    gap: 15px;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #e9ecef;
}

.history-item:last-child {
    border-bottom: none;
}

.history-icon {
    font-size: 20px;
    width: 30px;
    text-align: center;
}

.history-content {
    flex: 1;
}

.history-status {
    font-weight: bold;
    color: #333;
}

.history-date {
    font-size: 12px;
    color: #666;
    margin-top: 2px;
}

/* Pagination */
.pagination-wrapper {
    background: white;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    margin-top: 20px;
}

.pagination-info-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #e9ecef;
}

.pagination-info {
    color: #666;
    font-size: 14px;
}

.pagination-settings {
    display: flex;
    align-items: center;
    gap: 10px;
}

.pagination-label {
    font-size: 14px;
    color: #333;
    font-weight: 500;
}

.pagination-select {
    padding: 6px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    background: white;
    cursor: pointer;
}

.pagination-select:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
}

.pagination-controls-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.pagination-navigation {
    display: flex;
    align-items: center;
    gap: 8px;
}

.pagination-btn {
    padding: 8px 12px;
    border: 1px solid #ddd;
    background: white;
    color: #333;
    cursor: pointer;
    border-radius: 4px;
    font-size: 14px;
    transition: all 0.2s ease;
    min-width: 40px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.pagination-btn:hover:not(:disabled) {
    background: #f8f9fa;
    border-color: #007bff;
    color: #007bff;
}

.pagination-btn:disabled {
    background: #f8f9fa;
    color: #6c757d;
    cursor: not-allowed;
    opacity: 0.6;
}

.pagination-btn.active {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.pagination-btn.active:hover {
    background: #0056b3;
    border-color: #0056b3;
}

.pagination-btn-primary {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.pagination-btn-primary:hover:not(:disabled) {
    background: #0056b3;
    border-color: #0056b3;
}

.pagination-pages {
    display: flex;
    align-items: center;
    gap: 4px;
}

.pagination-ellipsis {
    padding: 8px 4px;
    color: #6c757d;
    font-size: 14px;
}

.pagination-jump {
    display: flex;
    align-items: center;
    gap: 8px;
}

.pagination-input {
    width: 60px;
    padding: 6px 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
    text-align: center;
}

.pagination-input:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 2px rgba(0,123,255,0.25);
}

/* Responsive */
@media (max-width: 768px) {
    .pagination-info-section {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
    }
    
    .pagination-controls-section {
        flex-direction: column;
        gap: 15px;
    }
    
    .pagination-navigation {
        flex-wrap: wrap;
        justify-content: center;
    }
    
    .pagination-jump {
        justify-content: center;
        width: 100%;
    }
}

/* Loading and Empty States */
.loading-state {
    text-align: center;
    padding: 40px;
    color: #666;
}

.spinner {
    width: 40px;
    height: 40px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #007bff;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 20px;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.empty-state {
    text-align: center;
    padding: 40px;
    color: #666;
}

.empty-icon {
    font-size: 48px;
    margin-bottom: 20px;
}

/* Pagination */
.pagination-container {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.pagination-controls {
    display: flex;
    gap: 5px;
}

.page-btn {
    padding: 8px 12px;
    border: 1px solid #ddd;
    background: white;
    cursor: pointer;
    border-radius: 4px;
    font-size: 14px;
}

.page-btn:hover {
    background: #f8f9fa;
}

.page-btn.active {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.page-btn:disabled {
    background: #e9ecef;
    color: #6c757d;
    cursor: not-allowed;
    border-color: #e9ecef;
}

/* Message Styles */
.message-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1100;
}

.message {
    padding: 15px 20px;
    border-radius: 4px;
    margin-bottom: 10px;
    font-weight: 500;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    animation: slideIn 0.3s ease;
}

.message.success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.message.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f1aeb5;
}

@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .filter-row {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-group, .filter-group {
        flex: none;
        min-width: auto;
    }
    
    .order-details {
        grid-template-columns: 1fr;
    }
    
    .order-actions {
        justify-content: center;
    }
    
    .pagination-container {
        flex-direction: column;
        gap: 15px;
        align-items: center;
    }
}
</style>

<script>
class OrderManager {
    constructor() {
        this.apiBase = '/api/orders/orders.php';
        this.currentPage = 1;
        this.itemsPerPage = 10;
        this.currentSearch = '';
        this.currentStatus = '';
        this.currentOrderId = null;
        this.allOrders = [];
        this.init();
    }

    async init() {
        // Bind event listeners
        document.getElementById('searchBtn').addEventListener('click', () => this.handleSearch());
        document.getElementById('clearSearchBtn').addEventListener('click', () => this.clearSearch());
        document.getElementById('statusFilter').addEventListener('change', () => this.handleFilter());
        document.getElementById('refreshBtn').addEventListener('click', () => this.loadOrders());
        
        document.getElementById('searchInput').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                this.handleSearch();
            }
        });

        // Pagination event listeners
        document.getElementById('itemsPerPage').addEventListener('change', () => this.handleItemsPerPageChange());
        document.getElementById('pageJumpBtn').addEventListener('click', () => this.handlePageJump());
        document.getElementById('pageJumpInput').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                this.handlePageJump();
            }
        });

        // Load initial data
        await this.loadOrders();
    }

    async loadOrders() {
        this.showLoading();
        
        try {
            const params = new URLSearchParams({
                page: this.currentPage,
                limit: this.itemsPerPage,
                search: this.currentSearch,
                status: this.currentStatus
            });

            const response = await fetch(`${this.apiBase}?${params}`);
            const result = await response.json();

            if (result.success) {
                this.allOrders = result.data;
                this.renderOrders(result.data);
                this.renderPagination(result.pagination);
                this.updateStats(result.data);
            } else {
                this.showError(result.message || 'Gagal memuat pesanan');
                this.showEmptyState();
            }
        } catch (error) {
            console.error('Load orders error:', error);
            this.showError('Terjadi kesalahan saat memuat pesanan');
            this.showEmptyState();
        }
    }

    showLoading() {
        document.getElementById('loadingIndicator').style.display = 'block';
        document.getElementById('ordersList').style.display = 'none';
        document.getElementById('emptyState').style.display = 'none';
        document.getElementById('pagination').style.display = 'none';
    }

    showEmptyState() {
        document.getElementById('loadingIndicator').style.display = 'none';
        document.getElementById('ordersList').style.display = 'none';
        document.getElementById('emptyState').style.display = 'block';
        document.getElementById('pagination').style.display = 'none';
    }

    renderOrders(orders) {
        document.getElementById('loadingIndicator').style.display = 'none';
        
        if (!orders || orders.length === 0) {
            this.showEmptyState();
            return;
        }

        document.getElementById('ordersList').style.display = 'block';
        document.getElementById('emptyState').style.display = 'none';

        const ordersList = document.getElementById('ordersList');
        ordersList.innerHTML = orders.map(order => this.renderOrderCard(order)).join('');
    }

    renderOrderCard(order) {
        const statusClass = `status-${order.status.replace('_', '-')}`;
        const statusText = this.getStatusText(order.status);
        const formattedPrice = new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(order.total_price);
        
        const createdAt = new Date(order.created_at).toLocaleString('id-ID');
        
        const orderItems = order.order_items.map(item => `
            <div class="item-row">
                <div class="item-info">
                    ${item.main_image_path ? 
                        `<img src="${item.main_image_path}" alt="${item.product_name}" class="item-image">` :
                        '<div class="item-image" style="background: #f0f0f0; display: flex; align-items: center; justify-content: center; font-size: 12px;">No Image</div>'
                    }
                    <div>
                        <div style="font-weight: 500;">${item.product_name}</div>
                        <div style="color: #666; font-size: 12px;">Qty: ${item.quantity}</div>
                    </div>
                </div>
                <div class="item-price">
                    ${new Intl.NumberFormat('id-ID', {
                        style: 'currency',
                        currency: 'IDR',
                        maximumFractionDigits: 0
                    }).format(item.subtotal)}
                </div>
            </div>
        `).join('');

        const actions = this.renderOrderActions(order);

        return `
            <div class="order-card">
                <div class="order-header">
                    <div class="order-info">
                        <div class="order-id">Order #${order.order_id}</div>
                        <div class="order-meta">
                            <strong>Tanggal:</strong> ${createdAt} • 
                            <strong>Pembeli:</strong> ${order.buyer_name}
                        </div>
                    </div>
                    <div class="order-status ${statusClass}">${statusText}</div>
                </div>
                
                <div class="order-summary">
                    <div class="products-summary">
                        <h4>Produk (${order.order_items.length} item)</h4>
                        <div class="products-preview">
                            ${order.order_items.slice(0, 2).map(item => `
                                <div class="product-preview">
                                    <span>${item.product_name}</span>
                                    <span>x${item.quantity}</span>
                                </div>
                            `).join('')}
                            ${order.order_items.length > 2 ? `
                                <div class="more-products">+${order.order_items.length - 2} produk lainnya</div>
                            ` : ''}
                        </div>
                    </div>
                    
                    <div class="order-total">
                        <strong>Total: ${formattedPrice}</strong>
                    </div>
                </div>
                
                ${order.reject_reason ? `
                    <div class="reject-reason" style="background: #f8d7da; padding: 10px; border-radius: 4px; margin-bottom: 15px; border-left: 4px solid #dc3545;">
                        <strong>Alasan Penolakan:</strong> ${order.reject_reason}
                    </div>
                ` : ''}
                
                <div class="order-actions">
                    <button class="btn btn-outline" onclick="orderManager.openDetailModal(${order.order_id})">
                        Lihat Detail
                    </button>
                    ${actions || ''}
                </div>
            </div>
        `;
    }

    getStatusText(status) {
        const statusMap = {
            'waiting_approval': 'Menunggu Persetujuan',
            'approved': 'Disetujui',
            'on_delivery': 'Sedang Dikirim',
            'received': 'Selesai',
            'rejected': 'Ditolak'
        };
        return statusMap[status] || status;
    }

    getStatusClass(status) {
        const statusClassMap = {
            'waiting_approval': 'status-waiting',
            'approved': 'status-approved',
            'on_delivery': 'status-on-delivery',
            'received': 'status-received',
            'rejected': 'status-rejected'
        };
        return statusClassMap[status] || 'status-waiting';
    }

    generateStatusHistory(order) {
        const history = [];
        
        // Order created
        history.push({
            status: 'Pesanan Dibuat',
            date: order.created_at,
            icon: '📝',
            color: '#6c757d'
        });
        
        if (order.status === 'approved' || order.status === 'on_delivery' || order.status === 'received') {
            history.push({
                status: 'Disetujui',
                date: order.confirmed_at || order.created_at,,
                color: '#28a745'
            });
        }
        
        if (order.status === 'on_delivery' || order.status === 'received') {
            history.push({
                status: 'Sedang Dikirim',
                date: order.delivery_time || order.confirmed_at || order.created_at,
                color: '#007bff'
            });
        }
        
        if (order.status === 'received') {
            history.push({
                status: 'Diterima',
                date: order.received_at || order.delivery_time || order.created_at,
                color: '#6c757d'
            });
        }
        
        if (order.status === 'rejected') {
            history.push({
                status: 'Ditolak',
                date: order.confirmed_at || order.created_at,
                color: '#dc3545'
            });
        }
        
        return history.map(item => `
            <div class="history-item">
                <div class="history-icon" style="color: ${item.color};">${item.icon}</div>
                <div class="history-content">
                    <div class="history-status">${item.status}</div>
                    <div class="history-date">${new Date(item.date).toLocaleString('id-ID')}</div>
                </div>
            </div>
        `).join('');
    }

    renderOrderActions(order) {
        switch (order.status) {
            case 'waiting_approval':
                return `
                    <button class="btn btn-success" onclick="orderManager.approveOrder(${order.order_id})">
                        Setujui
                    </button>
                    <button class="btn btn-danger" onclick="orderManager.openRejectModal(${order.order_id})">
                        Tolak
                    </button>
                `;
            case 'approved':
                return `
                    <button class="btn btn-primary" onclick="orderManager.openDeliveryModal(${order.order_id})">
                        Atur Pengiriman
                    </button>
                `;
            default:
                return '';
        }
    }

    updateStats(orders) {
        const stats = {
            waiting_approval: 0,
            approved: 0,
            on_delivery: 0,
            received: 0,
            rejected: 0
        };

        orders.forEach(order => {
            if (stats.hasOwnProperty(order.status)) {
                stats[order.status]++;
            }
        });

        const statsHtml = `
            <div class="stat-item">
                <span>Menunggu:</span> 
                <span class="stat-badge waiting">${stats.waiting_approval}</span>
            </div>
            <div class="stat-item">
                <span>Disetujui:</span> 
                <span class="stat-badge approved">${stats.approved}</span>
            </div>
            <div class="stat-item">
                <span>Dikirim:</span> 
                <span class="stat-badge on-delivery">${stats.on_delivery}</span>
            </div>
            <div class="stat-item">
                <span>Selesai:</span> 
                <span class="stat-badge received">${stats.received}</span>
            </div>
            <div class="stat-item">
                <span>Ditolak:</span> 
                <span class="stat-badge rejected">${stats.rejected}</span>
            </div>
        `;

        document.getElementById('ordersStats').innerHTML = statsHtml;
    }

    renderPagination(pagination) {
        if (!pagination || pagination.total_pages <= 1) {
            document.getElementById('pagination').style.display = 'none';
            return;
        }

        document.getElementById('pagination').style.display = 'block';
        
        // Update pagination info
        const startItem = ((pagination.current_page - 1) * pagination.limit) + 1;
        const endItem = Math.min(pagination.current_page * pagination.limit, pagination.total_orders);
        const info = `Menampilkan ${startItem}-${endItem} dari ${pagination.total_orders} pesanan`;
        document.getElementById('paginationInfo').textContent = info;

        // Update items per page select
        document.getElementById('itemsPerPage').value = pagination.limit;

        // Update page jump input max value
        const pageJumpInput = document.getElementById('pageJumpInput');
        pageJumpInput.max = pagination.total_pages;
        pageJumpInput.value = pagination.current_page;

        // Update navigation buttons
        const firstPageBtn = document.getElementById('firstPageBtn');
        const prevPageBtn = document.getElementById('prevPageBtn');
        const nextPageBtn = document.getElementById('nextPageBtn');
        const lastPageBtn = document.getElementById('lastPageBtn');

        firstPageBtn.disabled = pagination.current_page <= 1;
        prevPageBtn.disabled = pagination.current_page <= 1;
        nextPageBtn.disabled = pagination.current_page >= pagination.total_pages;
        lastPageBtn.disabled = pagination.current_page >= pagination.total_pages;

        // Add click event listeners
        firstPageBtn.onclick = () => pagination.current_page > 1 ? this.changePage(1) : null;
        prevPageBtn.onclick = () => pagination.current_page > 1 ? this.changePage(pagination.current_page - 1) : null;
        nextPageBtn.onclick = () => pagination.current_page < pagination.total_pages ? this.changePage(pagination.current_page + 1) : null;
        lastPageBtn.onclick = () => pagination.current_page < pagination.total_pages ? this.changePage(pagination.total_pages) : null;

        // Render page numbers
        this.renderPageNumbers(pagination);
    }

    renderPageNumbers(pagination) {
        const pagesContainer = document.getElementById('paginationPages');
        let pagesHtml = '';
        
        const maxVisiblePages = 5;
        const currentPage = pagination.current_page;
        const totalPages = pagination.total_pages;
        
        let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
        let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);
        
        // Adjust start page if we're at the end
        if (endPage - startPage + 1 < maxVisiblePages) {
            startPage = Math.max(1, endPage - maxVisiblePages + 1);
        }

        // First page + ellipsis
        if (startPage > 1) {
            pagesHtml += `<button class="pagination-btn" onclick="orderManager.changePage(1)">1</button>`;
            if (startPage > 2) {
                pagesHtml += `<span class="pagination-ellipsis">...</span>`;
            }
        }

        // Page numbers
        for (let i = startPage; i <= endPage; i++) {
            const activeClass = i === currentPage ? 'active' : '';
            pagesHtml += `
                <button class="pagination-btn ${activeClass}" onclick="orderManager.changePage(${i})">
                    ${i}
                </button>
            `;
        }

        // Last page
        if (endPage < totalPages) {
            if (endPage < totalPages - 1) {
                pagesHtml += `<span class="pagination-ellipsis">...</span>`;
            }
            pagesHtml += `<button class="pagination-btn" onclick="orderManager.changePage(${totalPages})">${totalPages}</button>`;
        }

        pagesContainer.innerHTML = pagesHtml;
    }

    changePage(page) {
        this.currentPage = page;
        this.loadOrders();
    }

    handleItemsPerPageChange() {
        const itemsPerPage = parseInt(document.getElementById('itemsPerPage').value);
        this.itemsPerPage = itemsPerPage;
        this.currentPage = 1;
        this.loadOrders();
    }

    handlePageJump() {
        const pageInput = document.getElementById('pageJumpInput');
        const targetPage = parseInt(pageInput.value);
        const maxPage = parseInt(pageInput.max);
        
        if (targetPage && targetPage >= 1 && targetPage <= maxPage) {
            this.changePage(targetPage);
        } else {
            // Reset to current page if invalid
            pageInput.value = this.currentPage;
            this.showError(`Halaman harus antara 1 dan ${maxPage}`);
        }
    }

    handleSearch() {
        const searchInput = document.getElementById('searchInput');
        this.currentSearch = searchInput.value.trim();
        this.currentPage = 1;
        
        document.getElementById('clearSearchBtn').style.display = this.currentSearch ? 'inline-block' : 'none';
        this.loadOrders();
    }

    clearSearch() {
        document.getElementById('searchInput').value = '';
        document.getElementById('clearSearchBtn').style.display = 'none';
        this.currentSearch = '';
        this.currentPage = 1;
        this.loadOrders();
    }

    handleFilter() {
        const statusFilter = document.getElementById('statusFilter');
        this.currentStatus = statusFilter.value;
        this.currentPage = 1;
        this.loadOrders();
    }

    async approveOrder(orderId) {
        if (!confirm('Apakah Anda yakin ingin menyetujui pesanan ini?')) {
            return;
        }

        try {
            const response = await fetch(this.apiBase, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'approve',
                    order_id: orderId
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showSuccess(result.message);
                this.loadOrders();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Approve order error:', error);
            this.showError('Terjadi kesalahan saat menyetujui pesanan');
        }
    }

    openRejectModal(orderId) {
        this.currentOrderId = orderId;
        document.getElementById('rejectReason').value = '';
        document.getElementById('rejectModal').style.display = 'flex';
    }

    openDetailModal(orderId) {
        const order = this.allOrders.find(o => o.order_id === orderId);
        if (!order) {
            this.showError('Order tidak ditemukan');
            return;
        }

        const statusHistory = this.generateStatusHistory(order);
        const orderItems = order.order_items.map(item => {
            const formattedPrice = this.formatCurrency(item.price_at_order);
            const formattedSubtotal = this.formatCurrency(item.subtotal);
            return `
                <div class="detail-item">
                    <div class="item-image">
                        ${item.main_image_path ? 
                            `<img src="${item.main_image_path}" alt="${item.product_name}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">` :
                            '<div style="width: 60px; height: 60px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center;">📦</div>'
                        }
                    </div>
                    <div class="item-details">
                        <div class="item-name">${item.product_name}</div>
                        <div class="item-info">
                            <span>Harga: ${formattedPrice}</span> •
                            <span>Qty: ${item.quantity}</span> •
                            <span>Subtotal: ${formattedSubtotal}</span>
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        const detailContent = `
            <div class="detail-order-header">
                <h4>Order #${order.order_id}</h4>
                <div class="order-status ${this.getStatusClass(order.status)}">${this.getStatusText(order.status)}</div>
            </div>
            
            <div class="detail-sections">
                <div class="detail-section">
                    <h5>Informasi Pembeli</h5>
                    <div class="detail-content">
                        <p><strong>Nama:</strong> ${order.buyer_name}</p>
                        <p><strong>Email:</strong> ${order.buyer_email}</p>
                    </div>
                </div>
                
                <div class="detail-section">
                    <h5>Alamat Pengiriman</h5>
                    <div class="detail-content">
                        <p>${order.shipping_address}</p>
                    </div>
                </div>
                
                <div class="detail-section">
                    <h5>Produk yang Dipesan</h5>
                    <div class="detail-items">
                        ${orderItems}
                    </div>
                    <div class="detail-total">
                        <strong>Total Pesanan: ${this.formatCurrency(order.total_price)}</strong>
                    </div>
                </div>
                
                <div class="detail-section">
                    <h5>Riwayat Status</h5>
                    <div class="status-history">
                        ${statusHistory}
                    </div>
                </div>
                
                ${order.reject_reason ? `
                    <div class="detail-section">
                        <h5>Alasan Penolakan</h5>
                        <div class="detail-content">
                            <p style="color: #dc3545;">${order.reject_reason}</p>
                        </div>
                    </div>
                ` : ''}
                
                ${order.delivery_time ? `
                    <div class="detail-section">
                        <h5>Waktu Pengiriman</h5>
                        <div class="detail-content">
                            <p>${new Date(order.delivery_time).toLocaleString('id-ID')}</p>
                        </div>
                    </div>
                ` : ''}
            </div>
        `;

        document.getElementById('detailModalBody').innerHTML = detailContent;
        document.getElementById('detailModal').style.display = 'flex';
    }

    async confirmReject() {
        const reason = document.getElementById('rejectReason').value.trim();
        
        if (!reason) {
            alert('Harap masukkan alasan penolakan');
            return;
        }

        try {
            const response = await fetch(this.apiBase, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'reject',
                    order_id: this.currentOrderId,
                    reject_reason: reason
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showSuccess(result.message);
                this.closeRejectModal();
                this.loadOrders();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Reject order error:', error);
            this.showError('Terjadi kesalahan saat menolak pesanan');
        }
    }

    openDeliveryModal(orderId) {
        this.currentOrderId = orderId;
        
        // Set minimum date to tomorrow
        const tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        document.getElementById('deliveryTime').min = tomorrow.toISOString().slice(0, 16);
        document.getElementById('deliveryTime').value = '';
        
        document.getElementById('deliveryModal').style.display = 'flex';
    }

    async confirmDelivery() {
        const deliveryTime = document.getElementById('deliveryTime').value;
        
        if (!deliveryTime) {
            alert('Harap pilih waktu pengiriman');
            return;
        }

        try {
            const response = await fetch(this.apiBase, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'set_delivery',
                    order_id: this.currentOrderId,
                    delivery_time: deliveryTime
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showSuccess(result.message);
                this.closeDeliveryModal();
                this.loadOrders();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('Set delivery error:', error);
            this.showError('Terjadi kesalahan saat mengatur pengiriman');
        }
    }

    closeRejectModal() {
        document.getElementById('rejectModal').style.display = 'none';
        this.currentOrderId = null;
    }

    closeDeliveryModal() {
        document.getElementById('deliveryModal').style.display = 'none';
        this.currentOrderId = null;
    }

    showSuccess(message) {
        this.showMessage(message, 'success');
    }

    showError(message) {
        this.showMessage(message, 'error');
    }

    showMessage(message, type) {
        const container = document.getElementById('messageContainer');
        const messageElement = document.createElement('div');
        messageElement.className = `message ${type}`;
        messageElement.textContent = message;
        
        container.appendChild(messageElement);
        
        setTimeout(() => {
            messageElement.remove();
        }, 5000);
    }
}

// Global functions
function closeRejectModal() {
    orderManager.closeRejectModal();
}

function confirmReject() {
    orderManager.confirmReject();
}

function closeDetailModal() {
    document.getElementById('detailModal').style.display = 'none';
}

function closeDeliveryModal() {
    orderManager.closeDeliveryModal();
}

function confirmDelivery() {
    orderManager.confirmDelivery();
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.orderManager = new OrderManager();
});
</script>

<?php
require_once __DIR__ . '/components/footer.php';
?>
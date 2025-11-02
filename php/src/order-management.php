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
        this.currentPage = 1;
        this.itemsPerPage = 10;
        this.currentSearch = '';
        this.currentStatus = '';
        this.currentOrderId = null;
        this.allOrders = [];
        this.init();
    }

    init() {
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
        this.loadOrders();
    }

    loadOrders() {
        this.showLoading();
        
        try {
            const params = new URLSearchParams({
                page: this.currentPage,
                limit: this.itemsPerPage,
                search: this.currentSearch,
                status: this.currentStatus
            });

            // Create an XMLHttpRequest object
            const xhttp = new XMLHttpRequest();

            // Define a callback function
            xhttp.onload = () => {
                if (xhttp.status === 200) {
                    try {
                        const result = JSON.parse(xhttp.responseText);

                        if (result.success) {
                            this.allOrders = result.data;
                            this.renderOrders(result.data);
                            this.renderPagination(result.pagination);
                            this.updateStats(result.data);
                        } else {
                            this.showError(result.message || 'Gagal memuat pesanan');
                            this.showEmptyState();
                        }
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                        this.showError('Terjadi kesalahan saat memuat pesanan');
                        this.showEmptyState();
                    }
                } else {
                    this.showError('Gagal memuat pesanan');
                    this.showEmptyState();
                }
            };

            // Handle errors
            xhttp.onerror = () => {
                console.error('Load orders error:', xhttp.statusText);
                this.showError('Terjadi kesalahan saat memuat pesanan');
                this.showEmptyState();
            };

            // Send request
            xhttp.open('GET', `${this.apiBase}?${params}`);
            xhttp.send();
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
                date: order.confirmed_at || order.created_at,
                icon: '✓',
                color: '#28a745'
            });
        }
        
        if (order.status === 'on_delivery' || order.status === 'received') {
            history.push({
                status: 'Sedang Dikirim',
                date: order.delivery_time || order.confirmed_at || order.created_at,
                icon: '🚚',
                color: '#007bff'
            });
        }
        
        if (order.status === 'received') {
            history.push({
                status: 'Diterima',
                date: order.received_at || order.delivery_time || order.created_at,
                icon: '✅',
                color: '#6c757d'
            });
        }
        
        if (order.status === 'rejected') {
            history.push({
                status: 'Ditolak',
                date: order.confirmed_at || order.created_at,
                icon: '❌',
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

    approveOrder(orderId) {
        if (!confirm('Apakah Anda yakin ingin menyetujui pesanan ini?')) {
            return;
        }

        try {
            // Create an XMLHttpRequest object
            const xhttp = new XMLHttpRequest();

            // Define a callback function
            xhttp.onload = () => {
                if (xhttp.status === 200) {
                    try {
                        const result = JSON.parse(xhttp.responseText);

                        if (result.success) {
                            this.showSuccess(result.message);
                            this.loadOrders();
                        } else {
                            this.showError(result.message);
                        }
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                        this.showError('Terjadi kesalahan saat menyetujui pesanan');
                    }
                } else {
                    this.showError('Terjadi kesalahan saat menyetujui pesanan');
                }
            };

            // Handle errors
            xhttp.onerror = () => {
                console.error('Approve order error:', xhttp.statusText);
                this.showError('Terjadi kesalahan saat menyetujui pesanan');
            };

            // Send request
            xhttp.open('POST', this.apiBase);
            xhttp.setRequestHeader('Content-Type', 'application/json');
            xhttp.send(JSON.stringify({
                action: 'approve',
                order_id: orderId
            }));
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
                        <h5>Estimasi Waktu Tiba</h5>
                        <div class="detail-content">
                            <p>${new Date(order.delivery_time).toLocaleString('id-ID', {
                                timeZone: 'Asia/Jakarta',
                                year: 'numeric',
                                month: 'long', 
                                day: 'numeric',
                                hour: '2-digit',
                                minute: '2-digit'
                            })}</p>
                        </div>
                    </div>
                ` : ''}
            </div>
        `;

        document.getElementById('detailModalBody').innerHTML = detailContent;
        document.getElementById('detailModal').style.display = 'flex';
    }

    confirmReject() {
        const reason = document.getElementById('rejectReason').value.trim();
        
        if (!reason) {
            alert('Harap masukkan alasan penolakan');
            return;
        }

        try {
            // Create an XMLHttpRequest object
            const xhttp = new XMLHttpRequest();

            // Define a callback function
            xhttp.onload = () => {
                if (xhttp.status === 200) {
                    try {
                        const result = JSON.parse(xhttp.responseText);

                        if (result.success) {
                            this.showSuccess(result.message);
                            this.closeRejectModal();
                            this.loadOrders();
                        } else {
                            this.showError(result.message);
                        }
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                        this.showError('Terjadi kesalahan saat menolak pesanan');
                    }
                } else {
                    this.showError('Terjadi kesalahan saat menolak pesanan');
                }
            };

            // Handle errors
            xhttp.onerror = () => {
                console.error('Reject order error:', xhttp.statusText);
                this.showError('Terjadi kesalahan saat menolak pesanan');
            };

            // Send request
            xhttp.open('POST', this.apiBase);
            xhttp.setRequestHeader('Content-Type', 'application/json');
            xhttp.send(JSON.stringify({
                action: 'reject',
                order_id: this.currentOrderId,
                reject_reason: reason
            }));
        } catch (error) {
            console.error('Reject order error:', error);
            this.showError('Terjadi kesalahan saat menolak pesanan');
        }
    }

    openDeliveryModal(orderId) {
        this.currentOrderId = orderId;
        
        // Set minimum date to 2 minutes from now
        const now = new Date();
        now.setMinutes(now.getMinutes() + 2);
        document.getElementById('deliveryTime').min = now.toISOString().slice(0, 16);
        document.getElementById('deliveryTime').value = '';
        
        document.getElementById('deliveryModal').style.display = 'flex';
    }

    confirmDelivery() {
        const deliveryTime = document.getElementById('deliveryTime').value;
        
        if (!deliveryTime) {
            alert('Harap pilih estimasi waktu tiba');
            return;
        }

        // Validate that delivery time is at least 2 minutes from now
        const selectedTime = new Date(deliveryTime);
        const minTime = new Date();
        minTime.setMinutes(minTime.getMinutes() + 2);
        
        if (selectedTime < minTime) {
            alert('Estimasi waktu tiba harus minimal 2 menit dari sekarang');
            return;
        }

        try {
            // Create an XMLHttpRequest object
            const xhttp = new XMLHttpRequest();

            // Define a callback function
            xhttp.onload = () => {
                if (xhttp.status === 200) {
                    try {
                        const result = JSON.parse(xhttp.responseText);

                        if (result.success) {
                            this.showSuccess(result.message);
                            this.closeDeliveryModal();
                            this.loadOrders();
                        } else {
                            this.showError(result.message);
                        }
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                        this.showError('Terjadi kesalahan saat mengatur pengiriman');
                    }
                } else {
                    this.showError('Terjadi kesalahan saat mengatur pengiriman');
                }
            };

            // Handle errors
            xhttp.onerror = () => {
                console.error('Set delivery error:', xhttp.statusText);
                this.showError('Terjadi kesalahan saat mengatur pengiriman');
            };

            // Send request
            xhttp.open('POST', this.apiBase);
            xhttp.setRequestHeader('Content-Type', 'application/json');
            xhttp.send(JSON.stringify({
                action: 'set_delivery',
                order_id: this.currentOrderId,
                delivery_time: deliveryTime
            }));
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

    formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(amount);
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

    exportStatistics() {
        const exportBtn = document.getElementById('exportBtn');
        exportBtn.disabled = true;
        exportBtn.textContent = '⏳ Generating CSV...';

        try {
            // Create an XMLHttpRequest object
            const xhttp = new XMLHttpRequest();

            // Define a callback function
            xhttp.onload = () => {
                exportBtn.disabled = false;
                exportBtn.textContent = '📊 Export Statistics (CSV)';

                if (xhttp.status === 200) {
                    try {
                        const result = JSON.parse(xhttp.responseText);
                        
                        if (result.success) {
                            // Generate CSV from statistics
                            const csv = this.generateCSV(result.statistics);
                            this.downloadCSV(csv, `seller-statistics-${new Date().toISOString().split('T')[0]}.csv`);
                            this.showSuccess('Statistics exported successfully!');
                        } else {
                            this.showError(result.message || 'Failed to export statistics');
                        }
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                        this.showError('Failed to process export data');
                    }
                } else {
                    this.showError('Failed to export statistics');
                }
            };

            // Handle errors
            xhttp.onerror = () => {
                console.error('Export error:', xhttp.statusText);
                this.showError('Failed to export statistics');
                exportBtn.disabled = false;
                exportBtn.textContent = '📊 Export Statistics (CSV)';
            };

            // Send request
            xhttp.open('GET', '/utils/export-data.php');
            xhttp.send();
        } catch (error) {
            console.error('Export error:', error);
            this.showError('Failed to export statistics');
            exportBtn.disabled = false;
            exportBtn.textContent = '📊 Export Statistics (CSV)';
        }
    }

    generateCSV(stats) {
        const rows = [];
        
        // Helper function to format currency for CSV (without non-breaking spaces)
        const formatCurrencyForCSV = (amount) => {
            return new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }).format(amount).replace(/\u00A0/g, ' '); // Replace non-breaking space with regular space
        };
        
        // Header
        rows.push(['Seller Statistics Report']);
        rows.push(['Generated on', new Date().toLocaleString('id-ID')]);
        rows.push([]);
        
        // Overview Statistics
        rows.push(['OVERVIEW STATISTICS']);
        rows.push(['Metric', 'Value']);
        rows.push(['Total Orders', stats.overview.total_orders]);
        rows.push(['Total Revenue', formatCurrencyForCSV(stats.overview.total_revenue)]);
        rows.push(['Pending Orders', stats.overview.pending_orders]);
        rows.push(['Approved Orders', stats.overview.approved_orders]);
        rows.push(['On Delivery Orders', stats.overview.on_delivery_orders]);
        rows.push(['Completed Orders', stats.overview.completed_orders]);
        rows.push(['Rejected Orders', stats.overview.rejected_orders]);
        rows.push(['Total Products Sold', stats.overview.total_products_sold]);
        rows.push([]);
        
        // Monthly Statistics
        rows.push(['MONTHLY STATISTICS (Current Month)']);
        rows.push(['Metric', 'Value']);
        rows.push(['Orders This Month', stats.monthly.orders_count]);
        rows.push(['Revenue This Month', formatCurrencyForCSV(stats.monthly.revenue)]);
        rows.push(['Products Sold This Month', stats.monthly.products_sold]);
        rows.push(['Completed Orders This Month', stats.monthly.completed_orders]);
        rows.push([]);
        
        // Top Products
        rows.push(['TOP 10 SELLING PRODUCTS']);
        rows.push(['Rank', 'Product Name', 'Total Quantity Sold', 'Total Revenue', 'Number of Orders']);
        stats.top_products.forEach((product, index) => {
            rows.push([
                index + 1,
                product.product_name,
                product.total_quantity,
                formatCurrencyForCSV(product.total_revenue),
                product.order_count
            ]);
        });
        rows.push([]);
        
        // Revenue by Month (Last 12 months)
        rows.push(['REVENUE BY MONTH (Last 12 Months)']);
        rows.push(['Month', 'Orders', 'Revenue', 'Products Sold']);
        stats.revenue_by_month.forEach(month => {
            rows.push([
                month.month_name,
                month.order_count,
                formatCurrencyForCSV(month.revenue),
                month.products_sold
            ]);
        });
        
        // Convert to CSV string
        return rows.map(row => 
            row.map(cell => {
                // Escape cells containing commas, quotes, or newlines
                const cellStr = String(cell || '');
                if (cellStr.includes(',') || cellStr.includes('"') || cellStr.includes('\n')) {
                    return '"' + cellStr.replace(/"/g, '""') + '"';
                }
                return cellStr;
            }).join(',')
        ).join('\n');
    }

    downloadCSV(csv, filename) {
        // Add UTF-8 BOM to ensure proper encoding in Excel and other programs
        const BOM = '\uFEFF';
        const csvWithBOM = BOM + csv;
        
        const blob = new Blob([csvWithBOM], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        
        if (navigator.msSaveBlob) {
            // IE 10+
            navigator.msSaveBlob(blob, filename);
        } else {
            const url = URL.createObjectURL(blob);
            link.href = url;
            link.download = filename;
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }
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

// Add CSS for export button
const style = document.createElement('style');
style.textContent = `
    .dashboard-header {
        position: relative;
    }
    .btn-export {
        position: absolute;
        top: 0;
        right: 0;
        background: #28a745;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 500;
        transition: background 0.3s;
    }
    .btn-export:hover {
        background: #218838;
    }
    .btn-export:disabled {
        background: #6c757d;
        cursor: not-allowed;
    }
`;
document.head.appendChild(style);

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.orderManager = new OrderManager();
    
    // Handle URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    const statusParam = urlParams.get('status');
    
    if (statusParam) {
        const statusFilter = document.getElementById('statusFilter');
        if (statusFilter) {
            // Set the filter value
            statusFilter.value = statusParam;
            // Trigger the filter
            orderManager.handleFilter();
        }
    }
});
</script>

<?php
require_once __DIR__ . '/components/footer.php';
?>
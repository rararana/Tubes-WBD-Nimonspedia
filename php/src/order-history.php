<?php
// Start session before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication BEFORE including header
require_once __DIR__ . '/utils/auth.php';
requireRole('BUYER');

// Now safe to set page variables and include header
$pageTitle = 'Order History';
$pageCSS = ['order-history'];
require_once __DIR__ . '/components/header.php';

$user = getCurrentUser();
?>

<main class="order-history-page">
    <div class="container">
        <div class="page-header">
            <h1>📦 Order History</h1>
            <p>Lihat semua riwayat pembelian Anda</p>
        </div>

        <div id="alert-message" class="alert" style="display: none;"></div>

        <!-- Filter and Sort Controls -->
        <div class="controls-section">
            <div class="filter-controls">
                <button class="filter-btn active" data-status="all">
                    All Orders <span class="count" id="count-all">0</span>
                </button>
                <button class="filter-btn" data-status="waiting_approval">
                    Waiting Approval <span class="count" id="count-waiting_approval">0</span>
                </button>
                <button class="filter-btn" data-status="approved">
                    Approved <span class="count" id="count-approved">0</span>
                </button>
                <button class="filter-btn" data-status="on_delivery">
                    On Delivery <span class="count" id="count-on_delivery">0</span>
                </button>
                <button class="filter-btn" data-status="received">
                    Received <span class="count" id="count-received">0</span>
                </button>
                <button class="filter-btn" data-status="rejected">
                    Rejected <span class="count" id="count-rejected">0</span>
                </button>
            </div>

            <div class="sort-control">
                <label for="sort-select">Sort by:</label>
                <select id="sort-select">
                    <option value="newest">Newest First</option>
                    <option value="oldest">Oldest First</option>
                </select>
            </div>
        </div>

        <!-- Loading State -->
        <div id="loading-state" class="loading-state">
            <div class="spinner"></div>
            <p>Loading orders...</p>
        </div>

        <!-- Orders List -->
        <div id="orders-container" class="orders-container" style="display: none;">
            <!-- Orders will be loaded here -->
        </div>

        <!-- Empty State -->
        <div id="empty-state" class="empty-state" style="display: none;">
            <div class="empty-icon">📦</div>
            <h2>Tidak ada order yang ditemukan</h2>
            <p id="empty-message">Anda belum melakukan order</p>
            <a href="/product-discovery.php" class="btn-shop">Mulai Belanja</a>
        </div>
    </div>
</main>

<!-- Order Detail Modal -->
<div id="order-detail-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Order Details</h2>
            <button class="modal-close" onclick="closeOrderDetailModal()">&times;</button>
        </div>
        <div id="modal-body" class="modal-body">
            <!-- Order details will be loaded here -->
        </div>
    </div>
</div>

<script src="/public/js/order-history.js"></script>

<?php
require_once __DIR__ . '/components/footer.php';
?>

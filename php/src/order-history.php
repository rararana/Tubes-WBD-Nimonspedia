<?php
$pageTitle = 'Order History';
$pageCSS = ['order-history'];
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/utils/auth.php';

// Require buyer authentication
requireRole('BUYER');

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
            <h2>No Orders Found</h2>
            <p id="empty-message">You haven't placed any orders yet</p>
            <a href="/product-discovery.php" class="btn-shop">Start Shopping</a>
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

<script>
let allOrders = [];
let currentFilter = 'all';
let currentSort = 'newest';

// Status badge configurations
const statusConfig = {
    waiting_approval: { label: 'Waiting Approval', color: 'warning', icon: '⏳' },
    approved: { label: 'Approved', color: 'info', icon: '✓' },
    on_delivery: { label: 'On Delivery', color: 'primary', icon: '🚚' },
    received: { label: 'Received', color: 'success', icon: '✓' },
    rejected: { label: 'Rejected', color: 'danger', icon: '✗' }
};

// Format currency
function formatCurrency(amount) {
    return 'Rp ' + parseInt(amount).toLocaleString('id-ID');
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    const options = { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return date.toLocaleDateString('id-ID', options);
}

// Show alert
function showAlert(message, type = 'success') {
    const alert = document.getElementById('alert-message');
    alert.textContent = message;
    alert.className = `alert alert-${type}`;
    alert.style.display = 'block';
    
    window.scrollTo({ top: 0, behavior: 'smooth' });
    
    setTimeout(() => {
        alert.style.display = 'none';
    }, 5000);
}

// Load orders
function loadOrders() {
    try {
        // Create an XMLHttpRequest object
        const xhttp = new XMLHttpRequest();

        // Define a callback function
        xhttp.onload = function() {
            document.getElementById('loading-state').style.display = 'none';

            if (xhttp.status === 200) {
                try {
                    const result = JSON.parse(xhttp.responseText);

                    if (result.success && result.data && result.data.length > 0) {
                        allOrders = result.data;
                        updateOrderCounts();
                        renderOrders();
                        document.getElementById('orders-container').style.display = 'block';
                        document.getElementById('empty-state').style.display = 'none';
                    } else {
                        document.getElementById('orders-container').style.display = 'none';
                        document.getElementById('empty-state').style.display = 'block';
                        updateEmptyMessage();
                    }
                } catch (parseError) {
                    console.error('Parse error:', parseError);
                    document.getElementById('empty-state').style.display = 'block';
                    document.getElementById('empty-message').textContent = 'Failed to load orders. Please try again.';
                }
            } else {
                document.getElementById('empty-state').style.display = 'block';
                document.getElementById('empty-message').textContent = 'Failed to load orders. Please try again.';
            }
        };

        // Handle errors
        xhttp.onerror = function() {
            console.error('Error loading orders:', xhttp.statusText);
            document.getElementById('loading-state').style.display = 'none';
            document.getElementById('empty-state').style.display = 'block';
            document.getElementById('empty-message').textContent = 'Failed to load orders. Please try again.';
        };

        // Send request
        xhttp.open('GET', '/api/order/order.php');
        xhttp.send();
    } catch (error) {
        console.error('Error loading orders:', error);
        document.getElementById('loading-state').style.display = 'none';
        document.getElementById('empty-state').style.display = 'block';
        document.getElementById('empty-message').textContent = 'Failed to load orders. Please try again.';
    }
}

// Update order counts
function updateOrderCounts() {
    const counts = {
        all: allOrders.length,
        waiting_approval: 0,
        approved: 0,
        on_delivery: 0,
        received: 0,
        rejected: 0
    };

    allOrders.forEach(order => {
        if (counts[order.status] !== undefined) {
            counts[order.status]++;
        }
    });

    Object.keys(counts).forEach(status => {
        const countEl = document.getElementById(`count-${status}`);
        if (countEl) {
            countEl.textContent = counts[status];
        }
    });
}

// Filter and sort orders
function getFilteredOrders() {
    let filtered = currentFilter === 'all' 
        ? [...allOrders] 
        : allOrders.filter(order => order.status === currentFilter);

    // Sort orders
    filtered.sort((a, b) => {
        const dateA = new Date(a.created_at);
        const dateB = new Date(b.created_at);
        return currentSort === 'newest' ? dateB - dateA : dateA - dateB;
    });

    return filtered;
}

// Update empty message based on filter
function updateEmptyMessage() {
    const messageEl = document.getElementById('empty-message');
    if (currentFilter === 'all') {
        messageEl.textContent = "You haven't placed any orders yet";
    } else {
        const status = statusConfig[currentFilter]?.label || currentFilter;
        messageEl.textContent = `No orders with status "${status}"`;
    }
}

// Render orders
function renderOrders() {
    const container = document.getElementById('orders-container');
    const filtered = getFilteredOrders();

    if (filtered.length === 0) {
        container.style.display = 'none';
        document.getElementById('empty-state').style.display = 'block';
        updateEmptyMessage();
        return;
    }

    container.style.display = 'block';
    document.getElementById('empty-state').style.display = 'none';

    let html = '';

    filtered.forEach(order => {
        const config = statusConfig[order.status] || { label: order.status, color: 'secondary', icon: '•' };
        const needsConfirmation = order.status === 'on_delivery' && isDelivered(order.delivery_time);
        
        html += `
            <div class="order-card ${needsConfirmation ? 'needs-confirmation' : ''}">
                <div class="order-header">
                    <div class="order-info">
                        <h3>Order #${order.order_id}</h3>
                        <p class="order-date">${formatDate(order.created_at)}</p>
                        <p class="store-name">🏪 ${escapeHtml(order.store_name)}</p>
                    </div>
                    <div class="order-status">
                        <span class="status-badge status-${config.color}">
                            ${config.icon} ${config.label}
                        </span>
                        ${needsConfirmation ? '<span class="overdue-badge">⚠️ Confirm Receipt</span>' : ''}
                    </div>
                </div>

                <div class="order-items">
                    ${renderOrderItems(order.items)}
                </div>

                <div class="order-footer">
                    <div class="order-total">
                        <span>Total:</span>
                        <strong>${formatCurrency(order.total_price)}</strong>
                    </div>
                    <div class="order-actions">
                        <button class="btn-detail" onclick="showOrderDetail(${order.order_id})">
                            View Details
                        </button>
                        ${needsConfirmation ? `
                            <button class="btn-confirm" onclick="confirmReceipt(${order.order_id})">
                                Confirm Receipt
                            </button>
                        ` : ''}
                    </div>
                </div>

                ${order.status === 'rejected' && order.reject_reason ? `
                    <div class="reject-info">
                        <strong>❌ Order Rejected</strong>
                        <p><strong>Reason:</strong> ${escapeHtml(order.reject_reason)}</p>
                        <p><strong>Refund:</strong> <span class="refund-amount">${formatCurrency(order.total_price)}</span> has been refunded to your balance</p>
                    </div>
                ` : ''}
            </div>
        `;
    });

    container.innerHTML = html;
}

// Render order items (max 3, show +N more if more items)
function renderOrderItems(items) {
    const maxDisplay = 3;
    const displayItems = items.slice(0, maxDisplay);
    const remaining = items.length - maxDisplay;

    let html = '<div class="items-list">';
    
    displayItems.forEach(item => {
        const imageSrc = item.main_image_path || '/public/images/products/default.png';
        html += `
            <div class="item-preview">
                <img src="${imageSrc}" alt="${escapeHtml(item.product_name)}" onerror="this.src='/public/images/products/default.png'">
                <div class="item-info">
                    <p class="item-name">${escapeHtml(item.product_name)}</p>
                    <p class="item-quantity">${item.quantity}x ${formatCurrency(item.price_at_order)}</p>
                </div>
            </div>
        `;
    });

    if (remaining > 0) {
        html += `<div class="more-items">+${remaining} more item${remaining > 1 ? 's' : ''}</div>`;
    }

    html += '</div>';
    return html;
}

function isDelivered(deliveredTime) {
    if (!deliveredTime) return false;
    const deliveryDate = new Date(deliveredTime);
    const now = new Date();
    // Return true if current time is after delivery time
    return now > deliveryDate;
}

// Show order detail modal
function showOrderDetail(orderId) {
    try {
        // Create an XMLHttpRequest object
        const xhttp = new XMLHttpRequest();

        // Define a callback function
        xhttp.onload = function() {
            if (xhttp.status === 200) {
                try {
                    const result = JSON.parse(xhttp.responseText);

                    if (result.success && result.data) {
                        const order = result.data;
                        const config = statusConfig[order.status] || { label: order.status, color: 'secondary', icon: '•' };
                        const needsConfirmation = order.status === 'on_delivery' && isDelivered(order.delivery_time);

                        let html = `
                            <div class="detail-section">
                                <h3>Order Information</h3>
                                <div class="detail-grid">
                                    <div class="detail-item">
                                        <span class="label">Order ID:</span>
                                        <span class="value">#${order.order_id}</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="label">Status:</span>
                                        <span class="value">
                                            <span class="status-badge status-${config.color}">
                                                ${config.icon} ${config.label}
                                            </span>
                                        </span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="label">Store:</span>
                                        <span class="value">${escapeHtml(order.store_name)}</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="label">Order Date:</span>
                                        <span class="value">${formatDate(order.created_at)}</span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="label">Total Price:</span>
                                        <span class="value"><strong>${formatCurrency(order.total_price)}</strong></span>
                                    </div>
                                </div>
                            </div>

                            <div class="detail-section">
                                <h3>Shipping Address</h3>
                                <p class="address-text">${escapeHtml(order.shipping_address).replace(/\n/g, '<br>')}</p>
                            </div>

                            <div class="detail-section">
                                <h3>Order Items</h3>
                                <div class="detail-items">
                                    ${order.items.map(item => {
                                        const imageSrc = item.main_image_path || '/public/images/products/default.png';
                                        return `
                                            <div class="detail-item-row">
                                                <img src="${imageSrc}" alt="${escapeHtml(item.product_name)}" onerror="this.src='/public/images/products/default.png'">
                                                <div class="item-details">
                                                    <p class="item-name">${escapeHtml(item.product_name)}</p>
                                                    <p class="item-price">${formatCurrency(item.price_at_order)} × ${item.quantity}</p>
                                                </div>
                                                <div class="item-subtotal">
                                                    ${formatCurrency(item.price_at_order * item.quantity)}
                                                </div>
                                            </div>
                                        `;
                                    }).join('')}
                                </div>
                            </div>

                            ${order.status === 'on_delivery' ? `
                                <div class="detail-section delivery-info">
                                    <h3>🚚 Delivery Information</h3>
                                    <p><strong>Time Of Arrival:</strong> ${formatDate(order.delivery_time)}</p>
                                    ${needsConfirmation ? `
                                        <div class="alert alert-warning">
                                            ⚠️ <strong>Action Required:</strong> Delivery time has passed. Please confirm receipt of your order.
                                        </div>
                                    ` : ''}
                                </div>
                            ` : ''}

                            ${order.status === 'rejected' && order.reject_reason ? `
                                <div class="detail-section reject-section">
                                    <h3>❌ Rejection Information</h3>
                                    <p><strong>Reason:</strong></p>
                                    <p class="reject-reason">${escapeHtml(order.reject_reason)}</p>
                                    <div class="refund-info-box">
                                        <p><strong>💰 Refund Amount:</strong> <span class="refund-amount">${formatCurrency(order.total_price)}</span></p>
                                        <p class="refund-note">The amount has been automatically refunded to your balance</p>
                                    </div>
                                </div>
                            ` : ''}

                            ${needsConfirmation ? `
                                <div class="modal-actions">
                                    <button class="btn-confirm-modal" onclick="confirmReceipt(${order.order_id})">
                                        Confirm Receipt
                                    </button>
                                </div>
                            ` : ''}
                        `;

                        document.getElementById('modal-body').innerHTML = html;
                        document.getElementById('order-detail-modal').classList.add('active');
                    } else {
                        showAlert('Failed to load order details', 'error');
                    }
                } catch (parseError) {
                    console.error('Parse error:', parseError);
                    showAlert('Failed to load order details', 'error');
                }
            } else {
                showAlert('Failed to load order details', 'error');
            }
        };

        // Handle errors
        xhttp.onerror = function() {
            console.error('Error loading order detail:', xhttp.statusText);
            showAlert('Failed to load order details', 'error');
        };

        // Send request
        xhttp.open('GET', `/api/order/order.php?order_id=${orderId}`);
        xhttp.send();
    } catch (error) {
        console.error('Error loading order detail:', error);
        showAlert('Failed to load order details', 'error');
    }
}
                            </div>
                        ` : ''}
                    </div>
                ` : ''}

                ${order.status === 'rejected' && order.reject_reason ? `
                    <div class="detail-section reject-section">
                        <h3>❌ Rejection Information</h3>
                        <p><strong>Reason:</strong></p>
                        <p class="reject-reason">${escapeHtml(order.reject_reason)}</p>
                        <div class="refund-info-box">
                            <p><strong>💰 Refund Amount:</strong> <span class="refund-amount">${formatCurrency(order.total_price)}</span></p>
                            <p class="refund-note">The amount has been automatically refunded to your balance</p>
                        </div>
                    </div>
                ` : ''}

                ${needsConfirmation ? `
                    <div class="modal-actions">
                        <button class="btn-confirm-modal" onclick="confirmReceipt(${order.order_id})">
                            Confirm Receipt
                        </button>
                    </div>
                ` : ''}
            `;

            document.getElementById('modal-body').innerHTML = html;
            document.getElementById('order-detail-modal').classList.add('active');
        } else {
            showAlert('Failed to load order details', 'error');
        }
    } catch (error) {
        console.error('Error loading order detail:', error);
        showAlert('Failed to load order details', 'error');
    }
}

// Close order detail modal
function closeOrderDetailModal() {
    document.getElementById('order-detail-modal').classList.remove('active');
}

// Confirm receipt
function confirmReceipt(orderId) {
    if (!confirm('Confirm that you have received this order?')) {
        return;
    }

    try {
        // Create an XMLHttpRequest object
        const xhttp = new XMLHttpRequest();

        // Define a callback function
        xhttp.onload = function() {
            if (xhttp.status === 200) {
                try {
                    const result = JSON.parse(xhttp.responseText);

                    if (result.success) {
                        showAlert('Order confirmed successfully!', 'success');
                        closeOrderDetailModal();
                        loadOrders(); // Reload orders
                    } else {
                        showAlert(result.message || 'Failed to confirm order', 'error');
                    }
                } catch (parseError) {
                    console.error('Parse error:', parseError);
                    showAlert('Failed to confirm order', 'error');
                }
            } else {
                showAlert('Failed to confirm order', 'error');
            }
        };

        // Handle errors
        xhttp.onerror = function() {
            console.error('Error confirming receipt:', xhttp.statusText);
            showAlert('Failed to confirm order', 'error');
        };

        // Send request
        xhttp.open('PUT', '/api/order/order.php');
        xhttp.setRequestHeader('Content-Type', 'application/json');
        xhttp.send(JSON.stringify({
            order_id: orderId,
            action: 'confirm_received'
        }));
    } catch (error) {
        console.error('Error confirming receipt:', error);
        showAlert('Failed to confirm order', 'error');
    }
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Filter button handlers
document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        currentFilter = this.dataset.status;
        renderOrders();
    });
});

// Sort select handler
document.getElementById('sort-select').addEventListener('change', function() {
    currentSort = this.value;
    renderOrders();
});

// Load orders on page load
document.addEventListener('DOMContentLoaded', loadOrders);

// Check for success message from checkout
window.addEventListener('DOMContentLoaded', function() {
    const successMsg = sessionStorage.getItem('checkout_success');
    if (successMsg) {
        showAlert(successMsg, 'success');
        sessionStorage.removeItem('checkout_success');
    }
});

// Close modal when clicking outside
document.getElementById('order-detail-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeOrderDetailModal();
    }
});
</script>

<?php
require_once __DIR__ . '/components/footer.php';
?>

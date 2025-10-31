<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'Checkout';
$pageCSS = ['checkout'];
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/utils/auth.php';

// Require buyer authentication
requireRole('BUYER');

$user = getCurrentUser();
?>

<main>
    <div class="checkout-container">
        <div class="checkout-header">
            <h1>💳 Checkout</h1>
            <p>Selesaikan pembelian Anda</p>
        </div>

        <div id="alert-message" class="alert"></div>

        <div id="loading-state" class="loading-state">
            <div class="spinner"></div>
            <p>Memuat data checkout...</p>
        </div>

        <div id="checkout-content" class="checkout-content" style="display: none;">
            <!-- Left Column: Order Summary -->
            <div class="checkout-main">
                <!-- Shipping Address -->
                <div class="checkout-section">
                    <div class="section-header">
                        <h2>📍 Alamat Pengiriman</h2>
                        <button class="btn-edit" onclick="toggleAddressEdit()">Edit</button>
                    </div>
                    <div id="address-display" class="address-display">
                        <p class="address-name"><?= htmlspecialchars($user['name']) ?></p>
                        <p class="address-text"><?= nl2br(htmlspecialchars($user['address'])) ?></p>
                    </div>
                    <div id="address-edit" class="address-edit" style="display: none;">
                        <textarea id="shipping-address" rows="4" placeholder="Masukkan alamat lengkap pengiriman..."><?= htmlspecialchars($user['address']) ?></textarea>
                        <div class="address-actions">
                            <button class="btn-cancel-edit" onclick="toggleAddressEdit()">Batal</button>
                            <button class="btn-save-edit" onclick="saveAddress()">Simpan</button>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="checkout-section">
                    <h2>🛍️ Ringkasan Pesanan</h2>
                    <div id="order-items">
                        <!-- Order items will be loaded here -->
                    </div>
                </div>
            </div>

            <!-- Right Column: Payment Summary -->
            <div class="checkout-sidebar">
                <!-- Balance Info -->
                <div class="balance-card">
                    <h3>💰 Informasi Saldo</h3>
                    <div class="balance-row">
                        <span>Saldo Saat Ini:</span>
                        <strong id="current-balance">Rp <?= number_format($user['balance'], 0, ',', '.') ?></strong>
                    </div>
                    <div class="balance-row">
                        <span>Total Belanja:</span>
                        <strong id="total-payment" class="text-primary">Rp 0</strong>
                    </div>
                    <div class="balance-divider"></div>
                    <div class="balance-row">
                        <span>Saldo Setelah Checkout:</span>
                        <strong id="balance-after" class="text-success">Rp <?= number_format($user['balance'], 0, ',', '.') ?></strong>
                    </div>
                    <div id="insufficient-balance-warning" class="balance-warning" style="display: none;">
                        ⚠️ Saldo tidak mencukupi!
                        <button class="btn-topup-link" id="openTopupModal">Top-up Balance</button>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="summary-card">
                    <h3>📋 Ringkasan Pembayaran</h3>
                    <div id="store-summaries">
                        <!-- Store summaries will be loaded here -->
                    </div>
                    <div class="summary-divider"></div>
                    <div class="summary-row grand-total">
                        <span>Total Keseluruhan:</span>
                        <strong id="grand-total">Rp 0</strong>
                    </div>
                    <button class="btn-checkout" id="btn-process-checkout" disabled>
                        <span id="checkout-btn-text">Proses Checkout</span>
                    </button>
                    <p class="checkout-note">Dengan melanjutkan, Anda menyetujui untuk melakukan pembelian</p>
                </div>
            </div>
        </div>

        <div id="empty-checkout" class="empty-checkout" style="display: none;">
            <div class="empty-icon">🛒</div>
            <h2>Tidak Ada Item untuk Checkout</h2>
            <p>Silakan tambahkan produk ke keranjang terlebih dahulu</p>
            <a href="/cart.php" class="btn-back-cart">Kembali ke Keranjang</a>
        </div>
    </div>
</main>

<!-- Checkout Confirmation Modal -->
<div id="checkout-modal" class="modal">
    <div class="modal-content">
        <h3>Konfirmasi Checkout</h3>
        <div id="checkout-modal-body">
            <p>Apakah Anda yakin ingin melanjutkan checkout?</p>
            <div class="modal-summary">
                <div class="modal-summary-row">
                    <span>Total Item:</span>
                    <strong id="modal-total-items">0</strong>
                </div>
                <div class="modal-summary-row">
                    <span>Total Pembayaran:</span>
                    <strong id="modal-total-payment" class="text-primary">Rp 0</strong>
                </div>
                <div class="modal-summary-row">
                    <span>Jumlah Toko:</span>
                    <strong id="modal-total-stores">0</strong>
                </div>
            </div>
            <p class="modal-note">Order akan dibuat terpisah untuk setiap toko dan menunggu persetujuan seller.</p>
        </div>
        <div class="modal-actions">
            <button class="btn-cancel" onclick="closeCheckoutModal()">Batal</button>
            <button class="btn-confirm" onclick="confirmCheckout()">Ya, Checkout</button>
        </div>
    </div>
</div>

<!-- Processing Modal -->
<div id="processing-modal" class="modal" data-backdrop="static">
    <div class="modal-content">
        <div class="processing-content">
            <div class="spinner"></div>
            <h3>Memproses Checkout...</h3>
            <p>Mohon tunggu, jangan tutup halaman ini</p>
        </div>
    </div>
</div>

<script>
let cartData = [];
let shippingAddress = <?= json_encode($user['address'] ?? '') ?>;
let currentBalance = <?= json_encode($user['balance'] ?? 0) ?>;

// Format currency
function formatCurrency(amount) {
    return 'Rp ' + parseInt(amount).toLocaleString('id-ID');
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

// Load cart data
function loadCart() {
    try {
        // Create an XMLHttpRequest object
        const xhttp = new XMLHttpRequest();

        // Define a callback function
        xhttp.onload = function() {
            document.getElementById('loading-state').style.display = 'none';

            if (xhttp.status === 200) {
                try {
                    const result = JSON.parse(xhttp.responseText);

                    if (result.success && result.data.length > 0) {
                        cartData = result.data;
                        
                        if (cartData.length === 0) {
                            document.getElementById('checkout-content').style.display = 'none';
                            document.getElementById('empty-checkout').style.display = 'block';
                            return;
                        }
                        
                        renderCheckout();
                        document.getElementById('checkout-content').style.display = 'grid';
                        document.getElementById('empty-checkout').style.display = 'none';
                    } else {
                        document.getElementById('checkout-content').style.display = 'none';
                        document.getElementById('empty-checkout').style.display = 'block';
                    }
                } catch (parseError) {
                    console.error('Parse error:', parseError);
                    showAlert('Gagal memuat data checkout', 'error');
                    document.getElementById('empty-checkout').style.display = 'block';
                }
            } else {
                showAlert('Gagal memuat data checkout', 'error');
                document.getElementById('empty-checkout').style.display = 'block';
            }
        };

        // Handle errors
        xhttp.onerror = function() {
            console.error('Error loading cart:', xhttp.statusText);
            showAlert('Gagal memuat data checkout', 'error');
            document.getElementById('loading-state').style.display = 'none';
            document.getElementById('empty-checkout').style.display = 'block';
        };

        // Send request
        xhttp.open('GET', '/api/cart/cart.php');
        xhttp.send();
    } catch (error) {
        console.error('Error loading cart:', error);
        showAlert('Gagal memuat data checkout', 'error');
        document.getElementById('loading-state').style.display = 'none';
        document.getElementById('empty-checkout').style.display = 'block';
    }
}

// Group items by store
function groupByStore(items) {
    const groups = {};
    items.forEach(item => {
        if (!groups[item.store_id]) {
            groups[item.store_id] = {
                store_name: item.store_name,
                items: []
            };
        }
        groups[item.store_id].items.push(item);
    });
    return groups;
}

// Render checkout
function renderCheckout() {
    const groups = groupByStore(cartData);
    let grandTotal = 0;
    let totalItems = 0;

    // Render order items
    let orderHtml = '';
    let summaryHtml = '';

    Object.keys(groups).forEach(storeId => {
        const group = groups[storeId];
        let storeTotal = 0;

        orderHtml += `
            <div class="store-group">
                <div class="store-header">
                    <span class="store-icon">🏪</span>
                    <span class="store-name">${escapeHtml(group.store_name)}</span>
                </div>
        `;

        group.items.forEach(item => {
            const subtotal = item.quantity * item.price;
            storeTotal += subtotal;
            grandTotal += subtotal;
            totalItems++;

            const imageSrc = item.main_image_path || '/public/images/products/default.png';
            const stockWarning = item.stock === 0 ? '<span class="stock-warning">⚠️ Stok habis</span>' : '';

            orderHtml += `
                <div class="order-item ${item.stock === 0 ? 'out-of-stock' : ''}">
                    <img src="${imageSrc}" alt="${escapeHtml(item.product_name)}" class="item-image" onerror="this.src='/public/images/products/default.png'">
                    <div class="item-details">
                        <h4 class="item-name">${escapeHtml(item.product_name)}</h4>
                        <p class="item-price">${formatCurrency(item.price)} × ${item.quantity}</p>
                        ${stockWarning}
                    </div>
                    <div class="item-subtotal">
                        ${formatCurrency(subtotal)}
                    </div>
                </div>
            `;
        });

        orderHtml += `
                <div class="store-total">
                    <span>Subtotal ${escapeHtml(group.store_name)}:</span>
                    <strong>${formatCurrency(storeTotal)}</strong>
                </div>
            </div>
        `;

        // Add to summary
        summaryHtml += `
            <div class="summary-row">
                <span>${escapeHtml(group.store_name)}:</span>
                <span>${formatCurrency(storeTotal)}</span>
            </div>
        `;
    });

    document.getElementById('order-items').innerHTML = orderHtml;
    document.getElementById('store-summaries').innerHTML = summaryHtml;
    document.getElementById('total-payment').textContent = formatCurrency(grandTotal);
    document.getElementById('grand-total').textContent = formatCurrency(grandTotal);

    // Update balance info
    updateBalanceInfo(grandTotal);

    // Store data for modal
    window.checkoutData = {
        totalItems,
        grandTotal,
        storeCount: Object.keys(groups).length
    };
}

// Update balance info
function updateBalanceInfo(totalPayment) {
    const balanceAfter = currentBalance - totalPayment;
    const balanceAfterElement = document.getElementById('balance-after');
    const warningElement = document.getElementById('insufficient-balance-warning');
    const checkoutBtn = document.getElementById('btn-process-checkout');

    document.getElementById('current-balance').textContent = formatCurrency(currentBalance);
    balanceAfterElement.textContent = formatCurrency(balanceAfter);

    if (balanceAfter < 0) {
        balanceAfterElement.className = 'text-danger';
        warningElement.style.display = 'block';
        checkoutBtn.disabled = true;
    } else {
        balanceAfterElement.className = 'text-success';
        warningElement.style.display = 'none';
        
        // Check if any item is out of stock
        const hasOutOfStock = cartData.some(item => item.stock === 0 || item.quantity > item.stock);
        checkoutBtn.disabled = hasOutOfStock;
    }
}

// Toggle address edit
function toggleAddressEdit() {
    const display = document.getElementById('address-display');
    const edit = document.getElementById('address-edit');
    
    if (edit.style.display === 'none') {
        display.style.display = 'none';
        edit.style.display = 'block';
    } else {
        display.style.display = 'block';
        edit.style.display = 'none';
    }
}

// Save address
function saveAddress() {
    const newAddress = document.getElementById('shipping-address').value.trim();
    
    if (newAddress === '') {
        showAlert('Alamat tidak boleh kosong', 'error');
        return;
    }

    shippingAddress = newAddress;
    document.querySelector('.address-text').innerHTML = newAddress.replace(/\n/g, '<br>');
    toggleAddressEdit();
    showAlert('Alamat berhasil diperbarui', 'success');
}

// Show checkout modal
function showCheckoutModal() {
    if (!window.checkoutData) return;

    document.getElementById('modal-total-items').textContent = window.checkoutData.totalItems;
    document.getElementById('modal-total-payment').textContent = formatCurrency(window.checkoutData.grandTotal);
    document.getElementById('modal-total-stores').textContent = window.checkoutData.storeCount + ' toko';
    
    document.getElementById('checkout-modal').classList.add('active');
}

// Close checkout modal
function closeCheckoutModal() {
    document.getElementById('checkout-modal').classList.remove('active');
}

// Process checkout
function confirmCheckout() {
    closeCheckoutModal();
    
    // Show processing modal
    document.getElementById('processing-modal').classList.add('active');
    
    try {
        const groups = groupByStore(cartData);
        const storeIds = Object.keys(groups);
        
        let successCount = 0;
        let failedStores = [];
        let completedRequests = 0;
        
        // Create orders for each store
        storeIds.forEach((storeId) => {
            // Create an XMLHttpRequest object
            const xhttp = new XMLHttpRequest();

            // Define a callback function
            xhttp.onload = function() {
                completedRequests++;
                
                console.log('Response received for store:', storeId, 'Status:', xhttp.status, 'Response:', xhttp.responseText);

                if (xhttp.status === 200 || xhttp.status === 201) {
                    try {
                        const result = JSON.parse(xhttp.responseText);

                        if (result.success) {
                            successCount++;
                        } else {
                            failedStores.push({
                                store: groups[storeId].store_name,
                                error: result.message
                            });
                        }
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                        failedStores.push({
                            store: groups[storeId].store_name,
                            error: 'Gagal memproses response: ' + parseError.message
                        });
                    }
                } else {
                    // Handle HTTP errors
                    let errorMessage = 'HTTP Error: ' + xhttp.status;
                    try {
                        const errorResult = JSON.parse(xhttp.responseText);
                        errorMessage = errorResult.message || errorMessage;
                    } catch (e) {
                        // Use default error message
                    }
                    
                    failedStores.push({
                        store: groups[storeId].store_name,
                        error: errorMessage
                    });
                }

                // Check if all requests completed
                if (completedRequests === storeIds.length) {
                    processCheckoutResults(successCount, failedStores, storeIds.length);
                }
            };

            // Handle errors
            xhttp.onerror = function() {
                console.error('Error creating order for store:', storeId, xhttp.statusText);
                completedRequests++;
                failedStores.push({
                    store: groups[storeId].store_name,
                    error: 'Gagal menghubungi server'
                });

                // Check if all requests completed
                if (completedRequests === storeIds.length) {
                    processCheckoutResults(successCount, failedStores, storeIds.length);
                }
            };

            // Send request
            xhttp.open('POST', '/api/order/order.php');
            xhttp.setRequestHeader('Content-Type', 'application/json');
            
            // Log the request data for debugging
            const requestData = {
                store_id: parseInt(storeId),
                shipping_address: shippingAddress
            };
            console.log('Sending checkout request for store:', storeId, requestData);
            
            xhttp.send(JSON.stringify(requestData));
        });

    } catch (error) {
        console.error('Error during checkout:', error);
        document.getElementById('processing-modal').classList.remove('active');
        showAlert('Terjadi kesalahan saat proses checkout', 'error');
    }
}

// Process checkout results
function processCheckoutResults(successCount, failedStores, totalStores) {
    // Hide processing modal
    document.getElementById('processing-modal').classList.remove('active');

    // Handle results
    if (successCount === totalStores) {
        updateBalanceFromServer(() => {
            sessionStorage.setItem('checkout_success', `Checkout berhasil! ${successCount} order telah dibuat dan menunggu persetujuan seller.`);
            window.location.href = '/buyer-dashboard.php?tab=orders';
        });
    } else if (successCount > 0) {
        updateBalanceFromServer(() => {
            let errorMsg = `${successCount} order berhasil dibuat. `;
            errorMsg += `${failedStores.length} order gagal:\n`;
            failedStores.forEach(fail => {
                errorMsg += `- ${fail.store}: ${fail.error}\n`;
            });
            showAlert(errorMsg, 'error');
            
            // Reload cart to show remaining items
            setTimeout(() => {
                window.location.reload();
            }, 3000);
        });
    } else {
        // All failed
        let errorMsg = 'Semua checkout gagal:\n';
        failedStores.forEach(fail => {
            errorMsg += `- ${fail.store}: ${fail.error}\n`;
        });
        showAlert(errorMsg, 'error');
    }
}

// Update balance from server
function updateBalanceFromServer(callback) {
    try {
        const xhttp = new XMLHttpRequest();
        
        xhttp.onload = function() {
            if (xhttp.status === 200) {
                try {
                    const result = JSON.parse(xhttp.responseText);
                    if (result.success) {
                        currentBalance = result.balance;
                        document.getElementById('current-balance').textContent = result.formatted_balance;
                        
                        // Update balance in navbar if present
                        const navbarBalance = document.getElementById('navbar-balance');
                        if (navbarBalance) {
                            navbarBalance.textContent = result.formatted_balance;
                        }
                        
                        // Update balance in session storage for dashboard
                        sessionStorage.setItem('updated_balance', result.balance);
                        sessionStorage.setItem('updated_balance_formatted', result.formatted_balance);
                    }
                } catch (parseError) {
                    console.error('Parse error updating balance:', parseError);
                }
            }
            
            // Call callback regardless of success
            if (callback) callback();
        };
        
        xhttp.onerror = function() {
            console.error('Error updating balance');
            // Call callback even on error
            if (callback) callback();
        };
        
        xhttp.open('GET', '/api/user/balance.php');
        xhttp.send();
    } catch (error) {
        console.error('Error updating balance:', error);
        if (callback) callback();
    }
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Checkout button handler
document.getElementById('btn-process-checkout')?.addEventListener('click', showCheckoutModal);

// Top-up button handler
document.getElementById('openTopupModal')?.addEventListener('click', function(e) {
    e.preventDefault();
    // Trigger the existing top-up modal from navbar
    const topupBtn = document.querySelector('[id="openTopupModal"]:not(.btn-topup-link)');
    if (topupBtn) {
        topupBtn.click();
    }
});

// Load cart on page load
document.addEventListener('DOMContentLoaded', loadCart);

// Check for success message from previous checkout
window.addEventListener('DOMContentLoaded', function() {
    const successMsg = sessionStorage.getItem('checkout_success');
    if (successMsg) {
        sessionStorage.removeItem('checkout_success');
    }
});
</script>

<?php
require_once __DIR__ . '/components/footer.php';
?>

<?php
$pageTitle = 'Keranjang Belanja';
$pageCSS = ['cart']; // Use cart.css
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/utils/auth.php';

// Require buyer authentication
requireRole('BUYER');

$user = getCurrentUser();
?>

<main>
    <div class="cart-container">
        <div class="cart-header">
            <h1>🛒 Keranjang Belanja</h1>
        </div>

        <div id="alert-message" class="alert"></div>

        <div id="loading-state" class="loading-state">
            <div class="spinner"></div>
            <p>Memuat keranjang...</p>
        </div>

        <div id="cart-content" class="cart-content" style="display: none;">
            <div id="cart-items">
                <!-- Cart items will be loaded here -->
            </div>

            <div class="cart-summary">
                <h2>Ringkasan Belanja</h2>
                <div class="summary-row">
                    <span class="summary-label">Total Item</span>
                    <span class="summary-value" id="total-items">0</span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Total Jumlah</span>
                    <span class="summary-value" id="total-quantity">0</span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Total Harga</span>
                    <span class="summary-value summary-total" id="grand-total">Rp 0</span>
                </div>
                <button class="btn-checkout" id="btn-checkout" disabled>
                    Lanjutkan ke Checkout
                </button>
            </div>
        </div>

        <div id="empty-cart" class="empty-cart" style="display: none;">
            <div class="empty-icon">🛒</div>
            <h2>Keranjang Belanja Kosong</h2>
            <p>Belum ada produk di keranjang Anda. Yuk, mulai belanja sekarang!</p>
            <a href="/product-discovery.php" class="btn-shop">Mulai Belanja</a>
        </div>
    </div>
</main>

<!-- Delete Confirmation Modal -->
<div id="delete-modal" class="modal">
    <div class="modal-content">
        <h3>Konfirmasi Hapus</h3>
        <p>Apakah Anda yakin ingin menghapus item ini dari keranjang?</p>
        <div class="modal-actions">
            <button class="btn-cancel" onclick="closeDeleteModal()">Batal</button>
            <button class="btn-confirm" onclick="confirmDelete()">Hapus</button>
        </div>
    </div>
</div>

<script>
let cartData = [];
let itemToDelete = null;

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
                        
                        // Check and auto-fix quantities that exceed stock
                        validateAndFixQuantities();
                        
                        renderCart();
                        document.getElementById('cart-content').style.display = 'grid';
                        document.getElementById('empty-cart').style.display = 'none';
                    } else {
                        document.getElementById('cart-content').style.display = 'none';
                        document.getElementById('empty-cart').style.display = 'block';
                    }
                } catch (parseError) {
                    console.error('Parse error:', parseError);
                    showAlert('Gagal memuat keranjang', 'error');
                    document.getElementById('empty-cart').style.display = 'block';
                }
            } else {
                showAlert('Gagal memuat keranjang', 'error');
                document.getElementById('empty-cart').style.display = 'block';
            }
        };

        // Handle errors
        xhttp.onerror = function() {
            console.error('Error loading cart:', xhttp.statusText);
            showAlert('Gagal memuat keranjang', 'error');
            document.getElementById('loading-state').style.display = 'none';
            document.getElementById('empty-cart').style.display = 'block';
        };

        // Send request
        xhttp.open('GET', '/api/cart/cart.php');
        xhttp.send();
    } catch (error) {
        console.error('Error loading cart:', error);
        showAlert('Gagal memuat keranjang', 'error');
        document.getElementById('loading-state').style.display = 'none';
        document.getElementById('empty-cart').style.display = 'block';
    }
}

// Validate and fix quantities that exceed stock
function validateAndFixQuantities() {
    const itemsToFix = cartData.filter(item => item.quantity > item.stock);
    
    if (itemsToFix.length === 0) {
        return;
    }

    let hasWarnings = false;
    let fixCount = 0;
    
    itemsToFix.forEach((item) => {
        if (item.stock === 0) {
            // If stock is 0, show warning but don't delete (user might want to keep it for later)
            hasWarnings = true;
            return;
        }

        // Create an XMLHttpRequest object
        const xhttp = new XMLHttpRequest();

        // Define a callback function
        xhttp.onload = function() {
            if (xhttp.status === 200) {
                try {
                    const result = JSON.parse(xhttp.responseText);

                    if (result.success) {
                        // Update local data
                        item.quantity = item.stock;
                        hasWarnings = true;
                    }
                } catch (parseError) {
                    console.error('Parse error:', parseError);
                }
            }
            
            fixCount++;
            if (fixCount === itemsToFix.length && hasWarnings) {
                showAlert('Beberapa jumlah item telah disesuaikan karena stok telah berubah', 'error');
            }
        };

        // Handle errors
        xhttp.onerror = function() {
            console.error('Error fixing quantity:', xhttp.statusText);
            fixCount++;
        };

        // Send request
        xhttp.open('PUT', '/api/cart/cart.php');
        xhttp.setRequestHeader('Content-Type', 'application/json');
        xhttp.send(JSON.stringify({
            cart_item_id: item.cart_item_id,
            quantity: item.stock
        }));
    });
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

// Render cart
function renderCart() {
    const container = document.getElementById('cart-items');
    const groups = groupByStore(cartData);
    
    let html = '';
    let grandTotal = 0;
    let totalItems = 0;
    let totalQuantity = 0;

    Object.keys(groups).forEach(storeId => {
        const group = groups[storeId];
        let storeTotal = 0;

        html += `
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
            totalQuantity += item.quantity;

            const imageSrc = item.main_image_path || '/public/images/products/default.png';
            
            // Check stock status
            const isOutOfStock = item.stock === 0;
            const isLowStock = item.stock > 0 && item.stock < 5;
            const stockWarning = isOutOfStock 
                ? '<p class="item-stock out-of-stock">⚠️ Stok habis</p>' 
                : isLowStock 
                    ? `<p class="item-stock low-stock">⚠️ Stok tersisa: ${item.stock}</p>`
                    : `<p class="item-stock">Stok: ${item.stock}</p>`;

            html += `
                <div class="cart-item ${isOutOfStock ? 'out-of-stock-item' : ''}" data-cart-item-id="${item.cart_item_id}">
                    <img src="${imageSrc}" alt="${escapeHtml(item.product_name)}" class="item-image" onerror="this.src='/public/images/products/default.png'">
                    <div class="item-details">
                        <h3 class="item-name">${escapeHtml(item.product_name)}</h3>
                        <p class="item-price">${formatCurrency(item.price)} / item</p>
                        ${stockWarning}
                        <div class="item-actions">
                            <div class="quantity-control">
                                <button class="quantity-btn" onclick="updateQuantity(${item.cart_item_id}, ${item.quantity - 1}, ${item.stock})" ${item.quantity <= 1 || isOutOfStock ? 'disabled' : ''}>−</button>
                                <span class="quantity-value">${item.quantity}</span>
                                <button class="quantity-btn" onclick="updateQuantity(${item.cart_item_id}, ${item.quantity + 1}, ${item.stock})" ${item.quantity >= item.stock || isOutOfStock ? 'disabled' : ''}>+</button>
                            </div>
                            <button class="btn-delete" onclick="showDeleteModal(${item.cart_item_id})">🗑 Hapus</button>
                        </div>
                    </div>
                    <div class="item-subtotal">
                        ${formatCurrency(subtotal)}
                    </div>
                </div>
            `;
        });

        html += `
                <div class="store-summary">
                    <span class="store-total-label">Subtotal ${escapeHtml(group.store_name)}:</span>
                    <span class="store-total-amount">${formatCurrency(storeTotal)}</span>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;

    // Update summary
    document.getElementById('total-items').textContent = totalItems;
    document.getElementById('total-quantity').textContent = totalQuantity;
    document.getElementById('grand-total').textContent = formatCurrency(grandTotal);
    document.getElementById('btn-checkout').disabled = totalItems === 0;
}

// Update quantity
function updateQuantity(cartItemId, newQuantity, stock) {
    if (newQuantity < 1 || newQuantity > stock) {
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
                        // Update local data
                        const item = cartData.find(i => i.cart_item_id === cartItemId);
                        if (item) {
                            item.quantity = newQuantity;
                        }
                        renderCart();
                        showAlert('Jumlah berhasil diperbarui', 'success');
                        // Update cart badge
                        if (typeof window.updateCartBadge === 'function') {
                            window.updateCartBadge();
                        }
                    } else {
                        showAlert(result.message || 'Gagal memperbarui jumlah', 'error');
                    }
                } catch (parseError) {
                    console.error('Parse error:', parseError);
                    showAlert('Gagal memperbarui jumlah', 'error');
                }
            } else {
                showAlert('Gagal memperbarui jumlah', 'error');
            }
        };

        // Handle errors
        xhttp.onerror = function() {
            console.error('Error updating quantity:', xhttp.statusText);
            showAlert('Gagal memperbarui jumlah', 'error');
        };

        // Send request
        xhttp.open('PUT', '/api/cart/cart.php');
        xhttp.setRequestHeader('Content-Type', 'application/json');
        xhttp.send(JSON.stringify({
            cart_item_id: cartItemId,
            quantity: newQuantity
        }));
    } catch (error) {
        console.error('Error updating quantity:', error);
        showAlert('Gagal memperbarui jumlah', 'error');
    }
}

// Show delete modal
function showDeleteModal(cartItemId) {
    itemToDelete = cartItemId;
    document.getElementById('delete-modal').classList.add('active');
}

// Close delete modal
function closeDeleteModal() {
    itemToDelete = null;
    document.getElementById('delete-modal').classList.remove('active');
}

// Confirm delete
function confirmDelete() {
    if (!itemToDelete) return;

    try {
        // Create an XMLHttpRequest object
        const xhttp = new XMLHttpRequest();

        // Define a callback function
        xhttp.onload = function() {
            if (xhttp.status === 200) {
                try {
                    const result = JSON.parse(xhttp.responseText);

                    if (result.success) {
                        // Remove from local data
                        cartData = cartData.filter(item => item.cart_item_id !== itemToDelete);
                        
                        if (cartData.length === 0) {
                            document.getElementById('cart-content').style.display = 'none';
                            document.getElementById('empty-cart').style.display = 'block';
                        } else {
                            renderCart();
                        }
                        
                        showAlert('Item berhasil dihapus', 'success');
                        // Update cart badge
                        if (typeof window.updateCartBadge === 'function') {
                            window.updateCartBadge();
                        }
                    } else {
                        showAlert(result.message || 'Gagal menghapus item', 'error');
                    }
                } catch (parseError) {
                    console.error('Parse error:', parseError);
                    showAlert('Gagal menghapus item', 'error');
                }
            } else {
                showAlert('Gagal menghapus item', 'error');
            }
            closeDeleteModal();
        };

        // Handle errors
        xhttp.onerror = function() {
            console.error('Error deleting item:', xhttp.statusText);
            showAlert('Gagal menghapus item', 'error');
            closeDeleteModal();
        };

        // Send request
        xhttp.open('DELETE', `/api/cart/cart.php?cart_item_id=${itemToDelete}`);
        xhttp.send();
    } catch (error) {
        console.error('Error deleting item:', error);
        showAlert('Gagal menghapus item', 'error');
        closeDeleteModal();
    }
}

// Escape HTML to prevent XSS
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Checkout handler
document.getElementById('btn-checkout')?.addEventListener('click', function() {
    // Redirect to checkout page
    window.location.href = '/checkout.php';
});

// Load cart on page load
document.addEventListener('DOMContentLoaded', loadCart);
</script>

<?php
require_once __DIR__ . '/components/footer.php';
?>

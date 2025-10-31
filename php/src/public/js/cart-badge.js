/**
 * Cart Badge Management
 * Automatically updates the cart badge count in the navbar
 */

// Update cart badge
async function updateCartBadge() {
    try {
        const response = await fetch('/api/cart/cart.php');
        const result = await response.json();

        const badge = document.getElementById('cart-badge');
        if (!badge) return;

        if (result.success && result.data && result.data.length > 0) {
            // Calculate total quantity
            const totalQuantity = result.data.reduce((sum, item) => sum + parseInt(item.quantity), 0);
            badge.textContent = totalQuantity;
            badge.style.display = 'inline-block';
        } else {
            badge.textContent = '0';
            badge.style.display = 'inline-block';
        }
    } catch (error) {
        console.error('Error updating cart badge:', error);
    }
}

// Update badge on page load
document.addEventListener('DOMContentLoaded', updateCartBadge);

// Export function for use in other scripts
window.updateCartBadge = updateCartBadge;

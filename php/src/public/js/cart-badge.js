/**
 * Cart Badge Management
 * Automatically updates the cart badge count in the navbar
 */

// Update cart badge
function updateCartBadge() {
  try {
    // Create an XMLHttpRequest object
    const xhttp = new XMLHttpRequest();

    // Define a callback function
    xhttp.onload = function () {
      const badge = document.getElementById("cart-badge");
      if (!badge) return;

      if (xhttp.status === 200) {
        try {
          const result = JSON.parse(xhttp.responseText);

          if (result.success && result.data && result.data.length > 0) {
            // Calculate total quantity
            const totalQuantity = result.data.reduce((sum, item) => sum + parseInt(item.quantity), 0);
            badge.textContent = totalQuantity;
            badge.style.display = "inline-block";
          } else {
            badge.textContent = "0";
            badge.style.display = "inline-block";
          }
        } catch (parseError) {
          console.error("Parse error:", parseError);
        }
      }
    };

    // Handle errors
    xhttp.onerror = function () {
      console.error("Error updating cart badge:", xhttp.statusText);
    };

    // Send request
    xhttp.open("GET", "/api/cart/cart.php");
    xhttp.send();
  } catch (error) {
    console.error("Error updating cart badge:", error);
  }
}

// Update badge on page load
document.addEventListener("DOMContentLoaded", updateCartBadge);

// Export function for use in other scripts
window.updateCartBadge = updateCartBadge;

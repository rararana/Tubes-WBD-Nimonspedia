// ========================================
// Product Detail Page Handler - Basic Form (No AJAX)
// ========================================

document.addEventListener("DOMContentLoaded", () => {
  // Initialize quantity controls
  initQuantityControls();

  // Auto-hide alerts after 5 seconds
  autoHideAlerts();
});

/**
 * Initialize quantity increment/decrement controls
 */
function initQuantityControls() {
  const quantityControl = document.querySelector(".quantity-control-detail");
  const quantityInput = document.getElementById("quantity-form-input");
  const quantityValue = document.getElementById("quantity-value");
  const btnDecrement = document.getElementById("quantity-decrement");
  const btnIncrement = document.getElementById("quantity-increment");

  if (!quantityControl) return;

  let maxStock = parseInt(quantityControl.dataset.maxStock, 10) || 1;

  const updateQuantity = (newValue) => {
    newValue = parseInt(newValue, 10);

    if (isNaN(newValue)) newValue = 1;
    if (newValue < 1) newValue = 1;
    if (newValue > maxStock) newValue = maxStock;

    if (quantityInput) quantityInput.value = newValue;
    if (quantityValue) quantityValue.textContent = newValue;

    if (btnDecrement) btnDecrement.disabled = newValue === 1;
    if (btnIncrement) btnIncrement.disabled = newValue === maxStock;
  };

  if (btnDecrement) {
    btnDecrement.addEventListener("click", () => {
      let currentVal = parseInt(quantityInput.value, 10);
      updateQuantity(currentVal - 1);
    });
  }

  if (btnIncrement) {
    btnIncrement.addEventListener("click", () => {
      let currentVal = parseInt(quantityInput.value, 10);
      updateQuantity(currentVal + 1);
    });
  }

  // Initialize on page load
  updateQuantity(1);
}

/**
 * Auto-hide alert messages after 5 seconds
 */
function autoHideAlerts() {
  const alerts = document.querySelectorAll(".alert");
  alerts.forEach((alert) => {
    setTimeout(() => {
      alert.style.opacity = "0";
      setTimeout(() => {
        alert.style.display = "none";
      }, 300);
    }, 5000);
  });
}

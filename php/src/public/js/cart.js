// ========================================
// Cart Management
// ========================================

class CartManager {
  constructor() {
    this.cartData = [];
    this.itemToDelete = null;
    this.cartContent = document.getElementById("cart-content");
    this.emptyCart = document.getElementById("empty-cart");
    this.loadingState = document.getElementById("loading-state");
    this.cartItems = document.getElementById("cart-items");
    this.deleteModal = document.getElementById("delete-modal");
    this.checkoutBtn = document.getElementById("btn-checkout");

    if (this.cartItems) {
      this.init();
    }
  }

  /**
   * Initialize cart manager
   */
  init() {
    this.loadCart();
    this.initCheckoutButton();
  }

  /**
   * Format currency
   */
  formatCurrency(amount) {
    return "Rp " + parseInt(amount).toLocaleString("id-ID");
  }

  /**
   * Show alert message
   */
  showAlert(message, type = "success") {
    const alert = document.getElementById("alert-message");
    if (!alert) return;

    alert.textContent = message;
    alert.className = `alert alert-${type}`;
    alert.style.display = "block";

    setTimeout(() => {
      alert.style.display = "none";
    }, 5000);
  }

  /**
   * Load cart data
   */
  loadCart() {
    try {
      const xhttp = new XMLHttpRequest();

      xhttp.onload = () => {
        this.loadingState.style.display = "none";

        if (xhttp.status === 200) {
          try {
            const result = JSON.parse(xhttp.responseText);

            if (result.success && result.data.length > 0) {
              this.cartData = result.data;

              // Check and auto-fix quantities that exceed stock
              this.validateAndFixQuantities();

              this.renderCart();
              this.cartContent.style.display = "grid";
              this.emptyCart.style.display = "none";
            } else {
              this.cartContent.style.display = "none";
              this.emptyCart.style.display = "block";
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
            this.showAlert("Gagal memuat keranjang", "error");
            this.emptyCart.style.display = "block";
          }
        } else {
          this.showAlert("Gagal memuat keranjang", "error");
          this.emptyCart.style.display = "block";
        }
      };

      xhttp.onerror = () => {
        console.error("Error loading cart:", xhttp.statusText);
        this.showAlert("Gagal memuat keranjang", "error");
        this.loadingState.style.display = "none";
        this.emptyCart.style.display = "block";
      };

      xhttp.open("GET", "/api/cart/cart.php");
      xhttp.send();
    } catch (error) {
      console.error("Error loading cart:", error);
      this.showAlert("Gagal memuat keranjang", "error");
      this.loadingState.style.display = "none";
      this.emptyCart.style.display = "block";
    }
  }

  /**
   * Validate and fix quantities that exceed stock
   */
  validateAndFixQuantities() {
    const itemsToFix = this.cartData.filter((item) => item.quantity > item.stock);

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

      const xhttp = new XMLHttpRequest();

      xhttp.onload = () => {
        if (xhttp.status === 200) {
          try {
            const result = JSON.parse(xhttp.responseText);

            if (result.success) {
              // Update local data
              item.quantity = item.stock;
              hasWarnings = true;
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
          }
        }

        fixCount++;
        if (fixCount === itemsToFix.length && hasWarnings) {
          this.showAlert("Beberapa jumlah item telah disesuaikan karena stok telah berubah", "error");
        }
      };

      xhttp.onerror = () => {
        console.error("Error fixing quantity:", xhttp.statusText);
        fixCount++;
      };

      xhttp.open("PUT", "/api/cart/cart.php");
      xhttp.setRequestHeader("Content-Type", "application/json");
      xhttp.send(
        JSON.stringify({
          cart_item_id: item.cart_item_id,
          quantity: item.stock,
        })
      );
    });
  }

  /**
   * Group items by store
   */
  groupByStore(items) {
    const groups = {};
    items.forEach((item) => {
      if (!groups[item.store_id]) {
        groups[item.store_id] = {
          store_name: item.store_name,
          items: [],
        };
      }
      groups[item.store_id].items.push(item);
    });
    return groups;
  }

  /**
   * Render cart
   */
  renderCart() {
    const groups = this.groupByStore(this.cartData);

    let html = "";
    let grandTotal = 0;
    let totalItems = 0;
    let totalQuantity = 0;

    Object.keys(groups).forEach((storeId) => {
      const group = groups[storeId];
      let storeTotal = 0;

      html += `
            <div class="store-group">
                <div class="store-header">
                    <span class="store-icon">🏪</span>
                    <span class="store-name">${this.escapeHtml(group.store_name)}</span>
                </div>
        `;

      group.items.forEach((item) => {
        const subtotal = item.quantity * item.price;
        storeTotal += subtotal;
        grandTotal += subtotal;
        totalItems++;
        totalQuantity += item.quantity;

        const imageSrc = item.main_image_path || "/public/images/products/default.png";

        // Check stock status
        const isOutOfStock = item.stock === 0;
        const isLowStock = item.stock > 0 && item.stock < 5;
        const stockWarning = isOutOfStock
          ? '<p class="item-stock out-of-stock">⚠️ Stok habis</p>'
          : isLowStock
          ? `<p class="item-stock low-stock">⚠️ Stok tersisa: ${item.stock}</p>`
          : `<p class="item-stock">Stok: ${item.stock}</p>`;

        html += `
                <div class="cart-item ${isOutOfStock ? "out-of-stock-item" : ""}" data-cart-item-id="${
          item.cart_item_id
        }">
                    <img src="${imageSrc}" alt="${this.escapeHtml(
          item.product_name
        )}" class="item-image" onerror="this.src='/public/images/products/default.png'">
                    <div class="item-details">
                        <h3 class="item-name">${this.escapeHtml(item.product_name)}</h3>
                        <p class="item-price">${this.formatCurrency(item.price)} / item</p>
                        ${stockWarning}
                        <div class="item-actions">
                            <div class="quantity-control">
                                <button class="quantity-btn" onclick="window.cartManager.updateQuantity(${
                                  item.cart_item_id
                                }, ${item.quantity - 1}, ${item.stock})" ${
          item.quantity <= 1 || isOutOfStock ? "disabled" : ""
        }>−</button>
                                <span class="quantity-value">${item.quantity}</span>
                                <button class="quantity-btn" onclick="window.cartManager.updateQuantity(${
                                  item.cart_item_id
                                }, ${item.quantity + 1}, ${item.stock})" ${
          item.quantity >= item.stock || isOutOfStock ? "disabled" : ""
        }>+</button>
                            </div>
                            <button class="btn-delete" onclick="window.cartManager.showDeleteModal(${
                              item.cart_item_id
                            })">🗑 Hapus</button>
                        </div>
                    </div>
                    <div class="item-subtotal">
                        ${this.formatCurrency(subtotal)}
                    </div>
                </div>
            `;
      });

      html += `
                <div class="store-summary">
                    <span class="store-total-label">Subtotal ${this.escapeHtml(group.store_name)}:</span>
                    <span class="store-total-amount">${this.formatCurrency(storeTotal)}</span>
                </div>
            </div>
        `;
    });

    this.cartItems.innerHTML = html;

    // Update summary
    document.getElementById("total-items").textContent = totalItems;
    document.getElementById("total-quantity").textContent = totalQuantity;
    document.getElementById("grand-total").textContent = this.formatCurrency(grandTotal);
    this.checkoutBtn.disabled = totalItems === 0;
  }

  /**
   * Update quantity
   */
  updateQuantity(cartItemId, newQuantity, stock) {
    if (newQuantity < 1 || newQuantity > stock) {
      return;
    }

    try {
      const xhttp = new XMLHttpRequest();

      xhttp.onload = () => {
        if (xhttp.status === 200) {
          try {
            const result = JSON.parse(xhttp.responseText);

            if (result.success) {
              // Update local data
              const item = this.cartData.find((i) => i.cart_item_id === cartItemId);
              if (item) {
                item.quantity = newQuantity;
              }
              this.renderCart();
              this.showAlert("Jumlah berhasil diperbarui", "success");
              // Update cart badge
              if (typeof window.updateCartBadge === "function") {
                window.updateCartBadge();
              }
            } else {
              this.showAlert(result.message || "Gagal memperbarui jumlah", "error");
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
            this.showAlert("Gagal memperbarui jumlah", "error");
          }
        } else {
          this.showAlert("Gagal memperbarui jumlah", "error");
        }
      };

      xhttp.onerror = () => {
        console.error("Error updating quantity:", xhttp.statusText);
        this.showAlert("Gagal memperbarui jumlah", "error");
      };

      xhttp.open("PUT", "/api/cart/cart.php");
      xhttp.setRequestHeader("Content-Type", "application/json");
      xhttp.send(
        JSON.stringify({
          cart_item_id: cartItemId,
          quantity: newQuantity,
        })
      );
    } catch (error) {
      console.error("Error updating quantity:", error);
      this.showAlert("Gagal memperbarui jumlah", "error");
    }
  }

  /**
   * Show delete modal
   */
  showDeleteModal(cartItemId) {
    this.itemToDelete = cartItemId;
    this.deleteModal.classList.add("active");
  }

  /**
   * Close delete modal
   */
  closeDeleteModal() {
    this.itemToDelete = null;
    this.deleteModal.classList.remove("active");
  }

  /**
   * Confirm delete
   */
  confirmDelete() {
    if (!this.itemToDelete) return;

    try {
      const xhttp = new XMLHttpRequest();

      xhttp.onload = () => {
        if (xhttp.status === 200) {
          try {
            const result = JSON.parse(xhttp.responseText);

            if (result.success) {
              // Remove from local data
              this.cartData = this.cartData.filter((item) => item.cart_item_id !== this.itemToDelete);

              if (this.cartData.length === 0) {
                this.cartContent.style.display = "none";
                this.emptyCart.style.display = "block";
              } else {
                this.renderCart();
              }

              this.showAlert("Item berhasil dihapus", "success");
              // Update cart badge
              if (typeof window.updateCartBadge === "function") {
                window.updateCartBadge();
              }
            } else {
              this.showAlert(result.message || "Gagal menghapus item", "error");
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
            this.showAlert("Gagal menghapus item", "error");
          }
        } else {
          this.showAlert("Gagal menghapus item", "error");
        }
        this.closeDeleteModal();
      };

      xhttp.onerror = () => {
        console.error("Error deleting item:", xhttp.statusText);
        this.showAlert("Gagal menghapus item", "error");
        this.closeDeleteModal();
      };

      xhttp.open("DELETE", `/api/cart/cart.php?cart_item_id=${this.itemToDelete}`);
      xhttp.send();
    } catch (error) {
      console.error("Error deleting item:", error);
      this.showAlert("Gagal menghapus item", "error");
      this.closeDeleteModal();
    }
  }

  /**
   * Escape HTML to prevent XSS
   */
  escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }

  /**
   * Initialize checkout button
   */
  initCheckoutButton() {
    if (this.checkoutBtn) {
      this.checkoutBtn.addEventListener("click", () => {
        window.location.href = "/checkout.php";
      });
    }
  }
}

// Initialize on DOM ready and expose to window for onclick handlers
document.addEventListener("DOMContentLoaded", () => {
  window.cartManager = new CartManager();
});

// ========================================
// Checkout Management
// ========================================

class CheckoutManager {
  constructor() {
    this.cartData = [];
    this.shippingAddress = window.INITIAL_ADDRESS || "";
    this.currentBalance = window.INITIAL_BALANCE || 0;
    this.checkoutData = null;

    this.loadingState = document.getElementById("loading-state");
    this.checkoutContent = document.getElementById("checkout-content");
    this.emptyCheckout = document.getElementById("empty-checkout");
    this.orderItems = document.getElementById("order-items");
    this.checkoutModal = document.getElementById("checkout-modal");
    this.processingModal = document.getElementById("processing-modal");
    this.checkoutBtn = document.getElementById("btn-process-checkout");

    if (this.orderItems) {
      this.init();
    }
  }

  /**
   * Initialize checkout manager
   */
  init() {
    this.loadCart();
    this.initEventHandlers();
    this.checkSuccessMessage();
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

    window.scrollTo({ top: 0, behavior: "smooth" });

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

              if (this.cartData.length === 0) {
                this.checkoutContent.style.display = "none";
                this.emptyCheckout.style.display = "block";
                return;
              }

              this.renderCheckout();
              this.checkoutContent.style.display = "grid";
              this.emptyCheckout.style.display = "none";
            } else {
              this.checkoutContent.style.display = "none";
              this.emptyCheckout.style.display = "block";
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
            this.showAlert("Gagal memuat data checkout", "error");
            this.emptyCheckout.style.display = "block";
          }
        } else {
          this.showAlert("Gagal memuat data checkout", "error");
          this.emptyCheckout.style.display = "block";
        }
      };

      xhttp.onerror = () => {
        console.error("Error loading cart:", xhttp.statusText);
        this.showAlert("Gagal memuat data checkout", "error");
        this.loadingState.style.display = "none";
        this.emptyCheckout.style.display = "block";
      };

      xhttp.open("GET", "/api/cart/cart.php");
      xhttp.send();
    } catch (error) {
      console.error("Error loading cart:", error);
      this.showAlert("Gagal memuat data checkout", "error");
      this.loadingState.style.display = "none";
      this.emptyCheckout.style.display = "block";
    }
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
   * Render checkout
   */
  renderCheckout() {
    const groups = this.groupByStore(this.cartData);
    let grandTotal = 0;
    let totalItems = 0;

    // Render order items
    let orderHtml = "";
    let summaryHtml = "";

    Object.keys(groups).forEach((storeId) => {
      const group = groups[storeId];
      let storeTotal = 0;

      orderHtml += `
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

        const imageSrc = item.main_image_path || "/public/images/products/default.png";
        const stockWarning = item.stock === 0 ? '<span class="stock-warning">⚠️ Stok habis</span>' : "";

        orderHtml += `
                <div class="order-item ${item.stock === 0 ? "out-of-stock" : ""}">
                    <img src="${imageSrc}" alt="${this.escapeHtml(
          item.product_name
        )}" class="item-image" onerror="this.src='/public/images/products/default.png'">
                    <div class="item-details">
                        <h4 class="item-name">${this.escapeHtml(item.product_name)}</h4>
                        <p class="item-price">${this.formatCurrency(item.price)} × ${item.quantity}</p>
                        ${stockWarning}
                    </div>
                    <div class="item-subtotal">
                        ${this.formatCurrency(subtotal)}
                    </div>
                </div>
            `;
      });

      orderHtml += `
                <div class="store-total">
                    <span>Subtotal ${this.escapeHtml(group.store_name)}:</span>
                    <strong>${this.formatCurrency(storeTotal)}</strong>
                </div>
            </div>
        `;

      // Add to summary
      summaryHtml += `
            <div class="summary-row">
                <span>${this.escapeHtml(group.store_name)}:</span>
                <span>${this.formatCurrency(storeTotal)}</span>
            </div>
        `;
    });

    this.orderItems.innerHTML = orderHtml;
    document.getElementById("store-summaries").innerHTML = summaryHtml;
    document.getElementById("total-payment").textContent = this.formatCurrency(grandTotal);
    document.getElementById("grand-total").textContent = this.formatCurrency(grandTotal);

    // Update balance info
    this.updateBalanceInfo(grandTotal);

    // Store data for modal
    this.checkoutData = {
      totalItems,
      grandTotal,
      storeCount: Object.keys(groups).length,
    };
  }

  /**
   * Update balance info
   */
  updateBalanceInfo(totalPayment) {
    const balanceAfter = this.currentBalance - totalPayment;
    const balanceAfterElement = document.getElementById("balance-after");
    const warningElement = document.getElementById("insufficient-balance-warning");

    document.getElementById("current-balance").textContent = this.formatCurrency(this.currentBalance);
    balanceAfterElement.textContent = this.formatCurrency(balanceAfter);

    if (balanceAfter < 0) {
      balanceAfterElement.className = "text-danger";
      warningElement.style.display = "block";
      this.checkoutBtn.disabled = true;
    } else {
      balanceAfterElement.className = "text-success";
      warningElement.style.display = "none";

      // Check if any item is out of stock
      const hasOutOfStock = this.cartData.some((item) => item.stock === 0 || item.quantity > item.stock);
      this.checkoutBtn.disabled = hasOutOfStock;
    }
  }

  /**
   * Toggle address edit
   */
  toggleAddressEdit() {
    const display = document.getElementById("address-display");
    const edit = document.getElementById("address-edit");

    if (edit.style.display === "none") {
      display.style.display = "none";
      edit.style.display = "block";
    } else {
      display.style.display = "block";
      edit.style.display = "none";
    }
  }

  /**
   * Save address
   */
  saveAddress() {
    const newAddress = document.getElementById("shipping-address").value.trim();

    if (newAddress === "") {
      this.showAlert("Alamat tidak boleh kosong", "error");
      return;
    }

    this.shippingAddress = newAddress;
    document.querySelector(".address-text").innerHTML = newAddress.replace(/\n/g, "<br>");
    this.toggleAddressEdit();
    this.showAlert("Alamat berhasil diperbarui", "success");
  }

  /**
   * Show checkout modal
   */
  showCheckoutModal() {
    if (!this.checkoutData) return;

    document.getElementById("modal-total-items").textContent = this.checkoutData.totalItems;
    document.getElementById("modal-total-payment").textContent = this.formatCurrency(this.checkoutData.grandTotal);
    document.getElementById("modal-total-stores").textContent = this.checkoutData.storeCount + " toko";

    this.checkoutModal.classList.add("active");
  }

  /**
   * Close checkout modal
   */
  closeCheckoutModal() {
    this.checkoutModal.classList.remove("active");
  }

  /**
   * Confirm checkout
   */
  confirmCheckout() {
    this.closeCheckoutModal();

    // Show processing modal
    this.processingModal.classList.add("active");

    try {
      const groups = this.groupByStore(this.cartData);
      const storeIds = Object.keys(groups);

      let successCount = 0;
      let failedStores = [];
      let completedRequests = 0;

      // Create orders for each store
      storeIds.forEach((storeId) => {
        const xhttp = new XMLHttpRequest();

        xhttp.onload = () => {
          completedRequests++;

          console.log(
            "Response received for store:",
            storeId,
            "Status:",
            xhttp.status,
            "Response:",
            xhttp.responseText
          );

          if (xhttp.status === 200 || xhttp.status === 201) {
            try {
              const result = JSON.parse(xhttp.responseText);

              if (result.success) {
                successCount++;
              } else {
                failedStores.push({
                  store: groups[storeId].store_name,
                  error: result.message,
                });
              }
            } catch (parseError) {
              console.error("Parse error:", parseError);
              failedStores.push({
                store: groups[storeId].store_name,
                error: "Gagal memproses response: " + parseError.message,
              });
            }
          } else {
            // Handle HTTP errors
            let errorMessage = "HTTP Error: " + xhttp.status;
            try {
              const errorResult = JSON.parse(xhttp.responseText);
              errorMessage = errorResult.message || errorMessage;
            } catch (e) {
              // Use default error message
            }

            failedStores.push({
              store: groups[storeId].store_name,
              error: errorMessage,
            });
          }

          // Check if all requests completed
          if (completedRequests === storeIds.length) {
            this.processCheckoutResults(successCount, failedStores, storeIds.length);
          }
        };

        xhttp.onerror = () => {
          console.error("Error creating order for store:", storeId, xhttp.statusText);
          completedRequests++;
          failedStores.push({
            store: groups[storeId].store_name,
            error: "Gagal menghubungi server",
          });

          // Check if all requests completed
          if (completedRequests === storeIds.length) {
            this.processCheckoutResults(successCount, failedStores, storeIds.length);
          }
        };

        xhttp.open("POST", "/api/order/order.php");
        xhttp.setRequestHeader("Content-Type", "application/json");

        // Log the request data for debugging
        const requestData = {
          store_id: parseInt(storeId),
          shipping_address: this.shippingAddress,
        };
        console.log("Sending checkout request for store:", storeId, requestData);

        xhttp.send(JSON.stringify(requestData));
      });
    } catch (error) {
      console.error("Error during checkout:", error);
      this.processingModal.classList.remove("active");
      this.showAlert("Terjadi kesalahan saat proses checkout", "error");
    }
  }

  /**
   * Process checkout results
   */
  processCheckoutResults(successCount, failedStores, totalStores) {
    // Hide processing modal
    this.processingModal.classList.remove("active");

    // Handle results
    if (successCount === totalStores) {
      this.updateBalanceFromServer(() => {
        sessionStorage.setItem(
          "checkout_success",
          `Checkout berhasil! ${successCount} order telah dibuat dan menunggu persetujuan seller.`
        );
        window.location.href = "/order-history.php";
      });
    } else if (successCount > 0) {
      this.updateBalanceFromServer(() => {
        let errorMsg = `${successCount} order berhasil dibuat. `;
        errorMsg += `${failedStores.length} order gagal:\n`;
        failedStores.forEach((fail) => {
          errorMsg += `- ${fail.store}: ${fail.error}\n`;
        });
        this.showAlert(errorMsg, "error");

        // Reload cart to show remaining items
        setTimeout(() => {
          window.location.reload();
        }, 3000);
      });
    } else {
      // All failed
      let errorMsg = "Semua checkout gagal:\n";
      failedStores.forEach((fail) => {
        errorMsg += `- ${fail.store}: ${fail.error}\n`;
      });
      this.showAlert(errorMsg, "error");
    }
  }

  /**
   * Update balance from server
   */
  updateBalanceFromServer(callback) {
    try {
      const xhttp = new XMLHttpRequest();

      xhttp.onload = () => {
        if (xhttp.status === 200) {
          try {
            const result = JSON.parse(xhttp.responseText);
            if (result.success) {
              this.currentBalance = result.balance;
              document.getElementById("current-balance").textContent = result.formatted_balance;

              // Update balance in navbar if present
              const navbarBalance = document.getElementById("navbar-balance");
              if (navbarBalance) {
                navbarBalance.textContent = result.formatted_balance;
              }

              // Update balance in session storage for dashboard
              sessionStorage.setItem("updated_balance", result.balance);
              sessionStorage.setItem("updated_balance_formatted", result.formatted_balance);
            }
          } catch (parseError) {
            console.error("Parse error updating balance:", parseError);
          }
        }

        // Call callback regardless of success
        if (callback) callback();
      };

      xhttp.onerror = () => {
        console.error("Error updating balance");
        // Call callback even on error
        if (callback) callback();
      };

      xhttp.open("GET", "/api/user/balance.php");
      xhttp.send();
    } catch (error) {
      console.error("Error updating balance:", error);
      if (callback) callback();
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
   * Initialize event handlers
   */
  initEventHandlers() {
    // Checkout button handler
    if (this.checkoutBtn) {
      this.checkoutBtn.addEventListener("click", () => this.showCheckoutModal());
    }

    // Top-up button handler
    const topupBtn = document.getElementById("openTopupModal");
    if (topupBtn) {
      topupBtn.addEventListener("click", (e) => {
        e.preventDefault();
        // Trigger the existing top-up modal from navbar
        const navTopupBtn = document.querySelector('[id="openTopupModal"]:not(.btn-topup-link)');
        if (navTopupBtn) {
          navTopupBtn.click();
        }
      });
    }
  }

  /**
   * Check for success message from previous checkout
   */
  checkSuccessMessage() {
    const successMsg = sessionStorage.getItem("checkout_success");
    if (successMsg) {
      sessionStorage.removeItem("checkout_success");
    }
  }
}

// Initialize on DOM ready and expose to window for onclick handlers
document.addEventListener("DOMContentLoaded", () => {
  window.checkoutManager = new CheckoutManager();
});

class AuctionManager {
  constructor(productManager) {
    this.productManager = productManager;
    this.auctionApiBase = "/api/auctions";
    this.auctionStatusData = {};
    this.currentAuctionProductId = null;
    this.init();
  }

  init() {
    this.bindAuctionEvents();
    this.loadAuctionStatus();
    this.setupWebSocketListeners();
    this.startPeriodicRefresh();
  }

  startPeriodicRefresh() {
    // Refresh auction status every 60 seconds
    this.refreshInterval = setInterval(async () => {
      await this.loadAuctionStatus();
    }, 60000);
  }

  destroy() {
    if (this.refreshInterval) {
      clearInterval(this.refreshInterval);
    }
    if (this.socket) {
      this.socket.disconnect();
    }
  }

  setupWebSocketListeners() {
    // Check if socket is available
    if (typeof io !== 'undefined') {
      const socket = io('http://localhost:3000', {
        path: '/ws/socket.io',
        transports: ['websocket', 'polling']
      });

      socket.on('connect', () => {
        console.log('Auction Manager: WebSocket connected');
      });

      socket.on('product_auction:status_change', async (data) => {
        console.log('Auction status changed:', data);
        // Reload auction status and refresh product list
        await this.loadAuctionStatus();
      });

      this.socket = socket;
    }
  }

  bindAuctionEvents() {
    const cancelAuctionBtn = document.getElementById("cancelAuction");
    if (cancelAuctionBtn) {
      cancelAuctionBtn.addEventListener("click", () => {
        this.closeAuctionModal();
      });
    }

    const auctionForm = document.getElementById("auctionForm");
    if (auctionForm) {
      auctionForm.addEventListener("submit", (e) => {
        e.preventDefault();
        this.handleAuctionFormSubmit();
      });
    }

    const auctionModal = document.getElementById("auctionModal");
    if (auctionModal) {
      auctionModal.addEventListener("click", (e) => {
        if (e.target === auctionModal) {
          this.closeAuctionModal();
        }
      });
    }

    // Set minimum datetime to now
    const startTimeInput = document.getElementById("auction_start_time");
    if (startTimeInput) {
      // Set min to current datetime
      const now = new Date();
      now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
      startTimeInput.min = now.toISOString().slice(0, 16);
    }
  }

  async loadAuctionStatus() {
    try {
      const response = await fetch(`${this.auctionApiBase}/product-status.php`);
      const result = await response.json();

      if (result.success) {
        this.auctionStatusData = result.data;
        // Trigger product list re-render if products are already loaded
        if (this.productManager && typeof this.productManager.renderCurrentProducts === 'function') {
          this.productManager.renderCurrentProducts();
        }
      }
    } catch (error) {
      console.error("Error loading auction status:", error);
    }
  }

  getAuctionStatus(productId) {
    return this.auctionStatusData[productId] || null;
  }

  openAuctionModal(productId, productName, stock) {
    this.currentAuctionProductId = productId;

    // Set product info
    document.getElementById("auctionProductName").textContent = productName;
    document.getElementById("auction_product_id").value = productId;
    document.getElementById("auction_max_stock").value = stock;
    document.getElementById("available_stock").textContent = stock;

    // Set max quantity
    document.getElementById("auction_quantity").max = stock;

    // Clear form
    document.getElementById("auctionForm").reset();
    this.clearAuctionErrors();

    // Set minimum datetime
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById("auction_start_time").min = now.toISOString().slice(0, 16);

    // Show modal
    document.getElementById("auctionModal").style.display = "flex";
  }

  closeAuctionModal() {
    document.getElementById("auctionModal").style.display = "none";
    this.currentAuctionProductId = null;
    this.clearAuctionErrors();
  }

  clearAuctionErrors() {
    const errorElements = document.querySelectorAll("#auctionForm .error-message");
    errorElements.forEach((el) => (el.textContent = ""));
  }

  validateAuctionForm() {
    let isValid = true;
    this.clearAuctionErrors();

    const startTime = document.getElementById("auction_start_time").value;
    const endTime = document.getElementById("auction_end_time").value;
    const quantity = parseInt(document.getElementById("auction_quantity").value);
    const minIncrement = parseInt(document.getElementById("auction_min_increment").value);
    const startingPrice = parseInt(document.getElementById("auction_starting_price").value);
    const maxStock = parseInt(document.getElementById("auction_max_stock").value);

    // Validate start time
    if (!startTime) {
      document.getElementById("auction_start_time_error").textContent = "Jam mulai lelang wajib diisi";
      isValid = false;
    } else {
      const startTimestamp = new Date(startTime).getTime();
      const now = Date.now();
      if (startTimestamp <= now) {
        document.getElementById("auction_start_time_error").textContent = "Jam mulai harus di masa depan";
        isValid = false;
      }
    }

    // Validate end time
    if (!endTime) {
      document.getElementById("auction_end_time_error").textContent = "Jam selesai lelang wajib diisi";
      isValid = false;
    } else if (startTime) {
      const endTimestamp = new Date(endTime).getTime();
      const startTimestamp = new Date(startTime).getTime();
      if (endTimestamp <= startTimestamp) {
        document.getElementById("auction_end_time_error").textContent = "Jam selesai harus setelah jam mulai";
        isValid = false;
      }
    }

    // Validate quantity
    if (!quantity || quantity <= 0) {
      document.getElementById("auction_quantity_error").textContent = "Kuantitas harus lebih dari 0";
      isValid = false;
    } else if (quantity > maxStock) {
      document.getElementById("auction_quantity_error").textContent = `Kuantitas tidak boleh melebihi stok (${maxStock})`;
      isValid = false;
    }

    // Validate min increment
    if (!minIncrement || minIncrement <= 0) {
      document.getElementById("auction_min_increment_error").textContent = "Minimum increment harus lebih dari 0";
      isValid = false;
    }

    // Validate starting price
    if (!startingPrice || startingPrice <= 0) {
      document.getElementById("auction_starting_price_error").textContent = "Harga awal harus lebih dari 0";
      isValid = false;
    }

    return isValid;
  }

  async handleAuctionFormSubmit() {
    if (!this.validateAuctionForm()) {
      return;
    }

    const formData = {
      product_id: parseInt(document.getElementById("auction_product_id").value),
      start_time: document.getElementById("auction_start_time").value,
      end_time: document.getElementById("auction_end_time").value,
      quantity: parseInt(document.getElementById("auction_quantity").value),
      min_increment: parseInt(document.getElementById("auction_min_increment").value),
      starting_price: parseInt(document.getElementById("auction_starting_price").value),
    };

    try {
      const response = await fetch(`${this.auctionApiBase}/create.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify(formData),
      });

      const result = await response.json();

      if (result.success) {
        this.showMessage("Lelang berhasil dibuat!", "success");
        this.closeAuctionModal();
        // Reload auction status and products
        await this.loadAuctionStatus();
        if (this.productManager && typeof this.productManager.loadProducts === 'function') {
          this.productManager.loadProducts();
        }
      } else {
        this.showMessage(result.message || "Gagal membuat lelang", "error");
      }
    } catch (error) {
      console.error("Error creating auction:", error);
      this.showMessage("Terjadi kesalahan saat membuat lelang", "error");
    }
  }

  showMessage(message, type) {
    if (this.productManager && typeof this.productManager.showMessage === 'function') {
      this.productManager.showMessage(message, type);
    } else {
      // Fallback message display
      alert(message);
    }
  }

  // Kalau seller belum bikin auction
  createAuctionButtons(product) {
    const auctionStatus = this.getAuctionStatus(product.product_id);

    if (!auctionStatus) {
      return `
        <button class="btn-auction" onclick="window.auctionManager.openAuctionModal(${product.product_id}, '${this.escapeHtml(
        product.product_name
      )}', ${product.stock})">
          Jadikan Lelang
        </button>
      `;
    }

    // Kalau sudah aktif atau dijadwalkan
    if (auctionStatus.has_active) {
      const statusText = auctionStatus.status === "scheduled" ? "DIJADWALKAN" : "AKTIF";
      const auctionUrl = `/auction.php?id=${auctionStatus.auction_id}`;
      return `
        <div class="auction-badge">${statusText}</div>
        <button class="btn-view-auction" onclick="window.location.href='${auctionUrl}'">
          Lihat Lelang
        </button>
      `;
    }

    // Kalau sudah selesai/dibatalkan tampilkan tombol untuk lelang baru DAN lihat hasil
    const auctionUrl = `/auction.php?id=${auctionStatus.auction_id}`;
    return `
      <button class="btn-auction" onclick="window.auctionManager.openAuctionModal(${product.product_id}, '${this.escapeHtml(
        product.product_name
      )}', ${product.stock})">
        Jadikan Lelang
      </button>
      <button class="btn-view-auction-result" onclick="window.location.href='${auctionUrl}'">
        Lihat Hasil Lelang Sebelumnya
      </button>
    `;
  }

  shouldDisableEditDelete(product) {
    const auctionStatus = this.getAuctionStatus(product.product_id);
    return auctionStatus && auctionStatus.has_active;
  }

  escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }
}

// Initialize auction manager when document is ready
document.addEventListener("DOMContentLoaded", function () {
  // Wait a bit for productManager to be initialized
  setTimeout(() => {
    if (typeof productManager !== "undefined") {
      window.auctionManager = new AuctionManager(productManager);
      console.log("Auction Manager initialized");
    }
  }, 100);
});

// Product Management JavaScript
class ProductManager {
  constructor() {
    this.apiBase = "/api/products/products.php";
    this.currentEditId = null;
    this.currentDeleteId = null;
    this.currentImagePath = null;
    this.quill = null;
    this.searchDebounceTimer = null;
    this.currentSearchTerm = "";
    this.currentCategoryFilter = "";
    this.currentSortBy = "";
    this.selectedCategories = new Set();
    this.allCategories = [];
    this.categoryDropdownOpen = false;
    this.init();
  }

  async init() {
    // Initialize Quill editor
    this.quill = new Quill("#description", {
      theme: "snow",
      placeholder: "Masukkan deskripsi produk...",
      modules: {
        toolbar: [["bold", "italic", "underline"], [{ list: "ordered" }, { list: "bullet" }], ["link"], ["clean"]],
      },
    });

    // Bind event listeners
    this.bindEvents();

    // Load categories and products
    await this.loadCategories();
    await this.loadProducts();
  }

  bindEvents() {
    // Add Product button
    document.getElementById("addProductBtn").addEventListener("click", () => {
      this.showForm();
    });

    // Add Product from empty state
    document.getElementById("addProductFromEmpty").addEventListener("click", () => {
      this.showForm();
    });

    // Form submission
    document.getElementById("productForm").addEventListener("submit", (e) => {
      e.preventDefault();
      this.handleFormSubmit();
    });

    // Cancel edit
    document.getElementById("cancelEdit").addEventListener("click", () => {
      this.hideForm();
    });

    // Refresh products
    document.getElementById("refreshProducts").addEventListener("click", () => {
      this.loadProducts();
    });

    // Multiple Category Selector Events
    this.bindCategoryEvents();

    // Search products with debounce
    document.getElementById("searchProducts").addEventListener("input", (e) => {
      this.handleSearch(e.target.value);
    });

    // Category filter
    document.getElementById("categoryFilter").addEventListener("change", (e) => {
      this.handleCategoryFilter(e.target.value);
    });

    // Sort filter
    document.getElementById("sortFilter").addEventListener("change", (e) => {
      this.handleSortFilter(e.target.value);
    });

    // Clear search and filters
    document.getElementById("clearFilters").addEventListener("click", () => {
      this.clearFilters();
    });

    // Clear search button
    document.getElementById("clearSearch").addEventListener("click", () => {
      this.clearSearch();
    });

    // Clear all filters button
    document.getElementById("clearAllFilters").addEventListener("click", () => {
      this.clearAllFilters();
    });

    // Show/hide clear search button based on input
    document.getElementById("searchProducts").addEventListener("input", (e) => {
      this.toggleClearSearchButton(e.target.value);
    });

    // Delete modal events
    document.getElementById("confirmDelete").addEventListener("click", () => {
      this.confirmDelete();
    });

    document.getElementById("cancelDelete").addEventListener("click", () => {
      this.hideDeleteModal();
    });

    // Form validation events
    this.bindValidationEvents();

    // File upload events
    this.bindFileUploadEvents();
  }

  bindCategoryEvents() {
    const selectionBtn = document.getElementById("categorySelectionBtn");
    const modal = document.getElementById("categoryModal");
    const closeModal = document.getElementById("closeCategoryModal");
    const confirmBtn = document.getElementById("confirmCategorySelection");
    const clearAllBtn = document.getElementById("clearAllCategories");
    const searchInput = document.getElementById("categorySearchInput");

    // Open modal
    selectionBtn.addEventListener("click", () => {
      this.openCategoryModal();
    });

    // Close modal
    closeModal.addEventListener("click", () => {
      this.closeCategoryModal();
    });

    // Confirm selection
    confirmBtn.addEventListener("click", () => {
      this.closeCategoryModal();
    });

    // Clear all categories
    clearAllBtn.addEventListener("click", () => {
      this.clearSelectedCategories();
      this.renderCategoryGrid();
    });

    // Search categories
    searchInput.addEventListener("input", (e) => {
      this.filterCategoriesInModal(e.target.value);
    });

    // Close modal when clicking outside
    modal.addEventListener("click", (e) => {
      if (e.target === modal) {
        this.closeCategoryModal();
      }
    });

    // Prevent modal close when clicking inside content
    modal.querySelector(".category-modal-content").addEventListener("click", (e) => {
      e.stopPropagation();
    });
  }

  bindValidationEvents() {
    // Product name validation
    const nameInput = document.getElementById("product_name");
    const nameCounter = document.getElementById("name-counter");

    nameInput.addEventListener("input", (e) => {
      this.updateCharCounter(e.target, nameCounter, 200);
      this.validateProductName(e.target);
      this.updateSubmitButton();
    });

    // Price validation
    const priceInput = document.getElementById("price");
    priceInput.addEventListener("input", (e) => {
      this.validatePrice(e.target);
      this.updateSubmitButton();
    });

    priceInput.addEventListener("blur", (e) => {
      this.validatePrice(e.target);
      this.updateSubmitButton();
    });

    // Stock validation
    const stockInput = document.getElementById("stock");
    stockInput.addEventListener("input", (e) => {
      this.validateStock(e.target);
      this.updateSubmitButton();
    });

    stockInput.addEventListener("blur", (e) => {
      this.validateStock(e.target);
      this.updateSubmitButton();
    });

    // Description validation
    this.quill.on("text-change", () => {
      this.validateDescription();
      this.updateSubmitButton();
    });
  }

  updateSubmitButton() {
    const submitBtn = document.getElementById("submitBtn");
    const submitText = document.getElementById("submit-text");

    // Check if form is valid
    const isFormValid = this.validateForm();

    // Enable/disable button based on validation
    submitBtn.disabled = !isFormValid;

    // Update button text based on edit mode
    if (!submitBtn.disabled) {
      submitText.textContent = this.currentEditId ? "Update Produk" : "Simpan Produk";
    } else {
      submitText.textContent = "Lengkapi Form";
    }
  }

  setSubmitButtonLoading(isLoading) {
    const submitBtn = document.getElementById("submitBtn");
    const submitText = document.getElementById("submit-text");

    if (isLoading) {
      submitBtn.disabled = true;
      submitText.innerHTML = '<span class="loading-spinner"></span>Menyimpan...';
    } else {
      // Reset to validation state
      this.updateSubmitButton();
    }
  }

  bindFileUploadEvents() {
    const fileInput = document.getElementById("main_image");
    const fileContainer = document.querySelector(".file-upload-container");
    const preview = document.getElementById("imagePreview");
    const previewImg = document.getElementById("previewImg");
    const removeBtn = document.getElementById("removeImage");

    fileInput.addEventListener("change", (e) => {
      const file = e.target.files[0];
      if (file) {
        this.handleFileUpload(file, fileContainer, preview, previewImg);
      }
    });

    removeBtn.addEventListener("click", () => {
      this.removeFileUpload(fileInput, fileContainer, preview);
    });

    // Drag and drop functionality
    const label = document.querySelector(".file-upload-label");

    ["dragenter", "dragover", "dragleave", "drop"].forEach((eventName) => {
      label.addEventListener(eventName, this.preventDefaults, false);
    });

    ["dragenter", "dragover"].forEach((eventName) => {
      label.addEventListener(eventName, () => label.classList.add("dragover"), false);
    });

    ["dragleave", "drop"].forEach((eventName) => {
      label.addEventListener(eventName, () => label.classList.remove("dragover"), false);
    });

    label.addEventListener("drop", (e) => {
      const files = e.dataTransfer.files;
      if (files.length > 0) {
        fileInput.files = files;
        this.handleFileUpload(files[0], fileContainer, preview, previewImg);
      }
    });
  }

  preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
  }

  handleFileUpload(file, container, preview, img) {
    // Validate file
    const validation = this.validateFile(file);
    if (!validation.valid) {
      this.showError("main_image_error", validation.message);
      return;
    }

    // Clear any previous errors
    this.clearError("main_image_error");

    const currentImagePreview = document.getElementById("currentImagePreview");
    if (currentImagePreview) {
      currentImagePreview.style.display = "none";
    }

    // Create preview for new upload
    const reader = new FileReader();
    reader.onload = (e) => {
      img.src = e.target.result;
      preview.style.display = "block";
      container.classList.add("has-file");
    };
    reader.readAsDataURL(file);
  }

  removeFileUpload(input, container, preview) {
    input.value = "";
    preview.style.display = "none";
    container.classList.remove("has-file");
    this.clearError("main_image_error");

    if (this.currentEditId && this.currentImagePath) {
      const currentImagePreview = document.getElementById("currentImagePreview");
      if (currentImagePreview) {
        currentImagePreview.style.display = "block";
      }
    }
  }

  validateFile(file) {
    const maxSize = 2 * 1024 * 1024;
    const allowedTypes = ["image/jpeg", "image/jpg", "image/png", "image/webp"];

    if (!allowedTypes.includes(file.type)) {
      return {
        valid: false,
        message: "Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WebP.",
      };
    }

    if (file.size > maxSize) {
      return {
        valid: false,
        message: "Ukuran file terlalu besar. Maksimal 2MB.",
      };
    }

    return { valid: true };
  }

  updateCharCounter(input, counter, maxLength) {
    const length = input.value.length;
    counter.textContent = `${length}/${maxLength}`;

    if (length > maxLength * 0.9) {
      counter.className = "char-counter danger";
    } else if (length > maxLength * 0.7) {
      counter.className = "char-counter warning";
    } else {
      counter.className = "char-counter";
    }
  }

  validateProductName(input) {
    const value = input.value.trim();
    const errorElement = "product_name_error";

    if (!value) {
      this.showError(errorElement, "Nama produk wajib diisi");
      this.setInputState(input, "error");
      return false;
    }

    if (value.length > 200) {
      this.showError(errorElement, "Nama produk maksimal 200 karakter");
      this.setInputState(input, "error");
      return false;
    }

    if (value.length < 3) {
      this.showError(errorElement, "Nama produk minimal 3 karakter");
      this.setInputState(input, "error");
      return false;
    }

    this.clearError(errorElement);
    this.setInputState(input, "success");
    return true;
  }

  validateDescription() {
    const text = this.quill.getText().trim();
    const errorElement = "description_error";
    const counter = document.getElementById("description-counter");

    // Update character counter
    counter.textContent = `${text.length}/1000`;

    if (text.length > 1000 * 0.9) {
      counter.className = "char-counter danger";
    } else if (text.length > 1000 * 0.7) {
      counter.className = "char-counter warning";
    } else {
      counter.className = "char-counter";
    }

    if (!text) {
      this.showError(errorElement, "Deskripsi produk wajib diisi");
      return false;
    }

    if (text.length > 1000) {
      this.showError(errorElement, "Deskripsi produk maksimal 1000 karakter");
      return false;
    }

    if (text.length < 10) {
      this.showError(errorElement, "Deskripsi produk minimal 10 karakter");
      return false;
    }

    this.clearError(errorElement);
    return true;
  }

  validatePrice(input) {
    const value = parseFloat(input.value);
    const errorElement = "price_error";

    if (!input.value) {
      this.showError(errorElement, "Harga wajib diisi");
      this.setInputState(input, "error");
      return false;
    }

    if (isNaN(value) || value < 1000) {
      this.showError(errorElement, "Harga minimal Rp 1.000");
      this.setInputState(input, "error");
      return false;
    }

    if (value > 999999999) {
      this.showError(errorElement, "Harga terlalu besar");
      this.setInputState(input, "error");
      return false;
    }

    this.clearError(errorElement);
    this.setInputState(input, "success");
    return true;
  }

  validateStock(input) {
    const value = parseInt(input.value);
    const errorElement = "stock_error";

    if (!input.value && input.value !== "0") {
      this.showError(errorElement, "Stok wajib diisi");
      this.setInputState(input, "error");
      return false;
    }

    if (isNaN(value) || value < 0) {
      this.showError(errorElement, "Stok minimal 0");
      this.setInputState(input, "error");
      return false;
    }

    if (value > 999999) {
      this.showError(errorElement, "Stok terlalu besar");
      this.setInputState(input, "error");
      return false;
    }

    this.clearError(errorElement);
    this.setInputState(input, "success");
    return true;
  }

  showError(elementId, message) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
      errorElement.textContent = message;
      errorElement.style.display = "flex";
    }
  }

  clearError(elementId) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
      errorElement.textContent = "";
      errorElement.style.display = "none";
    }
  }

  setInputState(input, state) {
    input.classList.remove("error", "success", "shake");

    if (state === "error") {
      input.classList.add("error", "shake");
    } else if (state === "success") {
      input.classList.add("success");
    }
  }

  validateForm() {
    const nameInput = document.getElementById("product_name");
    const priceInput = document.getElementById("price");
    const stockInput = document.getElementById("stock");

    const isNameValid = this.validateProductName(nameInput);
    const isDescValid = this.validateDescription();
    const isPriceValid = this.validatePrice(priceInput);
    const isStockValid = this.validateStock(stockInput);

    return isNameValid && isDescValid && isPriceValid && isStockValid;
  }

  loadCategories() {
    try {
      console.log("Loading categories...");

      // Create an XMLHttpRequest object
      const xhttp = new XMLHttpRequest();

      // Define a callback function
      xhttp.onload = () => {
        console.log("Categories response status:", xhttp.status);

        if (xhttp.status >= 200 && xhttp.status < 300) {
          try {
            const data = JSON.parse(xhttp.responseText);
            console.log("Categories data:", data);

            if (data.success) {
              // Store categories for use
              this.allCategories = data.categories;

              // Populate filter category select (keep existing functionality)
              const categoryFilter = document.getElementById("categoryFilter");
              while (categoryFilter.children.length > 1) {
                categoryFilter.removeChild(categoryFilter.lastChild);
              }

              // Add category options to filter dropdown
              data.categories.forEach((category) => {
                const filterOption = document.createElement("option");
                filterOption.value = category.category_id;
                filterOption.textContent = category.name;
                categoryFilter.appendChild(filterOption);
              });

              // Populate multi-select categories
              this.renderCategoryGrid();
              this.updateCategoryPreview();

              console.log("Categories loaded successfully:", data.categories.length);
            } else {
              console.warn("Failed to load categories:", data.message);
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
          }
        }
      };

      // Handle errors
      xhttp.onerror = function () {
        console.error("Error loading categories:", xhttp.statusText);
      };

      // Send request
      xhttp.open("GET", "/api/categories/categories.php");
      xhttp.send();
    } catch (error) {
      console.error("Error loading categories:", error);
    }
  }

  renderCategoryGrid() {
    const container = document.getElementById("categoryGrid");
    container.innerHTML = "";

    if (this.allCategories.length === 0) {
      container.innerHTML = '<div class="no-categories-message">Tidak ada kategori tersedia</div>';
      return;
    }

    this.allCategories.forEach((category) => {
      const item = document.createElement("div");
      item.className = "category-item";
      item.dataset.categoryId = category.category_id;

      if (this.selectedCategories.has(parseInt(category.category_id))) {
        item.classList.add("selected");
      }

      item.innerHTML = `
        <div class="category-name">${this.escapeHtml(category.name)}</div>
      `;

      item.addEventListener("click", () => {
        this.toggleCategorySelection(parseInt(category.category_id));
      });

      container.appendChild(item);
    });
  }

  filterCategoriesInModal(searchTerm) {
    const items = document.querySelectorAll(".category-item");
    const term = searchTerm.toLowerCase();

    let visibleCount = 0;
    items.forEach((item) => {
      const name = item.querySelector(".category-name").textContent.toLowerCase();
      const matches = name.includes(term);
      item.style.display = matches ? "block" : "none";
      if (matches) visibleCount++;
    });

    // Show "no results" message if no categories match
    const container = document.getElementById("categoryGrid");
    let noResultsDiv = container.querySelector(".no-categories-message");

    if (visibleCount === 0 && searchTerm.trim() !== "") {
      if (!noResultsDiv) {
        noResultsDiv = document.createElement("div");
        noResultsDiv.className = "no-categories-message";
        container.appendChild(noResultsDiv);
      }
      noResultsDiv.textContent = `Tidak ada kategori yang cocok dengan "${searchTerm}"`;
      noResultsDiv.style.display = "block";
    } else if (noResultsDiv) {
      noResultsDiv.style.display = "none";
    }
  }

  openCategoryModal() {
    const modal = document.getElementById("categoryModal");
    modal.classList.add("active");

    // Reset search
    document.getElementById("categorySearchInput").value = "";
    this.filterCategoriesInModal("");

    // Focus search input
    setTimeout(() => {
      document.getElementById("categorySearchInput").focus();
    }, 100);
  }

  closeCategoryModal() {
    const modal = document.getElementById("categoryModal");
    modal.classList.remove("active");
    this.updateCategoryPreview();
  }

  toggleCategorySelection(categoryId) {
    if (this.selectedCategories.has(categoryId)) {
      this.selectedCategories.delete(categoryId);
    } else {
      this.selectedCategories.add(categoryId);
    }

    this.renderCategoryGrid(); // Re-render to update selection state
  }

  removeCategoryFromPreview(categoryId) {
    this.selectedCategories.delete(categoryId);
    this.updateCategoryPreview();
    this.renderCategoryGrid();
  }

  updateCategoryPreview() {
    const preview = document.getElementById("selectedCategoriesPreview");

    if (this.selectedCategories.size === 0) {
      preview.innerHTML = '<span class="preview-text">Belum ada kategori dipilih</span>';
      return;
    }

    const selectedCategoryData = this.allCategories.filter((cat) =>
      this.selectedCategories.has(parseInt(cat.category_id))
    );

    const tags = selectedCategoryData
      .map(
        (category) => `
      <div class="category-tag">
        <span>${this.escapeHtml(category.name)}</span>
        <button type="button" class="remove-tag" onclick="productManager.removeCategoryFromPreview(${
          category.category_id
        })">
          ×
        </button>
      </div>
    `
      )
      .join("");

    preview.innerHTML = tags;
  }

  clearSelectedCategories() {
    this.selectedCategories.clear();
    this.updateCategoryPreview();
    this.renderCategoryGrid();
  }

  loadProducts() {
    try {
      this.showLoading();

      // Clear search and filter state when loading all products
      this.currentSearchTerm = "";
      this.currentCategoryFilter = "";
      document.getElementById("searchProducts").value = "";
      document.getElementById("categoryFilter").value = "";
      document.getElementById("searchResults").style.display = "none";

      // Create an XMLHttpRequest object
      const xhttp = new XMLHttpRequest();

      // Define a callback function
      xhttp.onload = () => {
        this.hideLoading();

        if (xhttp.status >= 200 && xhttp.status < 300) {
          try {
            const result = JSON.parse(xhttp.responseText);

            if (result.success) {
              this.displayProducts(result.products);
            } else {
              this.showMessage("Gagal memuat produk: " + result.message, "error");
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
            this.showMessage("Terjadi kesalahan saat memproses data produk", "error");
          }
        } else {
          this.showMessage("Gagal memuat produk", "error");
        }
      };

      // Handle errors
      xhttp.onerror = () => {
        console.error("Error loading products:", xhttp.statusText);
        this.showMessage("Terjadi kesalahan saat memuat produk", "error");
        this.hideLoading();
      };

      // Send request
      xhttp.open("GET", this.apiBase);
      xhttp.send();
    } catch (error) {
      console.error("Error loading products:", error);
      this.showMessage("Terjadi kesalahan saat memuat produk", "error");
      this.hideLoading();
    }
  }

  handleSearch(searchTerm) {
    // Clear previous debounce timer
    if (this.searchDebounceTimer) {
      clearTimeout(this.searchDebounceTimer);
    }

    // Update clear search button
    this.toggleClearSearchButton(searchTerm);

    // Set new debounce timer (300ms delay)
    this.searchDebounceTimer = setTimeout(() => {
      this.currentSearchTerm = searchTerm.trim();
      this.performFilterSearch();
    }, 300);
  }

  handleCategoryFilter(categoryId) {
    this.currentCategoryFilter = categoryId;
    this.performFilterSearch();
  }

  handleSortFilter(sortBy) {
    this.currentSortBy = sortBy;
    this.performFilterSearch();
  }

  performFilterSearch() {
    try {
      this.showLoading();

      let url = this.apiBase;
      const params = new URLSearchParams();

      if (this.currentSearchTerm) {
        params.append("search", this.currentSearchTerm);
      }

      if (this.currentCategoryFilter) {
        params.append("category", this.currentCategoryFilter);
      }

      if (this.currentSortBy && this.currentSortBy !== "name_asc") {
        params.append("sort", this.currentSortBy);
      }

      if (params.toString()) {
        url += "?" + params.toString();
      }

      console.log("Filter search URL:", url);
      console.log("Search term:", this.currentSearchTerm);
      console.log("Category filter:", this.currentCategoryFilter);
      console.log("Sort by:", this.currentSortBy);

      // Create an XMLHttpRequest object
      const xhttp = new XMLHttpRequest();

      // Define a callback function
      xhttp.onload = () => {
        this.hideLoading();

        if (xhttp.status >= 200 && xhttp.status < 300) {
          try {
            const result = JSON.parse(xhttp.responseText);
            console.log("Filter search result:", result);

            if (result.success) {
              this.displayProducts(result.products);
              this.updateSearchResults();
              this.showMessage(`Ditemukan ${result.total_results} produk`, "info");
            } else {
              this.showMessage("Gagal memfilter produk", "error");
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
            this.showMessage("Terjadi kesalahan saat memproses data", "error");
          }
        } else {
          this.showMessage("Gagal memfilter produk", "error");
        }
      };

      // Handle errors
      xhttp.onerror = () => {
        console.error("Error filtering products:", xhttp.statusText);
        this.showMessage("Terjadi kesalahan saat memfilter produk", "error");
        this.hideLoading();
      };

      // Send request
      xhttp.open("GET", url);
      xhttp.send();
    } catch (error) {
      console.error("Error filtering products:", error);
      this.showMessage("Terjadi kesalahan saat memfilter produk", "error");
      this.hideLoading();
    }
  }

  clearFilters() {
    document.getElementById("searchProducts").value = "";
    document.getElementById("categoryFilter").value = "";
    document.getElementById("sortFilter").value = "name_asc";
    document.getElementById("searchResults").style.display = "none";
    this.currentSearchTerm = "";
    this.currentCategoryFilter = "";
    this.currentSortBy = "name_asc";
    this.toggleClearSearchButton("");
    this.toggleClearAllFiltersButton();
    this.loadProducts();
  }

  clearSearch() {
    const searchInput = document.getElementById("searchProducts");
    searchInput.value = "";
    searchInput.focus();
    this.currentSearchTerm = "";
    this.toggleClearSearchButton("");
    this.updateSearchResults();
    this.loadProducts();
  }

  clearAllFilters() {
    this.clearFilters();
  }

  toggleClearSearchButton(value) {
    const clearBtn = document.getElementById("clearSearch");
    if (value && value.trim() !== "") {
      clearBtn.style.display = "flex";
    } else {
      clearBtn.style.display = "none";
    }
  }

  toggleClearAllFiltersButton() {
    const clearAllBtn = document.getElementById("clearAllFilters");
    const hasSearch = this.currentSearchTerm && this.currentSearchTerm.trim() !== "";
    const hasCategory = this.currentCategoryFilter && this.currentCategoryFilter !== "";
    const hasSort = this.currentSortBy && this.currentSortBy !== "" && this.currentSortBy !== "name_asc";

    if (hasSearch || hasCategory || hasSort) {
      clearAllBtn.style.display = "flex";
    } else {
      clearAllBtn.style.display = "none";
    }
  }

  updateSearchResults() {
    const searchResults = document.getElementById("searchResults");
    const searchResultText = document.getElementById("searchResultText");

    let filters = [];
    if (this.currentSearchTerm) filters.push(`"${this.currentSearchTerm}"`);
    if (this.currentCategoryFilter) filters.push(`Kategori: ${this.currentCategoryFilter}`);
    if (this.currentSortBy && this.currentSortBy !== "name_asc") {
      const sortOptions = {
        name_desc: "Nama (Z-A)",
        price_asc: "Harga (Termurah)",
        price_desc: "Harga (Termahal)",
        stock_asc: "Stok (Sedikit)",
        stock_desc: "Stok (Banyak)",
      };
      filters.push(`Urut: ${sortOptions[this.currentSortBy] || this.currentSortBy}`);
    }

    if (filters.length > 0) {
      searchResultText.textContent = `Filter aktif: ${filters.join(", ")}`;
      searchResults.style.display = "block";
    } else {
      searchResults.style.display = "none";
    }

    this.toggleClearAllFiltersButton();
  }

  showLoading() {
    document.getElementById("loadingProducts").style.display = "block";
    document.getElementById("productsList").style.display = "none";
    document.getElementById("emptyState").style.display = "none";
  }

  hideLoading() {
    document.getElementById("loadingProducts").style.display = "none";
  }

  displayProducts(products) {
    this.currentProducts = products;
    const container = document.getElementById("productsList");
    const emptyState = document.getElementById("emptyState");

    if (products.length === 0) {
      container.style.display = "none";
      this.showEmptyState();
      return;
    }

    emptyState.style.display = "none";
    container.style.display = "grid";
    container.innerHTML = products.map((product) => this.createProductCard(product)).join("");
  }

  showEmptyState() {
    const emptyState = document.getElementById("emptyState");
    const emptyStateTitle = document.getElementById("emptyStateTitle");
    const emptyStateMessage = document.getElementById("emptyStateMessage");
    const addButton = document.getElementById("addProductFromEmpty");

    // Check if any filters are active
    const hasActiveFilters = this.currentSearchTerm || this.currentCategoryFilter;

    if (hasActiveFilters) {
      // Show filtered empty state
      emptyStateTitle.textContent = "Tidak Ada Produk Ditemukan";
      emptyStateMessage.textContent =
        "Tidak ada produk yang sesuai dengan kriteria pencarian atau filter Anda. Coba ubah kriteria pencarian atau hapus filter.";
      addButton.style.display = "none";
    } else {
      // Show general empty state
      emptyStateTitle.textContent = "Belum Ada Produk";
      emptyStateMessage.textContent = "Anda belum memiliki produk. Mulai dengan menambahkan produk pertama Anda!";
      addButton.style.display = "inline-block";
    }

    emptyState.style.display = "block";
  }

  createProductCard(product) {
    const description = this.stripHtml(product.description);
    const truncatedDesc = description.length > 100 ? description.substring(0, 100) + "..." : description;

    let imageHtml = "";
    if (product.main_image_path) {
      imageHtml = `<img src="${product.main_image_path}" alt="${this.escapeHtml(
        product.product_name
      )}" onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=&quot;no-image&quot;>Gambar tidak tersedia</div>';">`;
    } else {
      imageHtml = '<div class="no-image">Tidak ada gambar</div>';
    }

    const isOutOfStock = product.stock === 0;
    const isLowStock = product.stock > 0 && product.stock < 10;

    let cardClass = "";
    let stockClass = "";
    let stockText = `Stok: ${product.stock}`;

    if (isOutOfStock) {
      cardClass = " out-of-stock";
      stockClass = " out-of-stock";
      stockText += " (Stok Habis)";
    } else if (isLowStock) {
      cardClass = " low-stock";
      stockClass = " low-stock";
      stockText += " (Stok Rendah)";
    }

    // Check auction status
    const hasActiveAuction = window.auctionManager && window.auctionManager.shouldDisableEditDelete(product);
    const auctionButtons = window.auctionManager ? window.auctionManager.createAuctionButtons(product) : '';
    
    // Disable edit/delete if product has active auction
    const editDisabled = hasActiveAuction ? ' disabled' : '';
    const deleteDisabled = hasActiveAuction ? ' disabled' : '';

    return `
            <div class="product-card${cardClass}" data-product-id="${product.product_id}">
                <div class="product-image">
                    ${imageHtml}
                </div>
                <div class="product-details">
                    <div class="product-name">${this.escapeHtml(product.product_name)}</div>
                    <div class="product-description">${this.escapeHtml(truncatedDesc)}</div>
                    ${this.renderCategories(product.categories)}
                    <div class="product-price">Rp ${this.formatPrice(product.price)}</div>
                    <div class="product-stock${stockClass}">${stockText}</div>
                    ${auctionButtons ? `<div class="auction-actions">${auctionButtons}</div>` : ''}
                    <div class="product-actions">
                        <button class="btn-edit${editDisabled}" onclick="productManager.editProduct(${product.product_id})" ${hasActiveAuction ? 'disabled' : ''}>
                            Edit
                        </button>
                        <button class="btn-delete${deleteDisabled}" onclick="productManager.deleteProduct(${product.product_id})" ${hasActiveAuction ? 'disabled' : ''}>
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        `;
  }

  renderCurrentProducts() {
    // Re-render current products (used when auction status changes)
    const container = document.getElementById("productsList");
    if (container && this.currentProducts) {
      container.innerHTML = this.currentProducts.map((product) => this.createProductCard(product)).join("");
      this.bindProductEventListeners();
    }
  }

  async handleFormSubmit() {
    console.log("handleFormSubmit started");
    try {
      // Validate form before proceeding
      if (!this.validateForm()) {
        console.log("Form validation failed");
        this.showMessage("Mohon perbaiki kesalahan pada form", "error");
        return;
      }

      console.log("Form validation passed");
      // Set loading state
      this.setSubmitButtonLoading(true);

      const fileInput = document.getElementById("main_image");
      const hasFile = fileInput.files.length > 0;

      if (hasFile || !this.currentEditId) {
        // Use FormData for new products or when updating with new file
        console.log("About to call getFormDataForUpload()");
        const formData = this.getFormDataForUpload();
        console.log("getFormDataForUpload() completed successfully");

        if (this.currentEditId) {
          formData.append("_method", "PUT"); // Indicate this is an update
        }

        console.log("Sending FormData request");

        // Create an XMLHttpRequest object
        const xhttp = new XMLHttpRequest();

        // Define a callback function
        xhttp.onload = () => {
          console.log("Response status:", xhttp.status);
          console.log("Response text:", xhttp.responseText);

          // Reset button state
          this.setSubmitButtonLoading(false);

          if (xhttp.status >= 200 && xhttp.status < 300) {
            try {
              const result = JSON.parse(xhttp.responseText);
              console.log("Parsed result:", result);

              if (result.success) {
                console.log("FormData Success path: showing success message");
                this.showMessage(result.message, "success");

                try {
                  console.log("FormData Success path: hiding form");
                  this.hideForm();
                  console.log("FormData Success path: loading products");
                  this.loadProducts();
                  console.log("FormData Success path: completed");
                } catch (successError) {
                  console.error("Error in success callbacks:", successError);
                }
              } else {
                console.log("FormData Error path: showing error message");
                this.showMessage(result.message, "error");
              }
            } catch (parseError) {
              console.error("JSON Parse Error:", parseError);
              console.error("Response was not valid JSON:", xhttp.responseText);
            }
          } else {
            console.error("HTTP Status is not 200:", xhttp.status);
            console.error("Status Text:", xhttp.statusText);
            console.error("Response Text:", xhttp.responseText);
            this.showMessage("Terjadi kesalahan saat menyimpan produk", "error");
          }
        };

        // Handle errors
        xhttp.onerror = () => {
          console.error("Error submitting form:", xhttp.statusText);
          this.showMessage("Terjadi kesalahan saat menyimpan produk", "error");
          this.setSubmitButtonLoading(false);
        };

        // Send request
        xhttp.open("POST", this.apiBase);
        xhttp.send(formData);
      } else {
        // Use JSON for updates without file changes
        const jsonData = await this.getFormData();
        console.log("Sending JSON request for update without file");

        // Create an XMLHttpRequest object
        const xhttp = new XMLHttpRequest();

        // Define a callback function
        xhttp.onload = () => {
          console.log("Response status:", xhttp.status);
          console.log("Response text:", xhttp.responseText);

          // Reset button state
          this.setSubmitButtonLoading(false);

          if (xhttp.status >= 200 && xhttp.status < 300) {
            try {
              const result = JSON.parse(xhttp.responseText);
              console.log("Parsed result:", result);

              if (result.success) {
                console.log("JSON Success path: showing success message");
                this.showMessage(result.message, "success");

                try {
                  console.log("JSON Success path: hiding form");
                  this.hideForm();
                  console.log("JSON Success path: loading products");
                  this.loadProducts();
                  console.log("JSON Success path: completed");
                } catch (successError) {
                  console.error("Error in success callbacks:", successError);
                  // Don't show error message here as success message already shown
                }
              } else {
                console.log("JSON Error path: showing error message");
                this.showMessage(result.message, "error");
              }
            } catch (parseError) {
              console.error("JSON Parse Error:", parseError);
              console.error("Response was not valid JSON:", xhttp.responseText);
              this.showMessage("Server mengembalikan response yang tidak valid. Cek console untuk detail.", "error");
            }
          } else {
            console.error("HTTP Status is not 200 (JSON path):", xhttp.status);
            console.error("Status Text:", xhttp.statusText);
            console.error("Response Text:", xhttp.responseText);
            this.showMessage("Terjadi kesalahan saat menyimpan produk", "error");
          }
        };

        // Handle errors
        xhttp.onerror = () => {
          console.error("Error submitting form:", xhttp.statusText);
          this.showMessage("Terjadi kesalahan saat menyimpan produk", "error");
          this.setSubmitButtonLoading(false);
        };

        // Send request
        xhttp.open("PUT", this.apiBase);
        xhttp.setRequestHeader("Content-Type", "application/json");
        xhttp.send(JSON.stringify(jsonData));
      }
    } catch (error) {
      console.error("MAIN CATCH BLOCK - Error submitting form:", error);
      console.error("Error stack:", error.stack);
      console.error("Error message:", error.message);
      this.showMessage("Terjadi kesalahan saat menyimpan produk", "error");
      this.setSubmitButtonLoading(false);
    }
  }

  getFormDataForUpload() {
    console.log("getFormDataForUpload started");
    console.log("Quill instance:", this.quill);

    const selectedCategories = Array.from(this.selectedCategories);

    const fileInput = document.getElementById("main_image");
    const imageFile = fileInput.files[0];

    // Use FormData for file uploads
    const formData = new FormData();

    formData.append("product_name", document.getElementById("product_name").value.trim());

    // Get HTML content from Quill (not just text)
    if (this.quill && this.quill.root) {
      formData.append("description", this.quill.root.innerHTML);
      console.log("Description from quill (HTML):", this.quill.root.innerHTML);
    } else {
      console.error("Quill instance not available or root not accessible");
      formData.append("description", "");
    }

    formData.append("price", parseInt(document.getElementById("price").value));
    formData.append("stock", parseInt(document.getElementById("stock").value));
    formData.append("categories", JSON.stringify(selectedCategories));

    // Add image file if present
    if (imageFile) {
      formData.append("main_image", imageFile);
    } else if (this.currentImagePath) {
      formData.append("main_image_path", this.currentImagePath);
    }

    if (this.currentEditId) {
      formData.append("product_id", this.currentEditId);
    }

    return formData;
  }

  async getFormData() {
    console.log("getFormData started");
    console.log("Quill instance:", this.quill);

    const selectedCategories = Array.from(this.selectedCategories);

    const fileInput = document.getElementById("main_image");
    const imageFile = fileInput.files[0];

    const formData = {
      product_name: document.getElementById("product_name").value.trim(),
      description: this.quill && this.quill.root ? this.quill.root.innerHTML : "",
      price: parseInt(document.getElementById("price").value),
      stock: parseInt(document.getElementById("stock").value),
      main_image_path: this.currentImagePath, // Use current image path if no new image
      categories: selectedCategories,
    };

    console.log("Form data prepared:", formData);

    // Handle image file if present
    if (imageFile) {
      try {
        const base64 = await this.fileToBase64(imageFile);
        formData.main_image_base64 = base64;
        formData.main_image_filename = imageFile.name;
        formData.main_image_type = imageFile.type;
        // Clear current image path since we're uploading a new image
        formData.main_image_path = null;
      } catch (error) {
        console.error("Error converting file to base64:", error);
        throw new Error("Gagal memproses file gambar");
      }
    }

    if (this.currentEditId) {
      formData.product_id = this.currentEditId;
    }

    return formData;
  }

  fileToBase64(file) {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(reader.result);
      reader.onerror = reject;
      reader.readAsDataURL(file);
    });
  }

  validateFormData(data) {
    if (!data.product_name.trim()) {
      this.showMessage("Nama produk harus diisi", "error");
      return false;
    }

    if (!data.description.trim() || data.description === "<p><br></p>") {
      this.showMessage("Deskripsi produk harus diisi", "error");
      return false;
    }

    if (isNaN(data.price) || data.price < 1000) {
      this.showMessage("Harga minimal Rp 1.000", "error");
      return false;
    }

    if (isNaN(data.stock) || data.stock < 0) {
      this.showMessage("Stok tidak boleh negatif", "error");
      return false;
    }

    return true;
  }

  editProduct(productId) {
    try {
      // Create an XMLHttpRequest object
      const xhttp = new XMLHttpRequest();

      // Define a callback function
      xhttp.onload = () => {
        if (xhttp.status >= 200 && xhttp.status < 300) {
          try {
            const result = JSON.parse(xhttp.responseText);

            if (result.success) {
              document.getElementById("productFormCard").style.display = "block";
              this.populateForm(result.product);
              document.getElementById("form-title").textContent = "Edit Produk";
              document.getElementById("submit-text").textContent = "Update Produk";
              this.currentEditId = productId;

              // Scroll to form
              document.getElementById("productFormCard").scrollIntoView({ behavior: "smooth" });
            } else {
              this.showMessage("Gagal memuat data produk", "error");
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
            this.showMessage("Gagal memproses data produk", "error");
          }
        } else {
          this.showMessage("Gagal memuat data produk", "error");
        }
      };

      // Handle errors
      xhttp.onerror = () => {
        console.error("Error loading product for edit:", xhttp.statusText);
        this.showMessage("Terjadi kesalahan saat memuat data produk", "error");
      };

      // Send request
      xhttp.open("GET", `${this.apiBase}?product_id=${productId}`);
      xhttp.send();
    } catch (error) {
      console.error("Error loading product for edit:", error);
      this.showMessage("Terjadi kesalahan saat memuat data produk", "error");
    }
  }

  populateForm(product) {
    document.getElementById("product_name").value = product.product_name;

    // Set description - check if it contains HTML tags
    const description = product.description;
    if (description.includes("<p>") || description.includes("<br>")) {
      // If contains HTML, set as HTML
      this.quill.root.innerHTML = description;
    } else {
      // If plain text, set as text
      this.quill.setText(description);
    }

    document.getElementById("price").value = product.price;
    document.getElementById("stock").value = product.stock;

    this.currentImagePath = product.main_image_path;

    const fileInput = document.getElementById("main_image");
    const fileContainer = document.querySelector(".file-upload-container");
    const preview = document.getElementById("imagePreview");
    this.removeFileUpload(fileInput, fileContainer, preview);

    // Show current image preview if exists
    const currentImagePreview = document.getElementById("currentImagePreview");
    const currentImg = document.getElementById("currentImg");

    if (product.main_image_path) {
      currentImg.src = product.main_image_path;
      currentImagePreview.style.display = "block";

      const fileLabel = document.querySelector(".file-upload-label .file-upload-text");
      fileLabel.textContent = "Pilih foto baru untuk mengganti foto saat ini";
    } else {
      currentImagePreview.style.display = "none";

      const fileLabel = document.querySelector(".file-upload-label .file-upload-text");
      fileLabel.textContent = "Pilih foto produk atau drag & drop";
    }

    // Set selected categories
    this.clearSelectedCategories();

    if (product.categories && Array.isArray(product.categories)) {
      product.categories.forEach((category) => {
        this.selectedCategories.add(parseInt(category.category_id));
      });
      this.updateCategoryPreview();
      this.renderCategoryGrid();
    }

    // Update submit button state after populating form
    this.updateSubmitButton();
  }

  deleteProduct(productId) {
    console.log("deleteProduct called with ID:", productId);

    // FIX!!! Belum ada confirmation
    this.currentDeleteId = productId;
    this.confirmDelete();
  }

  showDeleteModal() {
    document.getElementById("deleteModal").style.display = "flex";
  }

  hideDeleteModal() {
    document.getElementById("deleteModal").style.display = "none";
    this.currentDeleteId = null;
  }

  confirmDelete() {
    try {
      if (!this.currentDeleteId) {
        this.showMessage("ID produk tidak valid", "error");
        return;
      }

      console.log("Deleting product:", this.currentDeleteId);

      const deleteUrl = `${this.apiBase}?product_id=${this.currentDeleteId}`;
      console.log("DELETE URL:", deleteUrl);

      // Create an XMLHttpRequest object
      const xhttp = new XMLHttpRequest();

      // Define a callback function
      xhttp.onload = () => {
        console.log("Delete response status:", xhttp.status);
        console.log("Delete response text:", xhttp.responseText);

        // Reset current delete ID
        this.currentDeleteId = null;

        if (xhttp.status >= 200 && xhttp.status < 300) {
          try {
            const result = JSON.parse(xhttp.responseText);
            console.log("Parsed delete result:", result);

            if (result.success) {
              this.showMessage(result.message, "success");
              this.loadProducts(); // Refresh product list
            } else {
              this.showMessage(result.message, "error");
            }
          } catch (parseError) {
            console.error("JSON Parse Error:", parseError);
            console.error("Response was not valid JSON:", xhttp.responseText);
            this.showMessage("Server mengembalikan response yang tidak valid", "error");
          }
        } else {
          this.showMessage("Gagal menghapus produk", "error");
        }
      };

      // Handle errors
      xhttp.onerror = () => {
        console.error("Error deleting product:", xhttp.statusText);
        this.showMessage("Terjadi kesalahan saat menghapus produk", "error");
        this.currentDeleteId = null;
      };

      // Send request
      xhttp.open("DELETE", deleteUrl);
      xhttp.setRequestHeader("Content-Type", "application/json");
      xhttp.send();
    } catch (error) {
      console.error("Error deleting product:", error);
      this.showMessage("Terjadi kesalahan saat menghapus produk", "error");
      this.currentDeleteId = null;
    }
  }

  showForm() {
    document.getElementById("productFormCard").style.display = "block";
    this.resetForm();
    // Scroll to form
    document.getElementById("productFormCard").scrollIntoView({ behavior: "smooth" });
  }

  hideForm() {
    document.getElementById("productFormCard").style.display = "none";
    this.resetForm();
  }

  resetForm() {
    document.getElementById("productForm").reset();
    this.quill.setContents([]);
    document.getElementById("form-title").textContent = "Tambah Produk Baru";
    document.getElementById("submit-text").textContent = "Simpan Produk";
    this.currentEditId = null;
    this.currentImagePath = null;

    // Clear category selections
    this.clearSelectedCategories();

    // Clear validation states
    this.clearAllErrors();
    this.clearAllInputStates();

    // Reset character counters
    document.getElementById("name-counter").textContent = "0/200";
    document.getElementById("description-counter").textContent = "0/1000";
    document.getElementById("name-counter").className = "char-counter";
    document.getElementById("description-counter").className = "char-counter";

    // Clear file upload
    const fileContainer = document.querySelector(".file-upload-container");
    const preview = document.getElementById("imagePreview");
    this.removeFileUpload(document.getElementById("main_image"), fileContainer, preview);

    // Hide current image preview
    const currentImagePreview = document.getElementById("currentImagePreview");
    currentImagePreview.style.display = "none";

    // Reset file upload label text
    const fileLabel = document.querySelector(".file-upload-label .file-upload-text");
    fileLabel.textContent = "Pilih foto produk atau drag & drop";

    // Update submit button state
    this.updateSubmitButton();
  }

  clearAllErrors() {
    ["product_name_error", "description_error", "price_error", "stock_error", "main_image_error"].forEach((id) => {
      this.clearError(id);
    });
  }

  clearAllInputStates() {
    ["product_name", "price", "stock"].forEach((id) => {
      const input = document.getElementById(id);
      if (input) {
        input.classList.remove("error", "success", "shake");
      }
    });
  }

  showMessage(message, type) {
    const container = document.getElementById("messageContainer");
    const messageDiv = document.createElement("div");
    messageDiv.className = `message ${type}`;
    messageDiv.textContent = message;

    container.appendChild(messageDiv);

    setTimeout(() => {
      messageDiv.remove();
    }, 5000);
  }

  renderCategories(categories) {
    if (!categories || !Array.isArray(categories) || categories.length === 0) {
      return "";
    }

    const categoryTags = categories
      .map((category) => `<span class="category-tag">${this.escapeHtml(category.name)}</span>`)
      .join("");

    return `<div class="product-categories">${categoryTags}</div>`;
  }

  formatPrice(price) {
    return new Intl.NumberFormat("id-ID").format(price);
  }

  escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }

  stripHtml(html) {
    const div = document.createElement("div");
    div.innerHTML = html;
    return div.textContent || div.innerText || "";
  }
}

// Initialize when DOM is loaded
document.addEventListener("DOMContentLoaded", () => {
  window.productManager = new ProductManager();
});

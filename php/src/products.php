<?php
// Start session with consistent parameters
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'Kelola Produk';
$pageCSS = ['dashboard']; // Load dashboard CSS untuk styling yang konsisten
$useQuill = true; // Enable rich text editor for product description
require_once $_SERVER['DOCUMENT_ROOT'] . '/components/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/utils/auth.php';

// Require seller authentication
requireRole('SELLER');

$user = getCurrentUser();
?>

<main>
    <div class="container">
        <div class="dashboard-header">
            <h1>Kelola Produk</h1>
            <p>Kelola produk toko Anda dengan mudah</p>
        </div>

        <!-- Form Tambah/Edit Produk -->
        <div id="productFormCard" class="dashboard-card" style="display: none;">
            <h2 id="form-title">Tambah Produk Baru</h2>
            <form id="productForm" class="product-form">
                <input type="hidden" id="product_id" name="product_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="product_name">Nama Produk *</label>
                        <input type="text" id="product_name" name="product_name" class="form-input" required maxlength="200" 
                               placeholder="Masukkan nama produk">
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Deskripsi Produk *</label>
                    <div id="description" style="height: 150px;"></div>
                    <input type="hidden" id="description_hidden" name="description">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Harga (Rp) *</label>
                        <input type="number" id="price" name="price" class="form-input" required min="1000" step="1" 
                               placeholder="Minimal Rp 1.000">
                        <small>Harga minimal Rp 1.000</small>
                    </div>

                    <div class="form-group">
                        <label for="stock">Stok *</label>
                        <input type="number" id="stock" name="stock" class="form-input" required min="0" step="1" 
                               placeholder="Jumlah stok">
                    </div>
                </div>

                <div class="form-group">
                    <label for="main_image_path">URL Gambar Produk</label>
                    <input type="url" id="main_image_path" name="main_image_path" class="form-input"
                           placeholder="https://contoh.com/gambar.jpg">
                    <small>Opsional: Link gambar produk dari internet</small>
                </div>

                <div class="form-group">
                    <label for="categories">Kategori Produk</label>
                    <select id="categories" name="categories" class="form-input">
                        <option value="">Pilih kategori (opsional)</option>
                    </select>
                    <small>Opsional: Anda dapat memilih beberapa kategori dengan Ctrl+Click (Windows/Linux) atau Cmd+Click (Mac)</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <span id="submit-text">Simpan Produk</span>
                    </button>
                    <button type="button" id="cancelEdit" class="btn btn-secondary">
                        Batal
                    </button>
                </div>
            </form>
        </div>

        <!-- Daftar Produk -->
        <div class="dashboard-card">
            <div class="card-header-with-action">
                <h2>Daftar Produk Anda</h2>
                <div class="header-actions">
                    <button id="addProductBtn" class="btn btn-primary">Tambah Produk</button>
                    <button id="refreshProducts" class="btn btn-secondary">Refresh</button>
                </div>
            </div>

            <!-- Search and Filter Container -->
            <div class="search-filter-container">
                <!-- Search Bar -->
                <div class="search-container">
                    <div class="search-input-wrapper">
                        <input type="text" id="searchProducts" class="form-input" 
                               placeholder="Cari produk berdasarkan nama..." maxlength="100">
                    </div>
                </div>

                <!-- Category Filter -->
                <div class="filter-container">
                    <select id="categoryFilter" class="form-input category-filter">
                        <option value="">Semua Kategori</option>
                        <!-- Categories will be loaded dynamically -->
                    </select>
                </div>

                <!-- Sort Filter -->
                <div class="filter-container">
                    <select id="sortFilter" class="form-input sort-filter">
                        <option value="">Urutkan</option>
                        <option value="name_asc">Nama (A-Z)</option>
                        <option value="name_desc">Nama (Z-A)</option>
                        <option value="price_asc">Harga (Termurah)</option>
                        <option value="price_desc">Harga (Termahal)</option>
                        <option value="stock_asc">Stok (Sedikit)</option>
                        <option value="stock_desc">Stok (Banyak)</option>
                    </select>
                </div>
            </div>

            <!-- Search/Filter Results Info -->
            <div id="searchResults" class="search-results-info" style="display: none;">
                <span id="searchResultText"></span>
                <button id="clearFilters" class="btn-clear-search">Clear</button>
            </div>
            
            <div id="loadingProducts" class="loading-state">
                <p>Memuat produk...</p>
            </div>
            
            <div id="productsList" class="products-grid">
                <!-- Products will be loaded here by JavaScript -->
            </div>
            
            <div id="emptyState" class="empty-state" style="display: none;">
                <h3 id="emptyStateTitle">Belum Ada Produk</h3>
                <p id="emptyStateMessage">Anda belum memiliki produk. Mulai dengan menambahkan produk pertama Anda!</p>
                <button id="addProductFromEmpty" class="btn btn-primary" style="margin-top: 15px;">
                    Tambah Produk Pertama
                </button>
            </div>
        </div>
    </div>
</main>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal" style="display: none;">
    <div class="modal-content">
        <h3>Konfirmasi Hapus Produk</h3>
        <p id="deleteModalText">Apakah Anda yakin ingin menghapus produk "<span id="deleteProductName"></span>"?</p>
        <p style="color: #e74c3c; font-size: 14px; margin-top: 10px;">
            <strong>Peringatan:</strong> Tindakan ini tidak dapat dibatalkan. Produk akan dihapus secara permanen.
        </p>
        <div class="modal-actions">
            <button id="confirmDelete" class="btn btn-danger">Ya, Hapus Produk</button>
            <button id="cancelDelete" class="btn btn-secondary">Batal</button>
        </div>
    </div>
</div>

<!-- Success/Error Message -->
<div id="messageContainer" class="message-container"></div>

<style>
/* Product Management Specific Styles */
.product-form {
    background: #f9f9f9;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.form-row {
    display: flex;
    gap: 20px;
    margin-bottom: 15px;
}

.form-group {
    flex: 1;
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: 500;
    color: #333;
}

.form-group input {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.form-group small {
    color: #666;
    font-size: 12px;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.card-header-with-action {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}

.product-card {
    background: white;
    border: 1px solid #ddd;
    border-radius: 8px;
    overflow: hidden;
    transition: transform 0.2s, box-shadow 0.2s;
}

.product-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.product-image {
    width: 100%;
    height: 200px;
    background: #f5f5f5;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.no-image {
    color: #999;
    font-size: 14px;
}

.product-details {
    padding: 15px;
}

.product-name {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 8px;
    color: #333;
}

.product-description {
    color: #666;
    font-size: 14px;
    margin-bottom: 10px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.product-price {
    font-size: 18px;
    font-weight: bold;
    color: #e74c3c;
    margin-bottom: 5px;
}

.product-stock {
    color: #666;
    font-size: 14px;
    margin-bottom: 15px;
}

.product-actions {
    display: flex;
    gap: 8px;
}

.btn-edit, .btn-delete {
    flex: 1;
    padding: 8px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 12px;
    transition: background-color 0.2s;
}

.btn-edit {
    background: #3498db;
    color: white;
}

.btn-edit:hover {
    background: #2980b9;
}

.btn-delete {
    background: #e74c3c;
    color: white;
}

.btn-delete:hover {
    background: #c0392b;
    transform: scale(1.05);
}

.loading-state, .empty-state {
    text-align: center;
    padding: 40px;
    color: #666;
}

.empty-icon {
    font-size: 48px;
    margin-bottom: 16px;
}

.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background: white;
    padding: 30px;
    border-radius: 12px;
    max-width: 450px;
    width: 90%;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { transform: scale(0.8) translateY(-20px); opacity: 0; }
    to { transform: scale(1) translateY(0); opacity: 1; }
}

.modal-content h3 {
    margin-bottom: 15px;
    color: #333;
}

.modal-actions {
    display: flex;
    gap: 12px;
    margin-top: 25px;
    justify-content: flex-end;
}

.btn-danger {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.2s ease;
}

.btn-danger:hover {
    background: #c0392b;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(231, 76, 60, 0.3);
}

.btn-danger:disabled {
    background: #bdc3c7;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.message-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1001;
}

.message {
    padding: 12px 16px;
    margin-bottom: 10px;
    border-radius: 4px;
    color: white;
    font-weight: 500;
    animation: slideIn 0.3s ease;
}

.message.success {
    background: #27ae60;
}

.message.error {
    background: #e74c3c;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

/* Responsive */
@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
    }
    
    .card-header-with-action {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .products-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Product Management JavaScript
class ProductManager {
    constructor() {
        this.apiBase = '/api/products/products.php';
        this.currentEditId = null;
        this.quill = null;
        this.searchDebounceTimer = null;
        this.currentSearchTerm = '';
        this.currentCategoryFilter = '';
        this.currentSortBy = '';
        this.init();
    }

    async init() {
        // Initialize Quill editor
        this.quill = new Quill('#description', {
            theme: 'snow',
            placeholder: 'Masukkan deskripsi produk...',
            modules: {
                toolbar: [
                    ['bold', 'italic', 'underline'],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['link'],
                    ['clean']
                ]
            }
        });

        // Bind event listeners
        this.bindEvents();
        
        // Load categories and products
        await this.loadCategories();
        await this.loadProducts();
    }

    bindEvents() {
        // Add Product button
        document.getElementById('addProductBtn').addEventListener('click', () => {
            this.showForm();
        });

        // Add Product from empty state
        document.getElementById('addProductFromEmpty').addEventListener('click', () => {
            this.showForm();
        });

        // Form submission
        document.getElementById('productForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleFormSubmit();
        });

        // Cancel edit
        document.getElementById('cancelEdit').addEventListener('click', () => {
            this.hideForm();
        });

        // Refresh products
        document.getElementById('refreshProducts').addEventListener('click', () => {
            this.loadProducts();
        });

        // Search products with debounce
        document.getElementById('searchProducts').addEventListener('input', (e) => {
            this.handleSearch(e.target.value);
        });

        // Category filter
        document.getElementById('categoryFilter').addEventListener('change', (e) => {
            this.handleCategoryFilter(e.target.value);
        });

        // Sort filter
        document.getElementById('sortFilter').addEventListener('change', (e) => {
            this.handleSortFilter(e.target.value);
        });

        // Clear search and filters
        document.getElementById('clearFilters').addEventListener('click', () => {
            this.clearFilters();
        });

        // Delete modal events
        document.getElementById('confirmDelete').addEventListener('click', () => {
            this.confirmDelete();
        });

        document.getElementById('cancelDelete').addEventListener('click', () => {
            this.hideDeleteModal();
        });
    }

    async loadCategories() {
        try {
            console.log('Loading categories...');
            const response = await fetch('/api/categories/categories.php', {
                method: 'GET',
                credentials: 'include'
            });
            
            console.log('Categories response status:', response.status);
            const data = await response.json();
            console.log('Categories data:', data);
            
            if (data.success) {
                // Populate form category select
                const categorySelect = document.getElementById('categories');
                while (categorySelect.children.length > 1) {
                    categorySelect.removeChild(categorySelect.lastChild);
                }
                
                // Populate filter category select
                const categoryFilter = document.getElementById('categoryFilter');
                while (categoryFilter.children.length > 1) {
                    categoryFilter.removeChild(categoryFilter.lastChild);
                }
                
                // Add category options to both dropdowns
                data.categories.forEach(category => {
                    console.log('Adding category:', category);
                    
                    // For form select
                    const formOption = document.createElement('option');
                    formOption.value = category.category_id;
                    formOption.textContent = category.name;
                    categorySelect.appendChild(formOption);
                    
                    // For filter select
                    const filterOption = document.createElement('option');
                    filterOption.value = category.category_id;
                    filterOption.textContent = category.name;
                    categoryFilter.appendChild(filterOption);
                });
                
                console.log('Categories loaded successfully:', data.categories.length);
            } else {
                console.warn('Failed to load categories:', data.message);
            }
        } catch (error) {
            console.error('Error loading categories:', error);
        }
    }

    async loadProducts() {
        try {
            this.showLoading();
            
            // Clear search and filter state when loading all products
            this.currentSearchTerm = '';
            this.currentCategoryFilter = '';
            document.getElementById('searchProducts').value = '';
            document.getElementById('categoryFilter').value = '';
            document.getElementById('searchResults').style.display = 'none';
            
            const response = await fetch(this.apiBase);
            const result = await response.json();

            if (result.success) {
                this.displayProducts(result.products);
            } else {
                this.showMessage('Gagal memuat produk: ' + result.message, 'error');
            }
        } catch (error) {
            console.error('Error loading products:', error);
            this.showMessage('Terjadi kesalahan saat memuat produk', 'error');
        } finally {
            this.hideLoading();
        }
    }

    handleSearch(searchTerm) {
        // Clear previous debounce timer
        if (this.searchDebounceTimer) {
            clearTimeout(this.searchDebounceTimer);
        }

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

    async performFilterSearch() {
        try {
            this.showLoading();

            let url = this.apiBase;
            const params = new URLSearchParams();

            if (this.currentSearchTerm) {
                params.append('search', this.currentSearchTerm);
            }

            if (this.currentCategoryFilter) {
                params.append('category', this.currentCategoryFilter);
            }

            if (this.currentSortBy && this.currentSortBy !== 'name_asc') {
                params.append('sort', this.currentSortBy);
            }

            if (params.toString()) {
                url += '?' + params.toString();
            }

            console.log('Filter search URL:', url);
            console.log('Search term:', this.currentSearchTerm);
            console.log('Category filter:', this.currentCategoryFilter);
            console.log('Sort by:', this.currentSortBy);

            const response = await fetch(url, {
                method: 'GET',
                credentials: 'include'
            });

            const result = await response.json();
            console.log('Filter search result:', result);

            if (result.success) {
                this.displayProducts(result.products);
                this.updateFilterResults(result.total_results, this.currentSearchTerm, this.currentCategoryFilter, this.currentSortBy);
            } else {
                this.showMessage('Gagal memfilter produk', 'error');
            }
        } catch (error) {
            console.error('Error filtering products:', error);
            this.showMessage('Terjadi kesalahan saat memfilter produk', 'error');
        } finally {
            this.hideLoading();
        }
    }

    updateFilterResults(totalResults, searchTerm, categoryFilter, sortBy) {
        const searchResults = document.getElementById('searchResults');
        const searchResultText = document.getElementById('searchResultText');

        let resultText = `Ditemukan ${totalResults} produk`;
        
        if (searchTerm || categoryFilter || (sortBy && sortBy !== 'name_asc')) {
            const filters = [];
            if (searchTerm) filters.push(`pencarian "${searchTerm}"`);
            if (categoryFilter) {
                const categorySelect = document.getElementById('categoryFilter');
                const selectedOption = categorySelect.querySelector(`option[value="${categoryFilter}"]`);
                if (selectedOption) {
                    filters.push(`kategori "${selectedOption.textContent}"`);
                }
            }
            if (sortBy && sortBy !== 'name_asc') {
                const sortSelect = document.getElementById('sortFilter');
                const selectedOption = sortSelect.querySelector(`option[value="${sortBy}"]`);
                if (selectedOption) {
                    filters.push(`diurutkan "${selectedOption.textContent}"`);
                }
            }
            resultText += ` untuk ${filters.join(' dan ')}`;
            searchResults.style.display = 'flex';
        } else {
            searchResults.style.display = 'none';
        }
        
        searchResultText.textContent = resultText;
    }

    clearFilters() {
        document.getElementById('searchProducts').value = '';
        document.getElementById('categoryFilter').value = '';
        document.getElementById('sortFilter').value = 'name_asc';
        document.getElementById('searchResults').style.display = 'none';
        this.currentSearchTerm = '';
        this.currentCategoryFilter = '';
        this.currentSortBy = 'name_asc';
        this.loadProducts();
    }

    showLoading() {
        document.getElementById('loadingProducts').style.display = 'block';
        document.getElementById('productsList').style.display = 'none';
        document.getElementById('emptyState').style.display = 'none';
    }

    hideLoading() {
        document.getElementById('loadingProducts').style.display = 'none';
    }

    displayProducts(products) {
        const container = document.getElementById('productsList');
        const emptyState = document.getElementById('emptyState');

        if (products.length === 0) {
            container.style.display = 'none';
            this.showEmptyState();
            return;
        }

        emptyState.style.display = 'none';
        container.style.display = 'grid';
        container.innerHTML = products.map(product => this.createProductCard(product)).join('');
    }

    showEmptyState() {
        const emptyState = document.getElementById('emptyState');
        const emptyStateTitle = document.getElementById('emptyStateTitle');
        const emptyStateMessage = document.getElementById('emptyStateMessage');
        const addButton = document.getElementById('addProductFromEmpty');

        // Check if any filters are active
        const hasActiveFilters = this.currentSearchTerm || this.currentCategoryFilter;

        if (hasActiveFilters) {
            // Show filtered empty state
            emptyStateTitle.textContent = 'Tidak Ada Produk Ditemukan';
            emptyStateMessage.textContent = 'Tidak ada produk yang sesuai dengan kriteria pencarian atau filter Anda. Coba ubah kriteria pencarian atau hapus filter.';
            addButton.style.display = 'none';
        } else {
            // Show general empty state
            emptyStateTitle.textContent = 'Belum Ada Produk';
            emptyStateMessage.textContent = 'Anda belum memiliki produk. Mulai dengan menambahkan produk pertama Anda!';
            addButton.style.display = 'inline-block';
        }

        emptyState.style.display = 'block';
    }

    // FIX!!! KALAU DIKASIH GAMBAR MASIH ANCUR, HARUS DIBENERIN
    createProductCard(product) {
        const description = this.stripHtml(product.description);
        const truncatedDesc = description.length > 100 ? description.substring(0, 100) + '...' : description;

        return `
            <div class="product-card" data-product-id="${product.product_id}">
                <div class="product-image">
                    ${product.main_image_path ? 
                        `<img src="${product.main_image_path}" alt="${this.escapeHtml(product.product_name)}" onerror="this.parentElement.innerHTML='<div class=\\"no-image\\">Gambar tidak tersedia</div>'">` :
                        '<div class="no-image">Tidak ada gambar</div>'
                    }
                </div>
                <div class="product-details">
                    <div class="product-name">${this.escapeHtml(product.product_name)}</div>
                    <div class="product-description">${this.escapeHtml(truncatedDesc)}</div>
                    ${this.renderCategories(product.categories)}
                    <div class="product-price">Rp ${this.formatPrice(product.price)}</div>
                    <div class="product-stock">Stok: ${product.stock}</div>
                    <div class="product-actions">
                        <button class="btn-edit" onclick="productManager.editProduct(${product.product_id})">
                            Edit
                        </button>
                        <button class="btn-delete" onclick="productManager.deleteProduct(${product.product_id})">
                            Hapus
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    async handleFormSubmit() {
        try {
            const formData = this.getFormData();
            
            // Validate form data
            if (!this.validateFormData(formData)) {
                return;
            }

            const method = this.currentEditId ? 'PUT' : 'POST';
            const url = this.apiBase;

            console.log('Sending request:', { method, url, data: formData });

            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            });

            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers);

            // Get response text first to check if it's valid JSON
            const responseText = await response.text();
            console.log('Response text:', responseText);

            let result;
            try {
                result = JSON.parse(responseText);
            } catch (parseError) {
                console.error('JSON Parse Error:', parseError);
                console.error('Response was not valid JSON:', responseText);
                this.showMessage('Server mengembalikan response yang tidak valid. Cek console untuk detail.', 'error');
                return;
            }

            if (result.success) {
                this.showMessage(result.message, 'success');
                this.hideForm();
                await this.loadProducts();
            } else {
                this.showMessage(result.message, 'error');
            }
        } catch (error) {
            console.error('Error submitting form:', error);
            this.showMessage('Terjadi kesalahan saat menyimpan produk', 'error');
        }
    }

    getFormData() {
        const categorySelect = document.getElementById('categories');
        const selectedCategories = Array.from(categorySelect.selectedOptions)
            .map(option => parseInt(option.value))
            .filter(value => !isNaN(value));

        const formData = {
            product_name: document.getElementById('product_name').value,
            description: this.quill.root.innerHTML,
            price: parseInt(document.getElementById('price').value),
            stock: parseInt(document.getElementById('stock').value),
            main_image_path: document.getElementById('main_image_path').value || null,
            categories: selectedCategories
        };

        if (this.currentEditId) {
            formData.product_id = this.currentEditId;
        }

        return formData;
    }

    validateFormData(data) {
        if (!data.product_name.trim()) {
            this.showMessage('Nama produk harus diisi', 'error');
            return false;
        }

        if (!data.description.trim() || data.description === '<p><br></p>') {
            this.showMessage('Deskripsi produk harus diisi', 'error');
            return false;
        }

        if (isNaN(data.price) || data.price < 1000) {
            this.showMessage('Harga minimal Rp 1.000', 'error');
            return false;
        }

        if (isNaN(data.stock) || data.stock < 0) {
            this.showMessage('Stok tidak boleh negatif', 'error');
            return false;
        }

        return true;
    }

    async editProduct(productId) {
        try {
            const response = await fetch(`${this.apiBase}?product_id=${productId}`);
            const result = await response.json();

            if (result.success) {
                document.getElementById('productFormCard').style.display = 'block';
                this.populateForm(result.product);
                document.getElementById('form-title').textContent = 'Edit Produk';
                document.getElementById('submit-text').textContent = 'Update Produk';
                this.currentEditId = productId;
                
                // Scroll to form
                document.getElementById('productFormCard').scrollIntoView({ behavior: 'smooth' });
            } else {
                this.showMessage('Gagal memuat data produk', 'error');
            }
        } catch (error) {
            console.error('Error loading product for edit:', error);
            this.showMessage('Terjadi kesalahan saat memuat data produk', 'error');
        }
    }

    populateForm(product) {
        document.getElementById('product_name').value = product.product_name;
        this.quill.root.innerHTML = product.description;
        document.getElementById('price').value = product.price;
        document.getElementById('stock').value = product.stock;
        document.getElementById('main_image_path').value = product.main_image_path || '';
        
        // Set selected categories
        const categorySelect = document.getElementById('categories');
        Array.from(categorySelect.options).forEach(option => {
            option.selected = false;
        });
        
        if (product.categories && Array.isArray(product.categories)) {
            product.categories.forEach(category => {
                const option = categorySelect.querySelector(`option[value="${category.category_id}"]`);
                if (option) {
                    option.selected = true;
                }
            });
        }
    }

    deleteProduct(productId) {
        // Find product data for display
        const productCard = document.querySelector(`[data-product-id="${productId}"]`);
        const productName = productCard ? productCard.querySelector('.product-name').textContent : 'produk ini';
        
        document.getElementById('deleteProductName').textContent = productName;
        
        this.currentDeleteId = productId;
        this.showDeleteModal();
    }

    showDeleteModal() {
        document.getElementById('deleteModal').style.display = 'flex';
    }

    hideDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
        this.currentDeleteId = null;
    }

    async confirmDelete() {
        try {
            if (!this.currentDeleteId) {
                this.showMessage('ID produk tidak valid', 'error');
                return;
            }

            // Disable delete button and show loading
            const deleteBtn = document.getElementById('confirmDelete');
            const originalText = deleteBtn.innerHTML;
            deleteBtn.disabled = true;
            deleteBtn.innerHTML = 'Menghapus...';

            console.log('Deleting product:', this.currentDeleteId);

            const response = await fetch(`${this.apiBase}?product_id=${this.currentDeleteId}`, {
                method: 'DELETE'
            });

            console.log('Delete response status:', response.status);

            // Get response text first to check if it's valid JSON
            const responseText = await response.text();
            console.log('Delete response text:', responseText);

            let result;
            try {
                result = JSON.parse(responseText);
            } catch (parseError) {
                console.error('JSON Parse Error:', parseError);
                console.error('Response was not valid JSON:', responseText);
                this.showMessage('Server mengembalikan response yang tidak valid', 'error');
                this.hideDeleteModal();
                return;
            }

            if (result.success) {
                this.showMessage(result.message, 'success');
                await this.loadProducts(); // Refresh product list
            } else {
                this.showMessage(result.message, 'error');
            }

            this.hideDeleteModal();
        } catch (error) {
            console.error('Error deleting product:', error);
            this.showMessage('Terjadi kesalahan saat menghapus produk', 'error');
            this.hideDeleteModal();
        } finally {
            // Restore delete button
            const deleteBtn = document.getElementById('confirmDelete');
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = 'Ya, Hapus Produk';
        }
    }

    showForm() {
        document.getElementById('productFormCard').style.display = 'block';
        this.resetForm();
        // Scroll to form
        document.getElementById('productFormCard').scrollIntoView({ behavior: 'smooth' });
    }

    hideForm() {
        document.getElementById('productFormCard').style.display = 'none';
        this.resetForm();
    }

    resetForm() {
        document.getElementById('productForm').reset();
        this.quill.setContents([]);
        document.getElementById('form-title').textContent = 'Tambah Produk Baru';
        document.getElementById('submit-text').textContent = 'Simpan Produk';
        this.currentEditId = null;
        
        // Clear category selections
        const categorySelect = document.getElementById('categories');
        Array.from(categorySelect.options).forEach(option => {
            option.selected = false;
        });
    }

    showMessage(message, type) {
        const container = document.getElementById('messageContainer');
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${type}`;
        messageDiv.textContent = message;
        
        container.appendChild(messageDiv);
        
        setTimeout(() => {
            messageDiv.remove();
        }, 5000);
    }

    renderCategories(categories) {
        if (!categories || !Array.isArray(categories) || categories.length === 0) {
            return '';
        }
        
        const categoryTags = categories.map(category => 
            `<span class="category-tag">${this.escapeHtml(category.name)}</span>`
        ).join('');
        
        return `<div class="product-categories">${categoryTags}</div>`;
    }

    formatPrice(price) {
        return new Intl.NumberFormat('id-ID').format(price);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    stripHtml(html) {
        const div = document.createElement('div');
        div.innerHTML = html;
        return div.textContent || div.innerText || '';
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.productManager = new ProductManager();
});
</script>

<!-- Load Quill.js -->
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/components/footer.php';
?>
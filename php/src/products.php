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
                    <div class="input-info">
                        <small>Maksimal 200 karakter</small>
                        <small class="char-counter" id="name-counter">0/200</small>
                    </div>
                    <div class="error-message" id="product_name_error"></div>
                </div>
                </div>

                <div class="form-group">
                    <label for="description">Deskripsi Produk *</label>
                    <div id="description" style="height: 150px;"></div>
                    <input type="hidden" id="description_hidden" name="description">
                    <div class="input-info">
                        <small>Maksimal 1000 karakter (gunakan editor untuk formatting)</small>
                        <small class="char-counter" id="description-counter">0/1000</small>
                    </div>
                    <div class="error-message" id="description_error"></div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="price">Harga (Rp) *</label>
                        <input type="number" id="price" name="price" class="form-input" required min="1000" step="1" 
                               placeholder="Minimal Rp 1.000">
                        <div class="input-info">
                            <small>Harga minimal Rp 1.000</small>
                        </div>
                        <div class="error-message" id="price_error"></div>
                    </div>

                    <div class="form-group">
                        <label for="stock">Stok *</label>
                        <input type="number" id="stock" name="stock" class="form-input" required min="0" step="1" 
                               placeholder="Jumlah stok">
                        <div class="input-info">
                            <small>Stok minimal 0</small>
                        </div>
                        <div class="error-message" id="stock_error"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="main_image">Foto Produk</label>
                    
                    <!-- Current Image Preview -->
                    <div class="current-image-preview" id="currentImagePreview" style="display: none;">
                        <label class="current-image-label">Foto saat ini:</label>
                        <div class="current-image-container">
                            <img id="currentImg" src="" alt="Current Image">
                            <div class="current-image-overlay">
                                <span class="current-image-text">Foto saat ini</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="file-upload-container">
                        <input type="file" id="main_image" name="main_image" class="file-input" 
                               accept="image/jpeg,image/jpg,image/png,image/webp">
                        <label for="main_image" class="file-upload-label">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <span class="file-upload-text">Pilih foto produk atau drag & drop</span>
                        </label>
                        
                        <!-- New Upload Preview -->
                        <div class="file-upload-preview" id="imagePreview" style="display: none;">
                            <div class="preview-label">Preview foto baru:</div>
                            <img id="previewImg" src="" alt="Preview">
                            <button type="button" class="remove-image" id="removeImage">&times;</button>
                        </div>
                    </div>
                    <div class="input-info">
                        <small>Format: JPG, JPEG, PNG, WebP. Maksimal 2MB</small>
                    </div>
                    <div class="error-message" id="main_image_error"></div>
                </div>

                <div class="form-group">
                    <label for="categories">Kategori Produk</label>
                    <select id="categories" name="categories" class="form-input">
                        <option value="">Pilih kategori (opsional)</option>
                    </select>
                    <div class="input-info">
                        <small>Opsional: Pilih kategori untuk memudahkan pencarian</small>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" id="submitBtn" class="btn btn-primary" disabled>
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
                <div class="search-filter-wrapper">
                    <!-- Search Bar -->
                    <div class="search-section">
                        <div class="search-input-group">
                            <div class="search-icon">
                                <i class="fas fa-search"></i>
                            </div>
                            <input type="text" id="searchProducts" class="search-input" 
                                   placeholder="Cari produk berdasarkan nama..." maxlength="100">
                            <button type="button" id="clearSearch" class="clear-search-btn" style="display: none;">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Filter Section -->
                    <div class="filter-section">
                        <div class="filter-group">
                            <label class="filter-label">
                                <i class="fas fa-tags"></i>
                                Kategori
                            </label>
                            <div class="select-wrapper">
                                <select id="categoryFilter" class="filter-select">
                                    <option value="">Semua Kategori</option>
                                    <!-- Categories will be loaded dynamically -->
                                </select>
                                <i class="fas fa-chevron-down select-arrow"></i>
                            </div>
                        </div>

                        <div class="filter-group">
                            <label class="filter-label">
                                <i class="fas fa-sort"></i>
                                Urutkan
                            </label>
                            <div class="select-wrapper">
                                <select id="sortFilter" class="filter-select">
                                    <option value="">Default</option>
                                    <option value="name_asc">Nama (A-Z)</option>
                                    <option value="name_desc">Nama (Z-A)</option>
                                    <option value="price_asc">Harga (Termurah)</option>
                                    <option value="price_desc">Harga (Termahal)</option>
                                    <option value="stock_asc">Stok (Sedikit)</option>
                                    <option value="stock_desc">Stok (Banyak)</option>
                                </select>
                                <i class="fas fa-chevron-down select-arrow"></i>
                            </div>
                        </div>

                        <!-- Clear All Filters -->
                        <button type="button" id="clearAllFilters" class="clear-filters-btn" style="display: none;">
                            <i class="fas fa-eraser"></i>
                            Reset Filter
                        </button>
                    </div>
                </div>
            </div>

            <!-- Search/Filter Results Info -->
            <div id="searchResults" class="search-results-banner" style="display: none;">
                <div class="search-results-content">
                    <div class="search-results-info">
                        <i class="fas fa-filter"></i>
                        <span id="searchResultText"></span>
                    </div>
                    <button id="clearFilters" class="clear-results-btn">
                        <i class="fas fa-times"></i>
                        Hapus Filter
                    </button>
                </div>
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
    display: flex;
    flex-direction: column;
    height: auto;
    min-height: 400px;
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
    flex-shrink: 0;
    overflow: hidden;
}

.product-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.no-image {
    color: #999;
    font-size: 14px;
    text-align: center;
    padding: 20px;
}

.product-details {
    padding: 15px;
    flex: 1;
    display: flex;
    flex-direction: column;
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
    flex: 1;
}

.product-stock.low-stock {
    color: #e74c3c;
    font-weight: bold;
    background: rgba(231, 76, 60, 0.1);
    padding: 4px 8px;
    border-radius: 4px;
    border: 1px solid rgba(231, 76, 60, 0.3);
}

.product-card.low-stock {
    border: 2px solid #e74c3c;
    background: rgba(231, 76, 60, 0.05);
}

.product-card.low-stock .product-name {
    color: #c0392b;
}

.product-actions {
    display: flex;
    gap: 8px;
    margin-top: auto;
    padding-top: 10px;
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

/* Disabled state for primary button */
.btn-primary:disabled {
    background: #bdc3c7;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
    opacity: 0.6;
}

.btn-secondary:disabled {
    background: #bdc3c7;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
    opacity: 0.6;
}

/* Loading spinner */
.loading-spinner {
    display: inline-block;
    width: 12px;
    height: 12px;
    border: 2px solid #ffffff;
    border-radius: 50%;
    border-top-color: transparent;
    animation: spin 1s ease-in-out infinite;
    margin-right: 5px;
}

@keyframes spin {
    to { transform: rotate(360deg); }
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

/* Current Image Preview */
.current-image-preview {
    margin-bottom: 15px;
}

.current-image-label {
    display: block;
    font-weight: 500;
    margin-bottom: 8px;
    color: #333;
    font-size: 14px;
}

.current-image-container {
    position: relative;
    display: inline-block;
    max-width: 200px;
    border-radius: 8px;
    overflow: hidden;
    border: 2px solid #e1e8ed;
    background: #f8f9fa;
}

.current-image-container img {
    width: 100%;
    height: auto;
    max-height: 150px;
    object-fit: cover;
    display: block;
}

.current-image-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(to top, rgba(0,0,0,0.7) 0%, transparent 100%);
    padding: 8px;
}

.current-image-text {
    color: white;
    font-size: 12px;
    font-weight: 500;
    text-shadow: 0 1px 2px rgba(0,0,0,0.5);
}

.current-image-container:hover {
    border-color: #3498db;
    transform: scale(1.02);
    transition: all 0.2s ease;
}

/* File Upload Preview */
.file-upload-preview {
    margin-top: 15px;
}

.file-upload-preview .preview-label {
    display: block;
    font-weight: 500;
    margin-bottom: 8px;
    color: #333;
    font-size: 14px;
}

.file-upload-preview {
    position: relative;
}

.file-upload-preview img {
    width: 100%;
    height: auto;
    max-height: 150px;
    max-width: 200px;
    object-fit: cover;
    display: block;
    border-radius: 8px;
    border: 2px solid #e1e8ed;
    background: #f8f9fa;
    position: relative;
}

.file-upload-preview .remove-image {
    position: absolute;
    top: 24px;
    right: 8px;
    background: rgba(231, 76, 60, 0.9);
    color: white;
    border: none;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
    line-height: 1;
    z-index: 10;
}

.file-upload-preview .remove-image:hover {
    background: rgba(192, 57, 43, 1);
    transform: scale(1.1);
}

.file-upload-preview img::after {
    content: 'Foto baru';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(to top, rgba(52, 152, 219, 0.8) 0%, transparent 100%);
    color: white;
    font-size: 12px;
    font-weight: 500;
    text-shadow: 0 1px 2px rgba(0,0,0,0.5);
    padding: 8px;
    border-radius: 0 0 6px 6px;
}

.file-upload-preview:hover img {
    transform: scale(1.02);
    transition: all 0.2s ease;
}

.search-filter-container {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    padding: 24px;
    margin-bottom: 24px;
    border: 1px solid #e8eaed;
}

.search-filter-wrapper {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

/* Search Section */
.search-section {
    flex: 1;
}

.search-input-group {
    position: relative;
    display: flex;
    align-items: center;
    background: #f8f9fa;
    border: 2px solid #e8eaed;
    border-radius: 12px;
    transition: all 0.3s ease;
    overflow: hidden;
}

.search-input-group:focus-within {
    border-color: #4285f4;
    box-shadow: 0 0 0 3px rgba(66, 133, 244, 0.1);
    background: white;
}

.search-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 16px;
    color: #5f6368;
    font-size: 16px;
    transition: color 0.3s ease;
}

.search-input-group:focus-within .search-icon {
    color: #4285f4;
}

.search-input {
    flex: 1;
    border: none;
    outline: none;
    padding: 16px 8px;
    font-size: 14px;
    background: transparent;
    color: #202124;
    placeholder-color: #5f6368;
}

.search-input::placeholder {
    color: #9aa0a6;
    font-weight: 400;
}

.clear-search-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border: none;
    background: none;
    color: #5f6368;
    cursor: pointer;
    border-radius: 8px;
    margin-right: 8px;
    transition: all 0.2s ease;
}

.clear-search-btn:hover {
    background: #f1f3f4;
    color: #d73527;
}

/* Filter Section */
.filter-section {
    display: flex;
    gap: 16px;
    align-items: flex-end;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 180px;
}

.filter-label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    color: #5f6368;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.filter-label i {
    font-size: 12px;
    color: #9aa0a6;
}

.select-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.filter-select {
    appearance: none;
    width: 100%;
    padding: 12px 40px 12px 16px;
    border: 2px solid #e8eaed;
    border-radius: 10px;
    background: white;
    font-size: 14px;
    color: #202124;
    cursor: pointer;
    transition: all 0.3s ease;
}

.filter-select:focus {
    outline: none;
    border-color: #4285f4;
    box-shadow: 0 0 0 3px rgba(66, 133, 244, 0.1);
}

.filter-select:hover {
    border-color: #dadce0;
    background: #f8f9fa;
}

.select-arrow {
    position: absolute;
    right: 12px;
    pointer-events: none;
    color: #5f6368;
    font-size: 12px;
    transition: transform 0.3s ease;
}

.filter-select:focus + .select-arrow {
    transform: rotate(180deg);
    color: #4285f4;
}

/* Clear Filters Button */
.clear-filters-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    border: 2px solid #ea4335;
    background: white;
    color: #ea4335;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    align-self: flex-end;
}

.clear-filters-btn:hover {
    background: #ea4335;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(234, 67, 53, 0.3);
}

/* Search Results Banner */
.search-results-banner {
    background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
    border: 1px solid #bbdefb;
    border-radius: 12px;
    padding: 16px 20px;
    margin-bottom: 20px;
    animation: slideDown 0.3s ease;
}

.search-results-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.search-results-info {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
    color: #1976d2;
    font-weight: 500;
}

.search-results-info i {
    color: #1976d2;
    font-size: 16px;
}

.clear-results-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    background: #1976d2;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}

.clear-results-btn:hover {
    background: #1565c0;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(25, 118, 210, 0.3);
}

/* Responsive Design */
@media (min-width: 768px) {
    .search-filter-wrapper {
        flex-direction: row;
        align-items: flex-end;
        gap: 24px;
    }

    .search-section {
        flex: 2;
    }

    .filter-section {
        flex: 3;
    }
}

@media (max-width: 767px) {
    .search-filter-container {
        padding: 16px;
    }

    .filter-section {
        flex-direction: column;
        gap: 12px;
    }

    .filter-group {
        min-width: 100%;
    }

    .clear-filters-btn {
        align-self: stretch;
        justify-content: center;
    }
}

/* Animation */
@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<script>
// Product Management JavaScript
class ProductManager {
    constructor() {
        this.apiBase = '/api/products/products.php';
        this.currentEditId = null;
        this.currentDeleteId = null;
        this.currentImagePath = null;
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

        // Clear search button
        document.getElementById('clearSearch').addEventListener('click', () => {
            this.clearSearch();
        });

        // Clear all filters button
        document.getElementById('clearAllFilters').addEventListener('click', () => {
            this.clearAllFilters();
        });

        // Show/hide clear search button based on input
        document.getElementById('searchProducts').addEventListener('input', (e) => {
            this.toggleClearSearchButton(e.target.value);
        });

        // Delete modal events
        document.getElementById('confirmDelete').addEventListener('click', () => {
            this.confirmDelete();
        });

        document.getElementById('cancelDelete').addEventListener('click', () => {
            this.hideDeleteModal();
        });

        // Form validation events
        this.bindValidationEvents();
        
        // File upload events
        this.bindFileUploadEvents();
    }

    bindValidationEvents() {
        // Product name validation
        const nameInput = document.getElementById('product_name');
        const nameCounter = document.getElementById('name-counter');
        
        nameInput.addEventListener('input', (e) => {
            this.updateCharCounter(e.target, nameCounter, 200);
            this.validateProductName(e.target);
            this.updateSubmitButton();
        });

        // Price validation
        const priceInput = document.getElementById('price');
        priceInput.addEventListener('input', (e) => {
            this.validatePrice(e.target);
            this.updateSubmitButton();
        });

        priceInput.addEventListener('blur', (e) => {
            this.validatePrice(e.target);
            this.updateSubmitButton();
        });

        // Stock validation
        const stockInput = document.getElementById('stock');
        stockInput.addEventListener('input', (e) => {
            this.validateStock(e.target);
            this.updateSubmitButton();
        });

        stockInput.addEventListener('blur', (e) => {
            this.validateStock(e.target);
            this.updateSubmitButton();
        });

        // Description validation
        this.quill.on('text-change', () => {
            this.validateDescription();
            this.updateSubmitButton();
        });
    }

    updateSubmitButton() {
        const submitBtn = document.getElementById('submitBtn');
        const submitText = document.getElementById('submit-text');
        
        // Check if form is valid
        const isFormValid = this.validateForm();
        
        // Enable/disable button based on validation
        submitBtn.disabled = !isFormValid;
        
        // Update button text based on edit mode
        if (!submitBtn.disabled) {
            submitText.textContent = this.currentEditId ? 'Update Produk' : 'Simpan Produk';
        } else {
            submitText.textContent = 'Lengkapi Form';
        }
    }

    setSubmitButtonLoading(isLoading) {
        const submitBtn = document.getElementById('submitBtn');
        const submitText = document.getElementById('submit-text');
        
        if (isLoading) {
            submitBtn.disabled = true;
            submitText.innerHTML = '<span class="loading-spinner"></span>Menyimpan...';
        } else {
            // Reset to validation state
            this.updateSubmitButton();
        }
    }

    bindFileUploadEvents() {
        const fileInput = document.getElementById('main_image');
        const fileContainer = document.querySelector('.file-upload-container');
        const preview = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');
        const removeBtn = document.getElementById('removeImage');

        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                this.handleFileUpload(file, fileContainer, preview, previewImg);
            }
        });

        removeBtn.addEventListener('click', () => {
            this.removeFileUpload(fileInput, fileContainer, preview);
        });

        // Drag and drop functionality
        const label = document.querySelector('.file-upload-label');
        
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            label.addEventListener(eventName, this.preventDefaults, false);
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            label.addEventListener(eventName, () => label.classList.add('dragover'), false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            label.addEventListener(eventName, () => label.classList.remove('dragover'), false);
        });

        label.addEventListener('drop', (e) => {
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
            this.showError('main_image_error', validation.message);
            return;
        }

        // Clear any previous errors
        this.clearError('main_image_error');

        const currentImagePreview = document.getElementById('currentImagePreview');
        if (currentImagePreview) {
            currentImagePreview.style.display = 'none';
        }

        // Create preview for new upload
        const reader = new FileReader();
        reader.onload = (e) => {
            img.src = e.target.result;
            preview.style.display = 'block';
            container.classList.add('has-file');
        };
        reader.readAsDataURL(file);
    }

    removeFileUpload(input, container, preview) {
        input.value = '';
        preview.style.display = 'none';
        container.classList.remove('has-file');
        this.clearError('main_image_error');
        
        if (this.currentEditId && this.currentImagePath) {
            const currentImagePreview = document.getElementById('currentImagePreview');
            if (currentImagePreview) {
                currentImagePreview.style.display = 'block';
            }
        }
    }

    validateFile(file) {
        const maxSize = 2 * 1024 * 1024;
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];

        if (!allowedTypes.includes(file.type)) {
            return {
                valid: false,
                message: 'Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WebP.'
            };
        }

        if (file.size > maxSize) {
            return {
                valid: false,
                message: 'Ukuran file terlalu besar. Maksimal 2MB.'
            };
        }

        return { valid: true };
    }

    updateCharCounter(input, counter, maxLength) {
        const length = input.value.length;
        counter.textContent = `${length}/${maxLength}`;
        
        if (length > maxLength * 0.9) {
            counter.className = 'char-counter danger';
        } else if (length > maxLength * 0.7) {
            counter.className = 'char-counter warning';
        } else {
            counter.className = 'char-counter';
        }
    }

    validateProductName(input) {
        const value = input.value.trim();
        const errorElement = 'product_name_error';

        if (!value) {
            this.showError(errorElement, 'Nama produk wajib diisi');
            this.setInputState(input, 'error');
            return false;
        }

        if (value.length > 200) {
            this.showError(errorElement, 'Nama produk maksimal 200 karakter');
            this.setInputState(input, 'error');
            return false;
        }

        if (value.length < 3) {
            this.showError(errorElement, 'Nama produk minimal 3 karakter');
            this.setInputState(input, 'error');
            return false;
        }

        this.clearError(errorElement);
        this.setInputState(input, 'success');
        return true;
    }

    validateDescription() {
        const text = this.quill.getText().trim();
        const errorElement = 'description_error';
        const counter = document.getElementById('description-counter');

        // Update character counter
        counter.textContent = `${text.length}/1000`;
        
        if (text.length > 1000 * 0.9) {
            counter.className = 'char-counter danger';
        } else if (text.length > 1000 * 0.7) {
            counter.className = 'char-counter warning';
        } else {
            counter.className = 'char-counter';
        }

        if (!text) {
            this.showError(errorElement, 'Deskripsi produk wajib diisi');
            return false;
        }

        if (text.length > 1000) {
            this.showError(errorElement, 'Deskripsi produk maksimal 1000 karakter');
            return false;
        }

        if (text.length < 10) {
            this.showError(errorElement, 'Deskripsi produk minimal 10 karakter');
            return false;
        }

        this.clearError(errorElement);
        return true;
    }

    validatePrice(input) {
        const value = parseFloat(input.value);
        const errorElement = 'price_error';

        if (!input.value) {
            this.showError(errorElement, 'Harga wajib diisi');
            this.setInputState(input, 'error');
            return false;
        }

        if (isNaN(value) || value < 1000) {
            this.showError(errorElement, 'Harga minimal Rp 1.000');
            this.setInputState(input, 'error');
            return false;
        }

        if (value > 999999999) {
            this.showError(errorElement, 'Harga terlalu besar');
            this.setInputState(input, 'error');
            return false;
        }

        this.clearError(errorElement);
        this.setInputState(input, 'success');
        return true;
    }

    validateStock(input) {
        const value = parseInt(input.value);
        const errorElement = 'stock_error';

        if (!input.value && input.value !== '0') {
            this.showError(errorElement, 'Stok wajib diisi');
            this.setInputState(input, 'error');
            return false;
        }

        if (isNaN(value) || value < 0) {
            this.showError(errorElement, 'Stok minimal 0');
            this.setInputState(input, 'error');
            return false;
        }

        if (value > 999999) {
            this.showError(errorElement, 'Stok terlalu besar');
            this.setInputState(input, 'error');
            return false;
        }

        this.clearError(errorElement);
        this.setInputState(input, 'success');
        return true;
    }

    showError(elementId, message) {
        const errorElement = document.getElementById(elementId);
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.style.display = 'flex';
        }
    }

    clearError(elementId) {
        const errorElement = document.getElementById(elementId);
        if (errorElement) {
            errorElement.textContent = '';
            errorElement.style.display = 'none';
        }
    }

    setInputState(input, state) {
        input.classList.remove('error', 'success', 'shake');
        
        if (state === 'error') {
            input.classList.add('error', 'shake');
        } else if (state === 'success') {
            input.classList.add('success');
        }
    }

    validateForm() {
        const nameInput = document.getElementById('product_name');
        const priceInput = document.getElementById('price');
        const stockInput = document.getElementById('stock');

        const isNameValid = this.validateProductName(nameInput);
        const isDescValid = this.validateDescription();
        const isPriceValid = this.validatePrice(priceInput);
        const isStockValid = this.validateStock(stockInput);

        return isNameValid && isDescValid && isPriceValid && isStockValid;
    }

    loadCategories() {
        try {
            console.log('Loading categories...');
            
            // Create an XMLHttpRequest object
            const xhttp = new XMLHttpRequest();

            // Define a callback function
            xhttp.onload = function() {
                console.log('Categories response status:', xhttp.status);
                
                if (xhttp.status >= 200 && xhttp.status < 300) {
                    try {
                        const data = JSON.parse(xhttp.responseText);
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
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                    }
                }
            };

            // Handle errors
            xhttp.onerror = function() {
                console.error('Error loading categories:', xhttp.statusText);
            };

            // Send request
            xhttp.open('GET', '/api/categories/categories.php');
            xhttp.send();
        } catch (error) {
            console.error('Error loading categories:', error);
        }
    }

    loadProducts() {
        try {
            this.showLoading();
            
            // Clear search and filter state when loading all products
            this.currentSearchTerm = '';
            this.currentCategoryFilter = '';
            document.getElementById('searchProducts').value = '';
            document.getElementById('categoryFilter').value = '';
            document.getElementById('searchResults').style.display = 'none';
            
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
                            this.showMessage('Gagal memuat produk: ' + result.message, 'error');
                        }
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                        this.showMessage('Terjadi kesalahan saat memproses data produk', 'error');
                    }
                } else {
                    this.showMessage('Gagal memuat produk', 'error');
                }
            };

            // Handle errors
            xhttp.onerror = () => {
                console.error('Error loading products:', xhttp.statusText);
                this.showMessage('Terjadi kesalahan saat memuat produk', 'error');
                this.hideLoading();
            };

            // Send request
            xhttp.open('GET', this.apiBase);
            xhttp.send();
        } catch (error) {
            console.error('Error loading products:', error);
            this.showMessage('Terjadi kesalahan saat memuat produk', 'error');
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

            // Create an XMLHttpRequest object
            const xhttp = new XMLHttpRequest();

            // Define a callback function
            xhttp.onload = () => {
                this.hideLoading();
                
                if (xhttp.status >= 200 && xhttp.status < 300) {
                    try {
                        const result = JSON.parse(xhttp.responseText);
                        console.log('Filter search result:', result);
                        
                        if (result.success) {
                            this.displayProducts(result.products);
                            this.updateSearchResults();
                            this.showMessage(`Ditemukan ${result.total_results} produk`, 'info');
                        } else {
                            this.showMessage('Gagal memfilter produk', 'error');
                        }
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                        this.showMessage('Terjadi kesalahan saat memproses data', 'error');
                    }
                } else {
                    this.showMessage('Gagal memfilter produk', 'error');
                }
            };

            // Handle errors
            xhttp.onerror = () => {
                console.error('Error filtering products:', xhttp.statusText);
                this.showMessage('Terjadi kesalahan saat memfilter produk', 'error');
                this.hideLoading();
            };

            // Send request
            xhttp.open('GET', url);
            xhttp.send();
        } catch (error) {
            console.error('Error filtering products:', error);
            this.showMessage('Terjadi kesalahan saat memfilter produk', 'error');
            this.hideLoading();
        }
    }

    clearFilters() {
        document.getElementById('searchProducts').value = '';
        document.getElementById('categoryFilter').value = '';
        document.getElementById('sortFilter').value = 'name_asc';
        document.getElementById('searchResults').style.display = 'none';
        this.currentSearchTerm = '';
        this.currentCategoryFilter = '';
        this.currentSortBy = 'name_asc';
        this.toggleClearSearchButton('');
        this.toggleClearAllFiltersButton();
        this.loadProducts();
    }

    clearSearch() {
        const searchInput = document.getElementById('searchProducts');
        searchInput.value = '';
        searchInput.focus();
        this.currentSearchTerm = '';
        this.toggleClearSearchButton('');
        this.updateSearchResults();
        this.loadProducts();
    }

    clearAllFilters() {
        this.clearFilters();
    }

    toggleClearSearchButton(value) {
        const clearBtn = document.getElementById('clearSearch');
        if (value && value.trim() !== '') {
            clearBtn.style.display = 'flex';
        } else {
            clearBtn.style.display = 'none';
        }
    }

    toggleClearAllFiltersButton() {
        const clearAllBtn = document.getElementById('clearAllFilters');
        const hasSearch = this.currentSearchTerm && this.currentSearchTerm.trim() !== '';
        const hasCategory = this.currentCategoryFilter && this.currentCategoryFilter !== '';
        const hasSort = this.currentSortBy && this.currentSortBy !== '' && this.currentSortBy !== 'name_asc';
        
        if (hasSearch || hasCategory || hasSort) {
            clearAllBtn.style.display = 'flex';
        } else {
            clearAllBtn.style.display = 'none';
        }
    }

    updateSearchResults() {
        const searchResults = document.getElementById('searchResults');
        const searchResultText = document.getElementById('searchResultText');
        
        let filters = [];
        if (this.currentSearchTerm) filters.push(`"${this.currentSearchTerm}"`);
        if (this.currentCategoryFilter) filters.push(`Kategori: ${this.currentCategoryFilter}`);
        if (this.currentSortBy && this.currentSortBy !== 'name_asc') {
            const sortOptions = {
                'name_desc': 'Nama (Z-A)',
                'price_asc': 'Harga (Termurah)',
                'price_desc': 'Harga (Termahal)',
                'stock_asc': 'Stok (Sedikit)',
                'stock_desc': 'Stok (Banyak)'
            };
            filters.push(`Urut: ${sortOptions[this.currentSortBy] || this.currentSortBy}`);
        }

        if (filters.length > 0) {
            searchResultText.textContent = `Filter aktif: ${filters.join(', ')}`;
            searchResults.style.display = 'block';
        } else {
            searchResults.style.display = 'none';
        }
        
        this.toggleClearAllFiltersButton();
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

    createProductCard(product) {
        const description = this.stripHtml(product.description);
        const truncatedDesc = description.length > 100 ? description.substring(0, 100) + '...' : description;

        let imageHtml = '';
        if (product.main_image_path) {
            imageHtml = `<img src="${product.main_image_path}" alt="${this.escapeHtml(product.product_name)}" onerror="this.style.display='none'; this.parentElement.innerHTML='<div class=&quot;no-image&quot;>Gambar tidak tersedia</div>';">`;
        } else {
            imageHtml = '<div class="no-image">Tidak ada gambar</div>';
        }

        // Check if stock is low (less than 10)
        const isLowStock = product.stock < 10;
        const lowStockClass = isLowStock ? ' low-stock' : '';
        const stockClass = isLowStock ? ' low-stock' : '';

        return `
            <div class="product-card${lowStockClass}" data-product-id="${product.product_id}">
                <div class="product-image">
                    ${imageHtml}
                </div>
                <div class="product-details">
                    <div class="product-name">${this.escapeHtml(product.product_name)}</div>
                    <div class="product-description">${this.escapeHtml(truncatedDesc)}</div>
                    ${this.renderCategories(product.categories)}
                    <div class="product-price">Rp ${this.formatPrice(product.price)}</div>
                    <div class="product-stock${stockClass}">Stok: ${product.stock}${isLowStock ? ' (Stok Rendah)' : ''}</div>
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
        console.log('handleFormSubmit started');
        try {
            // Validate form before proceeding
            if (!this.validateForm()) {
                console.log('Form validation failed');
                this.showMessage('Mohon perbaiki kesalahan pada form', 'error');
                return;
            }

            console.log('Form validation passed');
            // Set loading state
            this.setSubmitButtonLoading(true);

            const fileInput = document.getElementById('main_image');
            const hasFile = fileInput.files.length > 0;
            
            if (hasFile || !this.currentEditId) {
                // Use FormData for new products or when updating with new file
                console.log('About to call getFormDataForUpload()');
                const formData = this.getFormDataForUpload();
                console.log('getFormDataForUpload() completed successfully');
                
                if (this.currentEditId) {
                    formData.append('_method', 'PUT'); // Indicate this is an update
                }
                
                console.log('Sending FormData request');
                
                // Create an XMLHttpRequest object
                const xhttp = new XMLHttpRequest();

                // Define a callback function
                xhttp.onload = () => {
                    console.log('Response status:', xhttp.status);
                    console.log('Response text:', xhttp.responseText);

                    // Reset button state
                    this.setSubmitButtonLoading(false);

                    if (xhttp.status >= 200 && xhttp.status < 300) {
                        try {
                            const result = JSON.parse(xhttp.responseText);
                            console.log('Parsed result:', result);
                            
                            if (result.success) {
                                console.log('FormData Success path: showing success message');
                                this.showMessage(result.message, 'success');
                                
                                try {
                                    console.log('FormData Success path: hiding form');
                                    this.hideForm();
                                    console.log('FormData Success path: loading products');
                                    this.loadProducts();
                                    console.log('FormData Success path: completed');
                                } catch (successError) {
                                    console.error('Error in success callbacks:', successError);
                                }
                            } else {
                                console.log('FormData Error path: showing error message');
                                this.showMessage(result.message, 'error');
                            }
                        } catch (parseError) {
                            console.error('JSON Parse Error:', parseError);
                            console.error('Response was not valid JSON:', xhttp.responseText);
                        }
                    } else {
                        console.error('HTTP Status is not 200:', xhttp.status);
                        console.error('Status Text:', xhttp.statusText);
                        console.error('Response Text:', xhttp.responseText);
                        this.showMessage('Terjadi kesalahan saat menyimpan produk', 'error');
                    }
                };

                // Handle errors
                xhttp.onerror = () => {
                    console.error('Error submitting form:', xhttp.statusText);
                    this.showMessage('Terjadi kesalahan saat menyimpan produk', 'error');
                    this.setSubmitButtonLoading(false);
                };

                // Send request
                xhttp.open('POST', this.apiBase);
                xhttp.send(formData);
            } else {
                // Use JSON for updates without file changes
                const jsonData = await this.getFormData();
                console.log('Sending JSON request for update without file');
                
                // Create an XMLHttpRequest object
                const xhttp = new XMLHttpRequest();

                // Define a callback function
                xhttp.onload = () => {
                    console.log('Response status:', xhttp.status);
                    console.log('Response text:', xhttp.responseText);

                    // Reset button state
                    this.setSubmitButtonLoading(false);

                    if (xhttp.status >= 200 && xhttp.status < 300) {
                        try {
                            const result = JSON.parse(xhttp.responseText);
                            console.log('Parsed result:', result);
                            
                            if (result.success) {
                                console.log('JSON Success path: showing success message');
                                this.showMessage(result.message, 'success');
                                
                                try {
                                    console.log('JSON Success path: hiding form');
                                    this.hideForm();
                                    console.log('JSON Success path: loading products');
                                    this.loadProducts();
                                    console.log('JSON Success path: completed');
                                } catch (successError) {
                                    console.error('Error in success callbacks:', successError);
                                    // Don't show error message here as success message already shown
                                }
                            } else {
                                console.log('JSON Error path: showing error message');
                                this.showMessage(result.message, 'error');
                            }
                        } catch (parseError) {
                            console.error('JSON Parse Error:', parseError);
                            console.error('Response was not valid JSON:', xhttp.responseText);
                            this.showMessage('Server mengembalikan response yang tidak valid. Cek console untuk detail.', 'error');
                        }
                    } else {
                        console.error('HTTP Status is not 200 (JSON path):', xhttp.status);
                        console.error('Status Text:', xhttp.statusText);
                        console.error('Response Text:', xhttp.responseText);
                        this.showMessage('Terjadi kesalahan saat menyimpan produk', 'error');
                    }
                };

                // Handle errors
                xhttp.onerror = () => {
                    console.error('Error submitting form:', xhttp.statusText);
                    this.showMessage('Terjadi kesalahan saat menyimpan produk', 'error');
                    this.setSubmitButtonLoading(false);
                };

                // Send request
                xhttp.open('PUT', this.apiBase);
                xhttp.setRequestHeader('Content-Type', 'application/json');
                xhttp.send(JSON.stringify(jsonData));
            }
        } catch (error) {
            console.error('MAIN CATCH BLOCK - Error submitting form:', error);
            console.error('Error stack:', error.stack);
            console.error('Error message:', error.message);
            this.showMessage('Terjadi kesalahan saat menyimpan produk', 'error');
            this.setSubmitButtonLoading(false);
        }
    }

    getFormDataForUpload() {
        console.log('getFormDataForUpload started');
        console.log('Quill instance:', this.quill);
        
        const categorySelect = document.getElementById('categories');
        const selectedCategories = Array.from(categorySelect.selectedOptions)
            .map(option => parseInt(option.value))
            .filter(value => !isNaN(value));

        const fileInput = document.getElementById('main_image');
        const imageFile = fileInput.files[0];

        // Use FormData for file uploads
        const formData = new FormData();
        
        formData.append('product_name', document.getElementById('product_name').value.trim());
        
        // Safe access to quill
        if (this.quill && typeof this.quill.getText === 'function') {
            formData.append('description', this.quill.getText().trim());
            console.log('Description from quill:', this.quill.getText().trim());
        } else {
            console.error('Quill instance not available or getText method missing');
            formData.append('description', '');
        }
        
        formData.append('price', parseInt(document.getElementById('price').value));
        formData.append('stock', parseInt(document.getElementById('stock').value));
        formData.append('categories', JSON.stringify(selectedCategories));

        // Add image file if present
        if (imageFile) {
            formData.append('main_image', imageFile);
        } else if (this.currentImagePath) {
            formData.append('main_image_path', this.currentImagePath);
        }

        if (this.currentEditId) {
            formData.append('product_id', this.currentEditId);
        }

        return formData;
    }

    async getFormData() {
        console.log('getFormData started');
        console.log('Quill instance:', this.quill);
        
        const categorySelect = document.getElementById('categories');
        const selectedCategories = Array.from(categorySelect.selectedOptions)
            .map(option => parseInt(option.value))
            .filter(value => !isNaN(value));

        const fileInput = document.getElementById('main_image');
        const imageFile = fileInput.files[0];

        const formData = {
            product_name: document.getElementById('product_name').value.trim(),
            description: this.quill && typeof this.quill.getText === 'function' ? this.quill.getText().trim() : '',
            price: parseInt(document.getElementById('price').value),
            stock: parseInt(document.getElementById('stock').value),
            main_image_path: this.currentImagePath, // Use current image path if no new image
            categories: selectedCategories
        };
        
        console.log('Form data prepared:', formData);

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
                console.error('Error converting file to base64:', error);
                throw new Error('Gagal memproses file gambar');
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
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                        this.showMessage('Gagal memproses data produk', 'error');
                    }
                } else {
                    this.showMessage('Gagal memuat data produk', 'error');
                }
            };

            // Handle errors
            xhttp.onerror = () => {
                console.error('Error loading product for edit:', xhttp.statusText);
                this.showMessage('Terjadi kesalahan saat memuat data produk', 'error');
            };

            // Send request
            xhttp.open('GET', `${this.apiBase}?product_id=${productId}`);
            xhttp.send();
        } catch (error) {
            console.error('Error loading product for edit:', error);
            this.showMessage('Terjadi kesalahan saat memuat data produk', 'error');
        }
    }

    populateForm(product) {
        document.getElementById('product_name').value = product.product_name;
        
        // Set description - check if it contains HTML tags
        const description = product.description;
        if (description.includes('<p>') || description.includes('<br>')) {
            // If contains HTML, set as HTML
            this.quill.root.innerHTML = description;
        } else {
            // If plain text, set as text
            this.quill.setText(description);
        }
        
        document.getElementById('price').value = product.price;
        document.getElementById('stock').value = product.stock;
        
        this.currentImagePath = product.main_image_path;
        
        const fileInput = document.getElementById('main_image');
        const fileContainer = document.querySelector('.file-upload-container');
        const preview = document.getElementById('imagePreview');
        this.removeFileUpload(fileInput, fileContainer, preview);
        
        // Show current image preview if exists
        const currentImagePreview = document.getElementById('currentImagePreview');
        const currentImg = document.getElementById('currentImg');
        
        if (product.main_image_path) {
            currentImg.src = product.main_image_path;
            currentImagePreview.style.display = 'block';
            
            const fileLabel = document.querySelector('.file-upload-label .file-upload-text');
            fileLabel.textContent = 'Pilih foto baru untuk mengganti foto saat ini';
        } else {
            currentImagePreview.style.display = 'none';
            
            const fileLabel = document.querySelector('.file-upload-label .file-upload-text');
            fileLabel.textContent = 'Pilih foto produk atau drag & drop';
        }
        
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
        
        // Update submit button state after populating form
        this.updateSubmitButton();
    }

    deleteProduct(productId) {
        console.log('deleteProduct called with ID:', productId);
        
        // FIX!!! Belum ada confirmation
        this.currentDeleteId = productId;
        this.confirmDelete();
    }

    showDeleteModal() {
        document.getElementById('deleteModal').style.display = 'flex';
    }

    hideDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
        this.currentDeleteId = null;
    }

    confirmDelete() {
        try {
            if (!this.currentDeleteId) {
                this.showMessage('ID produk tidak valid', 'error');
                return;
            }

            console.log('Deleting product:', this.currentDeleteId);
            
            const deleteUrl = `${this.apiBase}?product_id=${this.currentDeleteId}`;
            console.log('DELETE URL:', deleteUrl);

            // Create an XMLHttpRequest object
            const xhttp = new XMLHttpRequest();

            // Define a callback function
            xhttp.onload = () => {
                console.log('Delete response status:', xhttp.status);
                console.log('Delete response text:', xhttp.responseText);

                // Reset current delete ID
                this.currentDeleteId = null;

                if (xhttp.status >= 200 && xhttp.status < 300) {
                    try {
                        const result = JSON.parse(xhttp.responseText);
                        console.log('Parsed delete result:', result);
                        
                        if (result.success) {
                            this.showMessage(result.message, 'success');
                            this.loadProducts(); // Refresh product list
                        } else {
                            this.showMessage(result.message, 'error');
                        }
                    } catch (parseError) {
                        console.error('JSON Parse Error:', parseError);
                        console.error('Response was not valid JSON:', xhttp.responseText);
                        this.showMessage('Server mengembalikan response yang tidak valid', 'error');
                    }
                } else {
                    this.showMessage('Gagal menghapus produk', 'error');
                }
            };

            // Handle errors
            xhttp.onerror = () => {
                console.error('Error deleting product:', xhttp.statusText);
                this.showMessage('Terjadi kesalahan saat menghapus produk', 'error');
                this.currentDeleteId = null;
            };

            // Send request
            xhttp.open('DELETE', deleteUrl);
            xhttp.setRequestHeader('Content-Type', 'application/json');
            xhttp.send();
        } catch (error) {
            console.error('Error deleting product:', error);
            this.showMessage('Terjadi kesalahan saat menghapus produk', 'error');
            this.currentDeleteId = null;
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
        this.currentImagePath = null;
        
        // Clear category selections
        const categorySelect = document.getElementById('categories');
        Array.from(categorySelect.options).forEach(option => {
            option.selected = false;
        });

        // Clear validation states
        this.clearAllErrors();
        this.clearAllInputStates();
        
        // Reset character counters
        document.getElementById('name-counter').textContent = '0/200';
        document.getElementById('description-counter').textContent = '0/1000';
        document.getElementById('name-counter').className = 'char-counter';
        document.getElementById('description-counter').className = 'char-counter';
        
        // Clear file upload
        const fileContainer = document.querySelector('.file-upload-container');
        const preview = document.getElementById('imagePreview');
        this.removeFileUpload(document.getElementById('main_image'), fileContainer, preview);
        
        // Hide current image preview
        const currentImagePreview = document.getElementById('currentImagePreview');
        currentImagePreview.style.display = 'none';
        
        // Reset file upload label text
        const fileLabel = document.querySelector('.file-upload-label .file-upload-text');
        fileLabel.textContent = 'Pilih foto produk atau drag & drop';
        
        // Update submit button state
        this.updateSubmitButton();
    }

    clearAllErrors() {
        ['product_name_error', 'description_error', 'price_error', 'stock_error', 'main_image_error'].forEach(id => {
            this.clearError(id);
        });
    }

    clearAllInputStates() {
        ['product_name', 'price', 'stock'].forEach(id => {
            const input = document.getElementById(id);
            if (input) {
                input.classList.remove('error', 'success', 'shake');
            }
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
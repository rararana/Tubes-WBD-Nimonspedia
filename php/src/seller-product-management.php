<?php

// Start session with consistent parameters
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication BEFORE including header
require_once $_SERVER['DOCUMENT_ROOT'] . '/utils/auth.php';
requireRole('SELLER');

// Set page variables and include header
$pageTitle = 'Kelola Produk';
$pageCSS = ['dashboard', 'prod-management'];
$useQuill = true; // Enable rich text editor for product description
require_once $_SERVER['DOCUMENT_ROOT'] . '/components/header.php';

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
                    <div class="category-selection-container">
                        <div class="selected-categories-preview" id="selectedCategoriesPreview">
                            <span class="preview-text">Belum ada kategori dipilih</span>
                        </div>
                        <button type="button" class="category-selector-btn" id="categorySelectionBtn">
                            <span>Pilih Kategori</span>
                            <i class="fas fa-plus-circle"></i>
                        </button>
                        
                        <!-- Category Selection Modal -->
                        <div class="category-modal" id="categoryModal">
                            <div class="category-modal-content">
                                <div class="category-modal-header">
                                    <h3>Pilih Kategori Produk</h3>
                                    <button type="button" class="close-modal" id="closeCategoryModal">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                
                                <div class="category-search-section">
                                    <div class="search-box">
                                        <i class="fas fa-search"></i>
                                        <input type="text" id="categorySearchInput" placeholder="Cari kategori...">
                                    </div>
                                </div>
                                
                                <div class="category-grid" id="categoryGrid">
                                    <!-- Categories will be loaded here -->
                                </div>
                                
                                <div class="category-modal-footer">
                                    <button type="button" class="btn btn-secondary" id="clearAllCategories">
                                        Hapus Semua
                                    </button>
                                    <button type="button" class="btn btn-primary" id="confirmCategorySelection">
                                        Selesai
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="input-info">
                        <small>Opsional: Pilih satu atau beberapa kategori untuk memudahkan pencarian</small>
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
                    <div class="filter-group">
                        <label for="categoryFilter" class="filter-label">
                            <i class="fas fa-tags" aria-hidden="true"></i>
                            Kategori
                        </label>
                        <div class="select-wrapper">
                            <select id="categoryFilter" class="filter-select">
                            <option value="">Semua Kategori</option>
                            </select>
                            <i class="fas fa-chevron-down select-arrow" aria-hidden="true"></i>
                        </div>
                        </div>

                        <div class="filter-group">
                        <label for="sortFilter" class="filter-label">
                            <i class="fas fa-sort" aria-hidden="true"></i>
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
                            <i class="fas fa-chevron-down select-arrow" aria-hidden="true"></i>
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

<!-- Create Auction Modal -->
<div id="auctionModal" class="modal" style="display: none;">
    <div class="modal-content">
        <h3>Jadikan Lelang</h3>
        <p style="margin-bottom: 20px;">Buat lelang untuk produk "<span id="auctionProductName"></span>"</p>
        
        <form id="auctionForm">
            <input type="hidden" id="auction_product_id" name="product_id">
            <input type="hidden" id="auction_max_stock" name="max_stock">
            
            <div class="form-group">
                <label for="auction_start_time">Jam Mulai Lelang *</label>
                <input type="datetime-local" id="auction_start_time" name="start_time" class="form-input" required>
                <div class="error-message" id="auction_start_time_error"></div>
            </div>
            
            <div class="form-group">
                <label for="auction_end_time">Jam Selesai Lelang *</label>
                <input type="datetime-local" id="auction_end_time" name="end_time" class="form-input" required>
                <div class="input-info">
                    <small>Harus setelah jam mulai lelang</small>
                </div>
                <div class="error-message" id="auction_end_time_error"></div>
            </div>
            
            <div class="form-group">
                <label for="auction_quantity">Kuantitas Barang *</label>
                <input type="number" id="auction_quantity" name="quantity" class="form-input" required min="1" step="1"
                       placeholder="Jumlah barang yang dilelang">
                <div class="input-info">
                    <small>Stok tersedia: <span id="available_stock">0</span></small>
                </div>
                <div class="error-message" id="auction_quantity_error"></div>
            </div>
            
            <div class="form-group">
                <label for="auction_min_increment">Minimum Increment (Rp) *</label>
                <input type="number" id="auction_min_increment" name="min_increment" class="form-input" required min="1" step="1"
                       placeholder="Minimum kenaikan bid">
                <div class="input-info">
                    <small>Minimum Rp 1</small>
                </div>
                <div class="error-message" id="auction_min_increment_error"></div>
            </div>
            
            <div class="form-group">
                <label for="auction_starting_price">Harga Awal (Rp) *</label>
                <input type="number" id="auction_starting_price" name="starting_price" class="form-input" required min="1" step="1"
                       placeholder="Harga awal lelang">
                <div class="input-info">
                    <small>Minimum Rp 1</small>
                </div>
                <div class="error-message" id="auction_starting_price_error"></div>
            </div>
            
            <div class="modal-actions">
                <button type="submit" class="btn btn-primary">Mulai Lelang</button>
                <button type="button" id="cancelAuction" class="btn btn-secondary">Batal</button>
            </div>
        </form>
    </div>
</div>

<!-- Success/Error Message -->
<div id="messageContainer" class="message-container"></div>

<!-- INI HARUS DITANYA KE ASISTEN -->
<script src="https://cdn.socket.io/4.5.4/socket.io.min.js"></script>

<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
<script src="/public/js/products-management.js"></script>
<script src="/public/js/auction-management.js"></script>

<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/components/footer.php';
?>
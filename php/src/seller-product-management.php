<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/utils/auth.php';
requireRole('SELLER');

$pageTitle = 'Kelola Produk - Seller Dashboard';
$pageCSS = ['dashboard', 'seller-product-management'];

require_once $_SERVER['DOCUMENT_ROOT'] . '/components/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/components/navbar.php';
?>

    <div class="main-content">
        <div class="container">
            <h1>Kelola Produk</h1>
            
            <!-- Form Tambah Produk -->
            <div class="product-form">
                <h2>Tambah Produk Baru</h2>
                <form id="createProductForm">
                    <div class="form-group">
                        <label for="product_name">Nama Produk *</label>
                        <input type="text" id="product_name" name="product_name" required maxlength="200">
                    </div>

                    <div class="form-group">
                        <label for="description">Deskripsi *</label>
                        <textarea id="description" name="description" required placeholder="Jelaskan produk Anda..."></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="price">Harga (Rp) *</label>
                            <input type="number" id="price" name="price" required min="1000" step="1">
                            <small>Minimal Rp 1.000</small>
                        </div>

                        <div class="form-group">
                            <label for="stock">Stok *</label>
                            <input type="number" id="stock" name="stock" required min="0" step="1">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="main_image_path">URL Gambar (opsional)</label>
                        <input type="url" id="main_image_path" name="main_image_path" placeholder="https://...">
                    </div>

                    <button type="submit" class="btn-submit">Tambah Produk</button>
                </form>
            </div>

            <!-- Daftar Produk -->
            <div class="products-list">
                <h2>Produk Anda</h2>
                <div id="productsList">
                    <!-- Products will be loaded here by JavaScript -->
                    <p class="no-products">Memuat produk...</p>
                </div>
            </div>
        </div>
    </div>

    <script src="/src/public/js/product.js"></script>

<?php
$additionalJS = ['/src/public/js/product.js'];
require_once __DIR__ . '/components/footer.php';
?>
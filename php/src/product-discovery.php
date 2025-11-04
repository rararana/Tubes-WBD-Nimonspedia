<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// require_once __DIR__ . '/utils/auth.php';
// requireRole('BUYER');

$pageTitle = 'Produk';
$pageCSS = ['product-discovery'];

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Product.php';

$categories = [];
try {
    $db_connection = Database::getInstance()->getConnection();
    $productModel = new Product();
    $categories = $productModel->getAllProductsCategories();
    $maxPrice = $productModel->getMaxProductPrice();
} catch (Exception $e) {
    // catch exception
}

require_once __DIR__ . '/components/header.php';
?>

<div>
    <h1>Selamat Datang di Nimonspedia!</h1>
    <div class='search-bar'>
        <span>🔍︎</span>
        <input
            id='search'
            class='search-input'
            type='text'
            placeholder='Cari nama produk...'
            />
    </div>
    <span>
        <div>
            <div>
                <div class="category-header">
                    <h2>Kategori</h2>
                    <span class="reset-category" id="category-reset-btn">Reset</span>
                </div>
                <div class="category-filters" id="category-filter-container">
                    <button class="category-btn active" data-category="">Semua Kategori</button>
                    <?php
                        foreach ($categories as $category) {
                            $categoryName = htmlspecialchars($category);
                            echo "<button class=\"category-btn\" data-category=\"{$categoryName}\">{$categoryName}</button>";
                        }
                    ?>
                </div>
            </div>
            <div>
                <div class="price-card">
                    <div class="price-header">
                        <h2 id="priceLabel">Harga</h2>
                        <span class="reset">Reset</span>
                    </div>
                    <div class="range-container" aria-labelledby="priceLabel">
                        <div class="slider-track" id="track"></div>
                        <input type="range" min="0" max="<?php echo $maxPrice; ?>" value="0" id="minRange" step="10000" aria-label="Harga minimum">
                        <input type="range" min="0" max="<?php echo $maxPrice; ?>" value="<?php echo $maxPrice; ?>" id="maxRange" step="10000" aria-label="Harga maksimum">
                    </div>
                    <div class="price-values">
                        <label for="minInput" class="sr-only">Harga Minimum</label>
                        <input type="number" id="minInput" value="0" step="10000">
                        <span>-</span>
                        <label for="maxInput" class="sr-only">Harga Maksimum</label>
                        <input type="number" id="maxInput" value="<?php echo $maxPrice; ?>" step="10000">
                    </div>
                </div>
            </div>
        </div>

        <div class="main-content-area">
            <div class="product" id="product-grid-container">
                </div>
            <div class="pagination-controls" id="pagination-container">
                <span class="pagination-info" id="pagination-info">
                </span>
                <nav class="pagination-links" id="pagination-links">
                </nav>
                <div class="pagination-limit">
                    <label for="limit-select">Tampilkan:</label>
                    <select id="limit-select">
                        <option value="4">4</option>
                        <option value="8">8</option>
                        <option value="12" selected>12</option>
                        <option value="20">20</option>
                    </select>
                </div>
            </div>
        </div>
    </span>
</div>

<script>
    // pass max price to JavaScript
    window.MAX_PRODUCT_PRICE = <?php echo $maxPrice; ?>;
</script>

<script src="/public/js/main.js?v=<?php echo time(); ?>" defer></script>
<script src="/public/js/product-discovery.js?v=<?php echo time(); ?>" defer></script>

<?php
require_once __DIR__ . '/components/footer.php';
?>
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$storeId = $_GET['id'] ?? null;
$storeInfo = null;

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Store.php';
require_once __DIR__ . '/models/Product.php';
require_once __DIR__ . '/utils/HtmlSanitizer.php';

$categories = [];
try {
    $db_connection = Database::getInstance()->getConnection();
    $productModel = new Product();
    $maxPrice = $productModel->getMaxProductPrice();
    $categories = $productModel->getAllProductsCategories();
    if ($storeId && is_numeric($storeId)) {
        try {
            $storeModel = new Store(); 
            $storeInfo = $storeModel->findById($storeId); 
        } catch (Exception $e) {
            $storeInfo = null;
            error_log("Failed to load store info: " . $e->getMessage());
        }
    }
} catch (Exception $e) {
    // catch exception
}

$pageTitle = $storeInfo['store_name'];
$pageCSS = ['product-discovery'];

require_once __DIR__ . '/components/header.php';
?>

<html>
    <div>
    <?php if ($storeInfo): ?>
            <div class="store-header-card">
                <?php if (!empty($storeInfo['store_logo_path'])): ?>
                    <?php 
                        $logoPath = $storeInfo['store_logo_path'];
                        if (strpos($logoPath, '/public/') === 0) {
                            $logoPath = substr($logoPath, 7);
                        }
                        if (substr($logoPath, 0, 1) !== '/' && substr($logoPath, 0, 4) !== 'http') {
                            $logoPath = '/' . $logoPath;
                        }
                    ?>
                    <img src="<?= htmlspecialchars($logoPath) ?>" 
                         alt="<?= htmlspecialchars($storeInfo['store_name']) ?> logo" 
                         class="store-logo-large"
                         onerror="this.outerHTML = '<div class=\'store-logo-placeholder-large\'></div>';">
                <?php else: ?>
                    <div class="store-logo-placeholder-large"></div>
                <?php endif; ?>
                <div class="store-info-details">
                    <h1><?= htmlspecialchars($storeInfo['store_name']) ?></h1>
                    <?php if (!empty($storeInfo['store_description'])): ?>
                        <div class="store-description">
                            <?= HtmlSanitizer::sanitizeForDisplay($storeInfo['store_description']) ?>
                        </div>
                    <?php else: ?>
                        <p>Menjual berbagai produk berkualitas.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <h1>Selamat Datang di Nimonspedia!</h1>
        <?php endif; ?>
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
                        <h3>Kategori</h3>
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
                    <!-- <h3>Produk Terpopuler</h3> -->
                    <!-- skeleton generated by JS -->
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
</html>

<?php
$additionalJS = ['/public/js/main.js', '/public/js/store.js'];
require_once __DIR__ . '/components/footer.php';
?>
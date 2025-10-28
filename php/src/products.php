<?php
$pageTitle = 'Produk';
$pageCSS = ['prod-discovery'];
$categories = [];
$products = [];

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Category.php';
require_once __DIR__ . '/models/Product.php';

try {
    $db_connection = Database::getInstance()->getConnection();
    $categoryModel = new Category($db_connection);
    $productModel = new Product($db_connection);
    $categories = $categoryModel->getAllCategories();
    $products = $productModel->getAllProductsWithStore();
} catch (Exception $e) {
    die("Error: ". $e->getMessage());
}

require_once __DIR__ . '/components/header.php';
?>

<html>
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
            <!-- KOLOM SIDEBAR (KIRI) -->
            <div>
                <div>
                    <h3>Kategori</h3>
                    <?php
                        foreach ($categories as $category) {
                            echo "<p>". htmlspecialchars($category). "</p>";
                        }
                    ?>
                </div>
                <div>
                    <div class="price-card">
                    <div class="price-header">
                        <h3>Harga</h3>
                        <span class="reset" onclick="resetRange()">Reset</span>
                    </div>
                    <div class="range-container">
                        <div class="slider-track" id="track"></div>
                        <input type="range" min="0" max="16000000" value="0" id="minRange">
                        <input type="range" min="0" max="16000000" value="16000000" id="maxRange">
                    </div>
                    <div class="price-values">
                        <input type="number" id="minInput" value="0" step="100000">
                        <span>-</span>
                        <input type="number" id="maxInput" value="16000000" step="100000">
                    </div>
                    </div>
                </div>
            </div> <!-- PENUTUP DIV SIDEBAR -->

            <!-- KOLOM KONTEN PRODUK (KANAN) -->
            <div class="product">
                <h3>Produk Terpopuler</h3>
                <?php if (!empty($products)): ?>
                    <?php foreach ($products as $product): ?>
                    <div class="card">
                        <img src="<?= htmlspecialchars($product['main_image_path']) ?>" />
                        <p><?= htmlspecialchars($product['product_name']) ?></p>
                        <h4>Rp <?= number_format($product['price'], 0, ',', '.') ?></h4>
                        <p><?= htmlspecialchars($product['store_name']) ?></p>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Belum tersedia produk saat ini.</p>
                <?php endif; ?>
            </div> <!-- PENUTUP DIV PRODUK -->

        </span> <!-- PENUTUP DIV GRID CONTAINER -->
    </div>
</html>

<?php
$additionalJS = ['/public/js/main.js', '/public/js/prod-discovery.js'];
require_once __DIR__ . '/components/footer.php';
?>

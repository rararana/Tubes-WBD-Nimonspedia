<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$isAuthenticated = isset($_SESSION['user_id']);
$isBuyer = ($isAuthenticated && isset($_SESSION['role']) && $_SESSION['role'] === 'BUYER');

$productId  = $_GET['id'] ?? null;
if (!$productId || !is_numeric($productId)) {
    header("Location: /product-discovery.php");
    exit;
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Product.php';

try {
    $db_connection = Database::getInstance()->getConnection();
    $productModel = new Product($db_connection);
    $product = $productModel->getProductById($productId);
} catch (Exception $e) {
    // catch exception
}

if (!$product) {
    http_response_code(404);
    die("Produk tidak ditemukan.");
}

$pageTitle = $product['product_name'];
$pageCSS = ['product-detail'];

require_once __DIR__ . '/components/header.php';
?>

<html>
    <span class="detail-container">
        <img src="<?= $product['main_image_path'] ?>" class="product-image" />
        <div class="product-information">
            <h4><?= htmlspecialchars($product["product_name"]) ?></h4>
            <h3><?= htmlspecialchars($product["price"]) ?></h4>
            <p> Deskripsi Produk </p>
            <p><?= htmlspecialchars($product["description"]) ?></p>
            <?php
            foreach ($product['categories'] as $category) {
                echo htmlspecialchars($category['name']);
            }
            ?>
            <p><?= htmlspecialchars($product["stock"]) ?></p>
        </div>
    </span>
</html>

<?php
$additionalJS = ['/public/js/main.js', '/public/js/product-detail.js'];
require_once __DIR__ . '/components/footer.php';
?>
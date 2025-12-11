<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Product.php';
require_once __DIR__ . '/models/Cart.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/utils/HtmlSanitizer.php';

$isAuthenticated = isset($_SESSION['user_id']);
$isBuyer = ($isAuthenticated && isset($_SESSION['role']) && $_SESSION['role'] === 'BUYER');

// Handle Add to Cart form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    // Check authentication
    if (!AuthMiddleware::isAuthenticated()) {
        header("Location: /login.php");
        exit;
    }

    // Check if user is buyer
    $currentUser = AuthMiddleware::getCurrentUser();
    if ($currentUser['role'] !== 'BUYER') {
        $errorMessage = "Hanya buyer yang dapat menambahkan produk ke keranjang.";
    } else {
        // Validate input
        $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
        $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;

        if ($product_id <= 0 || $quantity <= 0) {
            // $errorMessage = "Data tidak valid.";
            $_SESSION['flash_error'] = "Data tidak valid.";
        } else {
            try {
                $cartModel = new Cart();
                $buyerId = $currentUser['user_id'];
                
                $result = $cartModel->addToCart($buyerId, $product_id, $quantity);
                
                if ($result['success']) {
                    // $successMessage = "Produk berhasil ditambahkan ke keranjang!";
                    $_SESSION['flash_success'] = "Produk berhasil ditambahkan ke keranjang!";
                } else {
                    // $errorMessage = $result['message'] ?? "Gagal menambahkan produk ke keranjang.";
                    $_SESSION['flash_error'] = $result['message'] ?? "Gagal menambahkan produk ke keranjang.";
                }
            } catch (Exception $e) {
                error_log("Add to cart error: " . $e->getMessage());
                // $errorMessage = "Terjadi kesalahan saat menambahkan produk ke keranjang.";
                $_SESSION['flash_error'] = "Terjadi kesalahan saat menambahkan produk ke keranjang.";
            }
        }
    }
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}

$successMessage = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
$errorMessage = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$productId  = $_GET['id'] ?? null;
if (!$productId || !is_numeric($productId)) {
    header("Location: /product-discovery.php"); 
    exit;
}

try {
    $db_connection = Database::getInstance()->getConnection();
    $productModel = new Product($db_connection);
    $product = $productModel->getProductById($productId);
} catch (Exception $e) {
    http_response_code(500);
    die("Terjadi kesalahan server.");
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
    <div class="detail-container">
        <?php if ($successMessage): ?>
            <div class="alert alert-success"><?= htmlspecialchars($successMessage) ?></div>
        <?php endif; ?>
        
        <?php if ($errorMessage): ?>
            <div class="alert alert-error"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>

        <div class="detail-image-gallery">
            <img src="<?= htmlspecialchars($product['main_image_path'] ?? 'https://placehold.co/600x400/e0e0e0/777?text=Gambar') ?>" 
            class="product-image" alt="<?= htmlspecialchars($product["product_name"]) ?>" width="500" 
            height="500"/>
        </div>

        <div class="detail-info-panel">
            
            <h1><?= htmlspecialchars($product["product_name"]) ?></h1>

            <div class="detail-meta">
                <?php if (!empty($product['categories'])): ?>
                    <?php foreach ($product['categories'] as $category): ?>
                        <span class="category-tag"><?= htmlspecialchars($category['name']) ?></span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="category-tag">Tidak ada kategori</span>
                <?php endif; ?>
            </div>

            <h2 class="detail-price">
                Rp <?= number_format($product["price"], 0, ',', '.') ?>
            </h2>

            <div class="detail-section">
                <h3>Deskripsi Produk</h3>
                <div class="product-description">
                    <?= HtmlSanitizer::sanitizeForDisplay($product["description"]) ?>
                </div>
            </div>

            <div class="detail-section">
                <div class="detail-seller-card">
                    <?php if ($product['store_logo_path']) : ?>
                        <?php 
                            $logoPath = $product['store_logo_path'];
                            if (strpos($logoPath, '/public/') === 0) {
                                $logoPath = substr($logoPath, 7);
                            }
                            if (substr($logoPath, 0, 1) !== '/' && substr($logoPath, 0, 4) !== 'http') {
                                $logoPath = '/' . $logoPath;
                            }
                        ?>
                        <img 
                            src="<?= htmlspecialchars($logoPath) ?>"
                            alt="<?= htmlspecialchars($product['store_name']) ?> logo"
                            class="store-logo"
                            onerror="this.outerHTML = '<div class=\'store-logo-placeholder\'></div>';"
                        >
                    <?php else : ?>
                        <div class="store-logo-placeholder"></div>
                    <?php endif; ?>
                    <div class="seller-info">
                        <strong><?= htmlspecialchars($product["store_name"]) ?></strong>
                    </div>
                    <a href="/store.php?id=<?= $product['store_id'] ?>" class="btn-outline">Kunjungi Toko</a>
                </div>
            </div>

            <div class="action-panel">
                <?php if ($product['stock'] > 0): ?>
                    
                    <?php if ($isBuyer): ?>
                        <form method="POST" action="/product-detail.php?id=<?= $product['product_id'] ?>">
                            <input type="hidden" name="add_to_cart" value="1">
                            <input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">
                            <input type="hidden" name="quantity" id="quantity-form-input" value="1">
                            
                            <div class="quantity-control-detail" data-max-stock="<?= $product['stock'] ?>">
                                <label>Jumlah:</label>
                                <button type="button" class="quantity-btn-detail" id="quantity-decrement" disabled>−</button>
                                <span id="quantity-value" class="quantity-value-detail">1</span>
                                <button type="button" class="quantity-btn-detail" id="quantity-increment" <?= ($product['stock'] <= 1) ? 'disabled' : '' ?>>+</button>
                                <span class="stock-info">Stok: <span class="num-info"> <?= $product['stock'] ?> </span> </span>
                            </div>
                            
                            <div class="action-buttons">
                                <button type="submit" class="btn btn-primary" id="add-to-cart-btn">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="20.5" r="1"/><circle cx="18" cy="20.5" r="1"/><path d="M2.5 2.5h3l2.7 12.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6l1.6-8.4H7.1"/></svg>
                                </button>
                                <a href="/auction.php" class="btn-auction">
                                    Pergi ke Lelang
                                </a>
                                <a href="/chat?storeId=<?= $product['store_id'] ?>&productId=<?= $product['product_id'] ?>" class="btn-chat" title="Chat Penjual">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                                </a>
                            </div>
                        </form>
                    
                    <?php elseif (!$isAuthenticated): ?>
                        <div class="quantity-control-detail">
                            <span class="stock-info">Stok: <span class="num-info" ><?= $product['stock'] ?></span></span>
                        </div>
                        <div class="action-buttons">
                            <a href="/login.php" class="btn-primary">Login untuk Menambahkan ke Keranjang</a>
                        </div>

                    <?php endif; ?>

                <?php else: ?>
                    <div class="action-buttons">
                        <button type="button" class="btn-disabled" disabled>
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="20.5" r="1"/><circle cx="18" cy="20.5" r="1"/><path d="M2.5 2.5h3l2.7 12.4a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6l1.6-8.4H7.1"/></svg>
                         Stok Habis
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            
        </div>
    </div>
</html>

<?php
$additionalJS = ['/public/js/main.js', '/public/js/product-detail.js'];
require_once __DIR__ . '/components/footer.php';
?>
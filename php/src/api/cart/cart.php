<?php
// Include CORS headers
require_once __DIR__ . '/../cors.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set headers for JSON response
header('Content-Type: application/json');

// Include required files
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../models/Cart.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

// Helper function to send JSON response
function sendResponse($statusCode, $data)
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    // Check if user is authenticated
    if (!AuthMiddleware::isAuthenticated()) {
        sendResponse(401, [
            'success' => false,
            'message' => 'Unauthorized. Silakan login terlebih dahulu.'
        ]);
    }

    // Get current user
    $currentUser = AuthMiddleware::getCurrentUser();

    // Only buyers can access cart
    if ($currentUser['role'] !== 'BUYER') {
        sendResponse(403, [
            'success' => false,
            'message' => 'Forbidden. Hanya buyer yang dapat mengakses keranjang.'
        ]);
    }

    $buyerId = $currentUser['user_id'];
    $cartModel = new Cart();
    $method = $_SERVER['REQUEST_METHOD'];

    // GET - Retrieve cart items or cart summary
    if ($method === 'GET') {
        // Check if requesting specific item
        if (isset($_GET['cart_item_id'])) {
            $cartItemId = (int)$_GET['cart_item_id'];
            $result = $cartModel->getCartItemById($cartItemId, $buyerId);
            sendResponse($result['success'] ? 200 : 404, $result);
        }

        // Get all cart items
        $result = $cartModel->getCartItems($buyerId);
        sendResponse($result['success'] ? 200 : 500, $result);
    }

    // POST - Add item to cart
    if ($method === 'POST') {
        // Get JSON data or form data
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!$data) {
            $data = $_POST;
        }

        // Validate input
        if (!isset($data['product_id']) || !isset($data['quantity'])) {
            sendResponse(400, [
                'success' => false,
                'message' => 'product_id dan quantity harus diisi'
            ]);
        }

        $productId = (int)$data['product_id'];
        $quantity = (int)$data['quantity'];

        // Validate quantity
        if ($quantity < 1) {
            sendResponse(400, [
                'success' => false,
                'message' => 'Jumlah minimal adalah 1'
            ]);
        }

        $result = $cartModel->addToCart($buyerId, $productId, $quantity);
        sendResponse($result['success'] ? 201 : 400, $result);
    }

    // PUT - Update cart item quantity
    if ($method === 'PUT') {
        // Get JSON data
        $data = json_decode(file_get_contents('php://input'), true);

        if (!$data) {
            sendResponse(400, [
                'success' => false,
                'message' => 'Data tidak valid'
            ]);
        }

        // Validate input
        if (!isset($data['cart_item_id']) || !isset($data['quantity'])) {
            sendResponse(400, [
                'success' => false,
                'message' => 'cart_item_id dan quantity harus diisi'
            ]);
        }

        $cartItemId = (int)$data['cart_item_id'];
        $quantity = (int)$data['quantity'];

        // Validate quantity
        if ($quantity < 1) {
            sendResponse(400, [
                'success' => false,
                'message' => 'Jumlah minimal adalah 1'
            ]);
        }

        $result = $cartModel->updateQuantity($cartItemId, $buyerId, $quantity);
        sendResponse($result['success'] ? 200 : 400, $result);
    }

    // DELETE - Remove item from cart or clear cart
    if ($method === 'DELETE') {
        // Check if clearing entire cart
        if (isset($_GET['action']) && $_GET['action'] === 'clear') {
            $result = $cartModel->clearCart($buyerId);
            sendResponse($result['success'] ? 200 : 500, $result);
        }

        // Delete specific item
        if (!isset($_GET['cart_item_id'])) {
            sendResponse(400, [
                'success' => false,
                'message' => 'cart_item_id harus diisi'
            ]);
        }

        $cartItemId = (int)$_GET['cart_item_id'];
        $result = $cartModel->deleteCartItem($cartItemId, $buyerId);
        sendResponse($result['success'] ? 200 : 404, $result);
    }

    // Method not allowed
    sendResponse(405, [
        'success' => false,
        'message' => 'Method tidak diizinkan'
    ]);

} catch (Exception $e) {
    error_log("Cart API error: " . $e->getMessage());
    sendResponse(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan pada server'
    ]);
}

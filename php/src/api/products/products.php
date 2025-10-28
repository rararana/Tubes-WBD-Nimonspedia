<?php
// src/api/products/products.php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';


// Helper to send JSON response and exit
function send_json($statusCode, $data) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Check if user is authenticated and is a seller
if (!AuthMiddleware::isAuthenticated() || !AuthMiddleware::isSeller()) {
    send_json(401, [
        'success' => false,
        'message' => 'Unauthorized: User not authenticated as seller'
    ]);
}

// Get current user
$currentUser = AuthMiddleware::getCurrentUser();
$sellerId = $currentUser['user_id'];

$product = new Product();

// Handle POST request to create a new product
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        // Validate input - NOTE: store_id should NOT be accepted from user input for security
        $requiredFields = ['product_name', 'description', 'price', 'stock'];
        foreach ($requiredFields as $field) {
            if (!isset($input[$field]) || $input[$field] === '' || $input[$field] === null) {
                send_json(400, [
                    'success' => false,
                    'message' => "Field '$field' is required"
                ]);
            }
        }

        // Additional validation for numeric fields
        if (!is_numeric($input['price']) || !is_numeric($input['stock'])) {
            send_json(400, [
                'success' => false,
                'message' => 'Price and stock must be numeric'
            ]);
        }

        // Get the store owned by current user (SECURITY: Don't trust user input for store_id)
        $userStoreId = $product->getStoreIdByUserId($sellerId);
        if (!$userStoreId) {
            send_json(400, [
                'success' => false,
                'message' => 'User does not have a store. Please create a store first.'
            ]);
        }

        // Create product with the user's own store_id
        $result = $product->create(
            $userStoreId, // Use the store owned by current user
            $input['product_name'],
            $input['description'],
            $input['price'],
            $input['stock'],
            $input['main_image_path'] ?? null
        );

        if ($result['success']) {
            send_json(201, [
                'success' => true,
                'message' => 'Product created successfully',
                'product' => $result['product']
            ]);
        } else {
            send_json(400, [
                'success' => false,
                'message' => $result['message']
            ]);
        }
    } else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Handle GET request to retrieve products
        $products = $product->getProductsBySeller($sellerId);
        send_json(200, [
            'success' => true,
            'products' => $products
        ]);
    } else {
        send_json(405, [
            'success' => false,
            'message' => 'Method Not Allowed'
        ]);
    }
} catch (Exception $e) {
    send_json(500, [
        'success' => false,
        'message' => 'Internal server error: ' . $e->getMessage()
    ]);
}


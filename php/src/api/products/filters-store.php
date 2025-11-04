<?php

ini_set('display_errors', 0);
// error_reporting(E_ALL);

ob_start();
require_once __DIR__ . '/../cors.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Product.php';

if (!class_exists('Database') || !class_exists('Product')) {
    send_json(500, [
        'success' => false,
        'message' => 'Server configuration error: one of Database or Product.'
    ]);
}

function send_json($statusCode, $data) {
    if (ob_get_length()) {
        ob_clean();
    }
    
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json(405, [
        'success' => false,
        'message' => 'Method Not Allowed'
    ]);
}

// Create product instance
try {
    $productModel = new Product();
} catch (Exception $e) {
    send_json(500, [
        'success' => false,
        'message' => 'Database connection error'
    ]);
}

try {
    $options = [
        'store_id' => $_GET['id'] ?? null, 
        'search' => $_GET['search'] ?? null,
        'category' => $_GET['category'] ?? [],
        'min_price' => $_GET['min'] ??  null,
        'max_price' => $_GET['max'] ?? null,
        'page' => $_GET['page'] ?? 1,
        'limit' => $_GET['limit'] ?? 12
    ];

    $products = $productModel->getAllProducts($options); 
    
    send_json(200, [
        'success' => true,
        'products' => $products
    ]);
} catch (Exception $e) {
    // Log error
    error_log("Products API Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    
    send_json(500, [
        'success' => false,
        'message' => 'Internal server error occurred'
    ]);
}

// End output buffering and exit cleanly
if (ob_get_length()) {
    ob_end_clean();
}
?>
<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Product.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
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

function send_response($statusCode, $data) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit();
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        send_response(405, ['success' => false, 'message' => 'Method Not Allowed']);
    }
    
    $productId = isset($_GET['id']) ? trim($_GET['id']) : null;
    error_log("Product Detail API - Received ID: " . var_export($productId, true));
    if (!$productId || !is_numeric($productId)) {
        send_response(400, ['success' => false, 'message' => 'Product ID is required and must be numeric']);
    }
    
    $product = $productModel->getProductAndStore($productId);
    error_log("Product Detail API - Query result: " . var_export($product, true));
    
    if ($product) {
        $product['product_id'] = (int)$product['product_id'];
        $product['store_id'] = (int)$product['store_id'];
        $product['price'] = (int)$product['price'];
        $product['stock'] = (int)$product['stock'];
        
        send_response(200, [
            'success' => true,
            'data' => $product
        ]);
    } else {
        send_response(404, [
            'success' => false, 
            'message' => 'Product not found or has been deleted'
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Product Detail API - Database Error: " . $e->getMessage());
    send_response(500, [
        'success' => false, 
        'message' => 'Database error occurred'
    ]);
} catch (Exception $e) {
    error_log("Product Detail API - Error: " . $e->getMessage());
    send_response(500, [
        'success' => false, 
        'message' => 'Server error occurred'
    ]);
}
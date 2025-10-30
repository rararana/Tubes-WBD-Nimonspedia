<?php
// src/api/products/products.php

ini_set('display_errors', 0);
error_reporting(0);

ob_start();

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

// Cek semua file sudah loaded
if (!class_exists('Database') || !class_exists('Product') || !class_exists('AuthMiddleware')) {
    send_json(500, [
        'success' => false,
        'message' => 'Server configuration error: one of Database, Product, or AuthMiddleware not found.'
    ]);
}

function send_json($statusCode, $data) {
    // Pastiin output buffer bersih, kemarin kena masalah "<br >" nyangkut awokawkoawko
    if (ob_get_length()) {
        ob_clean();
    }
    
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Pastikan user merupakan seller dan sudah authenticated
if (!AuthMiddleware::isAuthenticated() || !AuthMiddleware::isSeller()) {
    send_json(401, [
        'success' => false,
        'message' => 'Unauthorized: User not authenticated as seller'
    ]);
}

// Get current user
$currentUser = AuthMiddleware::getCurrentUser();
if (!$currentUser || !isset($currentUser['user_id'])) {
    send_json(401, [
        'success' => false,
        'message' => 'Invalid user session'
    ]);
}

$sellerId = $currentUser['user_id'];

// Create product instance
try {
    $product = new Product();
} catch (Exception $e) {
    send_json(500, [
        'success' => false,
        'message' => 'Database connection error'
    ]);
}

// Handle POST request (create product)
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Check if JSON parsing was successful
        if (json_last_error() !== JSON_ERROR_NONE) {
            send_json(400, [
                'success' => false,
                'message' => 'Invalid JSON data'
            ]);
        }
        
        if (!$input) {
            send_json(400, [
                'success' => false,
                'message' => 'No data received'
            ]);
        }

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
                'message' => 'Store not found.'
            ]);
        }

        // Parse categories
        $categories = isset($input['categories']) && is_array($input['categories']) ? $input['categories'] : [];

        // Create product with the user's own store_id
        $result = $product->create(
            $userStoreId,
            $input['product_name'],
            $input['description'],
            $input['price'],
            $input['stock'],
            $input['main_image_path'] ?? null,
            $categories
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
        if (isset($_GET['product_id']) && !empty($_GET['product_id'])) {
            $productId = $_GET['product_id'];
            
            // Get single product with ownership validation
            $singleProduct = $product->getProductByIdForSeller($productId, $sellerId);
            
            if ($singleProduct) {
                send_json(200, [
                    'success' => true,
                    'product' => $singleProduct
                ]);
            } else {
                send_json(404, [
                    'success' => false,
                    'message' => 'Product not found or you do not have access to this product'
                ]);
            }
        } else {
            // Get products with optional search, category filter, and sorting
            $searchTerm = isset($_GET['search']) ? $_GET['search'] : '';
            $categoryId = isset($_GET['category']) ? $_GET['category'] : '';
            $sortBy = isset($_GET['sort']) ? $_GET['sort'] : '';
            
            // Sanitize inputs
            $searchTerm = substr(trim($searchTerm), 0, 100);
            $categoryId = !empty($categoryId) ? (int)$categoryId : null;
            $sortBy = trim($sortBy);
            
            // Validate sort parameter
            $validSorts = ['name_asc', 'name_desc', 'price_asc', 'price_desc', 'stock_asc', 'stock_desc'];
            if (!empty($sortBy) && !in_array($sortBy, $validSorts)) {
                $sortBy = '';
            }
            
            // Use filter method for combined search, category filtering, and sorting
            if (!empty($searchTerm) || $categoryId || !empty($sortBy)) {
                $products = $product->filterProductsBySeller($sellerId, $searchTerm, $categoryId, $sortBy);
            } else {
                $products = $product->getProductsBySeller($sellerId);
            }
            
            send_json(200, [
                'success' => true,
                'products' => $products,
                'search_term' => $searchTerm,
                'category_id' => $categoryId,
                'sort_by' => $sortBy,
                'total_results' => count($products)
            ]);
        }

    } else if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
        // Handle PUT request (update product)
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            send_json(400, [
                'success' => false,
                'message' => 'Invalid JSON data'
            ]);
        }
        
        if (!$input) {
            send_json(400, [
                'success' => false,
                'message' => 'No data received'
            ]);
        }

        // Validate required product_id
        if (!isset($input['product_id']) || empty($input['product_id'])) {
            send_json(400, [
                'success' => false,
                'message' => 'Product ID is required'
            ]);
        }

        // Validate input fields
        $requiredFields = ['product_name', 'description', 'price', 'stock'];
        foreach ($requiredFields as $field) {
            if (!isset($input[$field]) || $input[$field] === '' || $input[$field] === null) {
                send_json(400, [
                    'success' => false,
                    'message' => "Field '$field' is required"
                ]);
            }
        }

        // Validation for numeric fields
        if (!is_numeric($input['price']) || !is_numeric($input['stock'])) {
            send_json(400, [
                'success' => false,
                'message' => 'Price and stock must be numeric'
            ]);
        }

        // Parse categories
        $categories = isset($input['categories']) ? $input['categories'] : null;
        if ($categories !== null && !is_array($categories)) {
            send_json(400, [
                'success' => false,
                'message' => 'Categories must be an array'
            ]);
        }

        // Update product
        $result = $product->update(
            $input['product_id'],
            $input['product_name'],
            $input['description'],
            $input['price'],
            $input['stock'],
            $input['main_image_path'] ?? null,
            $categories
        );

        if ($result['success']) {
            send_json(200, [
                'success' => true,
                'message' => 'Product updated successfully',
                'product' => $result['product']
            ]);
        } else {
            send_json(400, [
                'success' => false,
                'message' => $result['message']
            ]);
        }

    } else if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
        // Handle DELETE request to delete a product
        
        // Get product_id from query parameter
        $productId = $_GET['product_id'] ?? null;
        
        if (!$productId) {
            send_json(400, [
                'success' => false,
                'message' => 'Product ID is required'
            ]);
        }

        if (!is_numeric($productId)) {
            send_json(400, [
                'success' => false,
                'message' => 'Invalid Product ID'
            ]);
        }

        // Delete product
        $result = $product->delete($productId);

        if ($result['success']) {
            send_json(200, [
                'success' => true,
                'message' => 'Product deleted successfully'
            ]);
        } else {
            send_json(400, [
                'success' => false,
                'message' => $result['message']
            ]);
        }

    } else {
        send_json(405, [
            'success' => false,
            'message' => 'Method Not Allowed'
        ]);
    }
} catch (Exception $e) {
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
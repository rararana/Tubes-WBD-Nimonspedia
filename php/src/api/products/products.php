<?php
// src/api/products/products.php

// Enable error logging for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);

error_log("Products API accessed - Method: " . $_SERVER['REQUEST_METHOD']);
error_log("Query String: " . ($_SERVER['QUERY_STRING'] ?? 'none'));

ob_start();

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../utils/FileUpload.php';
require_once __DIR__ . '/../../utils/HtmlSanitizer.php';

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
    
    // Add additional CORS headers for JSON response
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    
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
        // Handle FormData for file uploads
        $input = $_POST;
        
        // Method Spoofing
        $isUpdate = isset($input['_method']) && $input['_method'] === 'PUT';
        
        // Parse categories from JSON string
        if (isset($input['categories'])) {
            $input['categories'] = json_decode($input['categories'], true);
        }
        
        if (empty($input)) {
            send_json(400, [
                'success' => false,
                'message' => 'No data received'
            ]);
        }

        // Validate product_id
        if ($isUpdate) {
            if (!isset($input['product_id']) || empty($input['product_id'])) {
                send_json(400, [
                    'success' => false,
                    'message' => 'Product ID is required for updates'
                ]);
            }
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

        // Validate product name
        $productName = trim($input['product_name']);
        if (strlen($productName) < 3) {
            send_json(400, [
                'success' => false,
                'message' => 'Nama produk minimal 3 karakter'
            ]);
        }
        if (strlen($productName) > 200) {
            send_json(400, [
                'success' => false,
                'message' => 'Nama produk maksimal 200 karakter'
            ]);
        }

        // Validate description - sanitize HTML but keep formatting
        $description = HtmlSanitizer::sanitizeForStorage($input['description']);
        $descriptionText = strip_tags($description); // Get plain text for length validation
        
        if (strlen($descriptionText) < 10) {
            send_json(400, [
                'success' => false,
                'message' => 'Deskripsi produk minimal 10 karakter'
            ]);
        }
        if (strlen($description) > 5000) { // Allow more characters with HTML
            send_json(400, [
                'success' => false,
                'message' => 'Deskripsi produk terlalu panjang'
            ]);
        }

        // Additional validation for numeric fields
        if (!is_numeric($input['price']) || !is_numeric($input['stock'])) {
            send_json(400, [
                'success' => false,
                'message' => 'Price and stock must be numeric'
            ]);
        }

        // Validate price
        $price = (int)$input['price'];
        if ($price < 1000) {
            send_json(400, [
                'success' => false,
                'message' => 'Harga minimal Rp 1.000'
            ]);
        }

        // Validate stock
        $stock = (int)$input['stock'];
        if ($stock < 0) {
            send_json(400, [
                'success' => false,
                'message' => 'Stok minimal 0'
            ]);
        }

        // Handle image upload if present
        $imagePath = null;
        if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
            if ($_FILES['main_image']['size'] > 2 * 1024 * 1024) {
                send_json(400, [
                    'success' => false,
                    'message' => 'Ukuran file terlalu besar. Maksimal 2MB.'
                ]);
            }
            
            $fileUpload = new FileUpload();
            $uploadResult = $fileUpload->handleImageUpload($_FILES['main_image'], 'products');
            if ($uploadResult['success']) {
                $imagePath = $uploadResult['path'];
            } else {
                send_json(400, [
                    'success' => false,
                    'message' => $uploadResult['message']
                ]);
            }
        } else if (isset($input['main_image_path']) && !empty($input['main_image_path'])) {
            $imagePath = $input['main_image_path'];
        }

        $userStoreId = $product->getStoreIdByUserId($sellerId);
        if (!$userStoreId) {
            send_json(400, [
                'success' => false,
                'message' => 'Store not found.'
            ]);
        }

        // Parse categories
        $categories = isset($input['categories']) && is_array($input['categories']) ? $input['categories'] : [];

        if ($isUpdate) {
            $oldImagePath = null;
            if ($imagePath) {
                $existingProduct = $product->getProductByIdForSeller($input['product_id'], $sellerId);
                if ($existingProduct && isset($existingProduct['main_image_path'])) {
                    $oldImagePath = $existingProduct['main_image_path'];
                }
            }

            // Update existing product
            $result = $product->update(
                $input['product_id'],
                $productName,
                $input['description'],
                $price,
                $stock,
                $imagePath,
                $categories
            );

            // Delete old file if update was successful
            if ($result['success'] && $imagePath && $oldImagePath && $oldImagePath !== $imagePath) {
                FileUpload::deleteFile($oldImagePath);
            }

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
        } else {
            // Create new product
            $result = $product->create(
                $userStoreId,
                $productName,
                $input['description'],
                $price,
                $stock,
                $imagePath,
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

        // Validate product name
        $productName = trim($input['product_name']);
        if (strlen($productName) < 3) {
            send_json(400, [
                'success' => false,
                'message' => 'Nama produk minimal 3 karakter'
            ]);
        }
        if (strlen($productName) > 200) {
            send_json(400, [
                'success' => false,
                'message' => 'Nama produk maksimal 200 karakter'
            ]);
        }

        // Validate description - sanitize HTML but keep formatting
        $description = HtmlSanitizer::sanitizeForStorage($input['description']);
        $descriptionText = strip_tags($description); // Get plain text for length validation
        
        if (strlen($descriptionText) < 10) {
            send_json(400, [
                'success' => false,
                'message' => 'Deskripsi produk minimal 10 karakter'
            ]);
        }
        if (strlen($description) > 5000) { // Allow more characters with HTML
            send_json(400, [
                'success' => false,
                'message' => 'Deskripsi produk terlalu panjang'
            ]);
        }

        // Validation for numeric fields
        if (!is_numeric($input['price']) || !is_numeric($input['stock'])) {
            send_json(400, [
                'success' => false,
                'message' => 'Price and stock must be numeric'
            ]);
        }

        // Validate price
        $price = (int)$input['price'];
        if ($price < 1000) {
            send_json(400, [
                'success' => false,
                'message' => 'Harga minimal Rp 1.000'
            ]);
        }

        // Validate stock
        $stock = (int)$input['stock'];
        if ($stock < 0) {
            send_json(400, [
                'success' => false,
                'message' => 'Stok minimal 0'
            ]);
        }

        // Handle image upload if present
        $imagePath = null;
        if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
            $fileUpload = new FileUpload();
            $uploadResult = $fileUpload->handleImageUpload($_FILES['main_image'], 'products');
            if ($uploadResult['success']) {
                $imagePath = $uploadResult['path'];
            } else {
                send_json(400, [
                    'success' => false,
                    'message' => 'Failed to upload image: ' . $uploadResult['message']
                ]);
            }
        } else if (isset($input['main_image_path']) && !empty($input['main_image_path'])) {
            $imagePath = $input['main_image_path'];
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
            $productName,
            $input['description'],
            $price,
            $stock,
            $imagePath,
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
        
        error_log("DELETE request received");
        error_log("Query string: " . ($_SERVER['QUERY_STRING'] ?? 'none'));
        error_log("GET parameters: " . print_r($_GET, true));
        
        // Get product_id from query parameter
        $productId = $_GET['product_id'] ?? null;
        
        error_log("Product ID from GET: " . ($productId ?? 'null'));
        
        if (!$productId) {
            error_log("Product ID is missing");
            send_json(400, [
                'success' => false,
                'message' => 'Product ID is required'
            ]);
        }

        if (!is_numeric($productId)) {
            error_log("Product ID is not numeric: " . $productId);
            send_json(400, [
                'success' => false,
                'message' => 'Invalid Product ID'
            ]);
        }
                
        // Delete product
        $result = $product->delete($productId);
        
        error_log("Delete result: " . print_r($result, true));

        if ($result['success']) {
            error_log("Delete successful");
            send_json(200, [
                'success' => true,
                'message' => 'Product deleted successfully'
            ]);
        } else {
            error_log("Delete failed: " . $result['message']);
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
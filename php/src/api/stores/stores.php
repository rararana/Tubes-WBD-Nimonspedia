<?php
// src/api/stores/stores.php

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
ini_set('log_errors', 1);

while (ob_get_level()) {
    ob_end_clean();
}

error_log("Stores API accessed - Method: " . $_SERVER['REQUEST_METHOD']);

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Start session
session_start();

// Includes
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Store.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../utils/FileUpload.php';

// Send JSON response
function send_json($statusCode, $data) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    
    // Set headers
    header('Content-Type: application/json');
    http_response_code($statusCode);
    
    // Send JSON and exit
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Parse multipart form data for PUT requests
function parse_multipart_form_data() {
    $input = file_get_contents('php://input');
    $boundary = substr($input, 0, strpos($input, "\r\n"));

    if(empty($boundary)) {
        return [[], []];
    }

    $parts = array_slice(explode($boundary, $input), 1);
    $data = [];
    $files = [];

    foreach ($parts as $part) {
        if ($part == "--\r\n") break;

        $part = ltrim($part, "\r\n");
        if (empty($part)) continue;

        list($raw_headers, $body) = explode("\r\n\r\n", $part, 2);
        $body = substr($body, 0, strlen($body) - 2);
        
        $raw_headers = explode("\r\n", $raw_headers);
        $headers = [];
        foreach ($raw_headers as $header) {
            if (strpos($header, ':') !== false) {
                list($name, $value) = explode(':', $header, 2);
                $headers[strtolower(trim($name))] = trim($value);
            }
        }

        if (isset($headers['content-disposition'])) {
            $disposition = $headers['content-disposition'];
            if (preg_match('/name="([^"]*)"/', $disposition, $name_match)) {
                $name = $name_match[1];
                
                if (preg_match('/filename="([^"]*)"/', $disposition, $filename_match)) {
                    // File upload
                    $filename = $filename_match[1];
                    $tmp_name = tempnam(sys_get_temp_dir(), 'php_upload');
                    file_put_contents($tmp_name, $body);
                    
                    $files[$name] = [
                        'name' => $filename,
                        'type' => isset($headers['content-type']) ? $headers['content-type'] : '',
                        'tmp_name' => $tmp_name,
                        'error' => UPLOAD_ERR_OK,
                        'size' => strlen($body)
                    ];
                } else {
                    // Regular form data
                    $data[$name] = $body;
                }
            }
        }
    }

    return [$data, $files];
}

try {
    // Check authentication
    if (!AuthMiddleware::isAuthenticated()) {
        send_json(401, [
            'success' => false,
            'message' => 'Authentication required'
        ]);
    }

    $currentUser = AuthMiddleware::getCurrentUser();
    
    // Check if user is seller
    if ($currentUser['role'] !== 'SELLER') {
        send_json(403, [
            'success' => false,
            'message' => 'Access denied. Seller role required.'
        ]);
    }

    $store = new Store();
    $sellerId = $currentUser['user_id'];

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Get store information for current seller
        error_log("GET request for store data");
        
        $storeData = $store->getStoreForOwner($sellerId);
        
        if ($storeData) {
            send_json(200, [
                'success' => true,
                'store' => $storeData
            ]);
        } else {
            send_json(404, [
                'success' => false,
                'message' => 'Store not found'
            ]);
        }

    } else if ($_SERVER['REQUEST_METHOD'] === 'PUT' || ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_method']) && $_POST['_method'] === 'PUT')) {
        // Update store information
        error_log("PUT request to update store");
        
        // Get current store
        $currentStore = $store->getStoreForOwner($sellerId);
        if (!$currentStore) {
            send_json(404, [
                'success' => false,
                'message' => 'Store not found'
            ]);
        }

        // For POST with method override, data is in $_POST
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $storeName = $_POST['store_name'] ?? '';
            $storeDescription = $_POST['store_description'] ?? '';
        } else {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            
            error_log("Content-Type: " . $contentType);
            
            if (strpos($contentType, 'multipart/form-data') !== false) {
                list($formData, $fileData) = parse_multipart_form_data();
                
                $storeName = $formData['store_name'] ?? '';
                $storeDescription = $formData['store_description'] ?? '';
                
                if (isset($fileData['store_logo'])) {
                    $_FILES['store_logo'] = $fileData['store_logo'];
                }
                
                error_log("Parsed form data: " . print_r($formData, true));
                error_log("Parsed file data: " . print_r($fileData, true));
            } else {
                parse_str(file_get_contents('php://input'), $putData);
                $storeName = $putData['store_name'] ?? '';
                $storeDescription = $putData['store_description'] ?? '';
                error_log("PUT data parsed: " . print_r($putData, true));
            }
        }
        
        error_log("Store name: " . $storeName);
        error_log("Store description: " . $storeDescription);

        // Validate input
        if (empty($storeName) || empty($storeDescription)) {
            send_json(400, [
                'success' => false,
                'message' => 'Nama toko dan deskripsi wajib diisi'
            ]);
        }

        $storeName = trim($storeName);
        $storeDescription = trim($storeDescription);

        // Validate store name length
        if (strlen($storeName) < 3) {
            send_json(400, [
                'success' => false,
                'message' => 'Nama toko minimal 3 karakter'
            ]);
        }

        if (strlen($storeName) > 100) {
            send_json(400, [
                'success' => false,
                'message' => 'Nama toko maksimal 100 karakter'
            ]);
        }

        // Validate store description length
        if (strlen($storeDescription) < 10) {
            send_json(400, [
                'success' => false,
                'message' => 'Deskripsi toko minimal 10 karakter'
            ]);
        }

        if (strlen($storeDescription) > 500) {
            send_json(400, [
                'success' => false,
                'message' => 'Deskripsi toko maksimal 500 karakter'
            ]);
        }

        // Check if store name is already taken by another store
        $existingStore = $store->findByStoreName($storeName);
        if ($existingStore && $existingStore['store_id'] !== $currentStore['store_id']) {
            send_json(400, [
                'success' => false,
                'message' => 'Nama toko sudah digunakan oleh toko lain'
            ]);
        }

        // Handle logo upload if provided
        $logoPath = $currentStore['store_logo_path']; // Keep existing logo by default
        
        if (isset($_FILES['store_logo']) && $_FILES['store_logo']['error'] === UPLOAD_ERR_OK) {
            error_log("Processing logo upload");
            
            $fileUpload = new FileUpload();
            $uploadResult = $fileUpload->handleImageUpload($_FILES['store_logo'], 'stores');
            
            if ($uploadResult['success']) {
                $logoPath = $uploadResult['path'];
                error_log("Logo uploaded successfully: " . $logoPath);
            } else {
                send_json(400, [
                    'success' => false,
                    'message' => $uploadResult['message']
                ]);
            }
        }

        // Update store
        $result = $store->update($currentStore['store_id'], $storeName, $storeDescription, $logoPath);
        
        error_log("Update result: " . print_r($result, true));

        if ($result['success']) {
            send_json(200, [
                'success' => true,
                'message' => 'Informasi toko berhasil diperbarui'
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
    error_log("Exception in stores API: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Internal server error: ' . $e->getMessage()
    ]);
}
?>
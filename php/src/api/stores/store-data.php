<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Store.php';

try {
    $storeModel = new Store();
} catch (Exception $e) {
    send_json(500, [
        'success' => false,
        'message' => 'Database connection error'
    ]);
}

function sendJson($statusCode, $data) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit();
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        sendJson(405, ['success' => false, 'message' => 'Method Not Allowed']);
    }
    
    $storeId = $_GET['id'] ?? null;
    
    if (!$storeId || !is_numeric($storeId)) {
        sendJson(400, ['success' => false, 'message' => 'Invalid store ID']);
    }
    
    $store = $storeModel->findById($storeId);
    
    if ($store) {
        $store['store_id'] = (int)$store['store_id'];
        sendJson(200, [
            'success' => true,
            'data' => $store
        ]);
    } else {
        sendJson(404, [
            'success' => false, 
            'message' => 'Store not found'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Store Detail API Error: " . $e->getMessage());
    sendJson(500, [
        'success' => false, 
        'message' => 'Server error'
    ]);
}
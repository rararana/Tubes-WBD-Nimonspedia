<?php

ini_set('display_errors', 0);
error_reporting(0);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Store.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

try {
    // if (!AuthMiddleware::isAuthenticated()) {
    //     http_response_code(401);
    //     echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    //     exit;
    // }

    // $currentUser = AuthMiddleware::getCurrentUser();
    
    // if ($currentUser['role'] !== 'BUYER') {
    //     send_json(403, [
    //         'success' => false,
    //         'message' => 'Access denied. Buyer role required.'
    //     ]);
    // }

    $store = new Store();

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stores = $store->getAllStores();
        echo json_encode([
            'success' => true,
            'data' => $stores 
        ]);
    } else {
        http_response_code(405);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
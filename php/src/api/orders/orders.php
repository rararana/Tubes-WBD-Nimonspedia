<?php

ini_set('display_errors', 0);
error_reporting(E_ALL);

ob_start();

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    http_response_code(200);
    exit();
}

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Order.php';
require_once __DIR__ . '/../../models/Store.php';
require_once __DIR__ . '/../../utils/auth.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

function send_json($statusCode, $data) {
    if (ob_get_length()) {
        ob_clean();
    }
    
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Check authentication
if (!isAuthenticated()) {
    send_json(401, [
        'success' => false,
        'message' => 'Unauthorized'
    ]);
}

$user = getCurrentUser();
if ($user['role'] !== 'SELLER') {
    send_json(403, [
        'success' => false,
        'message' => 'Access forbidden - Seller only'
    ]);
}

// Get seller's store
$storeModel = new Store();
$store = $storeModel->getStoreForOwner($user['user_id']);
if (!$store) {
    send_json(404, [
        'success' => false,
        'message' => 'Store not found'
    ]);
}

$orderModel = new Order();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            // Get orders for seller's store
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? '';
            $page = $_GET['page'] ?? 1;
            $limit = $_GET['limit'] ?? 10;
            
            $options = [
                'search' => $search,
                'status' => $status,
                'page' => $page,
                'limit' => $limit
            ];
            
            $result = $orderModel->getSellerOrdersWithFilters($user['user_id'], $options);
            
            if ($result['success']) {
                send_json(200, [
                    'success' => true,
                    'data' => $result['orders'],
                    'pagination' => $result['pagination']
                ]);
            } else {
                send_json(500, [
                    'success' => false,
                    'message' => $result['message']
                ]);
            }
            break;
            
        case 'POST':
            // Handle order actions (approve, reject, set delivery)
            $input = json_decode(file_get_contents('php://input'), true);
            
            if (!$input) {
                send_json(400, [
                    'success' => false,
                    'message' => 'Invalid JSON input'
                ]);
            }
            
            $action = $input['action'] ?? '';
            $orderId = $input['order_id'] ?? '';
            
            if (!$orderId || !$action) {
                send_json(400, [
                    'success' => false,
                    'message' => 'Missing required fields: order_id and action'
                ]);
            }
            
            switch ($action) {
                case 'approve':
                    $result = $orderModel->updateOrderStatus($orderId, $user['user_id'], 'approved');
                    break;
                    
                case 'reject':
                    $rejectReason = $input['reject_reason'] ?? '';
                    if (empty($rejectReason)) {
                        send_json(400, [
                            'success' => false,
                            'message' => 'Reject reason is required'
                        ]);
                    }
                    $result = $orderModel->updateOrderStatus($orderId, $user['user_id'], 'rejected', $rejectReason);
                    break;
                    
                case 'set_delivery':
                    $deliveryTime = $input['delivery_time'] ?? '';
                    if (empty($deliveryTime)) {
                        send_json(400, [
                            'success' => false,
                            'message' => 'Delivery time is required'
                        ]);
                    }
                    $result = $orderModel->setDeliveryTime($orderId, $user['user_id'], $deliveryTime);
                    break;
                    
                default:
                    send_json(400, [
                        'success' => false,
                        'message' => 'Invalid action'
                    ]);
            }
            
            if ($result['success']) {
                send_json(200, $result);
            } else {
                send_json(400, $result);
            }
            break;
            
        default:
            send_json(405, [
                'success' => false,
                'message' => 'Method not allowed'
            ]);
    }
} catch (Exception $e) {
    error_log("Order Management API Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    send_json(500, [
        'success' => false,
        'message' => 'Internal server error: ' . $e->getMessage()
    ]);
}

// Clean up output buffer
if (ob_get_length()) {
    ob_end_clean();
}
?>
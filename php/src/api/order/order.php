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
require_once __DIR__ . '/../../models/Order.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

// Log request for debugging
error_log("Order API called - Method: " . $_SERVER['REQUEST_METHOD']);
error_log("Request URI: " . $_SERVER['REQUEST_URI']);
if (!empty($_POST)) {
    error_log("POST data: " . print_r($_POST, true));
}
$input = file_get_contents('php://input');
if (!empty($input)) {
    error_log("Raw input: " . $input);
}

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
        error_log("Order API: Authentication failed");
        error_log("Session data: " . print_r($_SESSION, true));
        sendResponse(401, [
            'success' => false,
            'message' => 'Unauthorized. Silakan login terlebih dahulu.'
        ]);
    }

    // Get current user
    $currentUser = AuthMiddleware::getCurrentUser();
    error_log("Order API: Current user: " . print_r($currentUser, true));
    
    if (!$currentUser || !isset($currentUser['user_id'])) {
        error_log("Order API: Invalid user data");
        sendResponse(401, [
            'success' => false,
            'message' => 'Invalid user session'
        ]);
    }
    
    $userId = $currentUser['user_id'];
    $userRole = $currentUser['role'];
    error_log("Order API: User ID: $userId, Role: $userRole");

    $orderModel = new Order();
    $method = $_SERVER['REQUEST_METHOD'];

    // GET - Retrieve orders
    if ($method === 'GET') {
        // Get specific order by ID
        if (isset($_GET['order_id'])) {
            $orderId = (int)$_GET['order_id'];
            $result = $orderModel->getOrderById($orderId, $userId, $userRole);
            sendResponse($result['success'] ? 200 : 404, $result);
        }

        // Get all orders based on user role
        if ($userRole === 'BUYER') {
            $result = $orderModel->getBuyerOrders($userId);
        } elseif ($userRole === 'SELLER') {
            $result = $orderModel->getSellerOrders($userId);
        } else {
            sendResponse(403, [
                'success' => false,
                'message' => 'Forbidden'
            ]);
        }

        sendResponse($result['success'] ? 200 : 500, $result);
    }

    // POST - Create new order (Buyer only)
    if ($method === 'POST') {
        error_log("Order API: Processing POST request");
        
        if ($userRole !== 'BUYER') {
            error_log("Order API: Access denied - User role: $userRole");
            sendResponse(403, [
                'success' => false,
                'message' => 'Hanya buyer yang dapat membuat order'
            ]);
        }

        // Get JSON data
        $input = file_get_contents('php://input');
        error_log("Order API: Raw input data: " . $input);
        
        $data = json_decode($input, true);
        
        if (!$data) {
            error_log("Order API: Failed to parse JSON, trying POST data");
            $data = $_POST;
        }
        
        error_log("Order API: Parsed data: " . print_r($data, true));

        // Validate input
        if (!isset($data['store_id']) || !isset($data['shipping_address'])) {
            error_log("Order API: Missing required fields - store_id or shipping_address");
            sendResponse(400, [
                'success' => false,
                'message' => 'store_id dan shipping_address harus diisi',
                'received_data' => $data
            ]);
        }

        $storeId = (int)$data['store_id'];
        $shippingAddress = trim($data['shipping_address']);
        
        error_log("Order API: Processing order for store_id: $storeId, buyer_id: $userId");

        if (empty($shippingAddress)) {
            error_log("Order API: Empty shipping address");
            sendResponse(400, [
                'success' => false,
                'message' => 'Alamat pengiriman tidak boleh kosong'
            ]);
        }

        $result = $orderModel->createOrder($userId, $storeId, $shippingAddress);
        error_log("Order API: createOrder result: " . print_r($result, true));
        
        sendResponse($result['success'] ? 201 : 400, $result);
    }

    // PUT - Update order status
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
        if (!isset($data['order_id']) || !isset($data['action'])) {
            sendResponse(400, [
                'success' => false,
                'message' => 'order_id dan action harus diisi'
            ]);
        }

        $orderId = (int)$data['order_id'];
        $action = $data['action'];

        // Buyer actions
        if ($userRole === 'BUYER') {
            if ($action === 'confirm_received') {
                $result = $orderModel->confirmReceived($orderId, $userId);
                sendResponse($result['success'] ? 200 : 400, $result);
            } else {
                sendResponse(400, [
                    'success' => false,
                    'message' => 'Action tidak valid untuk buyer'
                ]);
            }
        }

        // Seller actions
        if ($userRole === 'SELLER') {
            if ($action === 'approve') {
                $result = $orderModel->updateOrderStatus($orderId, $userId, 'approved');
                sendResponse($result['success'] ? 200 : 400, $result);
            } elseif ($action === 'reject') {
                $rejectReason = $data['reject_reason'] ?? null;
                if (empty($rejectReason)) {
                    sendResponse(400, [
                        'success' => false,
                        'message' => 'Alasan penolakan harus diisi'
                    ]);
                }
                $result = $orderModel->updateOrderStatus($orderId, $userId, 'rejected', $rejectReason);
                sendResponse($result['success'] ? 200 : 400, $result);
            } elseif ($action === 'set_delivery') {
                $result = $orderModel->updateOrderStatus($orderId, $userId, 'on_delivery');
                sendResponse($result['success'] ? 200 : 400, $result);
            } else {
                sendResponse(400, [
                    'success' => false,
                    'message' => 'Action tidak valid untuk seller'
                ]);
            }
        }
    }

    // DELETE - Cancel order (Buyer only, only if waiting_approval)
    if ($method === 'DELETE') {
        if ($userRole !== 'BUYER') {
            sendResponse(403, [
                'success' => false,
                'message' => 'Hanya buyer yang dapat membatalkan order'
            ]);
        }

        if (!isset($_GET['order_id'])) {
            sendResponse(400, [
                'success' => false,
                'message' => 'order_id harus diisi'
            ]);
        }

        $orderId = (int)$_GET['order_id'];
        $result = $orderModel->cancelOrder($orderId, $userId);
        sendResponse($result['success'] ? 200 : 400, $result);
    }

    // Method not allowed
    sendResponse(405, [
        'success' => false,
        'message' => 'Method tidak diizinkan'
    ]);

} catch (Exception $e) {
    error_log("Order API error: " . $e->getMessage());
    sendResponse(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan pada server'
    ]);
}

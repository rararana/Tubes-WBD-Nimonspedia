<?php
// src/api/auctions/product-status.php
// Get auction status for products (used in product list)

ini_set('display_errors', 1);
error_reporting(E_ALL);

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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

require_once __DIR__ . '/../../config/database.php';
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

// Only GET allowed
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json(405, [
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}

// Check authentication and seller role
if (!AuthMiddleware::isAuthenticated() || !AuthMiddleware::isSeller()) {
    send_json(401, [
        'success' => false,
        'message' => 'Unauthorized: Must be logged in as seller'
    ]);
}

$currentUser = AuthMiddleware::getCurrentUser();
$sellerId = $currentUser['user_id'];

try {
    $db = Database::getInstance()->getConnection();
    
    // Get all auctions for seller's products
    // Return map of product_id => auction info
    $stmt = $db->prepare("
        SELECT 
            a.auction_id,
            a.product_id,
            a.status,
            a.start_time,
            a.end_time,
            a.current_price,
            a.starting_price,
            a.quantity,
            a.winner_id
        FROM auctions a
        JOIN products p ON a.product_id = p.product_id
        JOIN stores s ON p.store_id = s.store_id
        WHERE s.user_id = ? AND p.deleted_at IS NULL
        ORDER BY a.created_at DESC
    ");
    
    $stmt->execute([$sellerId]);
    $auctions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $productAuctions = [];
    foreach ($auctions as $auction) {
        $productId = $auction['product_id'];
        
        if (!isset($productAuctions[$productId])) {
            $productAuctions[$productId] = [
                'auction_id' => $auction['auction_id'],
                'status' => $auction['status'],
                'start_time' => $auction['start_time'],
                'end_time' => $auction['end_time'],
                'current_price' => $auction['current_price'],
                'starting_price' => $auction['starting_price'],
                'quantity' => $auction['quantity'],
                'winner_id' => $auction['winner_id'],
                'has_active' => in_array($auction['status'], ['scheduled', 'active'])
            ];
        } else {
            $isCurrentActive = in_array($productAuctions[$productId]['status'], ['scheduled', 'active']);
            $isNewActive = in_array($auction['status'], ['scheduled', 'active']);
            
            if (!$isCurrentActive && $isNewActive) {
                $productAuctions[$productId] = [
                    'auction_id' => $auction['auction_id'],
                    'status' => $auction['status'],
                    'start_time' => $auction['start_time'],
                    'end_time' => $auction['end_time'],
                    'current_price' => $auction['current_price'],
                    'starting_price' => $auction['starting_price'],
                    'quantity' => $auction['quantity'],
                    'winner_id' => $auction['winner_id'],
                    'has_active' => true
                ];
            }
        }
    }
    
    send_json(200, [
        'success' => true,
        'data' => $productAuctions
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in product-status: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error in product-status: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

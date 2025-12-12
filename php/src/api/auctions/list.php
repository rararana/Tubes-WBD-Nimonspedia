<?php
// src/api/auctions/list.php
// Get auction list for buyers (active and scheduled auctions)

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
require_once __DIR__ . '/../../models/Auction.php';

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

// Get query parameters
$status = $_GET['status'] ?? 'active'; // 'active' or 'scheduled'
$page = max(1, intval($_GET['page'] ?? 1));
$limit = max(1, min(50, intval($_GET['limit'] ?? 12)));

try {
    $auctionModel = new Auction();
    
    // Use model to get auctions
    $filters = ['status' => $status];
    $result = $auctionModel->list($filters, $page, $limit);
    
    if (!$result['success']) {
        send_json(500, $result);
    }
    
    // Set timezone for conversion
    date_default_timezone_set('Asia/Jakarta');
    
    // Format response - convert UTC timestamps to Asia/Jakarta timezone
    $data = array_map(function($auction) {
        // Convert start_time from UTC to Asia/Jakarta
        $startTime = null;
        if ($auction['start_time']) {
            $dt = new DateTime($auction['start_time'], new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone('Asia/Jakarta'));
            $startTime = $dt->format('c'); // ISO 8601 with timezone
        }
        
        // Convert end_time from UTC to Asia/Jakarta (will be null initially)
        $endTime = null;
        if ($auction['end_time']) {
            $dt = new DateTime($auction['end_time'], new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone('Asia/Jakarta'));
            $endTime = $dt->format('c'); // ISO 8601 with timezone
        }
        
        return [
            'auction_id' => (int)$auction['auction_id'],
            'product_id' => (int)$auction['product_id'],
            'product_name' => $auction['product_name'],
            'product_image_url' => $auction['main_image_path'] ?? null,
            'store_id' => (int)$auction['store_id'],
            'store_name' => $auction['store_name'],
            'status' => $auction['status'],
            'starting_price' => (int)$auction['starting_price'],
            'current_price' => (int)$auction['current_price'],
            'min_increment' => (int)$auction['min_increment'],
            'quantity' => (int)$auction['quantity'],
            'start_time' => $startTime,
            'end_time' => $endTime,
            'seller_username' => $auction['seller_username'],
            'bidder_count' => (int)($auction['bidder_count'] ?? 0)
        ];
    }, $result['auctions']);
    
    // Current server time in Asia/Jakarta
    $serverTime = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
    
    send_json(200, [
        'success' => true,
        'data' => $data,
        'pagination' => $result['pagination'],
        'server_time' => $serverTime->format('c') // ISO 8601 with timezone
    ]);
    
} catch (Exception $e) {
    error_log("Error in auction list: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

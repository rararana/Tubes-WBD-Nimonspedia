<?php
// src/api/auctions/create.php

ini_set('display_errors', 1);
error_reporting(E_ALL);

// CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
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

// Only POST allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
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

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$required = ['product_id', 'start_time', 'end_time', 'quantity', 'min_increment', 'starting_price'];
foreach ($required as $field) {
    if (!isset($data[$field]) || $data[$field] === '') {
        send_json(400, [
            'success' => false,
            'message' => "Field '$field' is required"
        ]);
    }
}

$productId = (int)$data['product_id'];
$startTime = $data['start_time'];
$endTime = $data['end_time'];
$quantity = (int)$data['quantity'];
$minIncrement = (int)$data['min_increment'];
$startingPrice = (int)$data['starting_price'];

// Validate values
if ($quantity <= 0) {
    send_json(400, [
        'success' => false,
        'message' => 'Quantity must be greater than 0'
    ]);
}

if ($minIncrement <= 0) {
    send_json(400, [
        'success' => false,
        'message' => 'Minimum increment must be greater than 0'
    ]);
}

if ($startingPrice <= 0) {
    send_json(400, [
        'success' => false,
        'message' => 'Starting price must be greater than 0'
    ]);
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Anggap aja WIB
// Input format: YYYY-MM-DDTHH:MM from datetime-local
try {
    $startDateTime = new DateTime($startTime, new DateTimeZone('Asia/Jakarta'));
    $endDateTime = new DateTime($endTime, new DateTimeZone('Asia/Jakarta'));
} catch (Exception $e) {
    send_json(400, [
        'success' => false,
        'message' => 'Invalid datetime format'
    ]);
}

// Validate start time is in the future
$now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
if ($startDateTime <= $now) {
    send_json(400, [
        'success' => false,
        'message' => 'Start time must be in the future'
    ]);
}

// Validate end time is after start time
if ($endDateTime <= $startDateTime) {
    send_json(400, [
        'success' => false,
        'message' => 'End time must be after start time'
    ]);
}

// Convert to UTC for database storage
$startDateTime->setTimezone(new DateTimeZone('UTC'));
$endDateTime->setTimezone(new DateTimeZone('UTC'));
$startTimeUTC = $startDateTime->format('Y-m-d H:i:s');
$endTimeUTC = $endDateTime->format('Y-m-d H:i:s');

try {
    $db = Database::getInstance()->getConnection();
    
    // 1. Check if product exists and belongs to seller
    $stmt = $db->prepare("
        SELECT p.product_id, p.stock, p.store_id, s.user_id
        FROM products p
        JOIN stores s ON p.store_id = s.store_id
        WHERE p.product_id = ? AND p.deleted_at IS NULL
    ");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        send_json(404, [
            'success' => false,
            'message' => 'Product not found'
        ]);
    }
    
    if ($product['user_id'] != $sellerId) {
        send_json(403, [
            'success' => false,
            'message' => 'You do not own this product'
        ]);
    }
    
    // 2. Check if quantity exceeds stock
    if ($quantity > $product['stock']) {
        send_json(400, [
            'success' => false,
            'message' => "Quantity exceeds available stock ({$product['stock']})"
        ]);
    }
    
    // 3. Check if product already has active/scheduled auction
    $stmt = $db->prepare("
        SELECT auction_id, status
        FROM auctions
        WHERE product_id = ? AND status IN ('scheduled', 'active')
    ");
    $stmt->execute([$productId]);
    $existingAuction = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existingAuction) {
        send_json(400, [
            'success' => false,
            'message' => 'Product already has an active or scheduled auction'
        ]);
    }
    
    // 4. Create auction
    $stmt = $db->prepare("
        INSERT INTO auctions (
            product_id, starting_price, current_price, 
            min_increment, quantity, start_time, end_time, status, created_at, updated_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'scheduled', NOW(), NOW())
    ");
    
    $stmt->execute([
        $productId,
        $startingPrice,
        $startingPrice, // current_price starts same as starting_price
        $minIncrement,
        $quantity,
        $startTimeUTC,  // Use UTC time
        $endTimeUTC     // Use UTC time
    ]);
    
    $auctionId = $db->lastInsertId();
    
    // Convert times back to WIB for response
    $startDateTime->setTimezone(new DateTimeZone('Asia/Jakarta'));
    $endDateTime->setTimezone(new DateTimeZone('Asia/Jakarta'));
    
    send_json(201, [
        'success' => true,
        'message' => 'Auction created successfully',
        'data' => [
            'auction_id' => $auctionId,
            'product_id' => $productId,
            'starting_price' => $startingPrice,
            'min_increment' => $minIncrement,
            'quantity' => $quantity,
            'start_time' => $startDateTime->format('c'),  // ISO 8601 with timezone
            'end_time' => $endDateTime->format('c'),      // ISO 8601 with timezone
            'status' => 'scheduled'
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in create auction: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error in create auction: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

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
require_once __DIR__ . '/../../models/Auction.php';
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
$required = ['product_id', 'start_time', 'quantity', 'min_increment', 'starting_price'];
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

// Convert to UTC for database storage
$startDateTime->setTimezone(new DateTimeZone('UTC'));
$startTimeUTC = $startDateTime->format('Y-m-d H:i:s');

try {
    $auctionModel = new Auction();
    
    // 1. Verify product ownership
    $product = $auctionModel->verifyProductOwnership($productId, $sellerId);
    
    if (!$product) {
        send_json(404, [
            'success' => false,
            'message' => 'Product not found or you do not own this product'
        ]);
    }
    
    // 2. Check if quantity exceeds stock
    if ($quantity > $product['stock']) {
        send_json(400, [
            'success' => false,
            'message' => "Quantity exceeds available stock ({$product['stock']})"
        ]);
    }
    
    // 3. Check if seller already has any active/scheduled auction
    $existingSellerAuction = $auctionModel->getActiveAuctionBySeller($sellerId);
    
    if ($existingSellerAuction) {
        send_json(400, [
            'success' => false,
            'message' => "You already have an active or scheduled auction for product '{$existingSellerAuction['product_name']}'. Please wait until it completes before creating a new auction."
        ]);
    }
    
    // 4. Double-check if this specific product has active/scheduled auction (redundant but safe)
    $existingProductAuction = $auctionModel->getActiveAuctionByProduct($productId);
    
    if ($existingProductAuction) {
        send_json(400, [
            'success' => false,
            'message' => 'This product already has an active or scheduled auction'
        ]);
    }
    
    // 5. Reserve stock by reducing it
    $db = Database::getInstance()->getConnection();
    $db->beginTransaction();
    
    try {
        // Reduce stock
        $stmt = $db->prepare(
            "UPDATE products SET stock = stock - ?, updated_at = NOW() 
             WHERE product_id = ? AND stock >= ?"
        );
        $stmt->execute([$quantity, $productId, $quantity]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Insufficient stock or product not found');
        }
        
        // Create auction (end_time will be NULL initially)
        $result = $auctionModel->create([
            'product_id' => $productId,
            'starting_price' => $startingPrice,
            'min_increment' => $minIncrement,
            'quantity' => $quantity,
            'start_time' => $startTimeUTC
        ]);
        
        if (!$result['success']) {
            throw new Exception($result['message']);
        }
        
        $db->commit();
        
    } catch (Exception $e) {
        $db->rollBack();
        send_json(500, [
            'success' => false,
            'message' => 'Failed to create auction: ' . $e->getMessage()
        ]);
    }
    
    // Convert time back to WIB for response
    $startDateTime->setTimezone(new DateTimeZone('Asia/Jakarta'));
    
    // Notify WebSocket server about new auction
    $nodeUrl = getenv('NODE_URL') ?: 'http://nimon-node:3000';
    $ch = curl_init("$nodeUrl/api/auction/notify/created");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['auctionId' => $result['data']['auction_id']]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 1); // Don't wait too long
    curl_exec($ch);
    curl_close($ch);
    
    send_json(201, [
        'success' => true,
        'message' => 'Auction created successfully',
        'data' => [
            'auction_id' => $result['auction_id'],
            'product_id' => $productId,
            'starting_price' => $startingPrice,
            'current_price' => $startingPrice,
            'min_increment' => $minIncrement,
            'quantity' => $quantity,
            'start_time' => $startDateTime->format('c'),  // ISO 8601 with timezone
            'end_time' => null,  // Initially null until auction ends
            'status' => 'scheduled'
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error in create auction: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

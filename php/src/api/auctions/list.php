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
$search = $_GET['search'] ?? '';
$cursor = $_GET['cursor'] ?? null;
$limit = 12;

try {
    $db = Database::getInstance()->getConnection();
    
    $where = ["a.status = :status", "p.deleted_at IS NULL"];
    $params = ['status' => $status];
    
    if ($search) {
        $where[] = "(p.product_name ILIKE :search OR s.store_name ILIKE :search)";
        $params['search'] = "%{$search}%";
    }
    
    if ($cursor) {
        $where[] = "a.auction_id < :cursor";
        $params['cursor'] = $cursor;
    }
    
    $whereClause = implode(' AND ', $where);
    
    // Get auctions with product and store info
    $sql = "
        SELECT 
            a.auction_id,
            a.product_id,
            a.status,
            a.starting_price,
            a.current_price,
            a.min_increment,
            a.quantity,
            a.start_time,
            a.end_time,
            a.created_at,
            p.product_name,
            p.main_image_path as product_image_url,
            s.store_id,
            s.store_name,
            COALESCE(COUNT(DISTINCT ab.bidder_id), 0) as bidder_count
        FROM auctions a
        JOIN products p ON a.product_id = p.product_id
        JOIN stores s ON p.store_id = s.store_id
        LEFT JOIN auction_bids ab ON ab.auction_id = a.auction_id
        WHERE {$whereClause}
        GROUP BY 
            a.auction_id,
            a.product_id,
            a.status,
            a.starting_price,
            a.current_price,
            a.min_increment,
            a.quantity,
            a.start_time,
            a.end_time,
            a.created_at,
            p.product_name,
            p.main_image_path,
            s.store_id,
            s.store_name
        ORDER BY a.auction_id DESC
        LIMIT :limit
    ";
    
    $stmt = $db->prepare($sql);
    
    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue(":{$key}", $value);
    }
    // Tambah 1 biar cek next page
    $stmt->bindValue(':limit', $limit + 1, PDO::PARAM_INT);
    
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if there's a next page
    $hasNext = count($results) > $limit;
    if ($hasNext) {
        array_pop($results); // Remove the extra item
    }
    
    // Determine next and previous cursors
    $nextCursor = null;
    $prevCursor = null;
    
    if ($hasNext && count($results) > 0) {
        $nextCursor = $results[count($results) - 1]['auction_id'];
    }
    
    // Set timezone for conversion
    date_default_timezone_set('Asia/Jakarta');
    
    // Format the response - convert UTC timestamps to Asia/Jakarta timezone
    $data = array_map(function($auction) {
        // Convert start_time from UTC to Asia/Jakarta
        $startTime = null;
        if ($auction['start_time']) {
            $dt = new DateTime($auction['start_time'], new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone('Asia/Jakarta'));
            $startTime = $dt->format('c'); // ISO 8601 with timezone
        }
        
        // Convert end_time from UTC to Asia/Jakarta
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
            'product_image_url' => $auction['product_image_url'],
            'store_id' => (int)$auction['store_id'],
            'store_name' => $auction['store_name'],
            'status' => $auction['status'],
            'starting_price' => (int)$auction['starting_price'],
            'current_price' => (int)$auction['current_price'],
            'min_increment' => (int)$auction['min_increment'],
            'quantity' => (int)$auction['quantity'],
            'start_time' => $startTime,
            'end_time' => $endTime,
            'bidder_count' => (int)$auction['bidder_count']
        ];
    }, $results);
    
    // Asia/Jakarta
    $serverTime = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
    
    send_json(200, [
        'success' => true,
        'data' => $data,
        'pagination' => [
            'next_cursor' => $nextCursor,
            'prev_cursor' => $prevCursor
        ],
        'server_time' => $serverTime->format('c') // ISO 8601 with timezone
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in auction list: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error in auction list: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

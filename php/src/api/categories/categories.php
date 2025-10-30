<?php
// src/api/categories/categories.php

// Disable error output to prevent HTML in JSON response
ini_set('display_errors', 0);
error_reporting(0);

// Start output buffering to catch any unwanted output
ob_start();

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

// Helper to send JSON response and exit
function send_json($statusCode, $data) {
    // Clean any output buffer
    if (ob_get_length()) {
        ob_clean();
    }
    
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Check if user is authenticated
if (!AuthMiddleware::isAuthenticated()) {
    send_json(401, [
        'success' => false,
        'message' => 'Unauthorized: User not authenticated'
    ]);
}

// Only allow GET method for retrieving categories
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json(405, [
        'success' => false,
        'message' => 'Method Not Allowed'
    ]);
}

try {
    // Get database connection
    $db = Database::getInstance()->getConnection();
    
    // Debug: Check if categories table has data
    $countSql = "SELECT COUNT(*) as count FROM categories";
    $countStmt = $db->prepare($countSql);
    $countStmt->execute();
    $count = $countStmt->fetch()['count'];
    
    // If no categories, insert some sample data
    if ($count == 0) {
        $insertSql = "INSERT INTO categories (name) VALUES ('Elektronik'), ('Fashion'), ('Makanan & Minuman'), ('Buku & Hobi'), ('Olahraga'), ('Kecantikan')";
        $db->exec($insertSql);
    }
    
    // Fetch all categories
    $sql = "SELECT category_id, name FROM categories ORDER BY name ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    
    $categories = $stmt->fetchAll();
    
    send_json(200, [
        'success' => true,
        'categories' => $categories,
        'debug' => [
            'total_count' => count($categories),
            'was_empty_before' => $count == 0
        ]
    ]);
    
} catch (Exception $e) {
    // Log error for debugging
    error_log("Categories API Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    
    send_json(500, [
        'success' => false,
        'message' => 'Internal server error occurred'
    ]);
}

// End output buffering and exit cleanly
if (ob_get_length()) {
    ob_end_clean();
}
?>
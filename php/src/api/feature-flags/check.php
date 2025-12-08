<?php
// src/api/feature-flags/check.php
// Check if a feature is enabled for current user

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

$feature = $_GET['feature'] ?? '';

if (!$feature) {
    send_json(400, [
        'success' => false,
        'message' => 'Feature name is required'
    ]);
}

try {
    $db = Database::getInstance()->getConnection();
    
    $userId = $_SESSION['user_id'] ?? null;
    
    // Check user-specific feature access first
    if ($userId) {
        $stmt = $db->prepare("
            SELECT is_enabled, reason
            FROM user_feature_access
            WHERE user_id = ? AND feature_name = ?
            ORDER BY updated_at DESC
            LIMIT 1
        ");
        $stmt->execute([$userId, $feature]);
        $userAccess = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($userAccess) {
            send_json(200, [
                'enabled' => (bool)$userAccess['is_enabled'],
                'reason' => $userAccess['reason']
            ]);
        }
    }
    
    // Check global feature access
    $stmt = $db->prepare("
        SELECT is_enabled, reason
        FROM user_feature_access
        WHERE user_id IS NULL AND feature_name = ?
        ORDER BY updated_at DESC
        LIMIT 1
    ");
    $stmt->execute([$feature]);
    $globalAccess = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($globalAccess) {
        send_json(200, [
            'enabled' => (bool)$globalAccess['is_enabled'],
            'reason' => $globalAccess['reason']
        ]);
    }
    
    // Default: feature is enabled
    send_json(200, [
        'enabled' => true,
        'reason' => null
    ]);
    
} catch (PDOException $e) {
    error_log("Database error in feature flag check: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error in feature flag check: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

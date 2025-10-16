<?php
// Include CORS headers
require_once __DIR__ . '/../cors.php';

// Start session
session_start();

// Check if this is a direct browser request (not AJAX)
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Set headers for JSON response
header('Content-Type: application/json');

// Only allow POST method for AJAX requests
if ($isAjax && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed'
    ]);
    exit();
}

try {
    // Clear all session data
    $_SESSION = [];
    
    // Destroy the session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
    
    // For direct browser requests (from navbar link), redirect
    if (!$isAjax) {
        header('Location: /frontend/index.php');
        exit();
    }
    
    // For AJAX requests, return JSON
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Logout berhasil'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan: ' . $e->getMessage()
    ]);
}

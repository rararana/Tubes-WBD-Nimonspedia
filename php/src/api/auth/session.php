<?php
// Include CORS headers
require_once __DIR__ . '/../cors.php';

// Start session
session_start();

// Set headers for JSON response
header('Content-Type: application/json');

// Include required files
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

try {
    if (AuthMiddleware::isAuthenticated()) {
        $user = AuthMiddleware::getCurrentUser();
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'authenticated' => true,
            'user' => $user
        ]);
    } else {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'authenticated' => false
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan: ' . $e->getMessage()
    ]);
}

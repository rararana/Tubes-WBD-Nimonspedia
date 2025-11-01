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
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

// Helper function to send JSON response
function sendResponse($statusCode, $data)
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(405, [
        'success' => false,
        'message' => 'Method Not Allowed'
    ]);
}

try {
    // Check if user is authenticated
    if (!AuthMiddleware::isAuthenticated()) {
        sendResponse(401, [
            'success' => false,
            'message' => 'Unauthorized. Silakan login terlebih dahulu.'
        ]);
    }

    // Get current user
    $currentUser = AuthMiddleware::getCurrentUser();

    // Only buyers can access profile
    if ($currentUser['role'] !== 'BUYER') {
        sendResponse(403, [
            'success' => false,
            'message' => 'Forbidden. Hanya buyer yang dapat mengakses profil.'
        ]);
    }

    $buyerId = $currentUser['user_id'];
    $data = [
        'name' => $_POST['name'] ?? null,
        'address' => $_POST['address'] ?? null
    ];

    $userModel = new User();
    $result = $userModel->updateInfo($buyerId, $data);

    if ($result['success']) {
        if ($data['name'] !== null) {
            $_SESSION['name'] = $data['name'];
        }
        if ($data['address'] !== null) { 
            $_SESSION['address'] = $data['address'];
        }
        
        sendResponse(200, ['success' => true, 'message' => $result['message']]);
    } else {
        sendResponse(500, ['success' => false, 'message' => $result['message']]);
    }
} catch (Exception $e) {
    sendResponse(500, [
        'success' => false,
        'message' => 'Database connection error'
    ]);
}

// End output buffering and exit cleanly
if (ob_get_length()) {
    ob_end_clean();
}
?>
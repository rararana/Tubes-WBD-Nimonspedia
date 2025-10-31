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
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

// Helper function to send JSON response
function sendResponse($statusCode, $data)
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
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

    if (!$currentUser || !isset($currentUser['user_id'])) {
        sendResponse(401, [
            'success' => false,
            'message' => 'Invalid user session'
        ]);
    }

    $method = $_SERVER['REQUEST_METHOD'];

    // GET - Get current balance
    if ($method === 'GET') {
        // Get fresh balance from database instead of session
        require_once __DIR__ . '/../../config/database.php';
        
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT balance FROM users WHERE user_id = :user_id");
            $stmt->bindParam(':user_id', $currentUser['user_id'], PDO::PARAM_INT);
            $stmt->execute();
            
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                sendResponse(404, [
                    'success' => false,
                    'message' => 'User tidak ditemukan'
                ]);
            }
            
            $balance = $user['balance'];
            
            // Update session with fresh balance
            $_SESSION['balance'] = $balance;
            
            sendResponse(200, [
                'success' => true,
                'balance' => $balance,
                'formatted_balance' => 'Rp ' . number_format($balance, 0, ',', '.')
            ]);
        } catch (PDOException $e) {
            error_log("Balance API database error: " . $e->getMessage());
            sendResponse(500, [
                'success' => false,
                'message' => 'Gagal mengambil data balance'
            ]);
        }
    }

    // Method not allowed
    sendResponse(405, [
        'success' => false,
        'message' => 'Method tidak diizinkan'
    ]);

} catch (Exception $e) {
    error_log("Balance API error: " . $e->getMessage());
    sendResponse(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan pada server'
    ]);
}
<?php

// ini_set('display_errors', 1);
// error_reporting(E_ALL);

ob_start();
require_once __DIR__ . '/../cors.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Balance.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

// Cek semua file sudah loaded
if (!class_exists('Database') || !class_exists('Balance') || !class_exists('AuthMiddleware')) {
    send_json(500, [
        'success' => false,
        'message' => 'Server configuration error: one of Database, Balance, or AuthMiddleware not found.'
    ]);
}

function send_json($statusCode, $data) {
    if (ob_get_length()) {
        ob_clean();
    }
    
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Pastikan user merupakan buyer dan sudah authenticated
if (!AuthMiddleware::isAuthenticated() || AuthMiddleware::isSeller()) {
    send_json(401, [
        'success' => false,
        'message' => 'Unauthorized: User not authenticated as buyer'
    ]);
}

// Get current user
$currentUser = AuthMiddleware::getCurrentUser();
if (!$currentUser || !isset($currentUser['user_id'])) {
    send_json(401, [
        'success' => false,
        'message' => 'Invalid user session'
    ]);
}

$userId = $currentUser['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(405, [
        'success' => false,
        'message' => 'Method Not Allowed'
    ]);
}

// Create balance instance
try {
    $balance = new Balance();
} catch (Exception $e) {
    send_json(500, [
        'success' => false,
        'message' => 'Database connection error'
    ]);
}

// Handle POST request (create product)
try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Check if JSON parsing was successful
    if (json_last_error() !== JSON_ERROR_NONE) {
        send_json(400, [
            'success' => false,
            'message' => 'Invalid JSON data'
        ]);
    }
    
    $action = $input['action'] ?? null;
    $amount = $input['amount'] ?? null;

    if (!$action || !$amount) {
        send_json(400, [
            'success' => false,
            'message' => 'Field "action" and "amount" is required'
        ]);
    }

    if (!is_numeric($amount) || $amount <= 0) {
        send_json(400, [
            'success' => false,
            'message' => 'Amount must be numeric and positive'
        ]);
    }

    $amount = (float) $amount;

    switch ($action) {
        case 'topup':
            $result = $balance->addBalance($userId, $amount);
            
            if ($result) {
                // update session
                $_SESSION['balance'] = ($_SESSION['balance'] ?? 0) + $amount;

                send_json(200, [
                    'success' => true,
                    'message' => 'Top-up succeeded',
                    'newBalance' => $_SESSION['balance'],
                    'newBalanceFormatted' => 'Rp ' . number_format($_SESSION['balance'], 0, ',', '.') 
                ]);
            } else {
                send_json(500, [
                    'success' => false,
                    'message' => 'Top-up failed'
                ]);
            }
            break;
        case 'buy':
            $result = $balance->deductBalance($userId, $amount);

            if ($result) {
                // update session
                $_SESSION['balance'] = ($_SESSION['balance'] ?? 0) - $amount;
                
                send_json(200, [
                    'success' => true,
                    'message' => 'Payment succeeded',
                    'newBalance' => $_SESSION['balance']
                ]);
            } else {
                // DB error DB or insufficient balance
                send_json(400, [ 
                    'success' => false,
                    'message' => 'Failed: Insufficient balance'
                ]);
            }
            break;
        default:
            send_json(400, [
                'success' => false,
                'message' => 'Invalid action'
            ]);
            break;
    }
} catch (Exception $e) {
    // Log error
    error_log("Balance API Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    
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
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
        sendResponse(200, [
            'success' => false,
            'message' => 'Unauthorized. Silakan login terlebih dahulu.'
        ]);
    }

    // Get current user
    $currentUser = AuthMiddleware::getCurrentUser();
    $buyerId = $currentUser['user_id'];

    $oldPassword = $_POST['old_password'] ?? null;
    $newPassword = $_POST['new_password'] ?? null;
    $confirmPassword = $_POST['confirm_password'] ?? null;

    // Input validation
    if (!$oldPassword || !$newPassword || !$confirmPassword) {
        sendResponse(200, ['success' => false, 'message' => 'Semua field wajib diisi.']);
    }
    if ($newPassword !== $confirmPassword) {
        sendResponse(200, ['success' => false, 'message' => 'Password baru dan konfirmasi tidak cocok.']);
    }
    if ($oldPassword === $newPassword) {
        sendResponse(200, ['success' => false, 'message' => 'Password baru tidak boleh sama dengan password lama.']);
    }

    $isValid = preg_match('/[a-z]/', $newPassword) &&
               preg_match('/[A-Z]/', $newPassword) &&
               preg_match('/[0-9]/', $newPassword) &&
               preg_match('/[\W_]/', $newPassword) &&
               strlen($newPassword) >= 8;

    if (!$isValid) {
        sendResponse(200, ['success' => false, 'message' => 'Password baru tidak memenuhi kriteria keamanan.']);
    }

    $userModel = new User();

    $user = $userModel->findById($buyerId); 
    if (!$user || !password_verify($oldPassword, $user['password'])) {
        sendResponse(200, [
            'success' => false,
            'message' => 'Password lama Anda salah.'
        ]);
    }

    $result = $userModel->updatePassword($buyerId, $newPassword);

    if ($result['success']) {
        session_regenerate_id(true);
        sendResponse(200, ['success' => true, 'message' => $result['message']]);
    } else {
        sendResponse(500, ['success' => false, 'message' => $result['message']]);
    }
} catch (Exception $e) {
    sendResponse(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan: ' . $e->getMessage()
    ]);
}

// End output buffering and exit cleanly
if (ob_get_length()) {
    ob_end_clean();
}
?>
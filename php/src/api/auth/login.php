<?php
// Include CORS headers
require_once __DIR__ . '/../cors.php';

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper to send JSON response and exit
function send_json($statusCode, $data) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Only allow POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(405, [
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}

// Include dependencies
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/User.php';

try {
    // Get input data
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (empty($email)) {
        send_json(400, [
            'success' => false,
            'message' => 'Email harus diisi'
        ]);
    }

    if (empty($password)) {
        send_json(400, [
            'success' => false,
            'message' => 'Password harus diisi'
        ]);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        send_json(400, [
            'success' => false,
            'message' => 'Format email tidak valid'
        ]);
    }

    // Find user by email
    $userModel = new User();
    $user = $userModel->findByEmail($email);

    if (!$user) {
        send_json(401, [
            'success' => false,
            'message' => 'Email atau password salah'
        ]);
    }

    // Verify password
    if (!password_verify($password, $user['password'])) {
        send_json(401, [
            'success' => false,
            'message' => 'Email atau password salah'
        ]);
    }

    // Set session
    $_SESSION['logged_in'] = true;
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['balance'] = $user['balance'];
    $_SESSION['address'] = $user['address'];
    $_SESSION['login_time'] = time();

    // Determine redirect URL
    $redirectTo = $user['role'] === 'SELLER' 
        ? '/seller-dashboard.php' 
        : '/product-discovery.php';

    // Success response
    send_json(200, [
        'success' => true,
        'message' => 'Login berhasil',
        'user' => [
            'user_id' => $user['user_id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ],
        'redirect' => $redirectTo
    ]);

} catch (Exception $e) {
    error_log("Login error: " . $e->getMessage());
    send_json(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan pada server'
    ]);
}
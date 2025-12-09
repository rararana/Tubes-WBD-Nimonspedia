<?php
require_once __DIR__ . '/../cors.php';
session_start();

header('Content-Type: application/json');

try {
    if (isset($_SESSION['user_id'])) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'authenticated' => true,
            'user' => [
                'user_id' => $_SESSION['user_id'],
                'name' => $_SESSION['name'],
                'email' => $_SESSION['email'],
                'role' => $_SESSION['role'],
                'balance' => $_SESSION['balance'] ?? 0,
                'address' => $_SESSION['address'] ?? ''
            ]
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
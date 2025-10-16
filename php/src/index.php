<?php
// Start session
session_start();

// Include config
require_once __DIR__ . '/config/config.php';

// Get the request URI
$requestUri = $_SERVER['REQUEST_URI'];

// Remove query string
$requestUri = strtok($requestUri, '?');

// Remove leading slash
$requestUri = ltrim($requestUri, '/');

// Define routes
$routes = [
    '' => 'views/home.php',
    'login' => 'views/login.php',
    'register' => 'views/register.php',
];

// Check if route exists
if (array_key_exists($requestUri, $routes)) {
    $file = __DIR__ . '/' . $routes[$requestUri];
    if (file_exists($file)) {
        require_once $file;
    } else {
        http_response_code(404);
        echo "Page not found";
    }
} else {
    // Default response
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Nimonspedia API',
        'version' => '1.0.0'
    ]);
}
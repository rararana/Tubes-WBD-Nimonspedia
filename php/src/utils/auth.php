<?php

/**
 * Authentication utility functions
 */

/**
 * Check if user is authenticated
 */
function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

/**
 * Get current user data
 */
function getCurrentUser() {
    if (!isAuthenticated()) {
        return null;
    }
    
    // Check if balance or address is missing from session (for backward compatibility)
    if (!isset($_SESSION['balance']) || !isset($_SESSION['address'])) {
        refreshUserSession();
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'name' => $_SESSION['name'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role'],
        'balance' => $_SESSION['balance'] ?? 0,
        'address' => $_SESSION['address'] ?? ''
    ];
}

/**
 * Refresh user session data from database
 */
function refreshUserSession() {
    if (!isAuthenticated()) {
        return false;
    }
    
    require_once __DIR__ . '/../models/User.php';
    
    $userModel = new User();
    $user = $userModel->findById($_SESSION['user_id']);
    
    if ($user) {
        $_SESSION['balance'] = $user['balance'];
        $_SESSION['address'] = $user['address'];
        return true;
    }
    
    return false;
}

/**
 * Require authentication - redirect to login if not authenticated
 */
function requireAuth() {
    if (!isAuthenticated()) {
        // Check if headers already sent
        if (headers_sent()) {
            require_once __DIR__ . '/../components/unauthorized.php';
            exit();
        }
        header('Location: /login.php');
        exit();
    }
}

/**
 * Require specific role
 */
function requireRole($role) {
    if (!isAuthenticated()) {
        if (headers_sent()) {
            require_once __DIR__ . '/../components/unauthorized.php';
            exit();
        }
        header('Location: /login.php');
        exit();
    }
    
    if ($_SESSION['role'] !== $role) {
        $userRole = $_SESSION['role'] ?? 'BUYER';
        $redirectUrl = $userRole === 'SELLER' ? '/seller-dashboard.php' : '/product-discovery.php';
        
        if (headers_sent()) {
            $_GET['required_role'] = $role;
            require_once __DIR__ . '/../components/unauthorized.php';
            exit();
        }
        
        echo '<!DOCTYPE html>
<html>
<head>
    <title>Akses Ditolak</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; margin-top: 100px; background: #f8f9fa; }
        .error-container { max-width: 500px; margin: 0 auto; padding: 30px; background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .error-message { color: #e74c3c; font-size: 18px; margin-bottom: 20px; }
        .countdown { font-size: 24px; font-weight: bold; color: #3498db; }
        h2 { color: #2c3e50; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="error-container">
        <h2>Akses Ditolak</h2>
        <p class="error-message">Anda tidak memiliki akses ke halaman ini.</p>
        <p>Anda akan diarahkan kembali dalam <span class="countdown" id="countdown">5</span> detik...</p>
    </div>
    <script>
        let count = 5;
        const countdownElement = document.getElementById("countdown");
        const interval = setInterval(() => {
            count--;
            countdownElement.textContent = count;
            if (count <= 0) {
                clearInterval(interval);
                window.location.href = "' . $redirectUrl . '";
            }
        }, 1000);
    </script>
</body>
</html>';
        exit();
    }
}

/**
 * Redirect if already authenticated
 */
function redirectIfAuthenticated() {
    if (isAuthenticated()) {
        $redirectTo = $_SESSION['role'] === 'SELLER' 
            ? '/seller-dashboard.php' 
            : '/product-discovery.php';
        
        // Check if headers already sent
        if (headers_sent()) {
            // Use JavaScript redirect if headers already sent
            echo "<script>window.location.href = '{$redirectTo}';</script>";
            exit();
        }
        header("Location: $redirectTo");
        exit();
    }
}

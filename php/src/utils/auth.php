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
        // Check if headers already sent
        if (headers_sent()) {
            require_once __DIR__ . '/../components/unauthorized.php';
            exit();
        }
        header('Location: /login.php');
        exit();
    }
    
    if ($_SESSION['role'] !== $role) {
        // Check if headers already sent
        if (headers_sent()) {
            $_GET['required_role'] = $role;
            require_once __DIR__ . '/../components/unauthorized.php';
            exit();
        }
        header('Location: /');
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

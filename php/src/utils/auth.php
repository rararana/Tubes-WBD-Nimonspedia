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
    
    return [
        'user_id' => $_SESSION['user_id'],
        'name' => $_SESSION['name'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role']
    ];
}

/**
 * Require authentication - redirect to login if not authenticated
 */
function requireAuth() {
    if (!isAuthenticated()) {
        header('Location: /frontend/login.php');
        exit();
    }
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireAuth();
    
    if ($_SESSION['role'] !== $role) {
        header('Location: /frontend/index.php');
        exit();
    }
}

/**
 * Redirect if already authenticated
 */
function redirectIfAuthenticated() {
    if (isAuthenticated()) {
        $redirectTo = $_SESSION['role'] === 'SELLER' 
            ? '/frontend/seller-dashboard.php' 
            : '/frontend/buyer-dashboard.php';
        header("Location: $redirectTo");
        exit();
    }
}

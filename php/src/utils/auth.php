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
        header('Location: ../login.php');
        exit();
    }
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireAuth();
    
    if ($_SESSION['role'] !== $role) {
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
            : '/buyer-dashboard.php';
        header("Location: $redirectTo");
        exit();
    }
}

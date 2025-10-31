<?php

class AuthMiddleware {
    /**
     * Check if user is logged in
     */
    public static function isAuthenticated() {
        // Check if session is started
        if (session_status() === PHP_SESSION_NONE) {
            error_log("AuthMiddleware: Session not started");
            return false;
        }
        
        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            error_log("AuthMiddleware: User not logged in. Session data: " . print_r($_SESSION, true));
            return false;
        }
        
        // Check session timeout
        if (isset($_SESSION['login_time'])) {
            $sessionAge = time() - $_SESSION['login_time'];
            if ($sessionAge > SESSION_TIMEOUT) {
                error_log("AuthMiddleware: Session timeout. Age: $sessionAge seconds");
                self::logout();
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Require authentication - redirect if not authenticated
     */
    public static function requireAuth() {
        if (!self::isAuthenticated()) {
            header('Location: /login.php');
            exit();
        }
    }
    
    /**
     * Require specific role
     */
    public static function requireRole($role) {
        self::requireAuth();
        
        if ($_SESSION['role'] !== $role) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Akses ditolak'
            ]);
            exit();
        }
    }
    
    /**
     * Get current user info
     */
    public static function getCurrentUser() {
        if (!self::isAuthenticated()) {
            error_log("AuthMiddleware: getCurrentUser called but user not authenticated");
            return null;
        }
        
        $userData = [
            'user_id' => $_SESSION['user_id'] ?? null,
            'email' => $_SESSION['email'] ?? null,
            'role' => $_SESSION['role'] ?? null,
            'name' => $_SESSION['name'] ?? null,
            'balance' => $_SESSION['balance'] ?? null
        ];
        
        error_log("AuthMiddleware: getCurrentUser returning: " . print_r($userData, true));
        return $userData;
    }

    public static function isSeller() {
        return self::isAuthenticated() && ($_SESSION['role'] === 'SELLER');
    }
    
    /**
     * Logout user
     */
    public static function logout() {
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
}

<?php
// Start session with consistent parameters
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check authentication - buyers can access auction page
require_once $_SERVER['DOCUMENT_ROOT'] . '/utils/auth.php';

// Allow both buyer and seller to view auctions
if (!isAuthenticated()) {
    header('Location: /login.php');
    exit;
}

$pageTitle = 'Lelang';
$pageCSS = [];
$isReactPage = true; // Flag to indicate this is a React SPA page
require_once $_SERVER['DOCUMENT_ROOT'] . '/components/header.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Nimonspedia</title>
    
    <!-- React App will be loaded here -->
    <script type="module" crossorigin src="/client-dist/index.js"></script>
    <link rel="stylesheet" crossorigin href="/client-dist/index.css">
</head>
<body>
    <!-- React root -->
    <div id="root"></div>
    
    <!-- Pass session data to React -->
    <script>
        window.__INITIAL_STATE__ = {
            user: <?php echo json_encode([
                'user_id' => $_SESSION['user_id'] ?? null,
                'email' => $_SESSION['email'] ?? null,
                'role' => $_SESSION['role'] ?? null,
                'name' => $_SESSION['name'] ?? null
            ]); ?>,
            initialPath: '/auction'
        };
    </script>
</body>
</html>

<?php
// No footer needed for React page
?>

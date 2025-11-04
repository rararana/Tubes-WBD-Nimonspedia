<?php
// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/utils/auth.php';

// Redirect if already logged in
redirectIfAuthenticated();

// Initialize variables
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/config/config.php';
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/User.php';

    try {
        // Get input data
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validation
        if (empty($email)) {
            $error = 'Email harus diisi';
        } elseif (empty($password)) {
            $error = 'Password harus diisi';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid';
        } else {
            // Find user by email
            $userModel = new User();
            $user = $userModel->findByEmail($email);

            if (!$user) {
                $error = 'Email atau password salah';
            } elseif (!password_verify($password, $user['password'])) {
                $error = 'Email atau password salah';
            } else {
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

                // Redirect
                header('Location: ' . $redirectTo);
                exit();
            }
        }
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        $error = 'Terjadi kesalahan pada server';
    }
}

$pageTitle = 'Masuk';
$pageCSS = ['auth']; // Load auth page CSS
require_once __DIR__ . '/components/header.php';
?>

<main class="auth-section">
    <!-- Auth Header (Logo) -->
    <div class="auth-header">
        <a href="/" class="auth-brand-link">
            <img src="/images/nimonspedia-logo2.png" alt="Nimonspedia Logo" class="auth-logo">
            <span class="auth-brand-text">nimonspedia</span>
        </a>
    </div>

    <div class="auth-container">
        <div class="auth-card">
            <h2 class="auth-title">Masuk ke Nimonspedia</h2>
            <p class="auth-subtitle">Selamat datang kembali! Silakan masuk ke akun Anda</p>

            <?php if ($error): ?>
                <div class="alert alert-error" style="display: block;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success" style="display: block;">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/login.php" class="auth-form">
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control" 
                        placeholder="nama@example.com"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="password-input-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-control" 
                            placeholder="Masukkan password"
                            required
                        >
                        <button type="button" class="toggle-password" aria-label="Tampilkan password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Masuk
                </button>
            </form>

            <p class="auth-footer">
                Belum punya akun? <a href="/register.php">Daftar</a>
            </p>
        </div>
    </div>
</main>

<?php
$additionalJS = ['/public/js/main.js'];
require_once __DIR__ . '/components/footer.php';
?>
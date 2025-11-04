<?php
$pageTitle = 'Masuk';
$pageCSS = ['auth']; // Load auth page CSS
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/utils/auth.php';

// Redirect if already logged in
redirectIfAuthenticated();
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

            <div id="alert-message" class="alert" style="display: none;"></div>

            <form id="login-form" class="auth-form">
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control" 
                        placeholder="nama@example.com"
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

                <button type="submit" class="btn btn-primary btn-block" id="login-btn">
                    <span class="btn-text">Masuk</span>
                    <span class="btn-loading" style="display: none;">Memproses...</span>
                </button>
            </form>

            <p class="auth-footer">
                Belum punya akun? <a href="/register.php">Daftar</a>
            </p>
        </div>
    </div>
</main>

<?php
$additionalJS = ['/public/js/main.js', '/public/js/login.js'];
require_once __DIR__ . '/components/footer.php';
?>
<?php
$pageTitle = 'Masuk';
$pageCSS = ['auth']; // Load auth page CSS
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/utils/auth.php';

// Redirect if already logged in
redirectIfAuthenticated();
?>

<main class="auth-section">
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
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control" 
                        placeholder="Masukkan password"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="login-btn">
                    <span class="btn-text">Masuk</span>
                    <span class="btn-loading" style="display: none;">⏳ Memproses...</span>
                </button>
            </form>

            <p class="auth-footer">
                Belum punya akun? <a href="/frontend/register.php">Daftar di sini</a>
            </p>
        </div>
    </div>
</main>

<?php
$additionalJS = ['/frontend/js/main.js', '/frontend/js/login.js'];
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/footer.php';
?>
<?php
$pageTitle = 'Daftar';
$pageCSS = ['auth', 'register']; // Load auth and register page CSS
$useQuill = true; // Load Quill.js for rich text editor
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/utils/auth.php';

// Redirect if already logged in
redirectIfAuthenticated();
?>

<main class="auth-section">
    <div class="auth-container">
        <div class="auth-card auth-card-wide">
            <h2 class="auth-title">Daftar Akun Baru</h2>
            <p class="auth-subtitle">Bergabunglah dengan Nimonspedia dan mulai jual beli sekarang!</p>

            <div id="alert-message" class="alert" style="display: none;"></div>

            <!-- Role Selection -->
            <div class="role-selection">
                <label class="role-option">
                    <input type="radio" name="role" value="BUYER" checked>
                    <div class="role-card">
                        <div class="role-icon">🛒</div>
                        <h3>Buyer</h3>
                        <p>Saya ingin berbelanja</p>
                    </div>
                </label>
                <label class="role-option">
                    <input type="radio" name="role" value="SELLER">
                    <div class="role-card">
                        <div class="role-icon">🏪</div>
                        <h3>Seller</h3>
                        <p>Saya ingin berjualan</p>
                    </div>
                </label>
            </div>

            <form id="register-form" class="auth-form" enctype="multipart/form-data">
                <!-- Basic Information -->
                <div class="form-section">
                    <h3 class="form-section-title">Informasi Personal</h3>
                    
                    <div class="form-group">
                        <label for="name" class="form-label">Nama Lengkap *</label>
                        <input 
                            type="text" 
                            id="name" 
                            name="name" 
                            class="form-control" 
                            placeholder="Masukkan nama lengkap"
                            required
                            minlength="3"
                        >
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Email *</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control" 
                            placeholder="nama@example.com"
                            required
                        >
                        <small class="form-text">Email harus unik dan valid</small>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="password" class="form-label">Password *</label>
                            <div class="password-input-wrapper">
                                <input 
                                    type="password" 
                                    id="password" 
                                    name="password" 
                                    class="form-control" 
                                    placeholder="Masukkan password"
                                    required
                                    minlength="8"
                                >
                            </div>
                            <div class="password-strength" id="password-strength"></div>
                            <small class="form-text">Min. 8 karakter, huruf besar, huruf kecil, angka, dan simbol</small>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password" class="form-label">Konfirmasi Password *</label>
                            <div class="password-input-wrapper">
                                <input 
                                    type="password" 
                                    id="confirm_password" 
                                    name="confirm_password" 
                                    class="form-control" 
                                    placeholder="Ulangi password"
                                    required
                                >
                            </div>
                            <div id="password-match-message" class="form-text"></div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address" class="form-label">Alamat *</label>
                        <textarea 
                            id="address" 
                            name="address" 
                            class="form-control" 
                            placeholder="Masukkan alamat lengkap"
                            rows="3"
                            required
                            minlength="10"
                        ></textarea>
                        <small class="form-text">Minimal 10 karakter</small>
                    </div>
                </div>

                <!-- Seller-Specific Fields -->
                <div id="seller-fields" class="form-section" style="display: none;">
                    <h3 class="form-section-title">Informasi Toko</h3>
                    
                    <div class="form-group">
                        <label for="store_name" class="form-label">Nama Toko *</label>
                        <input 
                            type="text" 
                            id="store_name" 
                            name="store_name" 
                            class="form-control" 
                            placeholder="Masukkan nama toko"
                            maxlength="100"
                        >
                        <small class="form-text">Maksimal 100 karakter</small>
                    </div>

                    <div class="form-group">
                        <label for="store_description" class="form-label">Deskripsi Toko *</label>
                        <div id="quill-editor" style="height: 200px;"></div>
                        <input type="hidden" id="store_description" name="store_description">
                        <small class="form-text">Gunakan rich text editor untuk mendeskripsikan toko Anda</small>
                    </div>

                    <div class="form-group">
                        <label for="store_logo" class="form-label">Logo Toko</label>
                        <div class="file-upload-wrapper">
                            <input 
                                type="file" 
                                id="store_logo" 
                                name="store_logo" 
                                class="file-input" 
                                accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
                            >
                            <label for="store_logo" class="file-label">
                                <span class="file-icon">📁</span>
                                <span class="file-text">Pilih file gambar</span>
                            </label>
                        </div>
                        <div id="image-preview" class="image-preview"></div>
                        <small class="form-text">Format: JPG, PNG, GIF, WebP. Maksimal 5MB</small>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block" id="register-btn">
                    <span class="btn-text">Daftar</span>
                    <span class="btn-loading" style="display: none;">⏳ Mendaftar...</span>
                </button>
            </form>

            <p class="auth-footer">
                Sudah punya akun? <a href="/frontend/login.php">Masuk di sini</a>
            </p>
        </div>
    </div>
</main>

<?php
$additionalJS = [
    'https://cdn.quilljs.com/1.3.6/quill.min.js',
    '/frontend/js/register.js'
];
require_once $_SERVER['DOCUMENT_ROOT'] . '/php/src/components/footer.php';
?>

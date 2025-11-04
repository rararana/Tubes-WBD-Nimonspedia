<?php
// Start output buffering to prevent "headers already sent" errors
ob_start();

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/utils/auth.php';
require_once __DIR__ . '/utils/HtmlSanitizer.php';

// Redirect if already logged in
redirectIfAuthenticated();

// Initialize variables
$error = '';
$success = '';
$formData = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/config/config.php';
    require_once __DIR__ . '/config/database.php';
    require_once __DIR__ . '/models/User.php';
    require_once __DIR__ . '/models/Store.php';

    try {
        // Get form data
        $formData = $_POST;
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $address = trim($_POST['address'] ?? '');
        $role = strtoupper(trim($_POST['role'] ?? 'BUYER'));

        // Basic validations
        if (empty($name) || empty($email) || empty($password) || empty($confirmPassword) || empty($address)) {
            $error = 'Semua field wajib harus diisi';
        } elseif (strlen($name) < 3) {
            $error = 'Nama harus minimal 3 karakter';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Format email tidak valid';
        } elseif (strlen($password) < 8) {
            $error = 'Password harus minimal 8 karakter';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            $error = 'Password harus mengandung huruf besar';
        } elseif (!preg_match('/[a-z]/', $password)) {
            $error = 'Password harus mengandung huruf kecil';
        } elseif (!preg_match('/[0-9]/', $password)) {
            $error = 'Password harus mengandung angka';
        } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $error = 'Password harus mengandung simbol';
        } elseif ($password !== $confirmPassword) {
            $error = 'Password dan konfirmasi password tidak cocok';
        } elseif (strlen($address) < 10) {
            $error = 'Alamat harus minimal 10 karakter';
        } elseif (!in_array($role, ['BUYER', 'SELLER'])) {
            $error = 'Role tidak valid';
        } else {
            // Seller-specific validation
            if ($role === 'SELLER') {
                $storeName = trim($_POST['store_name'] ?? '');
                $storeDescription = trim($_POST['store_description'] ?? '');

                // Sanitize HTML description
                $storeDescription = HtmlSanitizer::sanitizeForStorage($storeDescription);

                if (empty($storeName)) {
                    $error = 'Nama toko harus diisi';
                } elseif (strlen($storeName) < 3) {
                    $error = 'Nama toko minimal 3 karakter';
                } elseif (strlen($storeName) > 100) {
                    $error = 'Nama toko maksimal 100 karakter';
                } elseif (empty($storeDescription) || strlen(strip_tags($storeDescription)) < 10) {
                    $error = 'Deskripsi toko minimal 10 karakter';
                }
            }

            // If no errors, proceed with registration
            if (empty($error)) {
                // Handle file upload for seller logo
                $storeLogoPath = null;
                if ($role === 'SELLER' && isset($_FILES['store_logo']) && $_FILES['store_logo']['error'] === UPLOAD_ERR_OK) {
                    $file = $_FILES['store_logo'];
                    
                    // Validate file type
                    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                    $fileType = mime_content_type($file['tmp_name']);
                    
                    if (!in_array($fileType, $allowedTypes)) {
                        $error = 'Format file harus gambar (JPEG, PNG, GIF, WEBP)';
                    } elseif ($file['size'] > 5 * 1024 * 1024) {
                        $error = 'Ukuran file maksimal 5MB';
                    } else {
                        // Generate secure filename
                        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                        $filename = 'store_' . uniqid() . '_' . time() . '.' . $extension;
                        
                        // Create upload directory if not exists
                        $uploadDir = __DIR__ . '/../public/images/stores/';
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        
                        $uploadPath = $uploadDir . $filename;
                        
                        // Move uploaded file
                        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                            $storeLogoPath = '/images/stores/' . $filename;
                        } else {
                            $error = 'Gagal mengupload logo toko';
                        }
                    }
                }

                // If no file upload errors, proceed with database operations
                if (empty($error)) {
                    $db = Database::getInstance()->getConnection();
                    $db->beginTransaction();

                    try {
                        // Create user
                        $userModel = new User();
                        $userResult = $userModel->create($email, $password, $role, $name, $address);
                        
                        if (!$userResult['success']) {
                            $db->rollBack();
                            $error = $userResult['message'];
                        } else {
                            $user = $userResult['user'];
                            
                            // If seller, create store
                            if ($role === 'SELLER') {
                                $storeModel = new Store();
                                $storeResult = $storeModel->create(
                                    $user['user_id'],
                                    $storeName,
                                    $storeDescription,
                                    $storeLogoPath
                                );
                                
                                if (!$storeResult['success']) {
                                    $db->rollBack();
                                    // Delete uploaded file if store creation failed
                                    if ($storeLogoPath && file_exists(__DIR__ . '/../public' . $storeLogoPath)) {
                                        unlink(__DIR__ . '/../public' . $storeLogoPath);
                                    }
                                    $error = $storeResult['message'];
                                }
                            }
                            
                            // Commit transaction if everything is successful
                            if (empty($error)) {
                                $db->commit();
                                
                                // Set session
                                $_SESSION['logged_in'] = true;
                                $_SESSION['user_id'] = $user['user_id'];
                                $_SESSION['name'] = $user['name'];
                                $_SESSION['email'] = $user['email'];
                                $_SESSION['role'] = $user['role'];
                                $_SESSION['balance'] = $user['balance'] ?? 0;
                                $_SESSION['address'] = $user['address'];
                                $_SESSION['login_time'] = time();

                                // Redirect based on role
                                $redirectTo = $role === 'SELLER' 
                                    ? '/seller-dashboard.php' 
                                    : '/product-discovery.php';

                                header('Location: ' . $redirectTo);
                                exit();
                            }
                        }
                    } catch (Exception $e) {
                        $db->rollBack();
                        // Delete uploaded file if transaction failed
                        if ($storeLogoPath && file_exists(__DIR__ . '/../public' . $storeLogoPath)) {
                            unlink(__DIR__ . '/../public' . $storeLogoPath);
                        }
                        error_log("Registration error: " . $e->getMessage());
                        $error = 'Terjadi kesalahan pada server';
                    }
                }
            }
        }
    } catch (Exception $e) {
        error_log("Registration error: " . $e->getMessage());
        $error = 'Terjadi kesalahan pada server';
    }
}

$pageTitle = 'Daftar';
$pageCSS = ['auth', 'register']; // Load auth and register page CSS
$useQuill = true; // Load Quill.js for rich text editor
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
            <h2 class="auth-title">Daftar Akun Baru</h2>
            <p class="auth-subtitle">Bergabunglah dengan Nimonspedia dan mulai jual beli sekarang!</p>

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

            <!-- Role Selection -->
            <div class="role-selection">
                <label class="role-option">
                    <input type="radio" name="role_display" value="BUYER" <?= empty($formData['role']) || $formData['role'] === 'BUYER' ? 'checked' : '' ?>>
                    <div class="role-card">
                        <div class="role-icon">🛒</div>
                        <h3>Buyer</h3>
                        <p>Saya ingin berbelanja</p>
                    </div>
                </label>
                <label class="role-option">
                    <input type="radio" name="role_display" value="SELLER" <?= !empty($formData['role']) && $formData['role'] === 'SELLER' ? 'checked' : '' ?>>
                    <div class="role-card">
                        <div class="role-icon">🏪</div>
                        <h3>Seller</h3>
                        <p>Saya ingin berjualan</p>
                    </div>
                </label>
            </div>

            <form method="POST" action="/register.php" class="auth-form" enctype="multipart/form-data">
                <input type="hidden" name="role" id="role" value="<?= htmlspecialchars($formData['role'] ?? 'BUYER') ?>">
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
                            value="<?= htmlspecialchars($formData['name'] ?? '') ?>"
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
                            value="<?= htmlspecialchars($formData['email'] ?? '') ?>"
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
                                <button type="button" class="toggle-password" aria-label="Tampilkan password">
                                    <i class="fas fa-eye"></i>
                                </button>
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
                                <button type="button" class="toggle-password" aria-label="Tampilkan password">
                                    <i class="fas fa-eye"></i>
                                </button>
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
                        ><?= htmlspecialchars($formData['address'] ?? '') ?></textarea>
                        <small class="form-text">Minimal 10 karakter</small>
                    </div>
                </div>

                <!-- Seller-Specific Fields -->
                <div id="seller-fields" class="form-section" style="display: <?= !empty($formData['role']) && $formData['role'] === 'SELLER' ? 'block' : 'none' ?>;">
                    <h3 class="form-section-title">Informasi Toko</h3>
                    
                    <div class="form-group">
                        <label for="store_name" class="form-label">Nama Toko *</label>
                        <input 
                            type="text" 
                            id="store_name" 
                            name="store_name" 
                            class="form-control" 
                            placeholder="Masukkan nama toko"
                            value="<?= htmlspecialchars($formData['store_name'] ?? '') ?>"
                            maxlength="100"
                        >
                        <small class="form-text">Maksimal 100 karakter</small>
                    </div>

                    <div class="form-group">
                        <label for="store_description" class="form-label">Deskripsi Toko *</label>
                        <div id="quill-editor" class="quill-editor"></div>
                        <input type="hidden" id="store_description" name="store_description" value="<?= htmlspecialchars($formData['store_description'] ?? '') ?>">
                        <small class="form-text">Minimal 10 karakter. Gunakan editor untuk format teks.</small>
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
                                <span class="file-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-upload"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                </span>
                                <span class="file-text">Pilih file gambar</span>
                            </label>
                        </div>
                        <div id="image-preview" class="image-preview"></div>
                        <small class="form-text">Format: JPG, PNG, GIF, WebP. Maksimal 5MB</small>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    Daftar
                </button>
            </form>

            <p class="auth-footer">
                Sudah punya akun? <a href="/login.php">Masuk</a>
            </p>
        </div>
    </div>
</main>

<?php
$additionalCSS = ['https://cdn.quilljs.com/1.3.6/quill.snow.css'];
$additionalJS = [
    'https://cdn.quilljs.com/1.3.6/quill.min.js',
    '/public/js/register.js'
];
require_once __DIR__ . '/components/footer.php';
?>

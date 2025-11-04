<?php
ob_start();
// Include CORS headers
require_once __DIR__ . '/../cors.php';

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Helper to send JSON response and exit
function send_json($statusCode, $data) {
    ob_clean();
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// Only allow POST method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(405, [
        'success' => false,
        'message' => 'Method not allowed'
    ]);
}

// Include dependencies
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Store.php';

try {
    // Check if multipart form data (file upload)
    $isMultipart = isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'multipart/form-data') !== false;
    
    if ($isMultipart) {
        // Handle multipart form data (with file upload)
        $data = $_POST;
    } else {
        // Handle JSON input
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (!$data) {
            send_json(400, [
                'success' => false,
                'message' => 'Invalid request body'
            ]);
        }
    }

    // Required fields for all users
    $requiredFields = ['name', 'email', 'password', 'address', 'role'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            send_json(400, [
                'success' => false,
                'message' => "Field '$field' harus diisi"
            ]);
        }
    }

    $name = trim($data['name']);
    $email = trim($data['email']);
    $password = $data['password'];
    $address = trim($data['address']);
    $role = strtoupper(trim($data['role']));

    // Basic validations
    if (strlen($name) < 3) {
        send_json(400, ['success' => false, 'message' => 'Nama harus minimal 3 karakter']);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        send_json(400, ['success' => false, 'message' => 'Format email tidak valid']);
    }

    // Enhanced password validation
    if (strlen($password) < 8) {
        send_json(400, ['success' => false, 'message' => 'Password harus minimal 8 karakter']);
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        send_json(400, ['success' => false, 'message' => 'Password harus mengandung huruf besar']);
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        send_json(400, ['success' => false, 'message' => 'Password harus mengandung huruf kecil']);
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        send_json(400, ['success' => false, 'message' => 'Password harus mengandung angka']);
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        send_json(400, ['success' => false, 'message' => 'Password harus mengandung simbol']);
    }

    if (strlen($address) < 10) {
        send_json(400, ['success' => false, 'message' => 'Alamat harus minimal 10 karakter']);
    }

    if (!in_array($role, ['BUYER', 'SELLER'])) {
        send_json(400, ['success' => false, 'message' => 'Role tidak valid']);
    }

    // Additional validation for SELLER
    if ($role === 'SELLER') {
        if (empty($data['store_name'])) {
            send_json(400, ['success' => false, 'message' => 'Nama toko harus diisi']);
        }
        
        if (empty($data['store_description'])) {
            send_json(400, ['success' => false, 'message' => 'Deskripsi toko harus diisi']);
        }
        
        $storeName = trim($data['store_name']);
        $storeDescription = trim($data['store_description']);
        
        if (strlen($storeName) > 100) {
            send_json(400, ['success' => false, 'message' => 'Nama toko maksimal 100 karakter']);
        }
        
        if (strlen($storeName) < 3) {
            send_json(400, ['success' => false, 'message' => 'Nama toko minimal 3 karakter']);
        }
        
        // Strip HTML tags from description to get plain text length
        $storeDescriptionPlainText = trim(strip_tags($storeDescription));
        if (strlen($storeDescriptionPlainText) < 10) {
            send_json(400, ['success' => false, 'message' => 'Deskripsi toko minimal 10 karakter (tanpa format)']);
        }
    }

    // Handle file upload for seller logo
    $storeLogoPath = null;
    if ($role === 'SELLER' && $isMultipart && isset($_FILES['store_logo']) && $_FILES['store_logo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['store_logo'];
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (!in_array($fileType, $allowedTypes)) {
            send_json(400, ['success' => false, 'message' => 'Format file harus gambar (JPEG, PNG, GIF, WEBP)']);
        }
        
        // Validate file size (max 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            send_json(400, ['success' => false, 'message' => 'Ukuran file maksimal 5MB']);
        }
        
        // Generate secure filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'store_' . uniqid() . '_' . time() . '.' . $extension;
        
        // Create upload directory if not exists
        $uploadDir = __DIR__ . '/../../../public/images/stores/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $uploadPath = $uploadDir . $filename;
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            $storeLogoPath = '/public/images/stores/' . $filename;
        } else {
            send_json(500, ['success' => false, 'message' => 'Gagal mengupload logo toko']);
        }
    }

    // Start database transaction
    $db = Database::getInstance()->getConnection();
    $db->beginTransaction();

    try {
        // Create user
        $userModel = new User();
        $userResult = $userModel->create($email, $password, $role, $name, $address);
        
        if (!$userResult['success']) {
            $db->rollBack();
            send_json(400, $userResult);
        }
        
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
                if ($storeLogoPath && file_exists(__DIR__ . '/../../../../' . $storeLogoPath)) {
                    unlink(__DIR__ . '/../../../../' . $storeLogoPath);
                }
                send_json(400, $storeResult);
            }
            
            $user['store'] = $storeResult['store'];
        }
        
        // Commit transaction
        $db->commit();
        
        // Start session and set user data
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $_SESSION['logged_in'] = true;
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['login_time'] = time();
        
        send_json(201, [
            'success' => true,
            'message' => 'Registrasi berhasil',
            'user' => $user,
            'role' => $user['role']
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        // Delete uploaded file if transaction failed
        if ($storeLogoPath && file_exists(__DIR__ . '/../../../../' . $storeLogoPath)) {
            unlink(__DIR__ . '/../../../../' . $storeLogoPath);
        }
        throw $e;
    }

} catch (Exception $e) {
    send_json(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan server',
        'error' => $e->getMessage()
    ]);
}

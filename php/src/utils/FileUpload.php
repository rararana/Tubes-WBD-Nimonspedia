<?php

class FileUpload {
    
    private static $uploadDir = '/images/products/';
    private static $maxFileSize = 2 * 1024 * 1024; // 2MB
    private static $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
    private static $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * Handle file upload
     */
    public function handleImageUpload($file, $directory = 'products') {
        try {
            // Set upload directory based on type
            $uploadDir = '/images/' . $directory . '/';
            
            // Check if file was uploaded
            if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
                return [
                    'success' => false,
                    'message' => 'File upload error: ' . $this->getUploadErrorMessage($file['error'] ?? UPLOAD_ERR_NO_FILE)
                ];
            }

            // Validate file size
            if ($file['size'] > self::$maxFileSize) {
                return [
                    'success' => false,
                    'message' => 'File terlalu besar. Maksimal 2MB.'
                ];
            }

            // Validate file type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, self::$allowedTypes)) {
                return [
                    'success' => false,
                    'message' => 'Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WebP.'
                ];
            }

            // Validate file extension
            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, self::$allowedExtensions)) {
                return [
                    'success' => false,
                    'message' => 'Ekstensi file tidak didukung.'
                ];
            }

            // Create upload directory
            $uploadPath = dirname($_SERVER['DOCUMENT_ROOT']) . '/public' . $uploadDir;
            if (!is_dir($uploadPath)) {
                if (!mkdir($uploadPath, 0755, true)) {
                    return [
                        'success' => false,
                        'message' => 'Gagal membuat direktori upload.'
                    ];
                }
            }

            $filename = $this->generateUniqueFilename($extension, $directory);
            $filePath = $uploadPath . $filename;

            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filePath)) {
                return [
                    'success' => false,
                    'message' => 'Gagal menyimpan file.'
                ];
            }

            return [
                'success' => true,
                'path' => $uploadDir . $filename,
                'filename' => $filename
            ];

        } catch (Exception $e) {
            error_log('File upload error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengupload file.'
            ];
        }
    }

    /**
     * Delete uploaded file
     */
    public static function deleteFile($filePath) {
        if (empty($filePath)) {
            return true;
        }

        $fullPath = dirname($_SERVER['DOCUMENT_ROOT']) . '/public' . $filePath;
        
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }

        return true;
    }

    /**
     * Generate unique filename
     */
    private function generateUniqueFilename($extension, $directory = 'products') {
        $prefix = $directory === 'stores' ? 'store_logo_' : 'product_';
        return uniqid($prefix) . '_' . time() . '.' . $extension;
    }

    /**
     * Get upload error message
     */
    private function getUploadErrorMessage($errorCode) {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'File terlalu besar.';
            case UPLOAD_ERR_PARTIAL:
                return 'File tidak terupload sempurna.';
            case UPLOAD_ERR_NO_FILE:
                return 'Tidak ada file yang diupload.';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Direktori temporary tidak ditemukan.';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Gagal menulis file.';
            case UPLOAD_ERR_EXTENSION:
                return 'Upload dihentikan oleh ekstensi.';
            default:
                return 'Error tidak diketahui.';
        }
    }

    /**
     * Get file URL
     */
    public static function getFileUrl($filePath) {
        if (empty($filePath)) {
            return null;
        }

        if (filter_var($filePath, FILTER_VALIDATE_URL)) {
            return $filePath;
        }

        return $filePath;
    }
}
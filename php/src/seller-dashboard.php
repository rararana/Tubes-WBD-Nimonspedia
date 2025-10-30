<?php
$pageTitle = 'Dashboard Seller';
$pageCSS = ['dashboard'];

require_once $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/components/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/utils/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/models/Store.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/models/Product.php';

// Require seller authentication
requireRole('SELLER');

$user = getCurrentUser();
$storeModel = new Store();
$store = $storeModel->getStoreForOwner($user['user_id']);

// Get total products for this store
$totalProducts = 0;
if ($store) {
    $productModel = new Product();
    $totalProducts = $productModel->getProductCountByStoreId($store['store_id']);
}
?>

<main>
    <div class="container">
        <div class="dashboard-header">
            <h1>Dashboard Seller</h1>
            <p>Selamat datang, <strong><?= htmlspecialchars($user['name']) ?></strong>!</p>
        </div>

        <!-- Store Information Section -->
        <div class="store-section">
            <div class="store-header">
                <h2>🏪 Informasi Toko</h2>
                <button id="editStoreBtn" class="btn btn-secondary">Edit Toko</button>
            </div>
            
            <div class="store-info" id="storeInfo">
                <?php if ($store): ?>
                    <div class="store-display">
                        <div class="store-logo">
                            <?php if ($store['store_logo_path']): ?>
                                <img src="<?= htmlspecialchars($store['store_logo_path']) ?>" alt="Logo Toko" class="logo-img">
                            <?php else: ?>
                                <div class="no-logo">
                                    <i class="fas fa-store"></i>
                                    <span>Tidak ada logo</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="store-details">
                            <h3><?= htmlspecialchars($store['store_name']) ?></h3>
                            <p class="store-description"><?= nl2br(htmlspecialchars($store['store_description'])) ?></p>
                            <div class="store-meta">
                                <span class="store-balance">💰 Total Penjualan: Rp <?= number_format($store['balance'], 0, ',', '.') ?></span>
                                <span class="store-created">📅 Dibuat: <?= date('d M Y', strtotime($store['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="no-store">
                        <p>Anda belum memiliki toko. Hubungi administrator untuk membuat toko.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Store Edit Form -->
            <div class="store-form" id="storeForm" style="display: none;">
                <form id="editStoreForm">
                    <div class="form-group">
                        <label for="store_name">Nama Toko *</label>
                        <input type="text" id="store_name" name="store_name" class="form-input" required maxlength="100"
                               value="<?= $store ? htmlspecialchars($store['store_name']) : '' ?>">
                        <div class="input-info">
                            <small>Nama toko harus unik dan tidak bisa sama dengan toko lain</small>
                        </div>
                        <div class="error-message" id="store_name_error"></div>
                    </div>

                    <div class="form-group">
                        <label for="store_description">Deskripsi Toko *</label>
                        <textarea id="store_description" name="store_description" class="form-input" required 
                                  rows="4" maxlength="500"><?= $store ? htmlspecialchars($store['store_description']) : '' ?></textarea>
                        <div class="input-info">
                            <small>Ceritakan tentang toko Anda (maksimal 500 karakter)</small>
                        </div>
                        <div class="error-message" id="store_description_error"></div>
                    </div>

                    <div class="form-group">
                        <label for="store_logo">Logo Toko</label>
                        <div class="file-upload-container">
                            <input type="file" id="store_logo" name="store_logo" class="file-input" 
                                   accept="image/jpeg,image/jpg,image/png,image/webp">
                            <label for="store_logo" class="file-upload-label">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <span class="file-upload-text">Pilih logo toko atau drag & drop</span>
                            </label>
                            <div class="file-upload-preview" id="logoPreview" style="display: none;">
                                <img id="previewLogoImg" src="" alt="Preview">
                                <button type="button" class="remove-image" id="removeLogo">&times;</button>
                            </div>
                        </div>
                        <div class="input-info">
                            <small>Format: JPG, JPEG, PNG, WebP. Maksimal 2MB. Ukuran yang disarankan: 200x200px</small>
                        </div>
                        <div class="error-message" id="store_logo_error"></div>
                    </div>

                    <div class="form-actions">
                        <button type="button" id="cancelEditBtn" class="btn btn-secondary">Batal</button>
                        <button type="submit" id="saveStoreBtn" class="btn btn-primary">
                            <span id="save-text">Simpan Perubahan</span>
                            <span class="spinner" id="save-spinner" style="display: none;"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-info">
                    <h3>Total Produk</h3>
                    <p class="stat-value"><?= $totalProducts ?> produk</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🛍️</div>
                <div class="stat-info">
                    <h3>Pesanan Baru</h3>
                    <p class="stat-value">0 pesanan</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-info">
                    <h3>Total Penjualan</h3>
                    <p class="stat-value">Rp <?= $store ? number_format($store['balance'], 0, ',', '.') : '0' ?></p>
                </div>
            </div>
        </div>

        <div class="dashboard-content">
            <div class="dashboard-card">
                <h2>📦 Produk</h2>
                <p>Tambah, edit, dan kelola produk yang Anda jual</p>
                <a href="/products.php" class="btn btn-primary">Kelola Produk</a>
            </div>

            <div class="dashboard-card">
                <h2>🛍️ Pesanan</h2>
                <p>Lihat dan proses pesanan dari pembeli</p>
                <a href="/orders.php" class="btn btn-primary">Lihat Pesanan</a>
            </div>

            <div class="dashboard-card">
                <h2>📊 Laporan Penjualan</h2>
                <p>Analisis performa penjualan toko Anda</p>
                <a href="/reports.php" class="btn btn-primary">Lihat Laporan</a>
            </div>
        </div>
    </div>

    <!-- Message Container -->
    <div id="messageContainer" class="message-container"></div>
</main>

<style>
/* Store Section */
.store-section {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    margin-bottom: 30px;
    overflow: hidden;
}

.store-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    border-bottom: 1px solid #eee;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.store-header h2 {
    margin: 0;
    font-size: 24px;
    font-weight: 600;
}

.store-info {
    padding: 25px;
}

.store-display {
    display: flex;
    gap: 20px;
    align-items: flex-start;
}

.store-logo {
    flex-shrink: 0;
    width: 120px;
    height: 120px;
    border-radius: 12px;
    overflow: hidden;
    border: 3px solid #f1f3f4;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8f9fa;
}

.logo-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.no-logo {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    color: #9aa0a6;
    text-align: center;
    font-size: 14px;
}

.no-logo i {
    font-size: 32px;
}

.store-details {
    flex: 1;
}

.store-details h3 {
    margin: 0 0 12px 0;
    font-size: 28px;
    font-weight: 700;
    color: #202124;
}

.store-description {
    margin: 0 0 16px 0;
    font-size: 16px;
    line-height: 1.6;
    color: #5f6368;
}

.store-meta {
    display: flex;
    gap: 24px;
    flex-wrap: wrap;
}

.store-meta span {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    color: #5f6368;
    background: #f8f9fa;
    padding: 8px 12px;
    border-radius: 20px;
}

.store-balance {
    color: #137333 !important;
    background: #e8f5e8 !important;
}

.no-store {
    text-align: center;
    padding: 40px;
    color: #5f6368;
}

/* Store Form */
.store-form {
    padding: 25px;
    border-top: 1px solid #eee;
    background: #fafbfc;
}

.form-group {
    margin-bottom: 24px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #202124;
    font-size: 14px;
}

.form-input {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e8eaed;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.2s ease;
    font-family: inherit;
}

.form-input:focus {
    outline: none;
    border-color: #4285f4;
    box-shadow: 0 0 0 3px rgba(66, 133, 244, 0.1);
}

.form-input:invalid {
    border-color: #ea4335;
}

.input-info {
    margin-top: 6px;
}

.input-info small {
    color: #5f6368;
    font-size: 12px;
}

.error-message {
    color: #ea4335;
    font-size: 12px;
    margin-top: 6px;
    display: none;
}

.error-message.show {
    display: block;
}

/* File Upload */
.file-upload-container {
    position: relative;
}

.file-input {
    display: none;
}

.file-upload-label {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    border: 2px dashed #dadce0;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
    background: #fafbfc;
}

.file-upload-label:hover {
    border-color: #4285f4;
    background: #f8f9ff;
}

.file-upload-label i {
    font-size: 32px;
    color: #5f6368;
    margin-bottom: 12px;
}

.file-upload-text {
    color: #5f6368;
    font-size: 14px;
    text-align: center;
}

.file-upload-preview {
    margin-top: 16px;
    position: relative;
    display: inline-block;
    border-radius: 8px;
    overflow: hidden;
    border: 2px solid #e8eaed;
}

.file-upload-preview img {
    width: 200px;
    height: 200px;
    object-fit: cover;
    display: block;
}

.remove-image {
    position: absolute;
    top: 8px;
    right: 8px;
    background: rgba(234, 67, 53, 0.9);
    color: white;
    border: none;
    border-radius: 50%;
    width: 28px;
    height: 28px;
    cursor: pointer;
    font-size: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background-color 0.2s ease;
}

.remove-image:hover {
    background: rgba(234, 67, 53, 1);
}

/* Form Actions */
.form-actions {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
    margin-top: 32px;
    padding-top: 20px;
    border-top: 1px solid #e8eaed;
}

.btn {
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.btn-primary {
    background: #4285f4;
    color: white;
}

.btn-primary:hover {
    background: #3367d6;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(66, 133, 244, 0.3);
}

.btn-secondary {
    background: #f8f9fa;
    color: #5f6368;
    border: 1px solid #dadce0;
}

.btn-secondary:hover {
    background: #e8eaed;
}

.btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
}

/* Message */
.message-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 1000;
}

.message {
    padding: 16px 20px;
    margin-bottom: 12px;
    border-radius: 8px;
    color: white;
    font-weight: 500;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    animation: slideIn 0.3s ease;
    max-width: 400px;
}

.message.success {
    background: #137333;
}

.message.error {
    background: #d73502;
}

.spinner {
    width: 16px;
    height: 16px;
    border: 2px solid transparent;
    border-top: 2px solid currentColor;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Responsive */
@media (max-width: 768px) {
    .store-display {
        flex-direction: column;
        text-align: center;
    }
    
    .store-logo {
        align-self: center;
    }
    
    .store-meta {
        justify-content: center;
    }
    
    .form-actions {
        flex-direction: column-reverse;
    }
    
    .store-header {
        flex-direction: column;
        gap: 16px;
        text-align: center;
    }
}
</style>

<script>
class StoreManager {
    constructor() {
        this.apiBase = '/api/stores/stores.php';
        this.isEditing = false;
        this.init();
    }

    init() {
        this.bindEvents();
    }

    bindEvents() {
        // Edit store button
        document.getElementById('editStoreBtn').addEventListener('click', () => {
            this.toggleEditMode();
        });

        // Cancel edit button
        document.getElementById('cancelEditBtn').addEventListener('click', () => {
            this.cancelEdit();
        });

        // Form submit
        document.getElementById('editStoreForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleFormSubmit();
        });

        // File upload handling
        this.setupFileUpload();
    }

    toggleEditMode() {
        const storeInfo = document.getElementById('storeInfo');
        const storeForm = document.getElementById('storeForm');
        const editBtn = document.getElementById('editStoreBtn');

        if (!this.isEditing) {
            storeInfo.style.display = 'none';
            storeForm.style.display = 'block';
            editBtn.textContent = 'Batal Edit';
            this.isEditing = true;
        } else {
            this.cancelEdit();
        }
    }

    cancelEdit() {
        const storeInfo = document.getElementById('storeInfo');
        const storeForm = document.getElementById('storeForm');
        const editBtn = document.getElementById('editStoreBtn');

        storeInfo.style.display = 'block';
        storeForm.style.display = 'none';
        editBtn.textContent = 'Edit Toko';
        this.isEditing = false;

        // Reset form
        this.resetForm();
    }

    resetForm() {
        // Reset file upload
        const fileInput = document.getElementById('store_logo');
        const preview = document.getElementById('logoPreview');
        const previewImg = document.getElementById('previewLogoImg');

        fileInput.value = '';
        preview.style.display = 'none';
        previewImg.src = '';

        // Clear errors
        this.clearAllErrors();
    }

    setupFileUpload() {
        const fileInput = document.getElementById('store_logo');
        const preview = document.getElementById('logoPreview');
        const previewImg = document.getElementById('previewLogoImg');
        const removeBtn = document.getElementById('removeLogo');

        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file) {
                this.handleFileUpload(file, preview, previewImg);
            }
        });

        removeBtn.addEventListener('click', () => {
            this.removeFileUpload(fileInput, preview, previewImg);
        });
    }

    handleFileUpload(file, preview, img) {
        // Validate file
        const validation = this.validateFile(file);
        if (!validation.valid) {
            this.showError('store_logo_error', validation.message);
            return;
        }

        this.clearError('store_logo_error');

        // Create preview
        const reader = new FileReader();
        reader.onload = (e) => {
            img.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }

    removeFileUpload(input, preview, img) {
        input.value = '';
        preview.style.display = 'none';
        img.src = '';
        this.clearError('store_logo_error');
    }

    validateFile(file) {
        const maxSize = 2 * 1024 * 1024; // 2MB
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];

        if (!allowedTypes.includes(file.type)) {
            return {
                valid: false,
                message: 'Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WebP.'
            };
        }

        if (file.size > maxSize) {
            return {
                valid: false,
                message: 'Ukuran file terlalu besar. Maksimal 2MB.'
            };
        }

        return { valid: true };
    }

    async handleFormSubmit() {
        if (!this.validateForm()) {
            this.showMessage('Mohon perbaiki kesalahan pada form', 'error');
            return;
        }

        const saveBtn = document.getElementById('saveStoreBtn');
        const saveText = document.getElementById('save-text');
        const saveSpinner = document.getElementById('save-spinner');

        // Disable button and show loading
        saveBtn.disabled = true;
        saveText.style.display = 'none';
        saveSpinner.style.display = 'inline-block';

        try {
            const formData = new FormData();
            formData.append('_method', 'PUT'); // Add method override
            formData.append('store_name', document.getElementById('store_name').value.trim());
            formData.append('store_description', document.getElementById('store_description').value.trim());
            
            const logoFile = document.getElementById('store_logo').files[0];
            if (logoFile) {
                formData.append('store_logo', logoFile);
            }

            const response = await fetch(this.apiBase, {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                this.showMessage(result.message, 'success');
                // Reload page to show updated store info
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else {
                this.showMessage(result.message, 'error');
            }
        } catch (error) {
            console.error('Error updating store:', error);
            this.showMessage('Terjadi kesalahan saat menyimpan', 'error');
        } finally {
            // Restore button
            saveBtn.disabled = false;
            saveText.style.display = 'inline';
            saveSpinner.style.display = 'none';
        }
    }

    validateForm() {
        let isValid = true;
        this.clearAllErrors();

        // Validate store name
        const storeName = document.getElementById('store_name').value.trim();
        if (storeName.length < 3) {
            this.showError('store_name_error', 'Nama toko minimal 3 karakter');
            isValid = false;
        } else if (storeName.length > 100) {
            this.showError('store_name_error', 'Nama toko maksimal 100 karakter');
            isValid = false;
        }

        // Validate store description
        const storeDescription = document.getElementById('store_description').value.trim();
        if (storeDescription.length < 10) {
            this.showError('store_description_error', 'Deskripsi toko minimal 10 karakter');
            isValid = false;
        } else if (storeDescription.length > 500) {
            this.showError('store_description_error', 'Deskripsi toko maksimal 500 karakter');
            isValid = false;
        }

        return isValid;
    }

    showError(elementId, message) {
        const errorElement = document.getElementById(elementId);
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.classList.add('show');
        }
    }

    clearError(elementId) {
        const errorElement = document.getElementById(elementId);
        if (errorElement) {
            errorElement.classList.remove('show');
            errorElement.textContent = '';
        }
    }

    clearAllErrors() {
        const errorElements = document.querySelectorAll('.error-message');
        errorElements.forEach(element => {
            element.classList.remove('show');
            element.textContent = '';
        });
    }

    showMessage(message, type) {
        const messageContainer = document.getElementById('messageContainer');
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${type}`;
        messageDiv.textContent = message;

        messageContainer.appendChild(messageDiv);

        setTimeout(() => {
            messageDiv.remove();
        }, 5000);
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    new StoreManager();
});
</script>

<?php
require_once __DIR__ . '/components/footer.php';
?>

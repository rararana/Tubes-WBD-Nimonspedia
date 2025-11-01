<?php
$pageTitle = 'Dashboard Seller';
$pageCSS = ['dashboard', 'seller-dashboard'];

require_once $_SERVER['DOCUMENT_ROOT'] . '/config/config.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/components/header.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/utils/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/models/Store.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/models/Product.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/models/Order.php';

// Require seller authentication
requireRole('SELLER');

$user = getCurrentUser();
$storeModel = new Store();
$store = $storeModel->getStoreForOwner($user['user_id']);

// Get total products for this store
$totalProducts = 0;
$pendingOrders = 0;
if ($store) {
    $productModel = new Product();
    $totalProducts = $productModel->getProductCountByStoreId($store['store_id']);
    
    $orderModel = new Order();
    $pendingOrders = $orderModel->getPendingOrdersCount($user['user_id']);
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
            <a href="/order-management.php?status=waiting_approval" class="stat-card-link">
                <div class="stat-card <?= $pendingOrders > 0 ? 'stat-card-highlight' : '' ?>">
                    <div class="stat-icon">🛍️</div>
                    <div class="stat-info">
                        <h3>Pesanan Baru</h3>
                        <p class="stat-value"><?= $pendingOrders ?> pesanan</p>
                        <?php if ($pendingOrders > 0): ?>
                            <small class="stat-action">Klik untuk melihat</small>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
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
                <a href="/order-management.php" class="btn btn-primary">Lihat Pesanan</a>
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

    handleFormSubmit() {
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

            // Create an XMLHttpRequest object
            const xhttp = new XMLHttpRequest();

            // Define a callback function
            xhttp.onload = () => {
                // Restore button
                saveBtn.disabled = false;
                saveText.style.display = 'inline';
                saveSpinner.style.display = 'none';

                if (xhttp.status === 200) {
                    try {
                        const result = JSON.parse(xhttp.responseText);
                        
                        if (result.success) {
                            this.showMessage(result.message, 'success');
                            // Reload page to show updated store info
                            setTimeout(() => {
                                window.location.reload();
                            }, 1500);
                        } else {
                            this.showMessage(result.message, 'error');
                        }
                    } catch (parseError) {
                        console.error('Parse error:', parseError);
                        this.showMessage('Terjadi kesalahan saat memproses response', 'error');
                    }
                } else {
                    this.showMessage('Terjadi kesalahan saat menyimpan', 'error');
                }
            };

            // Handle errors
            xhttp.onerror = () => {
                console.error('Error updating store:', xhttp.statusText);
                this.showMessage('Terjadi kesalahan saat menyimpan', 'error');
                
                // Restore button
                saveBtn.disabled = false;
                saveText.style.display = 'inline';
                saveSpinner.style.display = 'none';
            };

            // Send request
            xhttp.open('POST', this.apiBase);
            xhttp.send(formData);
        } catch (error) {
            console.error('Error updating store:', error);
            this.showMessage('Terjadi kesalahan saat menyimpan', 'error');
            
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

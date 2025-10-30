<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Seller Dashboard</title>
    <link rel="stylesheet" href="/src/public/css/base.css">
    <link rel="stylesheet" href="/src/public/css/dashboard.css">
    <style>
        .product-form {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        .form-group textarea {
            height: 100px;
            resize: vertical;
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .btn-submit {
            background: #007bff;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }

        .btn-submit:hover {
            background: #0056b3;
        }

        .products-list {
            margin-top: 30px;
        }

        .product-card {
            display: flex;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 15px;
            overflow: hidden;
        }

        .product-image {
            width: 120px;
            height: 120px;
            background: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-image img {
            max-width: 100%;
            max-height: 100%;
            object-fit: cover;
        }

        .no-image {
            color: #666;
            font-size: 12px;
        }

        .product-details {
            flex: 1;
            padding: 15px;
        }

        .product-name {
            margin: 0 0 10px 0;
            font-size: 18px;
            color: #333;
        }

        .product-description {
            margin: 0 0 10px 0;
            color: #666;
            font-size: 14px;
        }

        .product-info {
            display: flex;
            gap: 20px;
            margin-bottom: 10px;
        }

        .product-price {
            font-weight: bold;
            color: #007bff;
        }

        .product-stock {
            color: #666;
        }

        .product-actions {
            display: flex;
            gap: 10px;
        }

        .btn-edit, .btn-delete {
            padding: 5px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }

        .btn-edit {
            background: #28a745;
            color: white;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .message {
            padding: 10px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .message-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .no-products {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 40px;
            background: #f9f9f9;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <?php
    // Start session and check authentication
    session_start();
    require_once __DIR__ . '/middleware/AuthMiddleware.php';
    require_once __DIR__ . '/components/navbar.php';
    
    AuthMiddleware::requireRole('SELLER');
    ?>

    <div class="main-content">
        <div class="container">
            <h1>Kelola Produk</h1>
            
            <!-- Form Tambah Produk -->
            <div class="product-form">
                <h2>Tambah Produk Baru</h2>
                <form id="createProductForm">
                    <div class="form-group">
                        <label for="product_name">Nama Produk *</label>
                        <input type="text" id="product_name" name="product_name" required maxlength="200">
                    </div>

                    <div class="form-group">
                        <label for="description">Deskripsi *</label>
                        <textarea id="description" name="description" required placeholder="Jelaskan produk Anda..."></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="price">Harga (Rp) *</label>
                            <input type="number" id="price" name="price" required min="1000" step="1">
                            <small>Minimal Rp 1.000</small>
                        </div>

                        <div class="form-group">
                            <label for="stock">Stok *</label>
                            <input type="number" id="stock" name="stock" required min="0" step="1">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="main_image_path">URL Gambar (opsional)</label>
                        <input type="url" id="main_image_path" name="main_image_path" placeholder="https://...">
                    </div>

                    <button type="submit" class="btn-submit">Tambah Produk</button>
                </form>
            </div>

            <!-- Daftar Produk -->
            <div class="products-list">
                <h2>Produk Anda</h2>
                <div id="productsList">
                    <!-- Products will be loaded here by JavaScript -->
                    <p class="no-products">Memuat produk...</p>
                </div>
            </div>
        </div>
    </div>

    <script src="/src/public/js/product.js"></script>
    
    <?php require_once __DIR__ . '/components/footer.php'; ?>
</body>
</html>
<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';

try {
    $db = Database::getInstance()->getConnection();
    $userModel = new User();
    echo "Koneksi database berhasil.\n";
} catch (PDOException $e) {
    echo "Koneksi database GAGAL: " . $e->getMessage() . "\n";
    exit(1);
}

$db->beginTransaction();

try {
    echo "Memulai seeding...\n";

    // ==========================================================
    // 1. HAPUS DATA LAMA (TRUNCATE)
    // RESTART IDENTITY = Mengatur ulang ID (BIGSERIAL) kembali ke 1
    // CASCADE = Menghapus data di tabel terkait (spt order_items)
    // ==========================================================
    echo "Menghapus data lama...\n";
    $db->exec("
        TRUNCATE 
          users, 
          stores, 
          products, 
          categories, 
          category_items, 
          cart_items, 
          orders, 
          order_items 
        RESTART IDENTITY CASCADE
    ");
    echo "Data lama berhasil dihapus.\n";

    // ==========================================================
    // 2. SEED: users
    // Menggunakan model User agar password di-hash
    // ==========================================================
    echo "Membuat users...\n";
    $budi = $userModel->create('budi.seller@mail.com', 'Password-123', 'SELLER', 'Budi Sentosa', 'Jl. Merdeka No. 1, Jakarta')['user'];
    $ani = $userModel->create('ani.seller@mail.com', 'Password-123', 'SELLER', 'Ani Lestari', 'Jl. Pahlawan No. 10, Surabaya')['user'];
    $citra = $userModel->create('citra.buyer@mail.com', 'Password-123', 'BUYER', 'Citra Amelia', 'Jl. Kencana No. 5, Bandung')['user'];
    $doni = $userModel->create('doni.buyer@mail.com', 'Password-123', 'BUYER', 'Doni Saputra', 'Jl. Diponegoro No. 8, Yogyakarta')['user'];
    
    // Set saldo untuk buyer
    $db->prepare("UPDATE users SET balance = 5000000 WHERE user_id = ?")->execute([$citra['user_id']]);
    $db->prepare("UPDATE users SET balance = 10000000 WHERE user_id = ?")->execute([$doni['user_id']]);

    // ==========================================================
    // 3. SEED: stores
    // Menggunakan ID user SELLER
    // ==========================================================
    echo "Membuat stores...\n";
    $sqlStore = "INSERT INTO stores (user_id, store_name, store_description, store_logo_path, balance) 
                 VALUES (?, ?, ?, ?, ?) RETURNING store_id";
    
    $stmtStore1 = $db->prepare($sqlStore);
    $stmtStore1->execute([$budi['user_id'], 'Toko Budi Elektronik', 'Menjual segala macam barang elektronik dan buku.', 'path/to/logo/budi.png', 15000000]);
    $store1_id = $stmtStore1->fetchColumn();

    $stmtStore2 = $db->prepare($sqlStore);
    $stmtStore2->execute([$ani['user_id'], 'Warung Ani', 'Menjual kebutuhan dapur dan pakaian.', 'path/to/logo/ani.png', 2500000]);
    $store2_id = $stmtStore2->fetchColumn();

    // ==========================================================
    // 4. SEED: categories
    // ==========================================================
    echo "Membuat categories...\n";
    $sqlCat = "INSERT INTO categories (name) VALUES (?) RETURNING category_id";
    
    $stmtCat1 = $db->prepare($sqlCat); $stmtCat1->execute(['Elektronik']);
    $cat_elektronik = $stmtCat1->fetchColumn();
    
    $stmtCat2 = $db->prepare($sqlCat); $stmtCat2->execute(['Buku']);
    $cat_buku = $stmtCat2->fetchColumn();
    
    $stmtCat3 = $db->prepare($sqlCat); $stmtCat3->execute(['Dapur']);
    $cat_dapur = $stmtCat3->fetchColumn();
    
    $stmtCat4 = $db->prepare($sqlCat); $stmtCat4->execute(['Pakaian']);
    $cat_pakaian = $stmtCat4->fetchColumn();

    // ==========================================================
    // 5. SEED: products
    // Menggunakan ID stores
    // ==========================================================
    echo "Membuat products...\n";
    $sqlProd = "INSERT INTO products (store_id, product_name, description, price, stock, main_image_path)
                VALUES (?, ?, ?, ?, ?, ?) RETURNING product_id";

    // Produk Toko Budi
    $stmtProd1 = $db->prepare($sqlProd);
    $stmtProd1->execute([$store1_id, 'Laptop Gaming X1', 'Laptop super kencang untuk main game.', 8000000, 10, '/images/products/laptop.jpg']);
    $prod_laptop = $stmtProd1->fetchColumn();

    $stmtProd2 = $db->prepare($sqlProd);
    $stmtProd2->execute([$store1_id, 'Mechanical Keyboard K70', 'Keyboard mekanikal dengan switch biru.', 150000, 50, '/images/products/keyboard.jpg']);
    $prod_keyboard = $stmtProd2->fetchColumn();

    $stmtProd3 = $db->prepare($sqlProd);
    $stmtProd3->execute([$store1_id, 'Buku Pemrograman C++', 'Buku panduan lengkap C++ dari dasar.', 200000, 100, '/images/products/books.jpg']);
    $prod_buku = $stmtProd3->fetchColumn();

    // Produk Warung Ani
    $stmtProd4 = $db->prepare($sqlProd);
    $stmtProd4->execute([$store2_id, 'Panci Anti Lengket', 'Panci diameter 24cm, anti lengket.', 120000, 30, '/images/products/pan.jpg']);
    $prod_panci = $stmtProd4->fetchColumn();

    $stmtProd5 = $db->prepare($sqlProd);
    $stmtProd5->execute([$store2_id, 'Kaos Polos Hitam', 'Bahan katun combed 30s, ukuran L.', 50000, 200, '/images/products/t-shirt.jpg']);
    $prod_kaos = $stmtProd5->fetchColumn();

    // ==========================================================
    // 6. SEED: category_items (Junction Table)
    // ==========================================================
    echo "Menghubungkan categories dan products...\n";
    $sqlCatItem = "INSERT INTO category_items (category_id, product_id) VALUES (?, ?)";
    
    $db->prepare($sqlCatItem)->execute([$cat_elektronik, $prod_laptop]);
    $db->prepare($sqlCatItem)->execute([$cat_elektronik, $prod_keyboard]);
    $db->prepare($sqlCatItem)->execute([$cat_buku, $prod_buku]);
    $db->prepare($sqlCatItem)->execute([$cat_dapur, $prod_panci]);
    $db->prepare($sqlCatItem)->execute([$cat_pakaian, $prod_kaos]);

    // ==========================================================
    // 7. SEED: cart_items
    // ==========================================================
    echo "Membuat cart items...\n";
    $sqlCart = "INSERT INTO cart_items (buyer_id, product_id, quantity) VALUES (?, ?, ?)";
    
    // Citra (buyer_id 3) membeli Laptop (prod_laptop) dan Kaos (prod_kaos)
    $db->prepare($sqlCart)->execute([$citra['user_id'], $prod_laptop, 1]);
    $db->prepare($sqlCart)->execute([$citra['user_id'], $prod_kaos, 5]);

    // ==========================================================
    // 8. SEED: orders
    // ==========================================================
    echo "Membuat orders...\n";
    $sqlOrder = "INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, status, reject_reason, confirmed_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?) RETURNING order_id";

    // Order 1: Doni (buyer 4) beli di Toko Budi (store 1) -> APPROVED
    $stmtOrder1 = $db->prepare($sqlOrder);
    $stmtOrder1->execute([
        $doni['user_id'], $store1_id, 350000, 'Rumah Doni, Jl. Diponegoro No. 8, Yogyakarta', 
        'approved', NULL, date('Y-m-d H:i:s', strtotime('-1 day'))
    ]);
    $order1_id = $stmtOrder1->fetchColumn();

    // Order 2: Doni (buyer 4) beli di Warung Ani (store 2) -> WAITING
    $stmtOrder2 = $db->prepare($sqlOrder);
    $stmtOrder2->execute([
        $doni['user_id'], $store2_id, 150000, 'Rumah Doni, Jl. Diponegoro No. 8, Yogyakarta', 
        'waiting_approval', NULL, NULL
    ]);
    $order2_id = $stmtOrder2->fetchColumn();
    
    // Order 3: Citra (buyer 3) beli di Toko Budi (store 1) -> REJECTED
    $stmtOrder3 = $db->prepare($sqlOrder);
    $stmtOrder3->execute([
        $citra['user_id'], $store1_id, 8000000, 'Rumah Citra, Jl. Kencana No. 5, Bandung', 
        'rejected', 'Stok produk tiba-tiba habis.', date('Y-m-d H:i:s', strtotime('-2 day'))
    ]);
    $order3_id = $stmtOrder3->fetchColumn();

    // ==========================================================
    // 9. SEED: order_items
    // ==========================================================
    echo "Membuat order items...\n";
    $sqlOrderItem = "INSERT INTO order_items (order_id, product_id, quantity, price_at_order) VALUES (?, ?, ?, ?)";
    
    // Item untuk Order 1 (Total 350000)
    $db->prepare($sqlOrderItem)->execute([$order1_id, $prod_keyboard, 1, 150000]);
    $db->prepare($sqlOrderItem)->execute([$order1_id, $prod_buku, 1, 200000]);

    // Item untuk Order 2 (Total 150000)
    $db->prepare($sqlOrderItem)->execute([$order2_id, $prod_kaos, 3, 50000]);
    
    // Item untuk Order 3 (Total 8000000)
    $db->prepare($sqlOrderItem)->execute([$order3_id, $prod_laptop, 1, 8000000]);

    // Jika semua berhasil, commit transaksi
    $db->commit();
    echo "\n======================================\n";
    echo "SELURUH SEEDING BERHASIL DILAKUKAN!\n";
    echo "======================================\n";

} catch (Exception $e) {
    // Jika ada error, batalkan semua (rollback)
    $db->rollBack();
    echo "\n======================================\n";
    echo "TERJADI ERROR, SEEDING DIBATALKAN:\n";
    echo $e->getMessage() . "\n";
    echo "======================================\n";
    exit(1);
}
?>
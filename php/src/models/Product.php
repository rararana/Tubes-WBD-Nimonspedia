<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class Product {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllProducts() {
        try {
            $sql = "SELECT * FROM products";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            die("Error mengambil produk: " . $e->getMessage());
        }
    }

    public function getAllProductsWithStore() {
        try {
            $sql = "SELECT * FROM products p JOIN stores s ON p.store_id = s.store_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            die("Error mengambil produk: " . $e->getMessage());
        }
    }
    /**
     * Create a new product for a store
     */
    public function create($storeId, $productName, $description, $price, $stock, $mainImagePath = null) {
        try {
            // Validate that store exists
            if (!$this->validateStoreExists($storeId)) {
                return [
                    'success' => false,
                    'message' => 'Store tidak ditemukan'
                ];
            }

            $currentUser = AuthMiddleware::getCurrentUser();
            if (!$currentUser || !$this->validateUserOwnsStore($currentUser['user_id'], $storeId)) {
                return [
                    'success' => false,
                    'message' => 'User bukan pemilik store'
                ];
            }

            // Validate price constraint (minimum 1000)
            if ($price < 1000) {
                return [
                    'success' => false,
                    'message' => 'Harga minimal Rp 1.000'
                ];
            }

            // Validate stock constraint (non-negative)
            if ($stock < 0) {
                return [
                    'success' => false,
                    'message' => 'Stok tidak boleh negatif'
                ];
            }

            // Insert product
            $sql = "INSERT INTO products (store_id, product_name, description, price, stock, main_image_path, created_at, updated_at) 
                    VALUES (:store_id, :product_name, :description, :price, :stock, :main_image_path, NOW(), NOW()) 
                    RETURNING product_id, store_id, product_name, description, price, stock, main_image_path, created_at";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':store_id' => $storeId,
                ':product_name' => $productName,
                ':description' => $description,
                ':price' => $price,
                ':stock' => $stock,
                ':main_image_path' => $mainImagePath
            ]);

            $product = $stmt->fetch();

            return [
                'success' => true,
                'message' => 'Produk berhasil dibuat',
                'product' => $product
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ];
        }
    }
    /**
     * Update an existing product
     */
    public function update($productId, $productName, $description, $price, $stock, $mainImagePath = null) {
        try {
            $existingProduct = $this->getProductById($productId);
            if (!$existingProduct) {
                return [
                    'success' => false,
                    'message' => 'Produk tidak ditemukan'
                ];
            }

            $currentUser = AuthMiddleware::getCurrentUser();
            if (!$currentUser || !$this->validateUserOwnsStore($currentUser['user_id'], $existingProduct['store_id'])) {
                return [
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengubah produk ini'
                ];
            }

            // Validate price constraint (minimum 1000)
            if ($price < 1000) {
                return [
                    'success' => false,
                    'message' => 'Harga minimal Rp 1.000'
                ];
            }

            // Validate stock constraint (non-negative)
            if ($stock < 0) {
                return [
                    'success' => false,
                    'message' => 'Stok tidak boleh negatif'
                ];
            }

            // Update product
            $sql = "UPDATE products 
                    SET product_name = :product_name, 
                        description = :description, 
                        price = :price, 
                        stock = :stock, 
                        main_image_path = :main_image_path,
                        updated_at = NOW()
                    WHERE product_id = :product_id AND deleted_at IS NULL
                    RETURNING product_id, store_id, product_name, description, price, stock, main_image_path, updated_at";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':product_id' => $productId,
                ':product_name' => $productName,
                ':description' => $description,
                ':price' => $price,
                ':stock' => $stock,
                ':main_image_path' => $mainImagePath
            ]);

            $updatedProduct = $stmt->fetch();
            
            if (!$updatedProduct) {
                return [
                    'success' => false,
                    'message' => 'Gagal mengupdate produk'
                ];
            }

            return [
                'success' => true,
                'message' => 'Produk berhasil diupdate',
                'product' => $updatedProduct
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Delete (soft delete)
     */
    public function delete($productId) {
        try {
            // First, get the product to check if it exists and get its store_id
            $existingProduct = $this->getProductById($productId);
            if (!$existingProduct) {
                return [
                    'success' => false,
                    'message' => 'Produk tidak ditemukan'
                ];
            }

            // Validate that current user owns the store of this product
            $currentUser = AuthMiddleware::getCurrentUser();
            if (!$currentUser || !$this->validateUserOwnsStore($currentUser['user_id'], $existingProduct['store_id'])) {
                return [
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menghapus produk ini'
                ];
            }

            // Soft delete the product (set deleted_at timestamp)
            $sql = "UPDATE products 
                    SET deleted_at = NOW(),
                        updated_at = NOW()
                    WHERE product_id = :product_id AND deleted_at IS NULL";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':product_id' => $productId]);

            // Check if any row was affected
            if ($stmt->rowCount() === 0) {
                return [
                    'success' => false,
                    'message' => 'Produk tidak ditemukan atau sudah dihapus'
                ];
            }

            return [
                'success' => true,
                'message' => 'Produk berhasil dihapus'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get store ID for the authenticated user
     */
    public function getStoreIdByUserId($userId) {
        try {
            $sql = "SELECT store_id FROM stores WHERE user_id = :user_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            
            $result = $stmt->fetch();
            return $result ? $result['store_id'] : null;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Validate that user owns the store
     */
    public function validateUserOwnsStore($userId, $storeId) {
        try {
            $sql = "SELECT store_id FROM stores WHERE user_id = :user_id AND store_id = :store_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':store_id' => $storeId
            ]);
            
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Validate that store exists
     */
    private function validateStoreExists($storeId) {
        try {
            $sql = "SELECT store_id FROM stores WHERE store_id = :store_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':store_id' => $storeId]);
            
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Get all products for a specific store
     */
    public function getProductsByStoreId($storeId) {
        try {
            $sql = "SELECT product_id, store_id, product_name, description, price, stock, main_image_path, created_at, updated_at 
                    FROM products 
                    WHERE store_id = :store_id AND deleted_at IS NULL 
                    ORDER BY created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':store_id' => $storeId]);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    public function getProductsBySeller($sellerId) {
        try {
            $sql = "SELECT p.product_id, p.store_id, p.product_name, p.description, p.price, p.stock, p.main_image_path, 
                           p.created_at, p.updated_at, s.store_name 
                    FROM products p 
                    JOIN stores s ON p.store_id = s.store_id 
                    WHERE s.user_id = :seller_id AND p.deleted_at IS NULL 
                    ORDER BY p.created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':seller_id' => $sellerId]);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get product by ID
     */
    public function getProductById($productId, $storeId = null) {
        try {
            $sql = "SELECT p.product_id, p.store_id, p.product_name, p.description, p.price, p.stock, p.main_image_path, 
                           p.created_at, p.updated_at, s.store_name 
                    FROM products p 
                    JOIN stores s ON p.store_id = s.store_id 
                    WHERE p.product_id = :product_id AND p.deleted_at IS NULL";
            
            $params = [':product_id' => $productId];
            
            // Add store validation if provided
            if ($storeId !== null) {
                $sql .= " AND p.store_id = :store_id";
                $params[':store_id'] = $storeId;
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Get product by ID for current seller
     */
    public function getProductByIdForSeller($productId, $sellerId) {
        try {
            $sql = "SELECT p.product_id, p.store_id, p.product_name, p.description, p.price, p.stock, p.main_image_path, 
                           p.created_at, p.updated_at, s.store_name 
                    FROM products p 
                    JOIN stores s ON p.store_id = s.store_id 
                    WHERE p.product_id = :product_id AND s.user_id = :seller_id AND p.deleted_at IS NULL";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':product_id' => $productId,
                ':seller_id' => $sellerId
            ]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }
}
?>
    
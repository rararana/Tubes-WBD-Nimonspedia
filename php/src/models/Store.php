<?php

require_once __DIR__ . '/../config/database.php';

class Store {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Create a new store for a seller
     */
    public function create($userId, $storeName, $storeDescription, $storeLogoPath = null) {
        try {
            // Check if store name already exists
            if ($this->findByStoreName($storeName)) {
                return [
                    'success' => false,
                    'message' => 'Nama toko sudah digunakan'
                ];
            }
            
            // Check if user already has a store
            if ($this->findByUserId($userId)) {
                return [
                    'success' => false,
                    'message' => 'User sudah memiliki toko'
                ];
            }
            
            // Insert store
            $sql = "INSERT INTO stores (user_id, store_name, store_description, store_logo_path, created_at, updated_at) 
                    VALUES (:user_id, :store_name, :store_description, :store_logo_path, NOW(), NOW()) 
                    RETURNING store_id, user_id, store_name, store_description, store_logo_path, balance, created_at";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':user_id' => $userId,
                ':store_name' => $storeName,
                ':store_description' => $storeDescription,
                ':store_logo_path' => $storeLogoPath
            ]);
            
            $store = $stmt->fetch();
            
            return [
                'success' => true,
                'message' => 'Toko berhasil dibuat',
                'store' => $store
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Find store by store name
     */
    public function findByStoreName($storeName) {
        try {
            $sql = "SELECT store_id, user_id, store_name, store_description, store_logo_path, balance, created_at 
                    FROM stores WHERE store_name = :store_name";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':store_name' => $storeName]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }
    
    /**
     * Find store by user ID
     */
    public function findByUserId($userId) {
        try {
            $sql = "SELECT store_id, user_id, store_name, store_description, store_logo_path, balance, created_at 
                    FROM stores WHERE user_id = :user_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }
    
    /**
     * Find store by store ID
     */
    public function findById($storeId) {
        try {
            $sql = "SELECT store_id, user_id, store_name, store_description, store_logo_path, balance, created_at 
                    FROM stores WHERE store_id = :store_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':store_id' => $storeId]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }
    
    /**
     * Update store information
     */
    public function update($storeId, $storeName, $storeDescription, $storeLogoPath = null) {
        try {
            if ($storeLogoPath) {
                $sql = "UPDATE stores 
                        SET store_name = :store_name, 
                            store_description = :store_description, 
                            store_logo_path = :store_logo_path,
                            updated_at = NOW()
                        WHERE store_id = :store_id";
                
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':store_id' => $storeId,
                    ':store_name' => $storeName,
                    ':store_description' => $storeDescription,
                    ':store_logo_path' => $storeLogoPath
                ]);
            } else {
                $sql = "UPDATE stores 
                        SET store_name = :store_name, 
                            store_description = :store_description,
                            updated_at = NOW()
                        WHERE store_id = :store_id";
                
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    ':store_id' => $storeId,
                    ':store_name' => $storeName,
                    ':store_description' => $storeDescription
                ]);
            }
            
            return [
                'success' => true,
                'message' => 'Toko berhasil diupdate'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Check if user owns store
     */
    public function isOwner($userId, $storeId) {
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
     * Get store details for an owner
     */
    public function getStoreForOwner($userId) {
        try {
            $sql = "SELECT store_id, user_id, store_name, store_description, store_logo_path, balance, created_at 
                    FROM stores WHERE user_id = :user_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }

    // public function getAllProductsByStoreId($storeId, $options = []) {
    //     try {
    //         $search = $options['search'] ?? '';
    //         $categories = $options['category'] ?? [];
    //         $minPrice = $options['min_price'] ?? null;
    //         $maxPrice = $options['max_price'] ?? null;
    //         $page = max(1, intval($options['page'] ?? 1));
    //         $limit = max(1, intval($options['limit'] ?? 12));
    //         $offset = ($page - 1) * $limit;
            
    //         $params = [':store_id' => $storeId];
    //         $countParams = [':store_id' => $storeId];
    //         $sqlJoins = "";
    //         $sqlWhere = " WHERE p.deleted_at IS NULL AND p.store_id = :store_id";
            
    //         if (!empty($search)) {
    //             $sqlWhere .= " AND p.product_name ILIKE :search";
    //             $params[':search'] = '%' . $search . '%';
    //             $countParams[':search'] = '%' . $search . '%';
    //         }
    //         if (is_array($categories) && !empty($categories)) {
    //             $sqlJoins .= " JOIN category_items ci ON p.product_id = ci.product_id
    //                 JOIN categories c ON ci.category_id = c.category_id ";

    //             $categoryPlaceholders = [];
    //             foreach ($categories as $index => $cat) {
    //                 $key = ':category_' . $index;
    //                 $categoryPlaceholders[] = $key;
    //                 $params[$key] = $cat;
    //                 $countParams[$key] = $cat;
    //             }
                
    //             $sqlWhere .= " AND c.name IN (" . implode(',', $categoryPlaceholders) . ") ";
    //         }
    //         if ($minPrice !== null && is_numeric($minPrice)) {
    //             $sqlWhere .= " AND p.price >= :min_price";
    //             $params[':min_price'] = (float)$minPrice;
    //             $countParams[':min_price'] = (float)$minPrice;
    //         }
    //         if ($maxPrice !== null && is_numeric($maxPrice)) {
    //             $sqlWhere .= " AND p.price <= :max_price";
    //             $params[':max_price'] = (float)$maxPrice;
    //             $countParams[':max_price'] = (float)$maxPrice;
    //         }

    //         $sql = "SELECT DISTINCT p.*, s.store_name, s.store_logo_path 
    //                 FROM products p
    //                 JOIN stores s ON p.store_id = s.store_id"
    //                 . $sqlJoins
    //                 . $sqlWhere;
                    
    //         $countSql = "SELECT COUNT(DISTINCT p.product_id) 
    //                     FROM products p 
    //                     JOIN stores s ON p.store_id = s.store_id"
    //                     . $sqlJoins
    //                     . $sqlWhere;
            
    //         $sql .= " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";
    //         $stmt = $this->db->prepare($sql);
    //         foreach ($params as $key => $value) {
    //             $stmt->bindValue($key, $value);
    //         }
    //         $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    //         $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    //         $stmt->execute();
    //         $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
    //         $countStmt = $this->db->prepare($countSql);
    //         foreach ($countParams as $key => $value) {
    //             $countStmt->bindValue($key, $value);
    //         }
    //         $countStmt->execute();
    //         $totalProducts = (int) $countStmt->fetchColumn();
            
    //         $totalPages = ceil($totalProducts / $limit);
            
    //         return [
    //             'products' => $products,
    //             'pagination' => [
    //                 'total_products' => $totalProducts,
    //                 'total_pages' => $totalPages,
    //                 'current_page' => $page,
    //                 'limit' => $limit
    //             ]
    //         ];
    //     } catch (PDOException $e) {
    //         error_log("getAllProducts Error: " . $e->getMessage());
    //         return ['products' => [], 'pagination' => []];
    //     }
    // }
}

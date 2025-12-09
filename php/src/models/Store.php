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

    public function getAllStores() {
        $query = "SELECT store_id, store_name, store_logo_path, store_description 
                  FROM stores 
                  ORDER BY store_name ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

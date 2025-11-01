<?php

require_once __DIR__ . '/../config/database.php';

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Create a new user
     */
    public function create($email, $password, $role, $name, $address) {
        try {
            // Check if email already exists
            if ($this->findByEmail($email)) {
                return [
                    'success' => false,
                    'message' => 'Email sudah terdaftar'
                ];
            }
            
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            
            // Insert user
            $sql = "INSERT INTO users (email, password, role, name, address, created_at, updated_at) 
                    VALUES (:email, :password, :role, :name, :address, NOW(), NOW()) 
                    RETURNING user_id, email, role, name, address, balance, created_at";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':email' => $email,
                ':password' => $hashedPassword,
                ':role' => $role,
                ':name' => $name,
                ':address' => $address
            ]);
            
            $user = $stmt->fetch();
            
            return [
                'success' => true,
                'message' => 'Registrasi berhasil',
                'user' => $user
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Find user by email
     */
    public function findByEmail($email) {
        try {
            $sql = "SELECT user_id, email, password, role, name, address, balance, created_at 
                    FROM users WHERE email = :email";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }
    
    /**
     * Find user by ID
     */
    public function findById($userId) {
        try {
            $sql = "SELECT user_id, email, role, name, address, balance, password, created_at 
                    FROM users WHERE user_id = :user_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':user_id' => $userId]);
            
            return $stmt->fetch();
        } catch (PDOException $e) {
            return null;
        }
    }
    
    /**
     * Verify user password
     */
    public function verifyPassword($email, $password) {
        $user = $this->findByEmail($email);
        
        if (!$user) {
            return false;
        }
        
        return password_verify($password, $user['password']);
    }

    public function updateInfo($userId, $data = []) {
        try {
            $sqlUpdate = "";
            $params = [];
            if ($data['name'] !== null) {
                $sqlUpdate .= ", name = :name";
                $params[':name'] = $data['name'];
            }
            if ($data['address'] !== null) {
                $sqlUpdate .= ", address = :address";
                $params[':address'] = $data['address'];
            }
            $sql = "UPDATE users
                    SET updated_at = NOW()"
                    .$sqlUpdate.
                    " WHERE user_id = :user_id";

            $params[':user_id'] = $userId;
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }  
            $stmt->execute(); 
            $isSuccess = $stmt->rowCount() > 0;

            return [
                'success' => $isSuccess,
                'message' => $isSuccess ? 'Profil berhasil diperbarui' : 'Tidak ada perubahan data'
            ]; 
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ];
        }
    }

    public function updatePassword($userId, $password) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $sql = "UPDATE users
                    SET updated_at = NOW(),
                        password = :password 
                    WHERE user_id = :user_id";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([':user_id' => $userId, ':password' => $hashedPassword]);
            
            return [
                'success' => $result,
                'message' => $result ? 'Password berhasil diperbarui' : 'Gagal memperbarui password'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ];
        }
    }
}

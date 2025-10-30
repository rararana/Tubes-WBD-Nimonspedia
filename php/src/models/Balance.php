<?php

require_once __DIR__ . '/../config/database.php';

class Balance {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    // public function getBalance($userId) {
    //     try {
    //         $sql = "SELECT u.balance
    //                 FROM users u
    //                 WHERE u.user_id = :user_id 
    //                 LIMIT 1";
            
    //         $stmt = $this->db->prepare($sql);
    //         $stmt->execute([':user_id' => $userId]);
            
    //         return $stmt->fetch(PDO::FETCH_ASSOC);
    //     } catch (PDOException $e) {
    //         return [];
    //     }
    // }

    public function addBalance($userId, $amount) {
        try {
            $sql = "UPDATE users 
                    SET balance = balance + :amount
                    WHERE user_id = :user_id";
            
            $stmt = $this->db->prepare($sql);
            $success = $stmt->execute([':user_id' => $userId, ':amount' => $amount]);

            if ($success && $stmt->rowCount() > 0) {
                return true;
            } else {
                return false;
            }
    
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function deductBalance($userId, $amount) {
        try {
            $sql = "UPDATE users 
                    SET balance = balance - :amount
                    WHERE user_id = :user_id AND balance >= :amount";
            
            $stmt = $this->db->prepare($sql);
            $success = $stmt->execute([':user_id' => $userId, ':amount' => $amount]);

            if ($success && $stmt->rowCount() > 0) {
                return true;
            } else {
                return false;
            }
    
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>
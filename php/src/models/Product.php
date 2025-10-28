<?php

require_once __DIR__ . '/../config/database.php';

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
}

?>
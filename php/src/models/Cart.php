<?php

require_once __DIR__ . '/../config/database.php';

class Cart
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all cart items for a buyer
     */
    public function getCartItems($buyerId)
    {
        try {
            $query = "
                SELECT 
                    ci.cart_item_id,
                    ci.buyer_id,
                    ci.product_id,
                    ci.quantity,
                    ci.created_at,
                    ci.updated_at,
                    p.product_name,
                    p.price,
                    p.stock,
                    p.main_image_path,
                    p.store_id,
                    s.store_name,
                    (ci.quantity * p.price) as subtotal
                FROM cart_items ci
                INNER JOIN products p ON ci.product_id = p.product_id
                INNER JOIN stores s ON p.store_id = s.store_id
                WHERE ci.buyer_id = :buyer_id
                AND p.deleted_at IS NULL
                ORDER BY ci.created_at DESC
            ";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'success' => true,
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Gagal mengambil data keranjang: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get cart item by ID
     */
    public function getCartItemById($cartItemId, $buyerId)
    {
        try {
            $query = "
                SELECT 
                    ci.*,
                    p.product_name,
                    p.price,
                    p.stock,
                    p.main_image_path
                FROM cart_items ci
                INNER JOIN products p ON ci.product_id = p.product_id
                WHERE ci.cart_item_id = :cart_item_id
                AND ci.buyer_id = :buyer_id
                AND p.deleted_at IS NULL
            ";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':cart_item_id', $cartItemId, PDO::PARAM_INT);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();

            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result) {
                return [
                    'success' => true,
                    'data' => $result
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Item keranjang tidak ditemukan'
                ];
            }
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Gagal mengambil item keranjang: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Add item to cart
     */
    public function addToCart($buyerId, $productId, $quantity)
    {
        try {
            // Check if product exists and has enough stock
            $checkQuery = "
                SELECT product_id, product_name, stock, price
                FROM products
                WHERE product_id = :product_id
                AND deleted_at IS NULL
            ";

            $stmt = $this->db->prepare($checkQuery);
            $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
            $stmt->execute();
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                return [
                    'success' => false,
                    'message' => 'Produk tidak ditemukan'
                ];
            }

            if ($product['stock'] < $quantity) {
                return [
                    'success' => false,
                    'message' => 'Stok tidak mencukupi. Stok tersedia: ' . $product['stock']
                ];
            }

            // Check if item already exists in cart
            $existQuery = "
                SELECT cart_item_id, quantity
                FROM cart_items
                WHERE buyer_id = :buyer_id
                AND product_id = :product_id
            ";

            $stmt = $this->db->prepare($existQuery);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
            $stmt->execute();
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                // Update quantity
                $newQuantity = $existing['quantity'] + $quantity;

                if ($product['stock'] < $newQuantity) {
                    return [
                        'success' => false,
                        'message' => 'Stok tidak mencukupi. Stok tersedia: ' . $product['stock']
                    ];
                }

                $updateQuery = "
                    UPDATE cart_items
                    SET quantity = :quantity
                    WHERE cart_item_id = :cart_item_id
                ";

                $stmt = $this->db->prepare($updateQuery);
                $stmt->bindParam(':quantity', $newQuantity, PDO::PARAM_INT);
                $stmt->bindParam(':cart_item_id', $existing['cart_item_id'], PDO::PARAM_INT);
                $stmt->execute();

                return [
                    'success' => true,
                    'message' => 'Jumlah item berhasil diperbarui',
                    'cart_item_id' => $existing['cart_item_id']
                ];
            } else {
                // Insert new item
                $insertQuery = "
                    INSERT INTO cart_items (buyer_id, product_id, quantity)
                    VALUES (:buyer_id, :product_id, :quantity)
                    RETURNING cart_item_id
                ";

                $stmt = $this->db->prepare($insertQuery);
                $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
                $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
                $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
                $stmt->execute();

                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                return [
                    'success' => true,
                    'message' => 'Produk berhasil ditambahkan ke keranjang',
                    'cart_item_id' => $result['cart_item_id']
                ];
            }
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Gagal menambahkan ke keranjang: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Update cart item quantity
     */
    public function updateQuantity($cartItemId, $buyerId, $quantity)
    {
        try {
            // Check if cart item exists and belongs to buyer
            $checkQuery = "
                SELECT ci.cart_item_id, ci.product_id, p.stock
                FROM cart_items ci
                INNER JOIN products p ON ci.product_id = p.product_id
                WHERE ci.cart_item_id = :cart_item_id
                AND ci.buyer_id = :buyer_id
                AND p.deleted_at IS NULL
            ";

            $stmt = $this->db->prepare($checkQuery);
            $stmt->bindParam(':cart_item_id', $cartItemId, PDO::PARAM_INT);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();
            $cartItem = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$cartItem) {
                return [
                    'success' => false,
                    'message' => 'Item keranjang tidak ditemukan'
                ];
            }

            if ($cartItem['stock'] < $quantity) {
                return [
                    'success' => false,
                    'message' => 'Stok tidak mencukupi. Stok tersedia: ' . $cartItem['stock']
                ];
            }

            // Update quantity
            $updateQuery = "
                UPDATE cart_items
                SET quantity = :quantity
                WHERE cart_item_id = :cart_item_id
            ";

            $stmt = $this->db->prepare($updateQuery);
            $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
            $stmt->bindParam(':cart_item_id', $cartItemId, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'success' => true,
                'message' => 'Jumlah item berhasil diperbarui'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Gagal memperbarui jumlah: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Delete cart item
     */
    public function deleteCartItem($cartItemId, $buyerId)
    {
        try {
            $query = "
                DELETE FROM cart_items
                WHERE cart_item_id = :cart_item_id
                AND buyer_id = :buyer_id
            ";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':cart_item_id', $cartItemId, PDO::PARAM_INT);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                return [
                    'success' => true,
                    'message' => 'Item berhasil dihapus dari keranjang'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Item keranjang tidak ditemukan'
                ];
            }
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Gagal menghapus item: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Clear all cart items for a buyer
     */
    public function clearCart($buyerId)
    {
        try {
            $query = "DELETE FROM cart_items WHERE buyer_id = :buyer_id";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'success' => true,
                'message' => 'Keranjang berhasil dikosongkan'
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Gagal mengosongkan keranjang: ' . $e->getMessage()
            ];
        }
    }
}

<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/PushNotificationHelper.php';

class Order
{
    private $db;
    private $pushHelper;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->pushHelper = new PushNotificationHelper();
    }

    /**
     * Create a new order from cart items (grouped by store)
     */
    public function createOrder($buyerId, $storeId, $shippingAddress)
    {
        try {
            $this->db->beginTransaction();

            // Get cart items for this store
            $cartQuery = "
                SELECT 
                    ci.cart_item_id,
                    ci.product_id,
                    ci.quantity,
                    p.price,
                    p.stock,
                    p.product_name
                FROM cart_items ci
                INNER JOIN products p ON ci.product_id = p.product_id
                WHERE ci.buyer_id = :buyer_id
                AND p.store_id = :store_id
                AND p.deleted_at IS NULL
            ";

            $stmt = $this->db->prepare($cartQuery);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->bindParam(':store_id', $storeId, PDO::PARAM_INT);
            $stmt->execute();
            $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($cartItems)) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Tidak ada item untuk toko ini di keranjang'
                ];
            }

            // Check stock availability and calculate total
            $totalPrice = 0;
            foreach ($cartItems as $item) {
                if ($item['stock'] < $item['quantity']) {
                    $this->db->rollBack();
                    return [
                        'success' => false,
                        'message' => "Stok tidak mencukupi untuk produk: {$item['product_name']}"
                    ];
                }
                $totalPrice += $item['quantity'] * $item['price'];
            }

            // Check buyer balance
            $balanceQuery = "SELECT balance FROM users WHERE user_id = :buyer_id";
            $stmt = $this->db->prepare($balanceQuery);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();
            $buyer = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($buyer['balance'] < $totalPrice) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Saldo tidak mencukupi'
                ];
            }

            // Deduct buyer balance immediately when order is created
            $updateBalanceQuery = "
                UPDATE users
                SET balance = balance - :total_price
                WHERE user_id = :buyer_id
                AND balance >= :total_price
            ";

            $stmt = $this->db->prepare($updateBalanceQuery);
            $stmt->bindParam(':total_price', $totalPrice, PDO::PARAM_INT);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Saldo tidak mencukupi'
                ];
            }

            // Create order
            $orderQuery = "
                INSERT INTO orders (buyer_id, store_id, total_price, shipping_address, status)
                VALUES (:buyer_id, :store_id, :total_price, :shipping_address, 'waiting_approval')
                RETURNING order_id
            ";

            $stmt = $this->db->prepare($orderQuery);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->bindParam(':store_id', $storeId, PDO::PARAM_INT);
            $stmt->bindParam(':total_price', $totalPrice, PDO::PARAM_INT);
            $stmt->bindParam(':shipping_address', $shippingAddress, PDO::PARAM_STR);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $orderId = $result['order_id'];

            // Create order items and decrease stock
            foreach ($cartItems as $item) {
                // Create order item
                $orderItemQuery = "
                    INSERT INTO order_items (order_id, product_id, quantity, price_at_order)
                    VALUES (:order_id, :product_id, :quantity, :price_at_order)
                ";

                $stmt = $this->db->prepare($orderItemQuery);
                $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
                $stmt->bindParam(':product_id', $item['product_id'], PDO::PARAM_INT);
                $stmt->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
                $stmt->bindParam(':price_at_order', $item['price'], PDO::PARAM_INT);
                $stmt->execute();

                // Decrease product stock immediately
                $updateStockQuery = "
                    UPDATE products
                    SET stock = stock - :quantity
                    WHERE product_id = :product_id
                    AND stock >= :quantity
                ";

                $stmt = $this->db->prepare($updateStockQuery);
                $stmt->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
                $stmt->bindParam(':product_id', $item['product_id'], PDO::PARAM_INT);
                $stmt->execute();

                if ($stmt->rowCount() === 0) {
                    $this->db->rollBack();
                    return [
                        'success' => false,
                        'message' => "Stok tidak mencukupi untuk produk: {$item['product_name']}"
                    ];
                }
            }

            // Remove items from cart
            $deleteCartQuery = "
                DELETE FROM cart_items
                WHERE buyer_id = :buyer_id
                AND product_id IN (
                    SELECT product_id FROM products WHERE store_id = :store_id
                )
            ";

            $stmt = $this->db->prepare($deleteCartQuery);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->bindParam(':store_id', $storeId, PDO::PARAM_INT);
            $stmt->execute();

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Order berhasil dibuat',
                'order_id' => $orderId
            ];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Gagal membuat order: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get order by ID
     */
    public function getOrderById($orderId, $userId = null, $userRole = null)
    {
        try {
            $query = "
                SELECT 
                    o.*,
                    u.name as buyer_name,
                    u.email as buyer_email,
                    s.store_name,
                    s.store_id
                FROM orders o
                INNER JOIN users u ON o.buyer_id = u.user_id
                INNER JOIN stores s ON o.store_id = s.store_id
                WHERE o.order_id = :order_id
            ";

            // Add authorization check
            if ($userId && $userRole === 'BUYER') {
                $query .= " AND o.buyer_id = :user_id";
            } elseif ($userId && $userRole === 'SELLER') {
                $query .= " AND s.user_id = :user_id";
            }

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            if ($userId) {
                $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
            }
            $stmt->execute();

            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                return [
                    'success' => false,
                    'message' => 'Order tidak ditemukan'
                ];
            }

            // Get order items
            $itemsQuery = "
                SELECT 
                    oi.*,
                    p.product_name,
                    p.main_image_path
                FROM order_items oi
                INNER JOIN products p ON oi.product_id = p.product_id
                WHERE oi.order_id = :order_id
            ";

            $stmt = $this->db->prepare($itemsQuery);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'data' => $order
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Gagal mengambil order: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get all orders for a buyer
     */
    public function getBuyerOrders($buyerId)
    {
        try {
            $query = "
                SELECT 
                    o.*,
                    s.store_name,
                    COUNT(oi.order_item_id) as item_count
                FROM orders o
                INNER JOIN stores s ON o.store_id = s.store_id
                LEFT JOIN order_items oi ON o.order_id = oi.order_id
                WHERE o.buyer_id = :buyer_id
                GROUP BY o.order_id, s.store_name
                ORDER BY o.created_at DESC
            ";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();
            
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get items for each order
            foreach ($orders as &$order) {
                $itemsQuery = "
                    SELECT 
                        oi.*,
                        p.product_name,
                        p.main_image_path
                    FROM order_items oi
                    INNER JOIN products p ON oi.product_id = p.product_id
                    WHERE oi.order_id = :order_id
                ";

                $stmt = $this->db->prepare($itemsQuery);
                $stmt->bindParam(':order_id', $order['order_id'], PDO::PARAM_INT);
                $stmt->execute();
                $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }

            return [
                'success' => true,
                'data' => $orders
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Gagal mengambil orders: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get all orders for a seller's store
     */
    public function getSellerOrders($sellerId)
    {
        try {
            $query = "
                SELECT 
                    o.*,
                    u.name as buyer_name,
                    s.store_name,
                    COUNT(oi.order_item_id) as item_count
                FROM orders o
                INNER JOIN users u ON o.buyer_id = u.user_id
                INNER JOIN stores s ON o.store_id = s.store_id
                LEFT JOIN order_items oi ON o.order_id = oi.order_id
                WHERE s.user_id = :seller_id
                GROUP BY o.order_id, u.name, s.store_name
                ORDER BY o.created_at DESC
            ";

            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':seller_id', $sellerId, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'success' => true,
                'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Gagal mengambil orders: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get orders for seller's store
     */
    public function getSellerOrdersWithFilters($sellerId, $options = [])
    {
        try {
            $search = $options['search'] ?? '';
            $status = $options['status'] ?? '';
            $page = max(1, intval($options['page'] ?? 1));
            $limit = max(1, intval($options['limit'] ?? 10));
            $offset = ($page - 1) * $limit;
            
            $params = [':seller_id' => $sellerId];
            $countParams = [':seller_id' => $sellerId];
            
            $whereClause = "WHERE s.user_id = :seller_id";
            
            // Add search filter
            if (!empty($search)) {
                $whereClause .= " AND (CAST(o.order_id AS TEXT) ILIKE :search OR u.name ILIKE :search)";
                $params[':search'] = '%' . $search . '%';
                $countParams[':search'] = '%' . $search . '%';
            }
            
            // Add status filter
            if (!empty($status)) {
                $whereClause .= " AND o.status = :status";
                $params[':status'] = $status;
                $countParams[':status'] = $status;
            }
            
            $query = "
                SELECT 
                    o.order_id,
                    o.buyer_id,
                    o.total_price,
                    o.shipping_address,
                    o.status,
                    o.reject_reason,
                    o.confirmed_at,
                    o.delivery_time,
                    o.received_at,
                    o.created_at,
                    u.name as buyer_name,
                    u.email as buyer_email,
                    s.store_name,
                    s.store_id
                FROM orders o
                INNER JOIN users u ON o.buyer_id = u.user_id
                INNER JOIN stores s ON o.store_id = s.store_id
                {$whereClause}
                ORDER BY o.created_at DESC
                LIMIT :limit OFFSET :offset
            ";
            
            $stmt = $this->db->prepare($query);
            foreach ($params as $key => $value) {
                if ($key !== ':limit' && $key !== ':offset') {
                    $stmt->bindValue($key, $value);
                }
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get order items for each order
            foreach ($orders as &$order) {
                $order['order_items'] = $this->getOrderItems($order['order_id']);
            }
            
            // Get total count
            $countQuery = "
                SELECT COUNT(DISTINCT o.order_id) 
                FROM orders o
                INNER JOIN users u ON o.buyer_id = u.user_id
                INNER JOIN stores s ON o.store_id = s.store_id
                {$whereClause}
            ";
            
            $countStmt = $this->db->prepare($countQuery);
            foreach ($countParams as $key => $value) {
                $countStmt->bindValue($key, $value);
            }
            $countStmt->execute();
            $totalOrders = (int) $countStmt->fetchColumn();
            
            $totalPages = ceil($totalOrders / $limit);
            
            return [
                'success' => true,
                'orders' => $orders,
                'pagination' => [
                    'total_orders' => $totalOrders,
                    'total_pages' => $totalPages,
                    'current_page' => $page,
                    'limit' => $limit
                ]
            ];
        } catch (PDOException $e) {
            error_log("getSellerOrdersWithFilters Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal mengambil data pesanan'
            ];
        }
    }

    /**
     * Get pending orders count for seller
     */
    public function getPendingOrdersCount($sellerId)
    {
        try {
            $query = "
                SELECT COUNT(o.order_id) as pending_count
                FROM orders o
                INNER JOIN stores s ON o.store_id = s.store_id
                WHERE s.user_id = :seller_id
                AND o.status = 'waiting_approval'
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':seller_id', $sellerId, PDO::PARAM_INT);
            $stmt->execute();
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int) $result['pending_count'];
        } catch (PDOException $e) {
            error_log("getPendingOrdersCount Error: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Update order status
     */
    public function updateOrderStatus($orderId, $sellerId, $newStatus, $rejectReason = null)
    {
        try {
            $this->db->beginTransaction();

            // Verify seller owns this order's store
            $checkQuery = "
                SELECT o.order_id, o.status, o.buyer_id, o.total_price
                FROM orders o
                INNER JOIN stores s ON o.store_id = s.store_id
                WHERE o.order_id = :order_id
                AND s.user_id = :seller_id
            ";

            $stmt = $this->db->prepare($checkQuery);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindParam(':seller_id', $sellerId, PDO::PARAM_INT);
            $stmt->execute();
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Order tidak ditemukan atau tidak memiliki akses'
                ];
            }

            // Validate status transition
            $validTransitions = [
                'waiting_approval' => ['approved', 'rejected'],
                'approved' => ['on_delivery'],
                'on_delivery' => []
            ];

            if (!isset($validTransitions[$order['status']]) || !in_array($newStatus, $validTransitions[$order['status']])) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Transisi status tidak valid'
                ];
            }

            // Handle approved status
            if ($newStatus === 'approved') {
                // Stock already deducted when order was created
                // Buyer balance already deducted when order was created
                // Nothing to do here except update status
            }

            // Handle rejected status - refund buyer balance and restore stock
            if ($newStatus === 'rejected') {
                // Refund buyer balance
                $updateBalanceQuery = "
                    UPDATE users
                    SET balance = balance + :total_price
                    WHERE user_id = :buyer_id
                ";

                $stmt = $this->db->prepare($updateBalanceQuery);
                $stmt->bindParam(':total_price', $order['total_price'], PDO::PARAM_INT);
                $stmt->bindParam(':buyer_id', $order['buyer_id'], PDO::PARAM_INT);
                $stmt->execute();

                // Restore product stock
                $itemsQuery = "SELECT product_id, quantity FROM order_items WHERE order_id = :order_id";
                $stmt = $this->db->prepare($itemsQuery);
                $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
                $stmt->execute();
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($items as $item) {
                    $updateStockQuery = "
                        UPDATE products
                        SET stock = stock + :quantity
                        WHERE product_id = :product_id
                    ";

                    $stmt = $this->db->prepare($updateStockQuery);
                    $stmt->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
                    $stmt->bindParam(':product_id', $item['product_id'], PDO::PARAM_INT);
                    $stmt->execute();
                }
            }

            // Update order status
            $updateQuery = "
                UPDATE orders
                SET status = :status,
                    confirmed_at = CASE WHEN :status_check1 = 'approved' THEN NOW() ELSE confirmed_at END,
                    delivery_time = CASE WHEN :status_check2 = 'on_delivery' THEN NOW() ELSE delivery_time END,
                    reject_reason = :reject_reason
                WHERE order_id = :order_id
            ";

            $stmt = $this->db->prepare($updateQuery);
            $stmt->bindParam(':status', $newStatus, PDO::PARAM_STR);
            $stmt->bindParam(':status_check1', $newStatus, PDO::PARAM_STR);
            $stmt->bindParam(':status_check2', $newStatus, PDO::PARAM_STR);
            $stmt->bindParam(':reject_reason', $rejectReason, PDO::PARAM_STR);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();

            $this->db->commit();

            // Send push notification to buyer about order status change
            // Get store name for context
            $storeQuery = "SELECT s.store_name FROM stores s 
                          INNER JOIN orders o ON s.store_id = o.store_id 
                          WHERE o.order_id = :order_id";
            $storeStmt = $this->db->prepare($storeQuery);
            $storeStmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $storeStmt->execute();
            $storeData = $storeStmt->fetch(PDO::FETCH_ASSOC);
            $storeName = $storeData['store_name'] ?? null;

            // Send notification to buyer for all status changes
            $this->pushHelper->sendOrderNotification(
                $orderId,
                $order['buyer_id'],
                $newStatus,
                $storeName
            );

            return [
                'success' => true,
                'message' => 'Status order berhasil diperbarui'
            ];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Gagal memperbarui status: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Set delivery time
     */
    public function setDeliveryTime($orderId, $sellerId, $deliveryTime)
    {
        try {
            $this->db->beginTransaction();
            
            $jakartaTimezone = new DateTimeZone('Asia/Jakarta');
            
            // Validate delivery time (minimum 2 minutes gap)
            $currentTime = new DateTime('now', $jakartaTimezone);
            $minDeliveryTime = clone $currentTime;
            $minDeliveryTime->add(new DateInterval('PT2M'));
            
            $deliveryDateTime = new DateTime($deliveryTime, $jakartaTimezone);
            
            if ($deliveryDateTime < $minDeliveryTime) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Estimasi waktu tiba harus minimal 2 menit dari sekarang'
                ];
            }
            
            $checkQuery = "
                SELECT o.order_id, o.status
                FROM orders o
                INNER JOIN stores s ON o.store_id = s.store_id
                WHERE o.order_id = :order_id
                AND s.user_id = :seller_id
                AND o.status = 'approved'
            ";
            
            $stmt = $this->db->prepare($checkQuery);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindParam(':seller_id', $sellerId, PDO::PARAM_INT);
            $stmt->execute();
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Pesanan tidak ditemukan atau belum disetujui'
                ];
            }
            
            $updateQuery = "
                UPDATE orders 
                SET status = 'on_delivery', delivery_time = :delivery_time 
                WHERE order_id = :order_id
            ";
            
            // Format delivery time for database (convert to ISO format)
            $deliveryTimeForDB = $deliveryDateTime->format('Y-m-d H:i:sP');
            
            $stmt = $this->db->prepare($updateQuery);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindParam(':delivery_time', $deliveryTimeForDB, PDO::PARAM_STR);
            $stmt->execute();
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Estimasi waktu tiba berhasil diatur'
            ];
        } catch (PDOException $e) {
            $this->db->rollBack();
            error_log("setDeliveryTime Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Gagal mengatur waktu pengiriman'
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("setDeliveryTime DateTime Error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Format waktu tidak valid'
            ];
        }
    }

    /**
     * Buyer confirms order received
     */
    public function confirmReceived($orderId, $buyerId)
    {
        try {
            $this->db->beginTransaction();

            // Get order details and verify ownership
            $checkQuery = "
                SELECT o.order_id, o.status, o.total_price, o.store_id
                FROM orders o
                WHERE o.order_id = :order_id
                AND o.buyer_id = :buyer_id
                AND o.status = 'on_delivery'
            ";

            $stmt = $this->db->prepare($checkQuery);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Order tidak ditemukan atau status tidak valid'
                ];
            }

            // Update order status to received
            $updateQuery = "
                UPDATE orders
                SET status = 'received',
                    received_at = NOW()
                WHERE order_id = :order_id
            ";

            $stmt = $this->db->prepare($updateQuery);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();

            // Add order amount to seller's store balance
            $updateStoreBalanceQuery = "
                UPDATE stores
                SET balance = balance + :total_price
                WHERE store_id = :store_id
            ";

            $stmt = $this->db->prepare($updateStoreBalanceQuery);
            $stmt->bindParam(':total_price', $order['total_price'], PDO::PARAM_INT);
            $stmt->bindParam(':store_id', $order['store_id'], PDO::PARAM_INT);
            $stmt->execute();

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Order berhasil dikonfirmasi diterima'
            ];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Gagal konfirmasi penerimaan: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cancel order
     */
    public function cancelOrder($orderId, $buyerId)
    {
        try {
            $this->db->beginTransaction();

            // Get order details before deletion to refund balance
            $getOrderQuery = "
                SELECT total_price
                FROM orders
                WHERE order_id = :order_id
                AND buyer_id = :buyer_id
                AND status = 'waiting_approval'
            ";

            $stmt = $this->db->prepare($getOrderQuery);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                $this->db->rollBack();
                return [
                    'success' => false,
                    'message' => 'Order tidak ditemukan atau tidak dapat dibatalkan'
                ];
            }

            // Refund buyer balance
            $updateBalanceQuery = "
                UPDATE users
                SET balance = balance + :total_price
                WHERE user_id = :buyer_id
            ";

            $stmt = $this->db->prepare($updateBalanceQuery);
            $stmt->bindParam(':total_price', $order['total_price'], PDO::PARAM_INT);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();

            // Restore product stock
            $itemsQuery = "SELECT product_id, quantity FROM order_items WHERE order_id = :order_id";
            $stmt = $this->db->prepare($itemsQuery);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($items as $item) {
                $updateStockQuery = "
                    UPDATE products
                    SET stock = stock + :quantity
                    WHERE product_id = :product_id
                ";

                $stmt = $this->db->prepare($updateStockQuery);
                $stmt->bindParam(':quantity', $item['quantity'], PDO::PARAM_INT);
                $stmt->bindParam(':product_id', $item['product_id'], PDO::PARAM_INT);
                $stmt->execute();
            }

            // Delete the order
            $deleteQuery = "
                DELETE FROM orders
                WHERE order_id = :order_id
                AND buyer_id = :buyer_id
                AND status = 'waiting_approval'
            ";

            $stmt = $this->db->prepare($deleteQuery);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->bindParam(':buyer_id', $buyerId, PDO::PARAM_INT);
            $stmt->execute();

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Order berhasil dibatalkan dan saldo dikembalikan'
            ];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return [
                'success' => false,
                'message' => 'Gagal membatalkan order: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get order items for a specific order
     */
    private function getOrderItems($orderId)
    {
        try {
            $query = "
                SELECT 
                    p.product_id,
                    p.product_name,
                    oi.quantity,
                    oi.price_at_order,
                    oi.subtotal,
                    p.main_image_path
                FROM order_items oi
                INNER JOIN products p ON oi.product_id = p.product_id
                WHERE oi.order_id = :order_id
            ";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':order_id', $orderId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("getOrderItems Error: " . $e->getMessage());
            return [];
        }
    }
}

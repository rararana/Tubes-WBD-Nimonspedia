<?php

require_once __DIR__ . '/../config/database.php';

class Auction {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Create a new auction
     * @param array $data Auction data (product_id, starting_price, min_increment, quantity, start_time)
     * @return array Result with success status and data/message
     */
    public function create($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO auctions (
                    product_id, 
                    starting_price, 
                    current_price, 
                    min_increment, 
                    quantity, 
                    start_time,
                    end_time,
                    status, 
                    created_at, 
                    updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, NULL, 'scheduled', NOW(), NOW())
                RETURNING auction_id
            ");
            
            $stmt->execute([
                $data['product_id'],
                $data['starting_price'],
                $data['starting_price'], // current_price starts same as starting_price
                $data['min_increment'],
                $data['quantity'],
                $data['start_time']
            ]);
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $auctionId = $result['auction_id'];
            
            return [
                'success' => true,
                'auction_id' => $auctionId,
                'data' => array_merge($data, [
                    'auction_id' => $auctionId,
                    'current_price' => $data['starting_price'],
                    'status' => 'scheduled',
                    'end_time' => null
                ])
            ];
        } catch (PDOException $e) {
            error_log("Auction creation error: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to create auction: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Get auction by ID
     * @param int $auctionId
     * @return array|null Auction data or null if not found
     */
    public function getById($auctionId) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    a.*,
                    p.product_name,
                    p.price as product_price,
                    p.stock,
                    p.store_id,
                    s.store_name,
                    u.username as seller_username
                FROM auctions a
                JOIN products p ON a.product_id = p.product_id
                JOIN stores s ON p.store_id = s.store_id
                JOIN users u ON s.user_id = u.user_id
                WHERE a.auction_id = ?
            ");
            
            $stmt->execute([$auctionId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching auction: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get auction by product ID
     * @param int $productId
     * @return array|null Auction data or null if not found
     */
    public function getByProductId($productId) {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM auctions
                WHERE product_id = ?
                ORDER BY created_at DESC
                LIMIT 1
            ");
            
            $stmt->execute([$productId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching auction by product: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if product has active or scheduled auction
     * @param int $productId
     * @return array|null Active/scheduled auction or null
     */
    public function getActiveAuctionByProduct($productId) {
        try {
            $stmt = $this->db->prepare("
                SELECT auction_id, status
                FROM auctions
                WHERE product_id = ? AND status IN ('scheduled', 'active')
                LIMIT 1
            ");
            
            $stmt->execute([$productId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error checking active auction: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if seller has any active or scheduled auctions
     * @param int $sellerId User ID of the seller
     * @return array|null Active/scheduled auction or null
     */
    public function getActiveAuctionBySeller($sellerId) {
        try {
            $stmt = $this->db->prepare("
                SELECT a.auction_id, a.status, a.product_id, p.product_name
                FROM auctions a
                JOIN products p ON a.product_id = p.product_id
                JOIN stores s ON p.store_id = s.store_id
                WHERE s.user_id = ? AND a.status IN ('scheduled', 'active')
                LIMIT 1
            ");
            
            $stmt->execute([$sellerId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error checking seller active auction: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get product auction status for multiple products
     * @param array $productIds Array of product IDs
     * @return array Associative array with product_id as key
     */
    public function getProductsAuctionStatus($productIds) {
        if (empty($productIds)) {
            return [];
        }

        try {
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            
            $stmt = $this->db->prepare("
                SELECT 
                    product_id,
                    auction_id,
                    status,
                    CASE 
                        WHEN status IN ('scheduled', 'active') THEN true
                        ELSE false
                    END as has_active
                FROM auctions
                WHERE product_id IN ($placeholders)
                ORDER BY created_at DESC
            ");
            
            $stmt->execute($productIds);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Group by product_id (keep only latest auction per product)
            $statusMap = [];
            foreach ($results as $row) {
                if (!isset($statusMap[$row['product_id']])) {
                    $statusMap[$row['product_id']] = [
                        'auction_id' => $row['auction_id'],
                        'status' => $row['status'],
                        'has_active' => $row['has_active'] === 't' || $row['has_active'] === true
                    ];
                }
            }
            
            return $statusMap;
        } catch (PDOException $e) {
            error_log("Error fetching products auction status: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Verify product ownership
     * @param int $productId
     * @param int $userId
     * @return array|null Product data if owned by user, null otherwise
     */
    public function verifyProductOwnership($productId, $userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT p.product_id, p.stock, p.store_id, s.user_id
                FROM products p
                JOIN stores s ON p.store_id = s.store_id
                WHERE p.product_id = ? AND s.user_id = ? AND p.deleted_at IS NULL
            ");
            
            $stmt->execute([$productId, $userId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error verifying product ownership: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update auction status
     * @param int $auctionId
     * @param string $status New status
     * @return bool Success status
     */
    public function updateStatus($auctionId, $status) {
        try {
            $stmt = $this->db->prepare("
                UPDATE auctions 
                SET status = ?, updated_at = NOW()
                WHERE auction_id = ?
            ");
            
            return $stmt->execute([$status, $auctionId]);
        } catch (PDOException $e) {
            error_log("Error updating auction status: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update auction end_time
     * @param int $auctionId
     * @param string $endTime End time in UTC
     * @return bool Success status
     */
    public function setEndTime($auctionId, $endTime) {
        try {
            $stmt = $this->db->prepare("
                UPDATE auctions 
                SET end_time = ?, updated_at = NOW()
                WHERE auction_id = ?
            ");
            
            return $stmt->execute([$endTime, $auctionId]);
        } catch (PDOException $e) {
            error_log("Error setting auction end time: " . $e->getMessage());
            return false;
        }
    }

    /**
     * List all auctions with filters
     * @param array $filters Optional filters (status, store_id, seller_id)
     * @param int $page Page number
     * @param int $limit Items per page
     * @return array Auctions data with pagination
     */
    public function list($filters = [], $page = 1, $limit = 12) {
        try {
            $offset = ($page - 1) * $limit;
            $conditions = [];
            $params = [];

            if (isset($filters['status'])) {
                $conditions[] = "a.status = ?";
                $params[] = $filters['status'];
            }

            if (isset($filters['store_id'])) {
                $conditions[] = "p.store_id = ?";
                $params[] = $filters['store_id'];
            }

            if (isset($filters['seller_id'])) {
                $conditions[] = "s.user_id = ?";
                $params[] = $filters['seller_id'];
            }

            $whereClause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

            // Get total count
            $countStmt = $this->db->prepare("
                SELECT COUNT(*) as total
                FROM auctions a
                JOIN products p ON a.product_id = p.product_id
                JOIN stores s ON p.store_id = s.store_id
                $whereClause
            ");
            $countStmt->execute($params);
            $totalCount = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];

            // Get auctions
            $stmt = $this->db->prepare("
                SELECT 
                    a.*,
                    p.product_name,
                    p.price as product_price,
                    p.stock,
                    p.main_image_path,
                    p.store_id,
                    s.store_name,
                    u.name as seller_username,
                    (SELECT MAX(bid_time) FROM auction_bids WHERE auction_id = a.auction_id) as last_bid_time,
                    EXTRACT(EPOCH FROM (NOW() - COALESCE(
                        (SELECT MAX(bid_time) FROM auction_bids WHERE auction_id = a.auction_id),
                        a.start_time
                    ))) as seconds_since_activity
                FROM auctions a
                JOIN products p ON a.product_id = p.product_id
                JOIN stores s ON p.store_id = s.store_id
                JOIN users u ON s.user_id = u.user_id
                $whereClause
                ORDER BY a.created_at DESC
                LIMIT ? OFFSET ?
            ");

            $params[] = $limit;
            $params[] = $offset;
            $stmt->execute($params);
            $auctions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return [
                'success' => true,
                'auctions' => $auctions,
                'pagination' => [
                    'total' => $totalCount,
                    'total_pages' => ceil($totalCount / $limit),
                    'current_page' => $page,
                    'limit' => $limit
                ]
            ];
        } catch (PDOException $e) {
            error_log("Error listing auctions: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to list auctions',
                'auctions' => [],
                'pagination' => [
                    'total' => 0,
                    'total_pages' => 0,
                    'current_page' => $page,
                    'limit' => $limit
                ]
            ];
        }
    }
}

<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/meilisearch.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

class Product {
    private $db;
    private $meili;
    private $useMeilisearch;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        
        // Try to initialize Meilisearch
        try {
            $this->meili = MeilisearchClient::getInstance();
            $this->useMeilisearch = $this->meili->isAvailable();
            
            if (!$this->useMeilisearch) {
                error_log("Meilisearch is not available, falling back to PostgreSQL search");
            }
        } catch (Exception $e) {
            error_log("Meilisearch initialization failed: " . $e->getMessage());
            $this->useMeilisearch = false;
        }
    }

    public function getAllProducts($options = []) {
        $search = $options['search'] ?? '';
        $categories = $options['category'] ?? [];
        $minPrice = $options['min_price'] ?? null;
        $maxPrice = $options['max_price'] ?? null;
        $page = max(1, intval($options['page'] ?? 1));
        $limit = max(1, intval($options['limit'] ?? 12));
        $offset = ($page - 1) * $limit;

        $storeId = $options['store_id'] ?? null;

        // Use Meilisearch if available and search query is provided
        if ($this->useMeilisearch && !empty($search)) {
            try {
                return $this->searchWithMeilisearch($search, $categories, $minPrice, $maxPrice, $page, $limit, $offset, $storeId);
            } catch (Exception $e) {
                error_log("Meilisearch search failed, falling back to PostgreSQL: " . $e->getMessage());
                // Fall back to PostgreSQL search
            }
        }

        // Fallback to PostgreSQL search
        return $this->searchWithPostgres($search, $categories, $minPrice, $maxPrice, $page, $limit, $offset, $storeId);
    }

    /**
     * Search using Meilisearch (fuzzy search with typo tolerance)
     */
    private function searchWithMeilisearch($search, $categories, $minPrice, $maxPrice, $page, $limit, $offset, $storeId = null) {
        try {
            // Prepare filters for Meilisearch
            $filters = [];

            if ($storeId !== null) {
                $filters['store_id'] = (int)$storeId;
            }

            if ($minPrice !== null && is_numeric($minPrice)) {
                $filters['min_price'] = (float)$minPrice;
            }
            if ($maxPrice !== null && is_numeric($maxPrice)) {
                $filters['max_price'] = (float)$maxPrice;
            }
            if (is_array($categories) && !empty($categories)) {
                $filters['categories'] = $categories;
            }

            // Search in Meilisearch
            $searchResults = $this->meili->searchProducts($search, $filters, [
                'limit' => $limit,
                'offset' => $offset
            ]);

            $productIds = array_map(function($hit) {
                return $hit['product_id'];
            }, $searchResults['hits']);

            if (empty($productIds)) {
                return [
                    'products' => [],
                    'pagination' => [
                        'total_products' => 0,
                        'total_pages' => 0,
                        'current_page' => $page,
                        'limit' => $limit
                    ],
                    'search_info' => [
                        'using_meilisearch' => true,
                        'processing_time_ms' => $searchResults['processingTimeMs']
                    ]
                ];
            }

            // Fetch full product details from PostgreSQL maintaining Meilisearch order
            $placeholders = implode(',', array_fill(0, count($productIds), '?'));
            $sql = "SELECT DISTINCT p.*, s.store_name, s.store_logo_path 
                    FROM products p
                    JOIN stores s ON p.store_id = s.store_id
                    WHERE p.product_id IN ($placeholders)
                    AND p.deleted_at IS NULL";

            $params = $productIds;
            if ($storeId !== null) {
                $sql .= " AND p.store_id = ?";
                $params[] = $storeId;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Reorder products to match Meilisearch ranking
            $orderedProducts = [];
            foreach ($productIds as $id) {
                foreach ($products as $product) {
                    if ($product['product_id'] == $id) {
                        $orderedProducts[] = $product;
                        break;
                    }
                }
            }

            $totalProducts = $searchResults['totalHits'];
            $totalPages = ceil($totalProducts / $limit);

            return [
                'products' => $orderedProducts,
                'pagination' => [
                    'total_products' => $totalProducts,
                    'total_pages' => $totalPages,
                    'current_page' => $page,
                    'limit' => $limit
                ],
                'search_info' => [
                    'using_meilisearch' => true,
                    'processing_time_ms' => $searchResults['processingTimeMs'],
                    'query' => $searchResults['query']
                ]
            ];

        } catch (Exception $e) {
            error_log("Meilisearch search error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Search using PostgreSQL (fallback method)
     */
    private function searchWithPostgres($search, $categories, $minPrice, $maxPrice, $page, $limit, $offset, $storeId = null) {
        try {
            $params = [];
            $countParams = [];
            $sqlJoins = "";
            $sqlWhere = " WHERE p.deleted_at IS NULL";

            if ($storeId !== null) {
                $sqlWhere .= " AND p.store_id = :store_id";
                $params[':store_id'] = $storeId;
                $countParams[':store_id'] = $storeId;
            }
            
            if (!empty($search)) {
                $sqlWhere .= " AND p.product_name ILIKE :search";
                $params[':search'] = '%' . $search . '%';
                $countParams[':search'] = '%' . $search . '%';
            }
            if (is_array($categories) && !empty($categories)) {
                $sqlJoins .= " JOIN category_items ci ON p.product_id = ci.product_id
                    JOIN categories c ON ci.category_id = c.category_id ";

                $categoryPlaceholders = [];
                foreach ($categories as $index => $cat) {
                    $key = ':category_' . $index;
                    $categoryPlaceholders[] = $key;
                    $params[$key] = $cat;
                    $countParams[$key] = $cat;
                }
                
                $sqlWhere .= " AND c.name IN (" . implode(',', $categoryPlaceholders) . ") ";
            }
            if ($minPrice !== null && is_numeric($minPrice)) {
                $sqlWhere .= " AND p.price >= :min_price";
                $params[':min_price'] = (float)$minPrice;
                $countParams[':min_price'] = (float)$minPrice;
            }
            if ($maxPrice !== null && is_numeric($maxPrice)) {
                $sqlWhere .= " AND p.price <= :max_price";
                $params[':max_price'] = (float)$maxPrice;
                $countParams[':max_price'] = (float)$maxPrice;
            }

            $sql = "SELECT DISTINCT p.*, s.store_name, s.store_logo_path 
                    FROM products p
                    JOIN stores s ON p.store_id = s.store_id"
                    . $sqlJoins
                    . $sqlWhere;
                    
            $countSql = "SELECT COUNT(DISTINCT p.product_id) 
                        FROM products p 
                        JOIN stores s ON p.store_id = s.store_id"
                        . $sqlJoins
                        . $sqlWhere;
            
            $sql .= " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";
            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $countStmt = $this->db->prepare($countSql);
            foreach ($countParams as $key => $value) {
                $countStmt->bindValue($key, $value);
            }
            $countStmt->execute();
            $totalProducts = (int) $countStmt->fetchColumn();
            
            $totalPages = ceil($totalProducts / $limit);
            
            return [
                'products' => $products,
                'pagination' => [
                    'total_products' => $totalProducts,
                    'total_pages' => $totalPages,
                    'current_page' => $page,
                    'limit' => $limit
                ],
                'search_info' => [
                    'using_meilisearch' => false
                ]
            ];
        } catch (PDOException $e) {
            error_log("getAllProducts Error: " . $e->getMessage());
            return ['products' => [], 'pagination' => []];
        }
    }
    /**
     * Create a new product for a store
     */
    public function create($storeId, $productName, $description, $price, $stock, $mainImagePath = null, $categories = []) {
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

            // Add categories
            if (!empty($categories) && is_array($categories)) {
                $this->addProductToCategories($product['product_id'], $categories);
            }

            // Sync to Meilisearch (non-blocking)
            try {
                if ($this->meili && $this->meili->isAvailable()) {
                    $this->meili->syncSingleProduct($product['product_id'], $this->db);
                }
            } catch (Exception $e) {
                // Log but don't fail the operation
                error_log("Failed to sync product to Meilisearch: " . $e->getMessage());
            }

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
    public function update($productId, $productName, $description, $price, $stock, $mainImagePath = null, $categories = null) {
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

            // Update categories
            if ($categories !== null && is_array($categories)) {
                $this->removeProductFromAllCategories($productId);
                if (!empty($categories)) {
                    $this->addProductToCategories($productId, $categories);
                }
            }

            // Sync to Meilisearch (non-blocking)
            try {
                if ($this->meili && $this->meili->isAvailable()) {
                    $this->meili->syncSingleProduct($productId, $this->db);
                }
            } catch (Exception $e) {
                // Log but don't fail the operation
                error_log("Failed to sync product to Meilisearch: " . $e->getMessage());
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

            // Update Meilisearch (mark as deleted by re-syncing with deleted_at)
            try {
                if ($this->meili && $this->meili->isAvailable()) {
                    // Re-sync the product (will include deleted_at timestamp)
                    // The search query already filters out deleted products
                    $this->meili->syncSingleProduct($productId, $this->db);
                }
            } catch (Exception $e) {
                // Log but don't fail the operation
                error_log("Failed to update product in Meilisearch: " . $e->getMessage());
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
            
            $products = $stmt->fetchAll();
            
            // Add categories to each product
            foreach ($products as &$product) {
                $product['categories'] = $this->getProductCategories($product['product_id']);
            }
            
            return $products;
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Search products by seller with search term
     */
    public function searchProductsBySeller($sellerId, $searchTerm = '') {
        try {
            $searchTerm = trim($searchTerm);
            
            if (empty($searchTerm)) {
                return $this->getProductsBySeller($sellerId);
            }
            
            $sql = "SELECT p.product_id, p.store_id, p.product_name, p.description, p.price, p.stock, p.main_image_path, 
                           p.created_at, p.updated_at, s.store_name 
                    FROM products p 
                    JOIN stores s ON p.store_id = s.store_id 
                    WHERE s.user_id = :seller_id 
                    AND p.deleted_at IS NULL 
                    AND p.product_name ILIKE :search_term
                    ORDER BY p.created_at DESC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':seller_id' => $sellerId,
                ':search_term' => '%' . $searchTerm . '%'
            ]);
            
            $products = $stmt->fetchAll();
            
            // Add categories to each product
            foreach ($products as &$product) {
                $product['categories'] = $this->getProductCategories($product['product_id']);
            }
            
            return $products;
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Filter and search products
     */
    public function filterProductsBySeller($sellerId, $searchTerm = '', $categoryId = null, $sortBy = '') {
        try {
            // Sanitize inputs
            $searchTerm = trim($searchTerm);
            $categoryId = !empty($categoryId) ? (int)$categoryId : null;
            $sortBy = trim($sortBy);
            
            // Base query
            $sql = "SELECT DISTINCT p.product_id, p.store_id, p.product_name, p.description, p.price, p.stock, p.main_image_path, 
                           p.created_at, p.updated_at, s.store_name 
                    FROM products p 
                    JOIN stores s ON p.store_id = s.store_id";
            
            // Add category join if filtering by category
            if ($categoryId) {
                $sql .= " JOIN category_items ci ON p.product_id = ci.product_id";
            }
            
            $sql .= " WHERE s.user_id = :seller_id AND p.deleted_at IS NULL";
            
            $params = [':seller_id' => $sellerId];
            
            // Add search condition
            if (!empty($searchTerm)) {
                $sql .= " AND p.product_name ILIKE :search_term";
                $params[':search_term'] = '%' . $searchTerm . '%';
            }
            
            // Add category filter condition
            if ($categoryId) {
                $sql .= " AND ci.category_id = :category_id";
                $params[':category_id'] = $categoryId;
            }
            
            // Add sorting
            $sql .= $this->buildSortClause($sortBy);
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            $products = $stmt->fetchAll();
            
            // Add categories to each product
            foreach ($products as &$product) {
                $product['categories'] = $this->getProductCategories($product['product_id']);
            }
            
            return $products;
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     *  ORDER BY
     */
    private function buildSortClause($sortBy) {
        switch ($sortBy) {
            case 'name_asc':
                return " ORDER BY p.product_name ASC";
            case 'name_desc':
                return " ORDER BY p.product_name DESC";
            case 'price_asc':
                return " ORDER BY p.price ASC";
            case 'price_desc':
                return " ORDER BY p.price DESC";
            case 'stock_asc':
                return " ORDER BY p.stock ASC";
            case 'stock_desc':
                return " ORDER BY p.stock DESC";
            default:
                return " ORDER BY p.created_at DESC";
        }
    }

    /**
     * Get product by ID
     */
    public function getProductById($productId, $storeId = null) {
        try {
            $sql = "SELECT p.product_id, p.store_id, p.product_name, p.description, p.price, p.stock, p.main_image_path, 
                           p.created_at, p.updated_at, s.store_name, s.store_logo_path 
                    FROM products p 
                    JOIN stores s ON p.store_id = s.store_id 
                    WHERE p.product_id = :product_id AND p.deleted_at IS NULL";
            
            $params = [':product_id' => $productId];
            
            if ($storeId !== null) {
                $sql .= " AND p.store_id = :store_id";
                $params[':store_id'] = $storeId;
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            $product = $stmt->fetch();
            
            if ($product) {
                $product['categories'] = $this->getProductCategories($productId);
            }
            
            return $product;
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
            
            $product = $stmt->fetch();
            
            if ($product) {
                // Add categories to the product
                $product['categories'] = $this->getProductCategories($productId);
            }
            
            return $product;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Add product to categories
     */
    public function addProductToCategories($productId, $categoryIds) {
        try {
            if (empty($categoryIds) || !is_array($categoryIds)) {
                return true;
            }

            $this->removeProductFromAllCategories($productId);

            $sql = "INSERT INTO category_items (category_id, product_id) VALUES (:category_id, :product_id)";
            $stmt = $this->db->prepare($sql);

            foreach ($categoryIds as $categoryId) {
                if (is_numeric($categoryId)) {
                    $stmt->execute([
                        ':category_id' => $categoryId,
                        ':product_id' => $productId
                    ]);
                }
            }

            return true;
        } catch (PDOException $e) {
            error_log("Error adding product to categories: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove product from all categories
     */
    public function removeProductFromAllCategories($productId) {
        try {
            $sql = "DELETE FROM category_items WHERE product_id = :product_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':product_id' => $productId]);
            return true;
        } catch (PDOException $e) {
            error_log("Error removing product from categories: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get product categories
     */
    public function getProductCategories($productId) {
        try {
            $sql = "SELECT c.category_id, c.name 
                    FROM categories c 
                    JOIN category_items ci ON c.category_id = ci.category_id 
                    WHERE ci.product_id = :product_id 
                    ORDER BY c.name ASC";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':product_id' => $productId]);
            
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Get total product count for a specific store
     */
    public function getProductCountByStoreId($storeId) {
        try {
            $sql = "SELECT COUNT(*) as total FROM products WHERE store_id = :store_id AND deleted_at IS NULL";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':store_id' => $storeId]);
            
            $result = $stmt->fetch();
            return $result ? (int)$result['total'] : 0;
        } catch (PDOException $e) {
            error_log("Error getting product count: " . $e->getMessage());
            return 0;
        }
    }

    public function getMaxProductPrice() {
        try {
            $sql = "SELECT MAX(price) as max_price FROM products WHERE deleted_at IS NULL";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            $result = $stmt->fetch();
            return $result && $result['max_price'] ? (int)$result['max_price'] : 100000000;
        } catch (PDOException $e) {
            error_log("Error getting max product price: " . $e->getMessage());
            return 100000000;
        }
    }

    public function getAllProductsCategories() {
        try {
            $sql = "SELECT DISTINCT name FROM categories ORDER BY name";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_COLUMN);

        } catch (PDOException $e) {
            die("Error mengambil kategori: " . $e->getMessage());
        }
    }

    public function getProductAndStore($productId){
        try {
            $sql = "SELECT p.*, s.store_name, s.store_id, s.store_logo_path
                    FROM products p 
                    JOIN stores s ON p.store_id = s.store_id 
                    WHERE p.product_id = :id 
                    AND p.deleted_at IS NULL
                    LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':id', $productId, PDO::PARAM_INT);
            $stmt->execute();
  
            return $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            die("Error mengambil produk dan toko: " . $e->getMessage());
        }
    }
}
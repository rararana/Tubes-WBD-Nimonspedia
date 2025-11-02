<?php

// Autoload from the php directory (one level up from src)
require_once __DIR__ . '/../../vendor/autoload.php';

use Meilisearch\Client;

class MeilisearchClient {
    private static $instance = null;
    private $client;
    private $host;
    private $apiKey;

    private function __construct() {
        $this->host = getenv('MEILI_HOST') ?: 'http://meilisearch:7700';
        $this->apiKey = getenv('MEILI_MASTER_KEY') ?: 'masterKey';
        
        try {
            $this->client = new Client($this->host, $this->apiKey);
        } catch (Exception $e) {
            error_log("Meilisearch connection error: " . $e->getMessage());
            throw new Exception("Failed to connect to Meilisearch");
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getClient() {
        return $this->client;
    }

    public function isAvailable() {
        try {
            $this->client->health();
            return true;
        } catch (Exception $e) {
            error_log("Meilisearch health check failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get or create the products index
     */
    public function getProductsIndex() {
        try {
            $index = $this->client->index('products');
            
            // Configure searchable attributes (fields to search in)
            $index->updateSearchableAttributes([
                'product_name',
                'description',
                'store_name',
                'category_names'
            ]);

            // Configure filterable attributes (for filtering)
            $index->updateFilterableAttributes([
                'price',
                'stock',
                'store_id',
                'category_names',
                'deleted_at'
            ]);

            // Configure sortable attributes
            $index->updateSortableAttributes([
                'price',
                'created_at',
                'product_name'
            ]);

            // Configure ranking rules for better relevance
            $index->updateRankingRules([
                'words',
                'typo',
                'proximity',
                'attribute',
                'sort',
                'exactness'
            ]);

            // Configure typo tolerance for fuzzy search
            $index->updateTypoTolerance([
                'enabled' => true,
                'minWordSizeForTypos' => [
                    'oneTypo' => 3,
                    'twoTypos' => 7
                ]
            ]);

            return $index;
        } catch (Exception $e) {
            error_log("Error getting products index: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Sync all products to Meilisearch
     */
    public function syncProducts($db) {
        try {
            $index = $this->getProductsIndex();

            // Fetch all products with their categories and store info
            $sql = "
                SELECT DISTINCT
                    p.product_id,
                    p.product_name,
                    p.description,
                    p.price,
                    p.stock,
                    p.store_id,
                    p.main_image_path,
                    p.created_at,
                    p.deleted_at,
                    s.store_name,
                    s.store_logo_path,
                    COALESCE(
                        string_agg(DISTINCT c.name, ', '),
                        ''
                    ) as category_names
                FROM products p
                JOIN stores s ON p.store_id = s.store_id
                LEFT JOIN category_items ci ON p.product_id = ci.product_id
                LEFT JOIN categories c ON ci.category_id = c.category_id
                GROUP BY 
                    p.product_id, 
                    p.product_name, 
                    p.description, 
                    p.price, 
                    p.stock, 
                    p.store_id,
                    p.main_image_path,
                    p.created_at,
                    p.deleted_at,
                    s.store_name,
                    s.store_logo_path
            ";

            $stmt = $db->prepare($sql);
            $stmt->execute();
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Format products for Meilisearch
            $documents = [];
            foreach ($products as $product) {
                $documents[] = [
                    'id' => (string)$product['product_id'],
                    'product_id' => (int)$product['product_id'],
                    'product_name' => $product['product_name'],
                    'description' => $product['description'] ?: '',
                    'price' => (float)$product['price'],
                    'stock' => (int)$product['stock'],
                    'store_id' => (int)$product['store_id'],
                    'store_name' => $product['store_name'],
                    'store_logo_path' => $product['store_logo_path'],
                    'main_image_path' => $product['main_image_path'],
                    'category_names' => $product['category_names'] ?: '',
                    'created_at' => strtotime($product['created_at']),
                    'deleted_at' => $product['deleted_at'] ? strtotime($product['deleted_at']) : null
                ];
            }

            // Add documents to Meilisearch
            if (!empty($documents)) {
                $response = $index->addDocuments($documents, 'id');
                error_log("Meilisearch sync: " . count($documents) . " products indexed. Task UID: " . $response['taskUid']);
                return [
                    'success' => true,
                    'count' => count($documents),
                    'taskUid' => $response['taskUid']
                ];
            }

            return [
                'success' => true,
                'count' => 0,
                'message' => 'No products to sync'
            ];

        } catch (Exception $e) {
            error_log("Meilisearch sync error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Sync a single product to Meilisearch
     * @param int $productId Product ID to sync
     * @param PDO $db Database connection
     * @return array Result with success status
     */
    public function syncSingleProduct($productId, $db) {
        try {
            if (!$this->isAvailable()) {
                return ['success' => false, 'message' => 'Meilisearch not available'];
            }

            $index = $this->getProductsIndex();

            // Fetch the product with all related data
            $sql = "
                SELECT DISTINCT
                    p.product_id,
                    p.product_name,
                    p.description,
                    p.price,
                    p.stock,
                    p.store_id,
                    p.main_image_path,
                    p.created_at,
                    p.deleted_at,
                    s.store_name,
                    s.store_logo_path,
                    COALESCE(
                        string_agg(DISTINCT c.name, ', '),
                        ''
                    ) as category_names
                FROM products p
                JOIN stores s ON p.store_id = s.store_id
                LEFT JOIN category_items ci ON p.product_id = ci.product_id
                LEFT JOIN categories c ON ci.category_id = c.category_id
                WHERE p.product_id = :product_id
                GROUP BY 
                    p.product_id, 
                    p.product_name, 
                    p.description, 
                    p.price, 
                    p.stock, 
                    p.store_id,
                    p.main_image_path,
                    p.created_at,
                    p.deleted_at,
                    s.store_name,
                    s.store_logo_path
            ";

            $stmt = $db->prepare($sql);
            $stmt->execute([':product_id' => $productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                return ['success' => false, 'message' => 'Product not found'];
            }

            // Transform data for Meilisearch
            $document = [
                'id' => (string)$product['product_id'],
                'product_id' => (int)$product['product_id'],
                'product_name' => $product['product_name'],
                'description' => $product['description'] ?: '',
                'price' => (float)$product['price'],
                'stock' => (int)$product['stock'],
                'store_id' => (int)$product['store_id'],
                'store_name' => $product['store_name'],
                'store_logo_path' => $product['store_logo_path'],
                'main_image_path' => $product['main_image_path'],
                'category_names' => $product['category_names'] ?: '',
                'created_at' => strtotime($product['created_at']),
                'deleted_at' => $product['deleted_at'] ? strtotime($product['deleted_at']) : null
            ];

            // Add/update document in Meilisearch
            $response = $index->addDocuments([$document], 'id');
            
            error_log("Meilisearch: Product {$productId} synced. Task UID: " . $response['taskUid']);
            
            return [
                'success' => true,
                'taskUid' => $response['taskUid']
            ];

        } catch (Exception $e) {
            error_log("Meilisearch single product sync error: " . $e->getMessage());
            // Don't throw - allow the main operation to succeed even if sync fails
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Delete a single product from Meilisearch
     * @param int $productId Product ID to delete
     * @return array Result with success status
     */
    public function deleteSingleProduct($productId) {
        try {
            if (!$this->isAvailable()) {
                return ['success' => false, 'message' => 'Meilisearch not available'];
            }

            $index = $this->getProductsIndex();

            // Delete document from Meilisearch
            $response = $index->deleteDocument($productId);
            
            error_log("Meilisearch: Product {$productId} deleted. Task UID: " . $response['taskUid']);
            
            return [
                'success' => true,
                'taskUid' => $response['taskUid']
            ];

        } catch (Exception $e) {
            error_log("Meilisearch single product delete error: " . $e->getMessage());
            // Don't throw - allow the main operation to succeed even if sync fails
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Search products using Meilisearch
     */
    public function searchProducts($query, $filters = [], $options = []) {
        try {
            $index = $this->getProductsIndex();

            $searchParams = [
                'limit' => $options['limit'] ?? 20,
                'offset' => $options['offset'] ?? 0,
            ];

            // Build filter string
            $filterParts = [];
            
            // Always exclude deleted products
            $filterParts[] = 'deleted_at IS NULL';

            if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
                $filterParts[] = 'price >= ' . (float)$filters['min_price'];
            }

            if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
                $filterParts[] = 'price <= ' . (float)$filters['max_price'];
            }

            if (isset($filters['categories']) && is_array($filters['categories']) && !empty($filters['categories'])) {
                $categoryFilters = [];
                foreach ($filters['categories'] as $category) {
                    $escapedCategory = str_replace("'", "\\'", $category);
                    $categoryFilters[] = "category_names = '{$escapedCategory}'";
                }
                if (!empty($categoryFilters)) {
                    $filterParts[] = '(' . implode(' OR ', $categoryFilters) . ')';
                }
            }

            if (!empty($filterParts)) {
                $searchParams['filter'] = implode(' AND ', $filterParts);
            }

            // Perform search
            $results = $index->search($query, $searchParams);

            return [
                'hits' => $results->getHits(),
                'totalHits' => $results->getEstimatedTotalHits(),
                'processingTimeMs' => $results->getProcessingTimeMs(),
                'query' => $query
            ];

        } catch (Exception $e) {
            error_log("Meilisearch search error: " . $e->getMessage());
            throw $e;
        }
    }
}

<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include required files
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is authenticated and is a seller
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'SELLER') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    $userId = $_SESSION['user_id'];
    
    // Get store_id for the seller
    $storeStmt = $db->prepare("SELECT store_id FROM stores WHERE user_id = :user_id");
    $storeStmt->execute([':user_id' => $userId]);
    $store = $storeStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$store) {
        throw new Exception('Store not found');
    }
    
    $storeId = $store['store_id'];
    
    // 1. OVERVIEW STATISTICS
    $overviewQuery = "
        SELECT 
            COUNT(*) as total_orders,
            COALESCE(SUM(total_price), 0) as total_revenue,
            SUM(CASE WHEN status = 'waiting_approval' THEN 1 ELSE 0 END) as pending_orders,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_orders,
            SUM(CASE WHEN status = 'on_delivery' THEN 1 ELSE 0 END) as on_delivery_orders,
            SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END) as completed_orders,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_orders
        FROM orders
        WHERE store_id = :store_id
    ";
    
    $overviewStmt = $db->prepare($overviewQuery);
    $overviewStmt->execute([':store_id' => $storeId]);
    $overview = $overviewStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get total products sold
    $productsSoldQuery = "
        SELECT COALESCE(SUM(oi.quantity), 0) as total_products_sold
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        WHERE o.store_id = :store_id AND o.status IN ('approved', 'on_delivery', 'received')
    ";
    
    $productsSoldStmt = $db->prepare($productsSoldQuery);
    $productsSoldStmt->execute([':store_id' => $storeId]);
    $productsSold = $productsSoldStmt->fetch(PDO::FETCH_ASSOC);
    $overview['total_products_sold'] = $productsSold['total_products_sold'];
    
    // 2. MONTHLY STATISTICS (Current Month)
    $monthlyQuery = "
        SELECT 
            COUNT(*) as orders_count,
            COALESCE(SUM(total_price), 0) as revenue,
            SUM(CASE WHEN status = 'received' THEN 1 ELSE 0 END) as completed_orders
        FROM orders
        WHERE store_id = :store_id 
        AND EXTRACT(MONTH FROM created_at) = EXTRACT(MONTH FROM CURRENT_DATE)
        AND EXTRACT(YEAR FROM created_at) = EXTRACT(YEAR FROM CURRENT_DATE)
    ";
    
    $monthlyStmt = $db->prepare($monthlyQuery);
    $monthlyStmt->execute([':store_id' => $storeId]);
    $monthly = $monthlyStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get products sold this month
    $monthlyProductsQuery = "
        SELECT COALESCE(SUM(oi.quantity), 0) as products_sold
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        WHERE o.store_id = :store_id 
        AND EXTRACT(MONTH FROM o.created_at) = EXTRACT(MONTH FROM CURRENT_DATE)
        AND EXTRACT(YEAR FROM o.created_at) = EXTRACT(YEAR FROM CURRENT_DATE)
        AND o.status IN ('approved', 'on_delivery', 'received')
    ";
    
    $monthlyProductsStmt = $db->prepare($monthlyProductsQuery);
    $monthlyProductsStmt->execute([':store_id' => $storeId]);
    $monthlyProducts = $monthlyProductsStmt->fetch(PDO::FETCH_ASSOC);
    $monthly['products_sold'] = $monthlyProducts['products_sold'];
    
    // 3. TOP 10 SELLING PRODUCTS
    $topProductsQuery = "
        SELECT 
            p.product_name,
            SUM(oi.quantity) as total_quantity,
            SUM(oi.price_at_order * oi.quantity) as total_revenue,
            COUNT(DISTINCT o.order_id) as order_count
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        JOIN products p ON oi.product_id = p.product_id
        WHERE o.store_id = :store_id AND o.status IN ('approved', 'on_delivery', 'received')
        GROUP BY p.product_id, p.product_name
        ORDER BY total_quantity DESC
        LIMIT 10
    ";
    
    $topProductsStmt = $db->prepare($topProductsQuery);
    $topProductsStmt->execute([':store_id' => $storeId]);
    $topProducts = $topProductsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. REVENUE BY MONTH (Last 12 months)
    $revenueByMonthQuery = "
        SELECT 
            TO_CHAR(created_at, 'YYYY-MM') as month,
            TO_CHAR(created_at, 'Mon YYYY') as month_name,
            COUNT(*) as order_count,
            COALESCE(SUM(total_price), 0) as revenue
        FROM orders
        WHERE store_id = :store_id 
        AND created_at >= CURRENT_DATE - INTERVAL '12 months'
        GROUP BY TO_CHAR(created_at, 'YYYY-MM'), TO_CHAR(created_at, 'Mon YYYY')
        ORDER BY month DESC
    ";
    
    $revenueByMonthStmt = $db->prepare($revenueByMonthQuery);
    $revenueByMonthStmt->execute([':store_id' => $storeId]);
    $revenueByMonth = $revenueByMonthStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Add products sold per month
    foreach ($revenueByMonth as &$monthData) {
        $monthProductsQuery = "
            SELECT COALESCE(SUM(oi.quantity), 0) as products_sold
            FROM order_items oi
            JOIN orders o ON oi.order_id = o.order_id
            WHERE o.store_id = :store_id 
            AND TO_CHAR(o.created_at, 'YYYY-MM') = :month
            AND o.status IN ('approved', 'on_delivery', 'received')
        ";
        
        $monthProductsStmt = $db->prepare($monthProductsQuery);
        $monthProductsStmt->execute([
            ':store_id' => $storeId,
            ':month' => $monthData['month']
        ]);
        $monthProducts = $monthProductsStmt->fetch(PDO::FETCH_ASSOC);
        $monthData['products_sold'] = $monthProducts['products_sold'];
    }
    
    // Return all statistics
    echo json_encode([
        'success' => true,
        'statistics' => [
            'overview' => $overview,
            'monthly' => $monthly,
            'top_products' => $topProducts,
            'revenue_by_month' => $revenueByMonth
        ]
    ]);
    
} catch (Exception $e) {
    error_log('Export statistics error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to generate statistics: ' . $e->getMessage()
    ]);
}

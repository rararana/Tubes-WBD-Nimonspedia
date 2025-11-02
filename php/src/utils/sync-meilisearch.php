<?php

/**
 * Meilisearch Sync Script
 * 
 * This script synchronizes all products from PostgreSQL to Meilisearch
 * Run this script:
 * - After initial setup
 * - When products are added/updated/deleted in bulk
 * - Periodically via cron job
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/meilisearch.php';

function syncMeilisearch() {
    try {
        echo "Starting Meilisearch sync...\n";

        // Get database connection
        $db = Database::getInstance()->getConnection();
        echo "Database connected.\n";

        // Get Meilisearch client
        $meili = MeilisearchClient::getInstance();
        echo "Meilisearch client initialized.\n";

        // Check if Meilisearch is available
        if (!$meili->isAvailable()) {
            throw new Exception("Meilisearch is not available. Please check the service.");
        }
        echo "Meilisearch service is available.\n";

        // Sync products
        echo "Syncing products...\n";
        $result = $meili->syncProducts($db);

        if ($result['success']) {
            echo "✓ Successfully synced {$result['count']} products to Meilisearch.\n";
            if (isset($result['taskUid'])) {
                echo "Task UID: {$result['taskUid']}\n";
            }
        } else {
            echo "✗ Sync completed with warnings.\n";
        }

        return true;

    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
        error_log("Meilisearch sync failed: " . $e->getMessage());
        return false;
    }
}

// Run sync if called directly
if (php_sapi_name() === 'cli') {
    syncMeilisearch();
} else {
    // If called via web, require authentication
    session_start();
    require_once __DIR__ . '/auth.php';
    
    // Only allow admins/sellers to trigger sync
    if (!isset($_SESSION['user_id'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    header('Content-Type: application/json');
    $success = syncMeilisearch();
    echo json_encode(['success' => $success]);
}

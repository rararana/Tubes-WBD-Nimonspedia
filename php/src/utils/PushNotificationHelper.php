<?php

/**
 * Helper untuk mengirim push notification dari PHP ke Node.js Push Service
 */
class PushNotificationHelper
{
    private $nodeApiUrl;

    public function __construct()
    {
        // URL Node.js API for push notifications
        $this->nodeApiUrl = getenv('NODE_API_URL') ?: 'http://node:3000';
    }

    /**
     * Send order status change notification
     * @param int $orderId
     * @param int $userId Target user ID (buyer or seller)
     * @param string $status New order status
     * @param string|null $storeName Optional store name for context
     * @return bool Success status
     */
    public function sendOrderNotification($orderId, $userId, $status, $storeName = null)
    {
        $url = $this->nodeApiUrl . '/api/push/send-order-notification';

        $payload = [
            'userId' => $userId,
            'orderId' => $orderId,
            'status' => $status,
            'storeName' => $storeName,
        ];

        return $this->sendToNodeApi($url, $payload);
    }

    /**
     * Generic method to send HTTP request to Node.js API
     * @param string $url
     * @param array $payload
     * @return bool
     */
    private function sendToNodeApi($url, $payload)
    {
        try {
            $ch = curl_init($url);

            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5); // 5 second timeout

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            curl_close($ch);

            if ($httpCode >= 200 && $httpCode < 300) {
                error_log("[PUSH] Order notification sent successfully");
                return true;
            } else {
                error_log("[PUSH] Failed to send order notification. HTTP Code: $httpCode");
                return false;
            }
        } catch (Exception $e) {
            error_log("[PUSH] Error sending order notification: " . $e->getMessage());
            return false;
        }
    }
}

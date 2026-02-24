<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\DeliveryBoy;
use App\Models\UserToken;
use App\Helpers\CommonHelper;
use App\Services\LocationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class OrderNotificationService
{
    /**
     * Send order requests to nearby delivery boys
     * 
     * @param Order $order
     * @param int $radiusKm
     * @param int $expiryMinutes
     * @return array
     */
    public static function sendOrderRequests($order, $radiusKm = 5, $expiryMinutes = 10)
    {
        try {
            // Get seller location from order
            $sellerLocation = self::getSellerLocation($order);
            
            if (!$sellerLocation) {
                return [
                    'success' => false,
                    'message' => 'Seller location not found',
                    'notifications_sent' => 0
                ];
            }

            // Find nearby delivery boys
            $nearbyDeliveryBoys = LocationService::findNearbyDeliveryBoys(
                $sellerLocation['latitude'],
                $sellerLocation['longitude'],
                $radiusKm
            );
            

            if ($nearbyDeliveryBoys->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'No delivery boys found within ' . $radiusKm . 'km radius',
                    'notifications_sent' => 0
                ];
            }

            $notificationsSent = 0;
            $expiresAt = Carbon::now()->addMinutes($expiryMinutes);

            // Create order requests and send notifications
            foreach ($nearbyDeliveryBoys as $deliveryBoy) {
                // Refresh delivery boy data to get latest availability status
                $deliveryBoy->refresh();
                
                // Double check if delivery boy is still online before creating request
                if ($deliveryBoy->is_available != 1) {
                    Log::info("Delivery boy went offline, skipping notification", [
                        'delivery_boy_id' => $deliveryBoy->id,
                        'order_id' => $order->id,
                        'is_available' => $deliveryBoy->is_available
                    ]);
                    continue; // Skip this delivery boy
                }
                
                // Create order request
                $orderRequest = OrderRequest::create([
                    'order_id' => $order->id,
                    'delivery_boy_id' => $deliveryBoy->id,
                    'status' => 'pending',
                    'expires_at' => $expiresAt
                ]);

                // Send notification
                if (self::sendOrderRequestNotification($orderRequest)) {
                    $notificationsSent++;
                }
            }

            return [
                'success' => true,
                'message' => 'Order requests sent successfully',
                'notifications_sent' => $notificationsSent,
                'total_delivery_boys' => $nearbyDeliveryBoys->count()
            ];

        } catch (\Exception $e) {
            Log::error('Order notification service error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error sending order requests: ' . $e->getMessage(),
                'notifications_sent' => 0
            ];
        }
    }

    /**
     * Send notification to delivery boy for order request
     * 
     * @param OrderRequest $orderRequest
     * @return bool
     */
    private static function sendOrderRequestNotification($orderRequest)
    {
        try {
            $order = $orderRequest->order;
            $deliveryBoy = $orderRequest->deliveryBoy;

            // Refresh delivery boy data to ensure we have latest availability status
            $deliveryBoy->refresh();

            // Check if delivery boy is online (is_available = 1)
            if ($deliveryBoy->is_available != 1) {
                Log::info("Delivery boy is offline, notification not sent", [
                    'delivery_boy_id' => $deliveryBoy->id,
                    'order_id' => $order->id,
                    'is_available' => $deliveryBoy->is_available
                ]);
                return false;
            }

            // Get FCM tokens for delivery boy
            $userTokens = UserToken::where('user_id', $deliveryBoy->id)
                ->where('type', 'delivery_boy')
                ->get()
                ->pluck('fcm_token', 'platform')
                ->toArray();

            if (empty($userTokens)) {
                Log::warning("No FCM tokens found for delivery boy ID: " . $deliveryBoy->id);
                return false;
            }

            // Prepare notification data
            $title = "New Order Request - #" . $order->id;
            $message = "You have a new delivery request. Order amount: ₹" . $order->final_total . ". Expires in 10 minutes.";
            
            $notificationData = [
                'order_id' => $order->id,
                'order_request_id' => $orderRequest->id,
                'order_amount' => $order->final_total,
                'customer_name' => $order->user->name ?? 'Customer',
                'delivery_address' => $order->address,
                'expires_at' => $orderRequest->expires_at->toISOString(),
                'type' => 'order_request'
            ];

            // Store notification with slug and data
            CommonHelper::createDeliveryBoyNotification(
                $deliveryBoy->id,
                $title,
                $message,
                'order_request',
                $notificationData,
                $order->id,
                null
            );

            // Send notification
            CommonHelper::sendNotification($userTokens, $title, $message, 'order_request', $notificationData);

            return true;

        } catch (\Exception $e) {
            Log::error('Order request notification error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get seller location from order
     * 
     * @param Order $order
     * @return array|null
     */
    private static function getSellerLocation($order)
    {
        try {
            // Get seller from first order item
            $firstItem = $order->items()->first();
            if (!$firstItem) {
                return null;
            }

            $seller = $firstItem->seller;
            if (!$seller) {
                return null;
            }
            // For now, we'll use a default location or get from seller profile
            // You may need to add latitude/longitude fields to sellers table
            return [
                'latitude' => isset($seller->latitude) ? $seller->latitude : 28.6139, // Default Delhi coordinates - replace with actual seller location
                'longitude' => isset($seller->longitude) ? $seller->longitude : 77.2090
            ];

        } catch (\Exception $e) {
            Log::error('Get seller location error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Clean up expired order requests
     * 
     * @return int Number of expired requests cleaned up
     */
    public static function cleanupExpiredRequests()
    {
        try {
            $expiredRequests = OrderRequest::where('status', 'pending')
                ->where('expires_at', '<', Carbon::now())
                ->get();

            $count = 0;
            foreach ($expiredRequests as $request) {
                $request->expire();
                $count++;
            }

            return $count;

        } catch (\Exception $e) {
            Log::error('Cleanup expired requests error: ' . $e->getMessage());
            return 0;
        }
    }
}

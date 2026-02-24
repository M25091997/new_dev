<?php

namespace App\Http\Controllers\API\Deliveryboy;

use App\Http\Controllers\Controller;
use App\Models\OrderRequest;
use App\Models\Order;
use App\Models\DeliveryBoy;
use App\Models\FundTransfer;
use App\Models\DeliveryBoyTransaction;
use App\Models\DeliveryBoyTrip;
use App\Models\OrderStatusList;
use App\Models\Transaction;
use App\Models\QRCodePayment;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SellerWalletTransaction;
use App\Helpers\CommonHelper;
use App\Helpers\TransactionHelper;
use App\Services\LocationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class OrderRequestController extends Controller
{
    /**
     * Calculate delivery boy bonus amount based on distance
     * 
     * @param DeliveryBoy $deliveryBoy
     * @param Order $order
     * @param float|null $distanceKm Distance in kilometers (optional, will calculate if not provided)
     * @return array
     */
    private function calculateDeliveryBoyBonus($deliveryBoy, $order, $distanceKm = null)
    {
        $bonus_type = $deliveryBoy->bonus_type;
        
        $bonus_details = [
            'bonus_type' => $bonus_type,
        ];
        
        $bonus_amount = 0;
        
        // Calculate distance if not provided
        if ($distanceKm === null) {
            $distanceKm = $this->calculateDeliveryDistance($order);
        }
        
        $bonus_details['distance_km'] = round($distanceKm, 2);
        
        // Commission based calculation
        if($bonus_type == DeliveryBoy::$bonusCommission) {
            // Commission-based: 200 meter (0.2 km) to 2 km = ₹20, then ₹10 per km
            if ($distanceKm < 0.2) {
                // Less than 200 meters - no charge or minimum
                $bonus_amount = 0;
            } elseif ($distanceKm <= 2) {
                // 200 meters to 2 km = ₹20 fixed
                $bonus_amount = 20;
            } else {
                // Above 2 km: ₹20 for first 2 km + ₹10 per km for remaining distance
                $remainingKm = $distanceKm - 2;
                $bonus_amount = 20 + ($remainingKm * 10);
            }

            $bonus_details['bonus_type_name'] = DeliveryBoy::$commission;
            $bonus_details['calculation'] = 'Distance-based: ₹20 for 0.2-2km, then ₹10/km';
        } else {
            // Fixed/Salaried: 100 meter (0.1 km) to 4 km = ₹20, then ₹10 per km
            if ($distanceKm < 0.1) {
                // Less than 100 meters - no charge
                $bonus_amount = 0;
            } elseif ($distanceKm <= 4) {
                // 100 meters to 4 km = ₹20 fixed
                $bonus_amount = 20;
            } else {
                // Above 4 km: ₹20 for first 4 km + ₹10 per km for remaining distance
                $remainingKm = $distanceKm - 4;
                $bonus_amount = 20 + ($remainingKm * 10);
            }
            
            $bonus_details['bonus_type_name'] = DeliveryBoy::$fixed;
            $bonus_details['calculation'] = 'Distance-based: ₹20 for 0.1-4km, then ₹10/km';
        }
        
        $bonus_details['bonus_amount'] = round($bonus_amount, 2);
        
        return $bonus_details;
    }
    
    /**
     * Calculate delivery distance from seller to customer
     * 
     * @param Order $order
     * @return float Distance in kilometers
     */
    private function calculateDeliveryDistance($order)
    {
        try {
            // Use total_distance_covered if available (most accurate)
            if ($order->total_distance_covered !== null && $order->total_distance_covered > 0) {
                return floatval($order->total_distance_covered);
            }
            
            // Get seller location from first order item
            $firstItem = $order->items()->first();
            if (!$firstItem) {
                return 0;
            }
            
            $seller = $firstItem->seller;
            if (!$seller || !$seller->latitude || !$seller->longitude) {
                return 0;
            }
            
            // Get customer location from order
            $customerLat = floatval($order->latitude);
            $customerLon = floatval($order->longitude);
            
            if (!$customerLat || !$customerLon) {
                return 0;
            }
            
            // Calculate distance using LocationService
            $distanceResult = LocationService::calculateDistance(
                floatval($seller->latitude),
                floatval($seller->longitude),
                $customerLat,
                $customerLon
            );
            
            $distance = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
            
            return floatval($distance ?? 0);
            
        } catch (\Exception $e) {
            Log::error('Calculate delivery distance error: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Safely fetch a static property from DeliveryBoyTransaction model.
     */
    private function getTransactionPropertyValue(string $property, $default)
    {
        return property_exists(DeliveryBoyTransaction::class, $property)
            ? DeliveryBoyTransaction::${$property}
            : $default;
    }

    /**
     * Calculate earning breakup for a single order using delivery boy transactions.
     */
    private function calculateTripEarningsBreakup(int $deliveryBoyId, int $orderId): array
    {
        $statusSuccess = $this->getTransactionPropertyValue('statusSuccess', 'success');

        $transactions = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoyId)
            ->where('order_id', $orderId)
            ->where('status', $statusSuccess)
            ->get();

        if ($transactions->isEmpty()) {
            return [
                'order_pay' => 0.0,
                'surge_pay' => 0.0,
                'other' => 0.0,
                'debit' => 0.0,
                'total' => 0.0,
            ];
        }

        $debitType = strtolower($this->getTransactionPropertyValue('typeDebit', 'debit'));
        $creditType = strtolower($this->getTransactionPropertyValue('typeCredit', 'credit'));

        $orderPay = 0.0;
        $surgePay = 0.0;
        $other = 0.0;
        $debit = 0.0;

        foreach ($transactions as $txn) {
            $amount = (float) $txn->amount;
            $transactionType = strtolower((string) $txn->transaction_type);

            if ($transactionType === $debitType) {
                $debit += $amount;
                continue;
            }

            $category = strtolower((string) $txn->transaction_category);
            $message = strtolower((string) $txn->message);
            $metadata = $txn->metadata ?? [];
            $component = strtolower((string) data_get($metadata, 'component'));
            $type = strtolower((string) data_get($metadata, 'type'));

            if ($category === 'bonus' || $category === 'payout' || $transactionType === $creditType) {
                $orderPay += $amount;
            } elseif (str_contains($component, 'surge') || str_contains($type, 'surge') || str_contains($message, 'surge')) {
                $surgePay += $amount;
            } elseif ($category === 'adjustment') {
                $other += $amount;
            } else {
                $orderPay += $amount;
            }
        }

        $total = max(0, ($orderPay + $surgePay + $other) - $debit);

        return [
            'order_pay' => round($orderPay, 2),
            'surge_pay' => round($surgePay, 2),
            'other' => round($other, 2),
            'debit' => round($debit, 2),
            'total' => round($total, 2),
        ];
    }

    /**
     * Normalize delivery boy bonus details into array.
     */
    private function normalizeBonusDetails($bonusDetails)
    {
        if (!$bonusDetails) {
            return null;
        }

        if (is_string($bonusDetails)) {
            $decoded = json_decode($bonusDetails, true);
            return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
        }

        return $bonusDetails;
    }

    /**
     * Prepare metadata payload for delivery boy trip record.
     */
    private function buildTripMetadata(Order $order, ?array $bonusDetails, float $cashCollected): array
    {
        $firstItem = $order->items->first();
        $seller = $firstItem ? $firstItem->seller : null;

        $distance = $order->total_distance_covered;

        return [
            'bonus_details' => $bonusDetails,
            'cash_collected' => round($cashCollected, 2),
            'pickup' => [
                'seller_id' => $seller?->id,
                'seller_name' => $seller?->store_name ?? $seller?->name,
                'assigned_at' => optional($order->delivery_boy_assigned_at)->toIso8601String(),
                'picked_at' => optional($order->order_picked_at)->toIso8601String(),
                'distance_km' => $distance !== null ? (float) $distance : null,
            ],
            'drop' => [
                'customer_id' => $order->user_id,
                'customer_name' => optional($order->user)->name,
                'picked_at' => optional($order->order_picked_at)->toIso8601String(),
                'delivered_at' => optional($order->delivery_completed_at)->toIso8601String(),
                'distance_km' => $distance !== null ? (float) $distance : null,
            ],
        ];
    }

    /**
     * Get pending order requests for authenticated delivery boy
     * 
     * @OA\Get(
     *     path="/api/delivery-boy/order-requests",
     *     tags={"Delivery Boy - Order Requests"},
     *     summary="Get pending order requests",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Order requests retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Order requests retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="order_id", type="integer", example=123),
     *                 @OA\Property(property="status", type="string", example="pending"),
     *                 @OA\Property(property="expires_at", type="string", example="2025-09-18T23:30:00Z"),
     *                 @OA\Property(property="distance_to_user", type="number", example=2.5),
     *                 @OA\Property(property="distance_to_seller", type="number", example=1.8),
     *                 @OA\Property(property="seller_info", type="object",
     *                     @OA\Property(property="id", type="integer", example=456),
     *                     @OA\Property(property="name", type="string", example="ABC Store"),
     *                     @OA\Property(property="mobile", type="string", example="9876543210"),
     *                     @OA\Property(property="address", type="string", example="Store Address"),
     *                     @OA\Property(property="latitude", type="number", example=28.6139),
     *                     @OA\Property(property="longitude", type="number", example=77.2090)
     *                 ),
     *                 @OA\Property(property="order", type="object",
     *                     @OA\Property(property="id", type="integer", example=123),
     *                     @OA\Property(property="final_total", type="number", example=150.00),
     *                     @OA\Property(property="address", type="string", example="123 Main St, City"),
     *                     @OA\Property(property="latitude", type="number", example=28.6140),
     *                     @OA\Property(property="longitude", type="number", example=77.2091),
     *                     @OA\Property(property="user", type="object",
     *                         @OA\Property(property="name", type="string", example="John Doe"),
     *                         @OA\Property(property="mobile", type="string", example="9876543210")
     *                     )
     *                 )
     *             ))
     *         )
     *     )
     * )
     */
    public function getPendingRequests(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Delivery boy can accept unlimited orders - no "complete current order first" limit

            // Get all order IDs that are already accepted by any delivery boy
            $acceptedOrderIds = OrderRequest::where('status', 'accepted')
                ->distinct()
                ->pluck('order_id')
                ->toArray();

            // Also check orders table for orders that already have delivery_boy_id assigned
            $assignedOrderIds = Order::whereNotNull('delivery_boy_id')
                ->where('delivery_boy_id', '!=', 0)
                ->pluck('id')
                ->toArray();

            // Also check if THIS delivery boy has already accepted any order requests
            $thisDeliveryBoyAcceptedOrderIds = OrderRequest::where('delivery_boy_id', $deliveryBoy->id)
                ->where('status', 'accepted')
                ->pluck('order_id')
                ->toArray();

            // Get all delivered order IDs (active_status = 6)
            $deliveredOrderIds = Order::where('active_status', OrderStatusList::$delivered)
                ->pluck('id')
                ->toArray();

            // Combine all lists to exclude
            $excludedOrderIds = array_unique(array_merge($acceptedOrderIds, $assignedOrderIds, $thisDeliveryBoyAcceptedOrderIds, $deliveredOrderIds));

            // Get active (non-expired) pending requests with seller information
            // Try multiple approaches to handle timezone issues
            // NOTE: Expiry check commented - delivery boy can accept/reject anytime (no 10/5 min limit)
            
            // Approach 1: Standard Laravel query
            $orderRequests = OrderRequest::with(['order.user', 'order.items.seller'])
                ->where('delivery_boy_id', $deliveryBoy->id)
                ->where('status', 'pending')
                // ->where('expires_at', '>', Carbon::now()) // Expiry disabled - delivery boy can accept anytime
                ->whereNotIn('order_id', $excludedOrderIds) // Exclude already accepted/assigned/delivered orders
                ->whereHas('order', function($query) {
                    $query->where('active_status', '!=', OrderStatusList::$delivered); // Exclude delivered orders
                })
                ->whereNotExists(function($query) {
                    $query->select(DB::raw(1))
                        ->from('order_requests as or2')
                        ->whereColumn('or2.order_id', 'order_requests.order_id')
                        ->where('or2.status', 'accepted'); // Exclude orders that have any accepted request
                })
                ->orderBy('created_at', 'desc')
                ->get();
                
            // If no results, try with raw SQL (database timezone)
            if ($orderRequests->count() == 0) {
                $orderRequests = OrderRequest::with(['order.user', 'order.items.seller'])
                    ->where('delivery_boy_id', $deliveryBoy->id)
                    ->where('status', 'pending')
                    // ->whereRaw('expires_at > NOW()') // Expiry disabled
                    ->whereNotIn('order_id', $excludedOrderIds) // Exclude already accepted/assigned/delivered orders
                    ->whereHas('order', function($query) {
                        $query->where('active_status', '!=', OrderStatusList::$delivered); // Exclude delivered orders
                    })
                    ->whereNotExists(function($query) {
                        $query->select(DB::raw(1))
                            ->from('order_requests as or2')
                            ->whereColumn('or2.order_id', 'order_requests.order_id')
                            ->where('or2.status', 'accepted'); // Exclude orders that have any accepted request
                    })
                    ->orderBy('created_at', 'desc')
                    ->get();
            }
            
            // If still no results, try without time constraint and filter manually
            if ($orderRequests->count() == 0) {
                $allPendingRequests = OrderRequest::with(['order.user', 'order.items.seller'])
                    ->where('delivery_boy_id', $deliveryBoy->id)
                    ->where('status', 'pending')
                    ->whereNotIn('order_id', $excludedOrderIds) // Exclude already accepted/assigned/delivered orders
                    ->whereHas('order', function($query) {
                        $query->where('active_status', '!=', OrderStatusList::$delivered); // Exclude delivered orders
                    })
                    ->whereNotExists(function($query) {
                        $query->select(DB::raw(1))
                            ->from('order_requests as or2')
                            ->whereColumn('or2.order_id', 'order_requests.order_id')
                            ->where('or2.status', 'accepted'); // Exclude orders that have any accepted request
                    })
                    ->orderBy('created_at', 'desc')
                    ->get();
                    
                // Filter expired requests manually in PHP and check for valid orders
                // Expiry check disabled - delivery boy can accept anytime
                $orderRequests = $allPendingRequests->filter(function ($orderRequest) {
                    // return $orderRequest->expires_at > Carbon::now() && $orderRequest->order;
                    return $orderRequest->order;
                });
            }

            // Additional filter: Remove orders that are already assigned/accepted/delivered
            $orderRequests = $orderRequests->filter(function ($orderRequest) use ($excludedOrderIds) {
                $order = $orderRequest->order;
                
                // Skip if order doesn't exist
                if (!$order) {
                    return false;
                }
                
                // Skip if order is delivered (active_status = 6)
                if ($order->active_status == OrderStatusList::$delivered) {
                    return false;
                }
                
                // Skip if order is in excluded list (already accepted/assigned/delivered)
                if (in_array($order->id, $excludedOrderIds)) {
                    return false;
                }
                
                // Skip if order is already assigned to another delivery boy
                if ($order->delivery_boy_id && $order->delivery_boy_id != $orderRequest->delivery_boy_id) {
                    return false;
                }
                
                // Skip if this order has any accepted order request
                $hasAcceptedRequest = OrderRequest::where('order_id', $order->id)
                    ->where('status', 'accepted')
                    ->exists();
                
                if ($hasAcceptedRequest) {
                    return false;
                }
                
                return true;
            });

            // Add distance calculations and essential information only
            $enrichedRequests = $orderRequests->map(function ($orderRequest) use ($deliveryBoy) {
                $order = $orderRequest->order;
                
                // Check if order exists
                if (!$order) {
                    // Log the issue and optionally clean up orphaned records
                    Log::warning("OrderRequest {$orderRequest->id} has no associated order. Consider cleaning up orphaned records.");
                    return null; // Skip this request if order doesn't exist
                }
                
                // Get seller information from first item
                $seller = null;
                if ($order->items && $order->items->count() > 0) {
                    $seller = $order->items->first()->seller;
                }

                // Calculate distances
                $distanceToUser = null;
                $distanceToSeller = null;
                $estimatedDeliveryTime = $order->delivery_time; // Default to order's delivery_time
                $durationToUser = null;
                $durationTextToUser = null;
                $durationToSeller = null;
                $durationTextToSeller = null;

                if ($deliveryBoy->latitude && $deliveryBoy->longitude) {
                    // Distance to user (delivery address)
                    if ($order->latitude && $order->longitude) {
                        $distanceResult = \App\Services\LocationService::calculateDistance(
                            $deliveryBoy->latitude,
                            $deliveryBoy->longitude,
                            $order->latitude,
                            $order->longitude
                        );
                        $distanceToUser = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                        $durationToUser = is_array($distanceResult) ? $distanceResult['duration'] : null;
                        $durationTextToUser = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                        
                        // Calculate estimated delivery time based on duration
                        if ($durationToUser !== null && $durationToUser > 0) {
                            $estimatedTime = now()->addSeconds($durationToUser);
                            $estimatedDeliveryTime = $estimatedTime->format('d-m-Y h:i A');
                        }
                    }

                    // Distance to seller
                    if ($seller && $seller->latitude && $seller->longitude) {
                        $distanceResult = \App\Services\LocationService::calculateDistance(
                            $deliveryBoy->latitude,
                            $deliveryBoy->longitude,
                            $seller->latitude,
                            $seller->longitude
                        );
                        $distanceToSeller = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                        $durationToSeller = is_array($distanceResult) ? $distanceResult['duration'] : null;
                        $durationTextToSeller = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                    }
                }

                // Calculate delivery boy earnings for this order
                $bonusDetails = $this->calculateDeliveryBoyBonus($deliveryBoy, $order);                
                // Create simplified response with only essential information
                return [
                    'id' => $orderRequest->id,
                    'order_id' => $orderRequest->order_id,
                    'status' => $orderRequest->status,
                    'expires_at' => $orderRequest->expires_at,
                    'distance_to_user' => $distanceToUser ? round($distanceToUser, 2) : null,
                    'distance_to_seller' => $distanceToSeller ? round($distanceToSeller, 2) : null,
                    'delivery_boy_earning' => $bonusDetails['bonus_amount'],
                    'earning_type' => $bonusDetails['bonus_type_name'],
                    'seller_info' => $seller ? [
                        'id' => $seller->id,
                        'name' => $seller->name,
                        'store_name' => $seller->store_name ?? $seller->name,
                        'mobile' => $seller->mobile,
                        'address' => $seller->formatted_address ?? $seller->street,
                        'latitude' => $seller->latitude,
                        'longitude' => $seller->longitude
                    ] : null,
                    'order' => [
                        'id' => $order->id,
                        'orders_id' => $order->orders_id,
                        'final_total' => $order->final_total,
                        'delivery_charge' => $order->delivery_charge,
                        'address' => $order->address,
                        'latitude' => $order->latitude,
                        'longitude' => $order->longitude,
                        'delivery_time' => $estimatedDeliveryTime,
                        'estimated_user_duration_seconds' => $durationToUser,
                        'estimated_user_duration_text' => $durationTextToUser,
                        'estimated_seller_duration_seconds' => $durationToSeller,
                        'estimated_seller_duration_text' => $durationTextToSeller,
                        'user' => [
                            'id' => $order->user->id,
                            'name' => $order->user->name,
                            'mobile' => $order->user->mobile,
                            'country_code' => $order->user->country_code
                        ],
                        'items_count' => $order->items()->where('active_status', '!=', 7)->count(),
                        'items' => $order->items()
                            ->where('active_status', '!=', 7) // Exclude cancelled/modified items
                            ->get()
                            ->map(function ($item) {
                            return [
                                'product_name' => $item->product_name,
                                'variant_name' => $item->variant_name,
                                'quantity' => $item->quantity,
                                'price' => $item->price,
                                'sub_total' => $item->sub_total
                            ];
                        })
                    ]
                ];
            })->filter(); // Remove null values

            return CommonHelper::responseSuccessWithData($enrichedRequests, "Order requests retrieved successfully");

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }
    
    /**
     * Accept an order request
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/order-requests/{id}/accept",
     *     tags={"Delivery Boy - Order Requests"},
     *     summary="Accept an order request",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order Request ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Order request accepted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Order accepted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Order request not found or expired",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=0),
     *             @OA\Property(property="message", type="string", example="Order request not found or expired")
     *         )
     *     )
     * )
     */
   public function acceptRequest(Request $request, $id)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            $bonusDetails = null;
            DB::beginTransaction();

            // First check if order request exists (without status filter)
            $orderRequest = OrderRequest::where('id', $id)
                ->where('delivery_boy_id', $deliveryBoy->id)
                ->first();

            if (!$orderRequest) {
                DB::rollBack();
                return CommonHelper::responseError("Order request not found");
            }

            // Check if order is already accepted
            if ($orderRequest->status == 'accepted') {
                DB::rollBack();
                return CommonHelper::responseError("Order already accepted");
            }

            // Check if order is already rejected
            if ($orderRequest->status == 'rejected') {
                DB::rollBack();
                return CommonHelper::responseError("Order already rejected");
            }

            // Check if order request is expired or not pending
            // Expiry check commented - delivery boy can accept anytime (no time limit)
            if ($orderRequest->status != 'pending') {
                DB::rollBack();
                return CommonHelper::responseError("Order request not found or expired");
            }
            // if ($orderRequest->expires_at <= Carbon::now()) {
            //     DB::rollBack();
            //     return CommonHelper::responseError("Order request not found or expired");
            // }

            // Check if order is still available
            $order = $orderRequest->order;
            if ($order->delivery_boy_id) {
                DB::rollBack();
                return CommonHelper::responseError("Order has already been assigned to another delivery boy");
            }

            // Accept the request
            $orderRequest->accept();

            // Generate 6-digit OTP for seller verification
            $sellerOTP = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);

            // Calculate delivery boy bonus details based on distance
            $bonusDetails = $this->calculateDeliveryBoyBonus($deliveryBoy, $order);
            Log::info('Bonus details', ['bonus_details' => $bonusDetails]);
            $bonus_amount = $bonusDetails['bonus_amount'];

            // Assign delivery boy to order and set initial status to "Delivery Boy Assigned"
            // Status will be updated through updateTripStatus API as delivery progresses
            $assignmentTime = now();
            $order->delivery_boy_id = $deliveryBoy->id;
            $order->active_status = OrderStatusList::$processed; // "Delivery Boy Assigned" status
            $order->seller_pickup_otp = $sellerOTP;
            $order->delivery_status = 'assigned';
            $order->delivery_boy_bonus_details = $bonusDetails;
            $order->delivery_boy_bonus_amount = $bonus_amount;
            $order->delivery_boy_assigned_at = $assignmentTime;
            $order->order_picked_at = null;
            $order->delivery_completed_at = null;
            $order->save();

            $order->items()->update([
                'delivery_boy_id' => $deliveryBoy->id,
                'delivery_boy_assigned_at' => $assignmentTime,
                'order_picked_at' => null,
                'delivery_completed_at' => null,
            ]);

            \Log::info('Order accepted - Bonus details saved', [
                'order_id' => $order->id,
                'delivery_boy_id' => $deliveryBoy->id,
                'bonus_amount' => $bonus_amount,
                'bonus_type' => $bonusDetails['bonus_type_name'] ?? 'Unknown'
            ]);

            // Update order items status to "Delivery Boy Assigned"
            $order->items()->update(['active_status' => OrderStatusList::$processed]);

            // Add order status entry
            $orderStatus = [
                'order_id' => $order->id,
                'order_item_id' => 0,
                'status' => OrderStatusList::$processed,
                'created_by' => $deliveryBoy->id,
                'user_type' => 4, // Delivery boy user type
                'delivery_notes' => 'Delivery Boy Assigned',
            ];
            CommonHelper::setOrderStatus($orderStatus);

            // Reject all other pending requests for this order
            OrderRequest::where('order_id', $order->id)
                ->where('id', '!=', $orderRequest->id)
                ->where('status', 'pending')
                ->update(['status' => 'rejected', 'rejection_reason' => 'Order accepted by another delivery boy']);

            // Create trip record when order is accepted
            $order->loadMissing(['items.seller', 'user']);
            $tripEarnings = $this->calculateTripEarningsBreakup($deliveryBoy->id, $order->id);
            
            DeliveryBoyTrip::updateOrCreate(
                [
                    'delivery_boy_id' => $deliveryBoy->id,
                    'order_id' => $order->id,
                ],
                [
                    'parent_order_reference' => $order->parent_order_id,
                    'trip_reference' => $order->orders_id ?? (string) $order->id,
                    'trip_type' => $order->parent_order_id ? 'multi_order' : 'single',
                    'service_date' => $assignmentTime->copy()->toDateString(),
                    'total_earning' => $tripEarnings['total'],
                    'order_pay' => $tripEarnings['order_pay'],
                    'surge_pay' => $tripEarnings['surge_pay'],
                    'other_earning' => $tripEarnings['other'],
                    'cash_collected' => 0.00,
                    'distance_pickup_km' => null,
                    'distance_drop_km' => null,
                    'total_distance_km' => null,
                    'started_at' => $assignmentTime,
                    'picked_at' => null,
                    'delivered_at' => null,
                    'metadata' => null,
                    'status' => 'accept_order',
                ]
            );

            DB::commit();

            // Send notification to customer
            try {
                CommonHelper::sendNotificationOrderStatus($order);
            } catch (\Exception $e) {
                Log::error('Customer notification error: ' . $e->getMessage());
            }

            // Send OTP notification to seller
            $seller = null;
            $sellerData = [];
            $distanceDeliveryBoyToSeller = 0;
            $distanceSellerToCustomer = 0;
            $durationToSeller = null;
            $durationTextToSeller = null;
            $durationToCustomer = null;
            $durationTextToCustomer = null;
            
            try {
                if ($order->items && $order->items->count() > 0) {
                    $seller = $order->items->first()->seller;
                }
                
                if ($seller && $seller->user_id) {
                    $sellerUser = \App\Models\User::find($seller->user_id);
                    if ($sellerUser) {
                        $userTokens = \App\Models\UserToken::where('user_id', $sellerUser->id)
                            ->get()
                            ->pluck('fcm_token', 'platform')
                            ->toArray();

                        if (!empty($userTokens)) {
                            $title = "Delivery Boy Assigned - Order #" . $order->id;
                            $message = "Delivery boy has been assigned to your order. Pickup OTP: " . $sellerOTP;
                            
                            $notificationData = [
                                'order_id' => $order->id,
                                'delivery_boy_name' => $deliveryBoy->name,
                                'seller_pickup_otp' => $sellerOTP,
                                'type' => 'delivery_boy_assigned'
                            ];

                            CommonHelper::sendNotification($userTokens, $title, $message, 'delivery_boy_assigned', $notificationData);
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::error('Seller notification error: ' . $e->getMessage());
            }

            // Calculate distances
            try {
                if ($seller && $deliveryBoy->latitude && $deliveryBoy->longitude && 
                    $seller->latitude && $seller->longitude) {
                    // Distance from delivery boy to seller
                    $distanceResult = \App\Services\LocationService::calculateDistance(
                        $deliveryBoy->latitude,
                        $deliveryBoy->longitude,
                        $seller->latitude,
                        $seller->longitude
                    );
                    $distanceDeliveryBoyToSeller = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                    $durationToSeller = is_array($distanceResult) ? $distanceResult['duration'] : null;
                    $durationTextToSeller = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                }

                if ($seller && $seller->latitude && $seller->longitude && 
                    $order->latitude && $order->longitude) {
                    // Distance from seller to customer
                    $distanceResult = \App\Services\LocationService::calculateDistance(
                        $seller->latitude,
                        $seller->longitude,
                        $order->latitude,
                        $order->longitude
                    );
                    $distanceSellerToCustomer = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                    $durationToCustomer = is_array($distanceResult) ? $distanceResult['duration'] : null;
                    $durationTextToCustomer = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                }
            } catch (\Exception $e) {
                Log::error('Distance calculation error: ' . $e->getMessage());
            }

            // Prepare seller data for response
            if ($seller) {
                $sellerData = [
                    'seller_id' => $seller->id,
                    'seller_name' => $seller->name ?? '',
                    'store_name' => $seller->store_name ?? '',
                    'store_logo' => $seller->logo_url ?? '',
                    'phone_number' => $seller->mobile ?? '',
                    'address' => $seller->formatted_address ?? '',
                    'latitude' => $seller->latitude ?? '',
                    'longitude' => $seller->longitude ?? '',
                    'distance_from_you' => round($distanceDeliveryBoyToSeller, 2) . ' km',
                    'duration_from_you' => $durationTextToSeller,
                    'duration_from_you_seconds' => $durationToSeller,
                    'distance_to_customer' => round($distanceSellerToCustomer, 2) . ' km',
                    'duration_to_customer' => $durationTextToCustomer,
                    'duration_to_customer_seconds' => $durationToCustomer
                ];
            }

            return CommonHelper::responseSuccess([
                'order_id' => $order->id,
                'orders_id' => $order->orders_id ?? "",
                'delivery_status' => 'assigned',
                'seller_pickup_otp' => $sellerOTP,
                'order_amount' => $order->final_total,
                'payment_method' => $order->payment_method,
                'bonus_info' => [
                    'bonus_amount' => $bonus_amount,
                    'bonus_details' => $bonusDetails
                ],
                'seller' => $sellerData,
                'customer_address' => [
                    'address' => $order->address ?? '',
                    'latitude' => $order->latitude ?? '',
                    'longitude' => $order->longitude ?? ''
                ]
            ], "Order accepted successfully. You will earn ₹{$bonus_amount} on completion");

        } catch (\Exception $e) {
            DB::rollBack();
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Reject an order request
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/order-requests/{id}/reject",
     *     tags={"Delivery Boy - Order Requests"},
     *     summary="Reject an order request",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order Request ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="reason", type="string", example="Too far from my location")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Order request rejected successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Order request rejected successfully")
     *         )
     *     )
     * )
     */
   public function rejectRequest(Request $request, $id)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // First check if order request exists (without status filter)
            $orderRequest = OrderRequest::where('id', $id)
                ->where('delivery_boy_id', $deliveryBoy->id)
                ->first();

            if (!$orderRequest) {
                return CommonHelper::responseError("Order request not found");
            }

            // Check if order is already rejected
            if ($orderRequest->status == 'rejected') {
                return CommonHelper::responseError("Order already rejected");
            }

            // Check if order is already accepted
            if ($orderRequest->status == 'accepted') {
                return CommonHelper::responseError("Order already accepted");
            }

            // Check if order request is not pending
            if ($orderRequest->status != 'pending') {
                return CommonHelper::responseError("Order request not found");
            }

            // Reject the request
            $reason = $request->input('reason', 'Delivery boy rejected the order');
            $orderRequest->reject($reason);

            return CommonHelper::responseSuccess("Order request rejected successfully");

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Get active orders for delivery boy
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders",
     *     tags={"Delivery Boy - Active Orders"},
     *     summary="Get active orders list",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Active orders retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Active orders retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="id", type="integer", example=123),
     *                 @OA\Property(property="orders_id", type="string", example="ORD-12345"),
     *                 @OA\Property(property="final_total", type="number", example=150.00),
     *                 @OA\Property(property="active_status", type="integer", example=5),
     *                 @OA\Property(property="status_name", type="string", example="Out For Delivery"),
     *                 @OA\Property(property="address", type="string", example="123 Main St, City"),
     *                 @OA\Property(property="user", type="object",
     *                     @OA\Property(property="name", type="string", example="John Doe"),
     *                     @OA\Property(property="mobile", type="string", example="9876543210")
     *                 )
     *             ))
     *         )
     *     )
     * )
     */
    public function getActiveOrders(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get active orders through order_requests table
            // Filter out cancelled items (active_status = 7) from items relationship
            $activeOrders = Order::with(['user', 'items' => function($query) {
                    $query->where('active_status', '!=', 7); // Exclude cancelled/modified items
                }, 'items.seller'])
                ->join('order_requests', 'orders.id', '=', 'order_requests.order_id')
                ->where('order_requests.delivery_boy_id', $deliveryBoy->id)
                ->where('order_requests.status', 'accepted')
                ->where('orders.active_status', OrderStatusList::$outForDelivery)
                ->whereIn('orders.delivery_status', ['assigned', 'reached_seller', 'picked_up', 'reached_customer'])
                ->select('orders.*')
                ->orderBy('orders.updated_at', 'desc')
                ->get();

            $enrichedOrders = $activeOrders->map(function ($order) use ($deliveryBoy) {
                // Get seller information from first item
                $seller = null;
                if ($order->items && $order->items->count() > 0) {
                    $seller = $order->items->first()->seller;
                }

                // Calculate delivery boy earnings for this order
                $bonusDetails = $this->calculateDeliveryBoyBonus($deliveryBoy, $order);

                // Calculate distances and durations
                $distanceToUser = null;
                $durationToUser = null;
                $durationTextToUser = null;
                $distanceToSeller = null;
                $durationToSeller = null;
                $durationTextToSeller = null;

                if ($deliveryBoy->latitude && $deliveryBoy->longitude) {
                    // Distance to user (delivery address)
                    if ($order->latitude && $order->longitude) {
                        $distanceResult = \App\Services\LocationService::calculateDistance(
                            $deliveryBoy->latitude,
                            $deliveryBoy->longitude,
                            $order->latitude,
                            $order->longitude
                        );
                        $distanceToUser = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                        $durationToUser = is_array($distanceResult) ? $distanceResult['duration'] : null;
                        $durationTextToUser = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                    }

                    // Distance to seller
                    if ($seller && $seller->latitude && $seller->longitude) {
                        $distanceResult = \App\Services\LocationService::calculateDistance(
                            $deliveryBoy->latitude,
                            $deliveryBoy->longitude,
                            $seller->latitude,
                            $seller->longitude
                        );
                        $distanceToSeller = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                        $durationToSeller = is_array($distanceResult) ? $distanceResult['duration'] : null;
                        $durationTextToSeller = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                    }
                }

                return [
                    'id' => $order->id,
                    'orders_id' => $order->orders_id,
                    'final_total' => $order->final_total,
                    'delivery_charge' => $order->delivery_charge,
                    'delivery_boy_earning' => $bonusDetails['bonus_amount'],
                    'earning_type' => $bonusDetails['bonus_type_name'],
                    'active_status' => $order->active_status,
                    'status_name' => OrderStatusList::$orderOutForDelivery,
                    'delivery_status' => $order->delivery_status,
                    'address' => $order->address,
                    'latitude' => $order->latitude,
                    'longitude' => $order->longitude,
                    'delivery_time' => $order->delivery_time,
                    'payment_method' => $order->payment_method,
                    'distance_to_user' => $distanceToUser ? round($distanceToUser, 2) : null,
                    'duration_to_user' => $durationTextToUser,
                    'distance_to_seller' => $distanceToSeller ? round($distanceToSeller, 2) : null,
                    'duration_to_seller' => $durationTextToSeller,
                    'user' => [
                        'id' => $order->user->id,
                        'name' => $order->user->name,
                        'mobile' => $order->user->mobile,
                        'country_code' => $order->user->country_code,
                    ],
                    'seller' => $seller ? [
                        'id' => $seller->id,
                        'name' => $seller->name,
                        'store_name' => $seller->store_name ?? $seller->name,
                        'mobile' => $seller->mobile,
                        'logo' => $seller->logo_url,
                        'address' => $seller->formatted_address ?? $seller->street,
                        'latitude' => $seller->latitude,
                        'longitude' => $seller->longitude
                    ] : null,
                    'items_count' => $order->items->count(),
                    'created_at' => $order->created_at,
                    'updated_at' => $order->updated_at
                ];
            });

            return CommonHelper::responseSuccess($enrichedOrders, "Active orders retrieved successfully");

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Get detailed information of an active order
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders/{id}/details",
     *     tags={"Delivery Boy - Active Orders"},
     *     summary="Get active order details",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Order details retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Order details retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="order", type="object"),
     *                 @OA\Property(property="user", type="object"),
     *                 @OA\Property(property="items", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="seller_info", type="object")
     *             )
     *         )
     *     )
     * )
     */
    public function getActiveOrderDetails(Request $request, $id)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get the active order with all details through order_requests table
            // Active orders can be in status: 3 (Assigned), 4 (Pickuped), 5 (Out For Delivery), 10 (Reached)
            $order = Order::with(['user', 'items.seller'])
                ->join('order_requests', 'orders.id', '=', 'order_requests.order_id')
                ->where('orders.id', $id)
                ->where('order_requests.delivery_boy_id', $deliveryBoy->id)
                ->where('order_requests.status', 'accepted')
                ->whereIn('orders.active_status', [
                    OrderStatusList::$processed,    // 3 = Delivery Boy Assigned
                    OrderStatusList::$shipped,      // 4 = Pickuped
                    OrderStatusList::$outForDelivery, // 5 = Out For Delivery
                    OrderStatusList::$reached       // 10 = Reached
                ])
                ->whereIn('orders.delivery_status', ['assigned', 'reached_seller', 'picked_up', 'reached_customer'])
                ->select('orders.*')
                ->first();

            if (!$order) {
                return CommonHelper::responseError("Active order not found");
            }

            // Get seller information from first item
            $seller = null;
            if ($order->items && $order->items->count() > 0) {
                $seller = $order->items->first()->seller;
            }

            // Calculate distances
            $distanceToUser = null;
            $distanceToSeller = null;
            $durationToUser = null;
            $durationTextToUser = null;
            $durationToSeller = null;
            $durationTextToSeller = null;

            if ($deliveryBoy->latitude && $deliveryBoy->longitude) {
                // Distance to user (delivery address)
                if ($order->latitude && $order->longitude) {
                    $distanceResult = \App\Services\LocationService::calculateDistance(
                        $deliveryBoy->latitude,
                        $deliveryBoy->longitude,
                        $order->latitude,
                        $order->longitude
                    );
                    $distanceToUser = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                    $durationToUser = is_array($distanceResult) ? $distanceResult['duration'] : null;
                    $durationTextToUser = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                }

                // Distance to seller
                if ($seller && $seller->latitude && $seller->longitude) {
                    $distanceResult = \App\Services\LocationService::calculateDistance(
                        $deliveryBoy->latitude,
                        $deliveryBoy->longitude,
                        $seller->latitude,
                        $seller->longitude
                    );
                    $distanceToSeller = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                    $durationToSeller = is_array($distanceResult) ? $distanceResult['duration'] : null;
                    $durationTextToSeller = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                }
            }

            $orderDetails = [
                'order' => [
                    'id' => $order->id,
                    'orders_id' => $order->orders_id,
                    'final_total' => $order->final_total,
                    'delivery_charge' => $order->delivery_charge,
                    'payment_method' => $order->payment_method,
                    'address' => $order->address,
                    'latitude' => $order->latitude,
                    'longitude' => $order->longitude,
                    'delivery_time' => $order->delivery_time,
                    'active_status' => $order->active_status,
                    'status_name' => $this->getStatusName($order->active_status),
                    'delivery_status' => $order->delivery_status,
                    'created_at' => $order->created_at,
                    'updated_at' => $order->updated_at
                ],
                'user' => [
                    'id' => $order->user->id,
                    'name' => $order->user->name,
                    'mobile' => $order->user->mobile,
                    'country_code' => $order->user->country_code,
                    'email' => $order->user->email
                ],
                'items' => $order->items()
                    ->where('active_status', '!=', 7) // Exclude cancelled/modified items
                    ->get()
                    ->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'product_name' => $item->product_name,
                            'variant_name' => $item->variant_name,
                            'image' => $item->productVariant->product->image_url,
                            'quantity' => $item->quantity,
                            'price' => $item->price,
                            'sub_total' => $item->sub_total
                        ];
                    }),
                'seller_info' => $seller ? [
                    'id' => $seller->id,
                    'name' => $seller->name,
                    'store_name' => $seller->store_name ?? $seller->name,
                    'logo' => $seller->logo_url,
                    'mobile' => $seller->mobile,
                    'address' => $seller->formatted_address ?? $seller->street,
                    'latitude' => $seller->latitude,
                    'longitude' => $seller->longitude
                ] : null,
                'distances' => [
                    'to_user' => $distanceToUser ? round($distanceToUser, 2) : null,
                    'to_user_duration' => $durationTextToUser,
                    'to_user_duration_seconds' => $durationToUser,
                    'to_seller' => $distanceToSeller ? round($distanceToSeller, 2) : null,
                    'to_seller_duration' => $durationTextToSeller,
                    'to_seller_duration_seconds' => $durationToSeller
                ]
            ];

            return CommonHelper::responseSuccess($orderDetails, "Order details retrieved successfully");

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Generate QR Code for COD order payment
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders/{id}/generate-qr",
     *     tags={"Delivery Boy - Active Orders"},
     *     summary="Generate Razorpay QR Code for COD order payment",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="QR Code generated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="QR Code generated successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="qr_id", type="string", example="qr_1234567890"),
     *                 @OA\Property(property="qr_string", type="string", example="upi://pay?pa=merchant@razorpay&pn=Merchant&am=500.00&cu=INR"),
     *                 @OA\Property(property="qr_image_content", type="string", example="data:image/png;base64,iVBORw0KGgoAAAANS..."),
     *                 @OA\Property(property="amount", type="number", format="float", example=500.00),
     *                 @OA\Property(property="status", type="string", example="active"),
     *                 @OA\Property(property="short_url", type="string", example="https://rzp.io/qr/xxxxx")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Order is not COD or QR code generation failed"
     *     )
     * )
     */
    public function generateQRCodeForOrder(Request $request, $id)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get the order - must be assigned to this delivery boy and in "Reached" status
            $order = Order::join('order_requests', 'orders.id', '=', 'order_requests.order_id')
                ->where('orders.id', $id)
                ->where('order_requests.delivery_boy_id', $deliveryBoy->id)
                ->where('order_requests.status', 'accepted')
                ->where('orders.active_status', OrderStatusList::$reached)
                ->select('orders.*')
                ->first();

            if (!$order) {
                return CommonHelper::responseError("Order not found or not assigned to you or not in 'Reached' status");
            }

            // Check if order is COD
            $isCOD = (strtolower($order->payment_method ?? '') === 'cod');
            if (!$isCOD) {
                return CommonHelper::responseError("QR Code can only be generated for COD orders");
            }

            // Load customer details
            $order->loadMissing('user');
            $customer = $order->user;

            if (!$customer) {
                return CommonHelper::responseError("Customer details not found for this order");
            }

            $customerName = $customer->name ?? 'Customer';
            $customerContact = $customer->mobile ?? '9999999999';
            $customerEmail = $customer->email ?? null;

            // Get order amount
            $orderAmount = floatval($order->final_total ?? 0);
            if ($orderAmount <= 0) {
                return CommonHelper::responseError("Invalid order amount");
            }

            // Generate QR Code
            $qrCodeData = TransactionHelper::createRazorpayQRCode(
                $order->id,
                $orderAmount,
                $customerName,
                $customerContact,
                $customerEmail,
                true // fixed_amount = true for COD orders
            );

            if (!$qrCodeData) {
                return CommonHelper::responseError("Failed to generate QR Code. Please try again or collect cash.");
            }

            // Store QR code ID in cache for polling (valid for 1 hour)
            $cacheKey = "order_qr_code_{$order->id}";
            Cache::put($cacheKey, $qrCodeData['qr_id'], now()->addHour());

            // Store QR code in database for tracking and webhook updates
            try {
                $qrCreatedAt = null;
                if (isset($qrCodeData['created_at'])) {
                    // Handle both timestamp and datetime formats
                    if (is_numeric($qrCodeData['created_at'])) {
                        $qrCreatedAt = date('Y-m-d H:i:s', $qrCodeData['created_at']);
                    } else {
                        $qrCreatedAt = $qrCodeData['created_at'];
                    }
                }
                
                $qrPayment = QRCodePayment::updateOrCreate(
                    [
                        'qr_id' => $qrCodeData['qr_id'], // Use qr_id as unique identifier
                    ],
                    [
                        'order_id' => $order->id,
                        'amount' => $orderAmount,
                        'status' => QRCodePayment::$statusPending,
                        'qr_data' => json_encode($qrCodeData), // Store as JSON string
                        'qr_created_at' => $qrCreatedAt ?: now(),
                    ]
                );
                
                Log::info('QR code stored in database successfully', [
                    'id' => $qrPayment->id,
                    'order_id' => $order->id,
                    'qr_id' => $qrCodeData['qr_id'],
                    'amount' => $orderAmount
                ]);
            } catch (\Illuminate\Database\QueryException $e) {
                // Handle database errors specifically
                Log::error('Database error storing QR code', [
                    'order_id' => $order->id,
                    'qr_id' => $qrCodeData['qr_id'] ?? null,
                    'error' => $e->getMessage(),
                    'sql_state' => $e->getSqlState() ?? null,
                    'error_code' => $e->getCode()
                ]);
                // Continue even if database save fails
            } catch (\Exception $e) {
                Log::error('Failed to store QR code in database', [
                    'order_id' => $order->id,
                    'qr_id' => $qrCodeData['qr_id'] ?? null,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                // Continue even if database save fails
            }

            return CommonHelper::responseSuccessWithData("QR Code generated successfully", $qrCodeData);

        } catch (\Exception $e) {
            Log::error('Generate QR Code error: ' . $e->getMessage() . ' | Line: ' . $e->getLine() . ' | File: ' . $e->getFile());
            return CommonHelper::responseError("Unable to generate QR Code. Please try again or collect cash.");
        }
    }


    /**
     * Check Razorpay Payment Status by QR ID or Payment ID
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders/{id}/check-qr-payment",
     *     tags={"Active Orders"},
     *     summary="Check Razorpay Payment Status by QR ID or Payment ID",
     *     description="Check Razorpay payment status by qr_id (preferred) or payment_id. If qr_id is provided, fetches payments associated with that QR code.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer", example=123)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="qr_id", type="string", example="qr_1234567890", description="Razorpay QR Code ID (preferred)"),
     *             @OA\Property(property="payment_id", type="string", example="pay_MNqwertyuiop123", description="Razorpay Payment ID (alternative)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment status retrieved successfully"
     *     )
     * )
     */
    public function checkPaymentStatusByPaymentId(Request $request, $id)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get QR ID or Payment ID from request
            $qrId = $request->input('qr_id');
            $paymentId = $request->input('payment_id');

            if (empty($qrId) && empty($paymentId)) {
                return CommonHelper::responseError("Either qr_id or payment_id is required in request body");
            }

            // Get Razorpay credentials
            $razorpayKey = \App\Models\Setting::get_value("razorpay_key");
            $razorpaySecret = \App\Models\Setting::get_value("razorpay_secret_key");

            if (empty($razorpayKey) || empty($razorpaySecret)) {
                return CommonHelper::responseError("Razorpay credentials not configured");
            }

            $api = new \Razorpay\Api\Api($razorpayKey, $razorpaySecret);

            try {
                $payment = null;
                $qrCode = null;
                $paymentIdFromQR = null; // Store payment ID found from QR code
                $paymentIdsFromQR = []; // Store all payment IDs found
                $qrPaymentRecord = null; // Database record

                // If QR ID is provided, first check database for stored payment_id
                if (!empty($qrId)) {
                    // Check database first - webhook might have already stored payment_id
                    $qrPaymentRecord = \App\Models\QRCodePayment::where('qr_id', $qrId)->first();
                    
                    if ($qrPaymentRecord && $qrPaymentRecord->payment_id) {
                        // Payment ID found in database (from webhook)
                        $paymentIdFromQR = $qrPaymentRecord->payment_id;
                        $paymentIdsFromQR = [$paymentIdFromQR];
                        
                        Log::info('Payment ID found in database (from webhook)', [
                            'qr_id' => $qrId,
                            'payment_id' => $paymentIdFromQR,
                            'order_id' => $qrPaymentRecord->order_id,
                            'status' => $qrPaymentRecord->status
                        ]);
                        
                        // Try to fetch payment details using stored payment_id
                        try {
                            $payment = $api->payment->fetch($paymentIdFromQR);
                            Log::info('Successfully fetched payment using stored payment_id from database', [
                                'qr_id' => $qrId,
                                'payment_id' => $paymentIdFromQR,
                                'payment_status' => $payment->status ?? 'unknown'
                            ]);
                        } catch (\Exception $e) {
                            Log::warning('Could not fetch payment using stored payment_id', [
                                'qr_id' => $qrId,
                                'payment_id' => $paymentIdFromQR,
                                'error' => $e->getMessage()
                            ]);
                            // Continue to fetch QR code and verify
                        }
                    }
                }

                // If QR ID is provided and payment not found from database, fetch QR code and get payments
                if (!empty($qrId) && !$payment) {
                    // Fetch QR code details
                    $qrCode = $api->qrCode->fetch($qrId);
                    $qrArray = $qrCode->toArray();
                    $qrStatus = $qrArray['status'] ?? 'unknown';
                    
                    Log::info('QR Code verification started', [
                        'qr_id' => $qrId,
                        'qr_status' => $qrStatus,
                        'qr_data_keys' => array_keys($qrArray),
                        'qr_full_data' => $qrArray // Log full data for debugging
                    ]);
                    
                    // Method 1: Check QR code status
                    // Razorpay QR codes have different statuses:
                    // - 'paid' = Payment was successful (definite)
                    // - 'closed' = QR closed (could be payment OR expiration)
                    // - 'active' = QR is still active
                    $paymentLikelySuccess = false;
                    $paymentDefiniteSuccess = false;
                    
                    if ($qrStatus === 'paid') {
                        // Status is 'paid' - payment was definitely successful
                        $paymentDefiniteSuccess = true;
                        $paymentLikelySuccess = true;
                        Log::info('QR code status is PAID - payment was definitely successful', [
                            'qr_id' => $qrId
                        ]);
                    } elseif ($qrStatus === 'closed') {
                        // Status is 'closed' - need to determine if it was due to payment or expiration
                        $closeBy = $qrArray['close_by'] ?? null;
                        $closedAt = $qrArray['closed_at'] ?? null;
                        $hasPayments = isset($qrArray['payments']) && is_array($qrArray['payments']) && count($qrArray['payments']) > 0;
                        
                        // If QR has payments array, payment was made
                        if ($hasPayments) {
                            $paymentDefiniteSuccess = true;
                            $paymentLikelySuccess = true;
                            Log::info('QR code is closed and has payments array - payment was successful', [
                                'qr_id' => $qrId,
                                'payments_count' => count($qrArray['payments'])
                            ]);
                        } elseif ($closeBy && $closedAt) {
                            // Check if QR was closed before expiration time (likely payment)
                            // If closed_at is before close_by, it was likely closed due to payment
                            // If closed_at equals close_by, it expired
                            if ($closedAt < $closeBy) {
                                $paymentLikelySuccess = true;
                                Log::info('QR code closed before expiration time - payment likely successful', [
                                    'qr_id' => $qrId,
                                    'closed_at' => $closedAt,
                                    'close_by' => $closeBy,
                                    'time_diff' => $closeBy - $closedAt
                                ]);
                            } else {
                                Log::info('QR code closed at expiration time - likely expired, not payment', [
                                    'qr_id' => $qrId,
                                    'closed_at' => $closedAt,
                                    'close_by' => $closeBy
                                ]);
                            }
                        }
                    }
                    
                    // Method 2: Check if QR code has payments array in response
                    // Razorpay QR code object contains payment IDs when payment is made
                    if (isset($qrArray['payments']) && is_array($qrArray['payments']) && count($qrArray['payments']) > 0) {
                        // Store all payment IDs found
                        $paymentIdsFromQR = $qrArray['payments'];
                        $paymentIdFromQR = $qrArray['payments'][0]; // Get first payment ID
                        
                        Log::info('Found payments array in QR code - attempting to verify payment', [
                            'qr_id' => $qrId,
                            'payments_count' => count($qrArray['payments']),
                            'payment_ids' => $paymentIdsFromQR
                        ]);
                        
                        // Try to fetch payment details for ALL payment IDs found
                        // This ensures we verify payment even if first one fails
                        foreach ($paymentIdsFromQR as $pid) {
                            if (!$payment && $pid) {
                                try {
                                    $payment = $api->payment->fetch($pid);
                                    $paymentIdFromQR = $pid; // Update to the successful one
                                    Log::info('Successfully verified payment from QR code', [
                                        'qr_id' => $qrId,
                                        'payment_id' => $pid,
                                        'payment_status' => $payment->status ?? 'unknown'
                                    ]);
                                    break; // Found valid payment, stop searching
                                } catch (\Exception $e) {
                                    Log::warning('Could not fetch payment, trying next payment_id', [
                                        'qr_id' => $qrId,
                                        'payment_id' => $pid,
                                        'error' => $e->getMessage()
                                    ]);
                                    // Continue to next payment ID
                                }
                            }
                        }
                        
                        // If still no payment found but we have payment IDs, log for debugging
                        if (!$payment && $paymentIdFromQR) {
                            Log::warning('Payment IDs found in QR code but could not fetch any payment details', [
                                'qr_id' => $qrId,
                                'payment_ids' => $paymentIdsFromQR,
                                'note' => 'Payment IDs are available but verification failed. Payment may still be valid.'
                            ]);
                        }
                    }
                    
                    // Method 3: Check QR code object for payment_id field (alternative structure)
                    if (!$payment && !$paymentIdFromQR && isset($qrArray['payment_id'])) {
                        $paymentIdFromQR = $qrArray['payment_id'];
                        $paymentIdsFromQR = [$paymentIdFromQR];
                        
                        Log::info('Found payment_id field in QR code - attempting to verify', [
                            'qr_id' => $qrId,
                            'payment_id' => $paymentIdFromQR
                        ]);
                        
                        try {
                            $payment = $api->payment->fetch($paymentIdFromQR);
                            Log::info('Successfully verified payment from QR code payment_id field', [
                                'qr_id' => $qrId,
                                'payment_id' => $paymentIdFromQR,
                                'payment_status' => $payment->status ?? 'unknown'
                            ]);
                        } catch (\Exception $e) {
                            Log::warning('Could not verify payment, but payment_id found in QR code', [
                                'qr_id' => $qrId,
                                'payment_id' => $paymentIdFromQR,
                                'error' => $e->getMessage(),
                                'note' => 'Payment ID is available but verification failed. Payment may still be valid.'
                            ]);
                            // Keep paymentIdFromQR even if fetch fails - we'll return it in response
                        }
                    }
                    
                    // Method 4: Search recent payments by QR code reference in notes
                    // This is a fallback method if QR code doesn't directly reference payment
                    // If QR is closed, search more aggressively
                    if (!$payment) {
                        try {
                            // If QR is closed, search more payments (up to 200) and by time range
                            $searchCount = ($qrStatus === 'closed' || $qrStatus === 'paid') ? 200 : 50;
                            $qrAmount = isset($qrArray['payment_amount']) ? floatval($qrArray['payment_amount'] / 100) : null;
                            $qrClosedAt = isset($qrArray['closed_at']) ? $qrArray['closed_at'] : null;
                            
                            Log::info('Searching payments for QR code', [
                                'qr_id' => $qrId,
                                'qr_status' => $qrStatus,
                                'search_count' => $searchCount,
                                'qr_amount' => $qrAmount,
                                'qr_closed_at' => $qrClosedAt
                            ]);
                            
                            // Fetch payments and search for QR code reference
                            $payments = $api->payment->all([
                                'count' => $searchCount,
                                'skip' => 0
                            ]);
                            
                            if ($payments && isset($payments->items)) {
                                Log::info('Searching through payments', [
                                    'total_payments' => count($payments->items)
                                ]);
                                
                                foreach ($payments->items as $pay) {
                                    $payArray = $pay->toArray();
                                    
                                    // Check multiple possible fields where QR ID might be stored
                                    $paymentQrId = $payArray['notes']['qr_id'] ?? 
                                                   $payArray['notes']['qr_code_id'] ?? 
                                                   $payArray['qr_code_id'] ??
                                                   $payArray['notes']['order_id'] ?? null; // Sometimes order_id in notes
                                    
                                    // Also check if payment amount matches QR amount
                                    $paymentAmount = isset($payArray['amount']) ? floatval($payArray['amount'] / 100) : null;
                                    $amountMatch = ($qrAmount && $paymentAmount && abs($qrAmount - $paymentAmount) < 0.01);
                                    
                                    // Check if payment time is close to QR closed time (within 5 minutes)
                                    $paymentTime = isset($payArray['created_at']) ? $payArray['created_at'] : null;
                                    $timeMatch = false;
                                    if ($qrClosedAt && $paymentTime) {
                                        $timeDiff = abs($paymentTime - $qrClosedAt);
                                        $timeMatch = ($timeDiff <= 300); // 5 minutes
                                    }
                                    
                                    // Match by QR ID
                                    if ($paymentQrId == $qrId) {
                                        // Found payment related to this QR code
                                        if (in_array($pay->status, ['captured', 'authorized'])) {
                                            $payment = $pay;
                                            Log::info('Found payment via QR ID match in payments API', [
                                                'qr_id' => $qrId,
                                                'payment_id' => $pay->id,
                                                'payment_status' => $pay->status,
                                                'amount_match' => $amountMatch,
                                                'time_match' => $timeMatch
                                            ]);
                                            break;
                                        }
                                    }
                                    // If QR is closed and amount/time matches, likely the payment
                                    elseif (($qrStatus === 'closed' || $qrStatus === 'paid') && $amountMatch && $timeMatch) {
                                        if (in_array($pay->status, ['captured', 'authorized'])) {
                                            $payment = $pay;
                                            Log::info('Found payment via amount and time match (QR closed)', [
                                                'qr_id' => $qrId,
                                                'payment_id' => $pay->id,
                                                'payment_status' => $pay->status,
                                                'qr_amount' => $qrAmount,
                                                'payment_amount' => $paymentAmount,
                                                'time_diff' => isset($timeDiff) ? $timeDiff : null
                                            ]);
                                            break;
                                        }
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            Log::warning('Could not search payments via payments API', [
                                'qr_id' => $qrId,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                    
                    // Method 5: If QR is closed and still no payment found, log full QR data for debugging
                    if (!$payment && ($qrStatus === 'closed' || $qrStatus === 'paid')) {
                        Log::warning('QR code is closed/paid but payment not found', [
                            'qr_id' => $qrId,
                            'qr_status' => $qrStatus,
                            'qr_full_data' => $qrArray,
                            'suggestion' => 'Payment might be in Razorpay but not linked to QR code. Check Razorpay dashboard manually.'
                        ]);
                    }
                } 
                // If payment_id is provided directly, fetch payment
                elseif (!empty($paymentId)) {
                $payment = $api->payment->fetch($paymentId);
                }

                // If no payment found, check QR code status to provide better feedback
                if (!$payment) {
                    if (!empty($qrId) && $qrCode) {
                        $qrStatus = $qrCode->status ?? 'unknown';
                        $qrArray = $qrCode->toArray();
                        
                        // Determine message based on QR code status and analysis
                        $message = 'QR code is active but no payment has been made yet';
                        $closedAt = isset($qrArray['closed_at']) ? date('Y-m-d H:i:s', $qrArray['closed_at']) : null;
                        $createdAt = isset($qrArray['created_at']) ? date('Y-m-d H:i:s', $qrArray['created_at']) : null;
                        $timeSinceClosed = null;
                        $paymentSuccess = false;
                        $paymentLikely = false;
                        
                        if ($qrStatus === 'paid') {
                            // Status is 'paid' - payment was definitely successful
                            $paymentSuccess = true;
                            $paymentLikely = true;
                            $message = '✅ Payment was SUCCESSFUL! QR code status is "paid". However, payment details could not be retrieved from API. Please check Razorpay dashboard or provide payment_id for complete details.';
                        } elseif ($qrStatus === 'closed') {
                            $now = time();
                            $closedTime = $qrArray['closed_at'] ?? 0;
                            $closeBy = $qrArray['close_by'] ?? null;
                            $timeSinceClosed = $now - $closedTime;
                            $hasPayments = isset($qrArray['payments']) && is_array($qrArray['payments']) && count($qrArray['payments']) > 0;
                            
                            // Check if QR has payments array (definite payment)
                            if ($hasPayments) {
                                $paymentSuccess = true;
                                $paymentLikely = true;
                                $message = '✅ Payment was SUCCESSFUL! QR code has payment records. However, payment details could not be fetched. Please check Razorpay dashboard.';
                            } elseif ($closeBy && $closedTime < $closeBy) {
                                // Closed before expiration - likely payment
                                $paymentLikely = true;
                                $timeBeforeExpiry = $closeBy - $closedTime;
                                if ($timeSinceClosed <= 3600) { // Closed within last hour
                                    $message = '✅ Payment LIKELY SUCCESSFUL! QR code was closed before expiration time (likely due to payment). However, payment details could not be retrieved automatically. Please check Razorpay dashboard or provide payment_id.';
                                } else {
                                    $message = '⚠️ QR code was closed before expiration (payment may have been made). Please check Razorpay dashboard or provide payment_id for verification.';
                                }
                            } elseif ($timeSinceClosed <= 300) { // Closed within last 5 minutes
                                // Very recent closure - likely payment
                                $paymentLikely = true;
                                $message = '✅ Payment LIKELY SUCCESSFUL! QR code was closed very recently (likely due to payment). Please check Razorpay dashboard or provide payment_id.';
                            } else {
                                $message = '⚠️ QR code is closed. Could be due to payment or expiration. Please check Razorpay dashboard or provide payment_id for verification.';
                            }
                        } elseif ($qrStatus === 'active') {
                            $message = 'QR code is active. No payment has been made yet.';
                        }
                        
                        // Extract payment IDs from QR code if available
                        $paymentIdsFromQRCode = [];
                        if (isset($qrArray['payments']) && is_array($qrArray['payments']) && count($qrArray['payments']) > 0) {
                            $paymentIdsFromQRCode = $qrArray['payments'];
                        } elseif (isset($qrArray['payment_id'])) {
                            $paymentIdsFromQRCode = [$qrArray['payment_id']];
                        }
                        
                        // If payment_id found in database (from webhook), use that
                        if ($qrPaymentRecord && $qrPaymentRecord->payment_id) {
                            if (!in_array($qrPaymentRecord->payment_id, $paymentIdsFromQRCode)) {
                                $paymentIdsFromQRCode[] = $qrPaymentRecord->payment_id;
                            }
                            $paymentIdFromQR = $qrPaymentRecord->payment_id;
                            
                            // Update status based on database record
                            if ($qrPaymentRecord->status === \App\Models\QRCodePayment::$statusPaid) {
                                $paymentSuccess = true;
                                $paymentLikely = true;
                            }
                        }
                        
                        // Update message if payment_id found but verification failed
                        if (!empty($paymentIdsFromQRCode) && !$payment) {
                            if ($qrPaymentRecord && $qrPaymentRecord->payment_id) {
                                $message = '✅ Payment ID found in database (from webhook)! Payment was successful. However, payment details could not be fetched from Razorpay API. Payment was verified via webhook.';
                            } else {
                                $message = '✅ Payment ID found in QR code! Payment was likely successful. However, payment details could not be fetched automatically. Use the payment_id below to verify payment manually.';
                            }
                            $paymentLikely = true; // If payment_id exists, payment likely successful
                        }
                        
                        return CommonHelper::responseSuccessWithData($message, [
                            'qr_id' => $qrId,
                            'qr_status' => $qrStatus,
                            'payment_found' => false,
                            'payment_verified' => $payment ? true : false, // Whether payment was successfully verified
                            'payment_success' => $paymentSuccess, // Definite payment success
                            'payment_likely' => $paymentLikely, // Likely payment success
                            'payment_id' => !empty($paymentIdsFromQRCode) ? $paymentIdsFromQRCode[0] : null, // Payment ID from QR code or database
                            'payment_ids' => $paymentIdsFromQRCode, // All payment IDs from QR code or database
                            'payment_id_source' => $qrPaymentRecord && $qrPaymentRecord->payment_id ? 'database_webhook' : (!empty($paymentIdsFromQRCode) ? 'qr_code_api' : null), // Source of payment_id
                            'database_record' => $qrPaymentRecord ? [
                                'status' => $qrPaymentRecord->status,
                                'payment_status' => $qrPaymentRecord->payment_status,
                                'payment_received_at' => $qrPaymentRecord->payment_received_at ? $qrPaymentRecord->payment_received_at->toDateTimeString() : null,
                            ] : null,
                            'verification_note' => !empty($paymentIdsFromQRCode) && !$payment ? ($qrPaymentRecord && $qrPaymentRecord->payment_id ? 'Payment ID found in database (from webhook). Payment was verified via webhook.' : 'Payment ID found but verification failed. You can use this payment_id to verify payment manually via Razorpay API or dashboard.') : null,
                            'qr_code_details' => [
                                'status' => $qrStatus,
                                'amount' => isset($qrArray['payment_amount']) ? floatval($qrArray['payment_amount'] / 100) : null,
                                'created_at' => $createdAt,
                                'created_at_timestamp' => $qrArray['created_at'] ?? null,
                                'closed_at' => $closedAt,
                                'closed_at_timestamp' => $qrArray['closed_at'] ?? null,
                                'close_by_timestamp' => $qrArray['close_by'] ?? null,
                                'close_by_datetime' => isset($qrArray['close_by']) ? date('Y-m-d H:i:s', $qrArray['close_by']) : null,
                                'time_since_closed_seconds' => isset($timeSinceClosed) ? $timeSinceClosed : null,
                                'has_payments_array' => isset($qrArray['payments']) && is_array($qrArray['payments']) && count($qrArray['payments']) > 0,
                                'payments_count' => isset($qrArray['payments']) ? count($qrArray['payments']) : 0,
                            ],
                            'payment_analysis' => [
                                'status_analysis' => $qrStatus === 'paid' ? 'Definite payment success' : ($qrStatus === 'closed' ? 'Needs verification' : 'No payment'),
                                'closed_before_expiry' => isset($qrArray['close_by']) && isset($qrArray['closed_at']) ? ($qrArray['closed_at'] < $qrArray['close_by']) : null,
                                'recently_closed' => isset($timeSinceClosed) && $timeSinceClosed <= 300 ? true : false,
                            ],
                            'suggestion' => !empty($paymentIdsFromQRCode) ? 'Payment ID found in QR code. Use this payment_id to verify payment details.' : ($paymentSuccess ? 'Payment was successful! Check Razorpay dashboard for payment details.' : ($paymentLikely ? 'Payment likely successful. Verify in Razorpay dashboard or provide payment_id.' : 'Check Razorpay dashboard or provide payment_id for verification.')),
                            'message' => $message
                        ]);
                    } else {
                        return CommonHelper::responseError("Payment not found");
                    }
                }

                // Convert payment to array for easier access
                $paymentArray = $payment->toArray();

                // Determine payment status
                $paymentStatus = $payment->status ?? 'unknown';
                $isSuccess = in_array($paymentStatus, ['captured', 'authorized']);

                // Prepare response data
                $responseData = [
                    'payment_id' => $payment->id ?? $paymentId,
                    'payment_status' => $paymentStatus,
                    'is_success' => $isSuccess,
                    'amount' => isset($payment->amount) ? floatval($payment->amount / 100) : 0, // Convert paise to rupees
                    'currency' => $payment->currency ?? 'INR',
                    'order_id' => $payment->order_id ?? null,
                    'method' => $payment->method ?? null,
                    'description' => $payment->description ?? null,
                    'created_at' => isset($payment->created_at) ? (is_numeric($payment->created_at) ? date('Y-m-d H:i:s', $payment->created_at) : $payment->created_at) : null,
                    'captured_at' => isset($payment->captured_at) ? (is_numeric($payment->captured_at) ? date('Y-m-d H:i:s', $payment->captured_at) : $payment->captured_at) : null,
                    'email' => $payment->email ?? null,
                    'contact' => $payment->contact ?? null,
                ];

                // Add QR code info if qr_id was provided
                if (!empty($qrId) && $qrCode) {
                    $responseData['qr_id'] = $qrId;
                    $responseData['qr_status'] = $qrCode->status ?? 'unknown';
                }
                
                // Add database record info if available
                if ($qrPaymentRecord) {
                    $responseData['payment_id_source'] = $qrPaymentRecord->payment_id ? 'database_webhook' : 'qr_code_api';
                    $responseData['database_record'] = [
                        'status' => $qrPaymentRecord->status,
                        'payment_status' => $qrPaymentRecord->payment_status,
                        'payment_received_at' => $qrPaymentRecord->payment_received_at ? $qrPaymentRecord->payment_received_at->toDateTimeString() : null,
                    ];
                }

                // Status message
                $statusMessage = "Payment status: {$paymentStatus}";
                if ($isSuccess) {
                    $statusMessage .= " - Payment is successful";
                } elseif ($paymentStatus === 'failed' || $paymentStatus === 'cancelled') {
                    $statusMessage .= " - Payment failed or cancelled";
                } elseif ($paymentStatus === 'pending') {
                    $statusMessage .= " - Payment is pending";
                }

                return CommonHelper::responseSuccessWithData($statusMessage, $responseData);

            } catch (\Razorpay\Api\Errors\Error $e) {
                Log::error('Razorpay API Error in check payment status', [
                    'qr_id' => $qrId,
                    'payment_id' => $paymentId,
                    'error_code' => $e->getCode(),
                    'error_message' => $e->getMessage()
                ]);

                return CommonHelper::responseError("Razorpay API Error: " . $e->getMessage());
            }

        } catch (\Exception $e) {
            Log::error('Check Payment Status error: ' . $e->getMessage() . ' | Line: ' . $e->getLine() . ' | File: ' . $e->getFile());
            return CommonHelper::responseError("Error checking payment status: " . $e->getMessage());
        }
    }

    /**
     * Complete an active order
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders/{id}/complete",
     *     tags={"Delivery Boy - Active Orders"},
     *     summary="Complete an active order",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="delivery_notes", type="string", example="Order delivered successfully"),
     *             @OA\Property(property="payment_type", type="string", enum={"cash", "qr_code"}, example="cash", description="Payment collection method for COD orders"),
     *             @OA\Property(property="razorpay_order_id", type="string", example="order_MNqwertyuiop123", description="Required if payment_type is qr_code"),
     *             @OA\Property(property="razorpay_payment_id", type="string", example="pay_MNqwertyuiop123", description="Required if payment_type is qr_code"),
     *             @OA\Property(property="razorpay_signature", type="string", example="1234567890abcdef", description="Required if payment_type is qr_code")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Order completed successfully with earnings and wallet details",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Order completed successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="order_id", type="integer", example=123),
     *                 @OA\Property(property="order_amount", type="number", format="float", example=500.00),
     *                 @OA\Property(property="payment_method", type="string", example="cod"),
     *                 @OA\Property(property="earnings", type="object",
     *                     @OA\Property(property="bonus_amount", type="number", format="float", example=50.00),
     *                     @OA\Property(property="bonus_details", type="object"),
     *                     @OA\Property(property="cash_collected", type="number", format="float", example=500.00),
     *                     @OA\Property(property="total_earned", type="number", format="float", example=50.00)
     *                 ),
     *                 @OA\Property(property="wallet", type="object",
     *                     @OA\Property(property="previous_balance", type="number", format="float", example=1000.00),
     *                     @OA\Property(property="bonus_credited", type="number", format="float", example=50.00),
     *                     @OA\Property(property="new_balance", type="number", format="float", example=1050.00),
     *                     @OA\Property(property="total_cash_in_hand", type="number", format="float", example=2500.00)
     *                 )
     *             )
     *         )
     *     )
     * )
     */
     public function completeOrder(Request $request, $id)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            DB::beginTransaction();

            // Get the active order through order_requests table
            $order = Order::join('order_requests', 'orders.id', '=', 'order_requests.order_id')
                ->where('orders.id', $id)
                ->where('order_requests.delivery_boy_id', $deliveryBoy->id)
                ->where('order_requests.status', 'accepted')
                ->where('orders.active_status', OrderStatusList::$reached)
                ->where('orders.delivery_status', 'reached_customer')
                ->select('orders.*')
                ->first();


            if (!$order) {
                DB::rollBack();
                return CommonHelper::responseError("Order not found or not at customer location yet");
            }

            // OTP Verification Logic based on order amount
            $orderAmount = floatval($order->final_total);
            $otpThreshold = 10000; // Rs. 10,000
            
            // Check if OTP is required based on order amount
            if ($orderAmount >= $otpThreshold) {
                // OTP is REQUIRED for orders >= 10,000 Rs
                if (!$request->has('otp') || empty($request->otp)) {
                    DB::rollBack();
                    return CommonHelper::responseError("OTP verification is required for orders of ₹10,000 and above. Please ask the customer for their delivery OTP.");
                }
                
                // Verify the OTP
                if (!$order->otp || $order->otp == '' || $order->otp == '0') {
                    DB::rollBack();
                    return CommonHelper::responseError("OTP not generated for this order. Please contact support.");
                }
                
                if ($order->otp != $request->otp) {
                    DB::rollBack();
                    return CommonHelper::responseError("Incorrect OTP entered. Please verify the OTP with the customer and try again.");
                }
            } else {
                // OTP is OPTIONAL for orders < 10,000 Rs
                // If OTP is provided, verify it, otherwise proceed without verification
                if ($request->has('otp') && !empty($request->otp)) {
                    // OTP provided, so verify it
                    if ($order->otp && $order->otp != '' && $order->otp != '0') {
                        if ($order->otp != $request->otp) {
                            DB::rollBack();
                            return CommonHelper::responseError("Incorrect OTP entered. Please verify the OTP with the customer and try again.");
                        }
                    }
                }
                // If no OTP provided and order < 10000, proceed without OTP verification
            }

            // Update order status to delivered
            $completionTime = now();
            $order->active_status = OrderStatusList::$delivered;
            $order->delivery_status = 'delivered';
            $order->delivery_completed_at = $completionTime;
            $order->calculateDeliveryDuration();
            $order->save();

            $order->items()->update([
                'delivery_completed_at' => $completionTime,
                'delivery_duration_minutes' => $order->delivery_duration_minutes,
            ]);

            // Update order items status
            $order->items()->update(['active_status' => OrderStatusList::$delivered]);

            // Add order status entry
            $orderStatus = [
                'order_id' => $order->id,
                'order_item_id' => 0,
                'status' => OrderStatusList::$delivered,
                'created_by' => $deliveryBoy->id,
                'user_type' => 4, // Delivery boy user type
                'delivery_notes' => $request->input('delivery_notes', 'Order delivered successfully')
            ];
            CommonHelper::setOrderStatus($orderStatus);

            // Recalculate bonus based on actual distance if available
            $actualDistance = $order->total_distance_covered;
            if ($actualDistance !== null && $actualDistance > 0) {
                // Recalculate bonus with actual distance
                $bonusDetails = $this->calculateDeliveryBoyBonus($deliveryBoy, $order, floatval($actualDistance));
                $order->delivery_boy_bonus_details = $bonusDetails;
                $order->delivery_boy_bonus_amount = $bonusDetails['bonus_amount'];
                $order->save();
            }

            // Update delivery boy balance and cash received
            $previousBalance = floatval($deliveryBoy->balance);
            $bonusAmount = floatval($order->delivery_boy_bonus_amount ?? 0);
            $cashCollected = 0;
            $paymentType = $request->input('payment_type', 'cash'); // Default to cash for backward compatibility
            $qrPaymentVerified = false;
            
            // Handle COD payment based on payment type
            if ($order->payment_method == 'cod' || strtolower($order->payment_method) == 'cod') {
                // Get full COD amount from order final_total
                $orderAmount = floatval($order->final_total);
                
                if ($paymentType === 'qr_code') {
                    // Verify QR code payment
                    if (!$request->has('razorpay_order_id') || !$request->has('razorpay_payment_id') || !$request->has('razorpay_signature')) {
                        DB::rollBack();
                        return CommonHelper::responseError("QR Code payment verification details are required");
                    }
                    
                    // Verify Razorpay signature
                    $signatureIsValid = TransactionHelper::verifyRazorpaySignature(
                        $request->razorpay_order_id,
                        $request->razorpay_payment_id,
                        $request->razorpay_signature
                    );
                    
                    if (!$signatureIsValid) {
                        DB::rollBack();
                        return CommonHelper::responseError("Invalid payment signature. Please verify the payment details.");
                    }
                    
                    // Fetch payment details from Razorpay to verify amount
                    try {
                        $razorpayKey = \App\Models\Setting::get_value("razorpay_key");
                        $razorpaySecret = \App\Models\Setting::get_value("razorpay_secret_key");
                        
                        if (empty($razorpayKey) || empty($razorpaySecret)) {
                            DB::rollBack();
                            return CommonHelper::responseError("Razorpay credentials not configured");
                        }
                        
                        $api = new \Razorpay\Api\Api($razorpayKey, $razorpaySecret);
                        $razorpayPayment = $api->payment->fetch($request->razorpay_payment_id);
                        $razorpayOrder = $api->order->fetch($request->razorpay_order_id);
                        
                        // Verify payment amount (Razorpay amount is in paise)
                        $paidAmount = floatval($razorpayPayment->amount) / 100;
                        
                        if (abs($paidAmount - $orderAmount) > 0.01) { // Allow 1 paise difference for rounding
                            DB::rollBack();
                            Log::error('Payment amount mismatch', [
                                'order_amount' => $orderAmount,
                                'paid_amount' => $paidAmount,
                                'payment_id' => $request->razorpay_payment_id
                            ]);
                            return CommonHelper::responseError("Payment amount mismatch. Expected ₹{$orderAmount}, received ₹{$paidAmount}");
                        }
                        
                        // Verify payment status
                        if ($razorpayPayment->status !== 'captured' && $razorpayPayment->status !== 'authorized') {
                            DB::rollBack();
                            return CommonHelper::responseError("Payment not completed. Status: " . $razorpayPayment->status);
                        }
                        
                        // Verify order ID in notes
                        $orderIdInNotes = $razorpayOrder->notes['order_id'] ?? null;
                        if ($orderIdInNotes && $orderIdInNotes != $order->id) {
                            DB::rollBack();
                            return CommonHelper::responseError("Payment order ID does not match");
                        }
                        
                        $qrPaymentVerified = true;
                        $cashCollected = 0; // No cash collected for QR payment
                        // NOTE: cash_received should NOT be updated for QR code payments - payment is done online
                        
                        // Create Transaction record for QR code payment
                        $transactionData = [
                            'user_id' => $order->user_id,
                            'order_id' => $order->id,
                            'type' => Transaction::$paymentTypeRazorpay,
                            'txn_id' => $request->razorpay_payment_id,
                            'payu_txn_id' => $request->razorpay_order_id,
                            'amount' => $paidAmount,
                            'status' => Transaction::$statusSuccess,
                            'message' => 'COD order payment via Razorpay QR Code',
                            'transaction_date' => now()
                        ];
                        Transaction::create($transactionData);
                        
                        // Update order transaction_id if needed
                        if (!$order->transaction_id) {
                            $transaction = Transaction::where('order_id', $order->id)
                                ->where('txn_id', $request->razorpay_payment_id)
                                ->first();
                            if ($transaction) {
                                $order->transaction_id = $transaction->id;
                                $order->save();
                            }
                        }
                        
                        // Create DeliveryBoyTransaction record for QR code payment (for tracking purposes only)
                        // NOTE: This is just a record for tracking - it does NOT update cash_received
                        $deliveryBoyTransactionData = [
                            'user_id' => $order->user_id,
                            'order_id' => $order->id,
                            'delivery_boy_id' => $deliveryBoy->id,
                            'type' => DeliveryBoyTransaction::$paymentTypeCod,
                            'amount' => $paidAmount,
                            'status' => DeliveryBoyTransaction::$statusSuccess,
                            'message' => "Delivery boy " . OrderStatusList::$orderDelivered . " this order. Order payment method was COD (QR Code Payment). Payment ID: " . $request->razorpay_payment_id,
                            'transaction_date' => now()
                        ];
                        $deliveryBoyTransaction = DeliveryBoyTransaction::create($deliveryBoyTransactionData);
                        
                        Log::info('QR Code payment verified successfully', [
                            'order_id' => $order->id,
                            'payment_id' => $request->razorpay_payment_id,
                            'amount' => $paidAmount
                        ]);
                        
                    } catch (\Exception $e) {
                        DB::rollBack();
                        Log::error('QR Code payment verification failed', [
                            'order_id' => $order->id,
                            'error' => $e->getMessage()
                        ]);
                        return CommonHelper::responseError("Payment verification failed. Please try again or collect cash.");
                    }
                    
                } else {
                    // Cash payment - add full COD amount to cash_received
                    // This is the complete order amount (final_total) that delivery boy collected from customer
                    $cashCollected = $orderAmount; // Full COD amount = order final_total
                    $previousCashReceived = floatval($deliveryBoy->cash_received);
                    $deliveryBoy->cash_received = $previousCashReceived + $cashCollected;
                    $deliveryBoy->save();
                    
                    Log::info('COD cash added to delivery boy cash_received', [
                        'delivery_boy_id' => $deliveryBoy->id,
                        'order_id' => $order->id,
                        'order_amount' => $orderAmount,
                        'previous_cash_received' => $previousCashReceived,
                        'cash_collected' => $cashCollected,
                        'new_cash_received' => $deliveryBoy->cash_received
                    ]);
                    
                    // Create DeliveryBoyTransaction record for COD cash payment
                    $deliveryBoyTransactionData = [
                        'user_id' => $order->user_id,
                        'order_id' => $order->id,
                        'delivery_boy_id' => $deliveryBoy->id,
                        'type' => DeliveryBoyTransaction::$paymentTypeCod,
                        'amount' => $orderAmount,
                        'status' => DeliveryBoyTransaction::$statusSuccess,
                        'message' => "Delivery boy " . OrderStatusList::$orderDelivered . " this order. Order payment method was " . DeliveryBoyTransaction::$paymentTypeCod,
                        'transaction_date' => now()
                    ];
                    $deliveryBoyTransaction = DeliveryBoyTransaction::create($deliveryBoyTransactionData);
                    
                    // Update order transaction_id if not already set
                    if (!$order->transaction_id) {
                        $order->transaction_id = $deliveryBoyTransaction->id ?? 0;
                        $order->save();
                    }
                }
            }

            // Add fund transfer record - THIS WILL UPDATE BALANCE AUTOMATICALLY
            // Don't manually update balance, addFundTransfers handles it
            if ($bonusAmount > 0) {
                $fundTransferMessage = "Delivery bonus for Order #{$order->id} - Order Amount: ₹{$order->final_total}";
                CommonHelper::addFundTransfers($deliveryBoy->id, $bonusAmount, FundTransfer::$typeCredit, $fundTransferMessage);

                DeliveryBoyTransaction::create([
                    'user_id' => $order->user_id,
                    'order_id' => $order->id,
                    'order_item_id' => optional($order->items()->select('id')->first())->id,
                    'delivery_boy_id' => $deliveryBoy->id,
                    'type' => 'bonus',
                    'transaction_type' => 'credit',
                    'transaction_category' => 'bonus',
                    'reference_type' => 'order',
                    'reference_id' => $order->id,
                    'amount' => $bonusAmount,
                    'balance_before' => $previousBalance,
                    'balance_after' => floatval($previousBalance) + $bonusAmount,
                    'taxable_amount' => $bonusAmount,
                    'status' => DeliveryBoyTransaction::$statusSuccess,
                    'message' => $fundTransferMessage,
                    'transaction_date' => now(),
                    'processed_at' => now(),
                ]);
            }

            // Load relations for metadata and compute earnings snapshot
            $order->loadMissing(['items.seller', 'user']);
            $bonusDetails = $this->normalizeBonusDetails($order->delivery_boy_bonus_details);
            $tripEarnings = $this->calculateTripEarningsBreakup($deliveryBoy->id, $order->id);

            // Get existing trip to preserve distance data
            $trip = DeliveryBoyTrip::where('delivery_boy_id', $deliveryBoy->id)
                ->where('order_id', $order->id)
                ->first();

            // Build trip metadata with payment type info
            $tripMetadata = $this->buildTripMetadata($order, $bonusDetails, $cashCollected);
            if ($order->payment_method == 'cod') {
                $tripMetadata['payment_collection_type'] = $paymentType; // cash or qr_code
                if ($qrPaymentVerified) {
                    $tripMetadata['qr_payment_id'] = $request->razorpay_payment_id ?? null;
                }
            }

            $tripData = [
                'parent_order_reference' => $order->parent_order_id,
                'trip_reference' => $order->orders_id ?? (string) $order->id,
                'trip_type' => $order->parent_order_id ? 'multi_order' : 'single',
                'service_date' => $completionTime->copy()->toDateString(),
                'total_earning' => $tripEarnings['total'],
                'order_pay' => $tripEarnings['order_pay'],
                'surge_pay' => $tripEarnings['surge_pay'],
                'other_earning' => $tripEarnings['other'],
                'cash_collected' => round($cashCollected, 2),
                'delivered_at' => $order->delivery_completed_at,
                'metadata' => $tripMetadata,
                'status' => 'completed',
            ];

            // Preserve distance data if already set, otherwise use order data
            if ($trip) {
                $tripData['distance_pickup_km'] = $trip->distance_pickup_km;
                $tripData['distance_drop_km'] = $trip->distance_drop_km;
                $tripData['total_distance_km'] = $trip->total_distance_km ?: ($order->total_distance_covered !== null ? (float) $order->total_distance_covered : null);
                $tripData['started_at'] = $trip->started_at ?: $order->delivery_boy_assigned_at;
                $tripData['picked_at'] = $trip->picked_at ?: $order->order_picked_at;
            } else {
                $tripData['distance_pickup_km'] = null;
                $tripData['distance_drop_km'] = null;
                $tripData['total_distance_km'] = $order->total_distance_covered !== null ? (float) $order->total_distance_covered : null;
                $tripData['started_at'] = $order->delivery_boy_assigned_at;
                $tripData['picked_at'] = $order->order_picked_at;
            }

            DeliveryBoyTrip::updateOrCreate(
                [
                    'delivery_boy_id' => $deliveryBoy->id,
                    'order_id' => $order->id,
                ],
                $tripData
            );

            DB::commit();

            // Process seller wallet transactions when order is delivered (after commit)
            try {
                $this->processSellerWalletTransactions($order->id);
            } catch (\Exception $e) {
                Log::error('Seller wallet transaction processing error: ' . $e->getMessage());
            }

            // Send notification to customer
            try {
                CommonHelper::sendNotificationOrderStatus($order);
            } catch (\Exception $e) {
                Log::error('Customer notification error: ' . $e->getMessage());
            }

            // Fetch fresh delivery boy data to get updated balance (after addFundTransfers)
            $deliveryBoy->refresh();

            $successMessage = "Order completed successfully! You have earned ₹{$bonusAmount}.";
            if ($order->payment_method == 'cod' && $paymentType === 'qr_code') {
                $successMessage = "Order completed successfully! Payment received via QR Code. You have earned ₹{$bonusAmount}.";
            }

            return CommonHelper::responseSuccessWithData($successMessage, [
                'order_id' => $order->id,
                'order_amount' => floatval($order->final_total),
                'payment_method' => $order->payment_method,
                'payment_collection_type' => $order->payment_method == 'cod' ? $paymentType : null, // cash or qr_code
                'earnings' => [
                    'bonus_amount' => $bonusAmount,
                    'bonus_details' => $bonusDetails,
                    'cash_collected' => $cashCollected,
                    'total_earned' => $bonusAmount
                ],
                'wallet' => [
                    'previous_balance' => $previousBalance,
                    'bonus_credited' => $bonusAmount,
                    'new_balance' => floatval($deliveryBoy->balance),
                    'total_cash_in_hand' => floatval($deliveryBoy->cash_received)
                ],
                'qr_payment' => $qrPaymentVerified ? [
                    'verified' => true,
                    'razorpay_order_id' => $request->razorpay_order_id ?? null,
                    'razorpay_payment_id' => $request->razorpay_payment_id ?? null
                ] : null
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Complete order error: ' . $e->getMessage() . ' | Line: ' . $e->getLine() . ' | File: ' . $e->getFile());
            return CommonHelper::responseError("Unable to complete order. Please try again or contact support.");
        }
    }

    /**
     * Update trip status manually
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/trips/{order_id}/update-status",
     *     tags={"Delivery Boy - Trips"},
     *     summary="Update trip status manually",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="order_id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", enum={"accept_order", "reached_store", "pickup", "reached_customer", "completed"}, example="reached_store"),
     *             @OA\Property(property="distance_pickup_km", type="number", format="float", example=2.5, description="Distance from delivery boy to seller (optional)"),
     *             @OA\Property(property="distance_drop_km", type="number", format="float", example=5.3, description="Distance from seller to customer (optional)"),
     *             @OA\Property(property="latitude", type="number", format="float", example=28.6139, description="Current latitude for distance calculation (optional)"),
     *             @OA\Property(property="longitude", type="number", format="float", example=77.2090, description="Current longitude for distance calculation (optional)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Trip status updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Trip status updated successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="trip_id", type="integer", example=1),
     *                 @OA\Property(property="order_id", type="integer", example=123),
     *                 @OA\Property(property="status", type="string", example="reached_store"),
     *                 @OA\Property(property="distance_pickup_km", type="number", format="float", example=2.5),
     *                 @OA\Property(property="distance_drop_km", type="number", format="float", example=null),
     *                 @OA\Property(property="total_distance_km", type="number", format="float", example=2.5)
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid request",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=0),
     *             @OA\Property(property="message", type="string", example="Trip not found or invalid status")
     *         )
     *     )
     * )
     */
    public function updateTripStatus(Request $request, $order_id)
    {
        $validator = Validator::make($request->all(), [
            'status' => ['required', 'string', Rule::in(['accept_order', 'reached_store', 'pickup', 'reached_customer', 'completed'])],
            'distance_pickup_km' => 'nullable|numeric|min:0',
            'distance_drop_km' => 'nullable|numeric|min:0',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get the trip
            $trip = DeliveryBoyTrip::where('delivery_boy_id', $deliveryBoy->id)
                ->where('order_id', $order_id)
                ->first();

            if (!$trip) {
                return CommonHelper::responseError("Trip not found for this order");
            }

            // Get order for distance calculations
            $order = Order::with(['items.seller'])->find($order_id);
            if (!$order) {
                return CommonHelper::responseError("Order not found");
            }

            DB::beginTransaction();

            // Update status
            $trip->status = $request->status;

            // Update timestamps and order status based on trip status
            $now = now();
            $orderStatusToSet = null;
            $orderStatusMessage = '';
            
            switch ($request->status) {
                case 'accept_order':
                    if (!$trip->started_at) {
                        $trip->started_at = $now;
                    }
                    $orderStatusToSet = OrderStatusList::$processed; // 3 = Delivery Boy Assigned
                    $orderStatusMessage = 'Delivery Boy Assigned';
                    break;
                case 'reached_store':
                    // When reached seller, set status to 4 (Pickuped)
                    $orderStatusToSet = OrderStatusList::$shipped; // 4 = Pickuped
                    $orderStatusMessage = 'Delivery Boy Reached Seller';
                    break;
                case 'pickup':
                    if (!$trip->picked_at) {
                        $trip->picked_at = $now;
                        $order->order_picked_at = $now;
                    }
                    // When picked up, set status to 5 (Out For Delivery)
                    $orderStatusToSet = OrderStatusList::$outForDelivery; // 5 = Out For Delivery
                    $orderStatusMessage = 'Order Picked Up';
                    break;
                case 'reached_customer':
                    // Set status to 10 (Reached) when reached customer
                    $orderStatusToSet = OrderStatusList::$reached; // 10 = Reached
                    $orderStatusMessage = 'Reached To Customer';
                    break;
                case 'completed':
                    if (!$trip->delivered_at) {
                        $trip->delivered_at = $now;
                        $order->delivery_completed_at = $now;
                    }
                    $orderStatusToSet = OrderStatusList::$delivered; // 6 = Delivered
                    $orderStatusMessage = 'Order Delivered';
                    break;
            }

            // Update order and order items status based on trip status
            if ($orderStatusToSet !== null) {
                $order->active_status = $orderStatusToSet;
                $order->save();
                
                // Update order items status
                $order->items()->update(['active_status' => $orderStatusToSet]);
                
                // Add order status entry
                $orderStatusEntry = [
                    'order_id' => $order->id,
                    'order_item_id' => 0,
                    'status' => $orderStatusToSet,
                    'created_by' => $deliveryBoy->id,
                    'user_type' => 4, // Delivery boy user type
                    'delivery_notes' => $orderStatusMessage,
                ];
                CommonHelper::setOrderStatus($orderStatusEntry);
            }

            // Update distances if provided
            if ($request->has('distance_pickup_km')) {
                $trip->distance_pickup_km = $request->distance_pickup_km;
            } elseif ($request->latitude && $request->longitude && $order->items && $order->items->count() > 0) {
                // Calculate distance from current location to seller
                $seller = $order->items->first()->seller;
                if ($seller && $seller->latitude && $seller->longitude) {
                    $distanceResult = \App\Services\LocationService::calculateDistance(
                        $request->latitude,
                        $request->longitude,
                        $seller->latitude,
                        $seller->longitude
                    );
                    $distancePickup = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                    $trip->distance_pickup_km = round($distancePickup, 2);
                }
            }

            if ($request->has('distance_drop_km')) {
                $trip->distance_drop_km = $request->distance_drop_km;
            } elseif ($request->latitude && $request->longitude && $order->latitude && $order->longitude && 
                      $order->items && $order->items->count() > 0) {
                // Calculate distance from seller to customer
                $seller = $order->items->first()->seller;
                if ($seller && $seller->latitude && $seller->longitude) {
                    $distanceResult = \App\Services\LocationService::calculateDistance(
                        $seller->latitude,
                        $seller->longitude,
                        $order->latitude,
                        $order->longitude
                    );
                    $distanceDrop = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                    $trip->distance_drop_km = round($distanceDrop, 2);
                }
            }

            // Calculate total distance if both distances are available
            if ($trip->distance_pickup_km && $trip->distance_drop_km) {
                $trip->total_distance_km = round($trip->distance_pickup_km + $trip->distance_drop_km, 2);
            } elseif ($trip->distance_pickup_km) {
                $trip->total_distance_km = $trip->distance_pickup_km;
            } elseif ($trip->distance_drop_km) {
                $trip->total_distance_km = $trip->distance_drop_km;
            }

            $trip->save();

            DB::commit();

            return CommonHelper::responseSuccessWithData("Trip status updated successfully", [
                'trip_id' => $trip->id,
                'order_id' => $trip->order_id,
                'status' => $trip->status,
                'distance_pickup_km' => $trip->distance_pickup_km,
                'distance_drop_km' => $trip->distance_drop_km,
                'total_distance_km' => $trip->total_distance_km,
                'started_at' => $trip->started_at,
                'picked_at' => $trip->picked_at,
                'delivered_at' => $trip->delivered_at,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update trip status error: ' . $e->getMessage());
            return CommonHelper::responseError("Error updating trip status: " . $e->getMessage());
        }
    }

    /**
     * Update delivery boy location
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/update-location",
     *     tags={"Delivery Boy - Location"},
     *     summary="Update delivery boy location",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="latitude", type="number", format="float", example=28.6139),
     *             @OA\Property(property="longitude", type="number", format="float", example=77.2090)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Location updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Location updated successfully")
     *         )
     *     )
     * )
     */
    public function updateLocation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Update location
            $deliveryBoy->latitude = $request->latitude;
            $deliveryBoy->longitude = $request->longitude;
            $deliveryBoy->last_location_update = Carbon::now();
            $deliveryBoy->save();

            return CommonHelper::responseSuccess("Location updated successfully");

        } catch (\Exception $e) {
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Mark delivery boy reached at seller location
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders/{id}/reached-seller",
     *     tags={"Delivery Boy - Active Orders"},
     *     summary="Mark reached at seller location",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Status updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Reached seller location"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="seller_otp", type="string", example="123456"),
     *                 @OA\Property(property="items", type="array", @OA\Items(type="object"))
     *             )
     *         )
     *     )
     * )
     */
    public function reachedSeller(Request $request, $id)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get the active order
            $order = Order::with(['items.productVariant.product'])
                ->where('id', $id)
                ->where('delivery_boy_id', $deliveryBoy->id)
                ->where('delivery_status', 'assigned')
                ->first();

            if (!$order) {
                return CommonHelper::responseError("Order not found or already processed");
            }

            // Get seller information for distance check
            $seller = null;
            if ($order->items && $order->items->count() > 0) {
                $seller = $order->items->first()->seller;
            }

            if (!$seller || !$seller->latitude || !$seller->longitude) {
                return CommonHelper::responseError("Seller location information not available");
            }

            // Check if delivery boy is within 300 meters (0.3 km) of seller
            if ($deliveryBoy->latitude && $deliveryBoy->longitude) {
                $distanceResult = \App\Services\LocationService::calculateDistance(
                    $deliveryBoy->latitude,
                    $deliveryBoy->longitude,
                    $seller->latitude,
                    $seller->longitude
                );
                $currentDistance = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;

                if ($currentDistance > 0.3) {
                    return CommonHelper::responseError("You are too far from the seller location (" . round($currentDistance, 2) . " km). You must be within 300 meters to mark reached.");
                }
            } else {
                return CommonHelper::responseError("Your location information is not available. Please enable GPS.");
            }

            DB::beginTransaction();

            // Update delivery status and active_status to 4 (Pickuped) when delivery boy reaches seller
            $order->delivery_status = 'reached_seller';
            $order->active_status = OrderStatusList::$shipped; // 4 = Pickuped
            $order->save();

            // Update order items status
            $order->items()->update(['active_status' => OrderStatusList::$shipped]);

            // Add order status entry
            $orderStatus = [
                'order_id' => $order->id,
                'order_item_id' => 0,
                'status' => OrderStatusList::$shipped, // 4 = Pickuped
                'created_by' => $deliveryBoy->id,
                'user_type' => 4,
                'delivery_notes' => 'Delivery boy reached seller location',
            ];
            CommonHelper::setOrderStatus($orderStatus);

            // Update trip status to reached_store
            $trip = DeliveryBoyTrip::where('delivery_boy_id', $deliveryBoy->id)
                ->where('order_id', $order->id)
                ->first();

            if ($trip) {
                // Calculate distance from delivery boy to seller if coordinates available
                $distancePickup = null;
                $durationPickup = null;
                $durationTextPickup = null;
                
                if ($deliveryBoy->latitude && $deliveryBoy->longitude) {
                    $seller = null;
                    if ($order->items && $order->items->count() > 0) {
                        $seller = $order->items->first()->seller;
                    }
                    
                    if ($seller && $seller->latitude && $seller->longitude) {
                        $distanceResult = \App\Services\LocationService::calculateDistance(
                            $deliveryBoy->latitude,
                            $deliveryBoy->longitude,
                            $seller->latitude,
                            $seller->longitude
                        );
                        $distancePickup = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                        $durationPickup = is_array($distanceResult) ? $distanceResult['duration'] : null;
                        $durationTextPickup = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                    }
                }

                $trip->status = 'reached_store';
                $trip->distance_pickup_km = $distancePickup ? round($distancePickup, 2) : null;
                if (!$trip->started_at) {
                    $trip->started_at = now();
                }
                $trip->save();
            }

            DB::commit();

            // Get seller info
            $seller = null;
            if ($order->items && $order->items->count() > 0) {
                $seller = $order->items->first()->seller;
            }

            // Prepare items list
            $items = $order->items->map(function ($item) use ($order) {
                return [
                    'id' => $item->id,
                    'product_name' => $item->product_name,
                    'variant_name' => $item->variant_name,
                    'image' => $item->productVariant && $item->productVariant->product ? $item->productVariant->product->image_url : null,
                    'quantity' => $item->quantity,
                    'price' => floatval($item->price),
                    'sub_total' => floatval($item->sub_total),
                    'payment_method' => $order->payment_method ?? null
                ];
            });

            // Calculate order totals with all charges
            $sub_total = floatval($order->total ?? 0);
            $delivery_charge = floatval($order->delivery_charge ?? 0);
            $handling_fee = floatval($order->handling_fee ?? 0);
            $gst = floatval($order->gst ?? 0); // GST on handling fee
            $total_handling_fee = $handling_fee + $gst; // Handling fee + GST
            $small_cart_charge = floatval($order->small_cart_charge ?? 0);
            $promo_discount = floatval($order->promo_discount ?? 0);
            $final_total = floatval($order->final_total ?? 0);

            // If final_total is not set, calculate it
            if ($final_total == 0) {
                $final_total = round($sub_total + $delivery_charge + $total_handling_fee + $small_cart_charge - $promo_discount, 2);
            }

            $data = [
                'seller_otp' => $order->seller_pickup_otp,
                'seller_info' => $seller ? [
                    'id' => $seller->id,
                    'name' => $seller->name,
                    'store_name' => $seller->store_name ?? $seller->name,
                    'store_logo' => $seller->logo_url,
                    'mobile' => $seller->mobile,
                    'address' => $seller->formatted_address ?? $seller->street,
                    'distance_from_you' => $distancePickup ? round($distancePickup, 2) . ' km' : null,
                    'duration_from_you' => $durationTextPickup ?? null,
                    'duration_from_you_seconds' => $durationPickup ?? null
                ] : null,
                'items' => $items,
                'order_totals' => [
                    'sub_total' => round($sub_total, 2),
                    'delivery_charge' => round($delivery_charge, 2),
                    'handling_fee' => round($handling_fee, 2),
                    'handling_fee_gst' => round($gst, 2),
                    'total_handling_fee' => round($total_handling_fee, 2),
                    'small_cart_charge' => round($small_cart_charge, 2),
                    'promo_discount' => round($promo_discount, 2),
                    'total' => round($final_total, 2)
                ]
            ];

            return CommonHelper::responseSuccessWithData($data, "Reached seller location successfully");

        } catch (\Exception $e) {
            DB::rollBack();
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Verify seller OTP and mark order as picked up
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders/{id}/pickup",
     *     tags={"Delivery Boy - Active Orders"},
     *     summary="Verify OTP and pickup order from seller",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="otp", type="string", example="123456")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Order picked up successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Order picked up successfully")
     *         )
     *     )
     * )
     */
     /**
     * Verify seller OTP and mark order as picked up (with mandatory pickup video upload)
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders/{id}/pickup",
     *     tags={"Delivery Boy - Active Orders"},
     *     summary="Verify OTP and pickup order from seller",
     *     description="Pickup order from seller/store. Requires OTP verification and mandatory pickup verification video upload. Order status will not change without video upload. Max video size: 50MB. Supported formats: mp4, mov, avi, wmv, flv, webm, 3gp",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer", example=123)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"otp", "pickup_video"},
     *             @OA\Property(property="otp", type="string", example="123456", description="6-digit OTP from seller"),
     *             @OA\Property(property="pickup_video", type="string", description="Base64 encoded video (max 50MB)", example="data:video/mp4;base64,AAAAIGZ0eXBpc29tAAACAGlzb21pc28yYXZjMW1wNDE..."),
     *             @OA\Property(property="pickup_notes", type="string", maxLength=500, description="Optional notes about the pickup verification", example="Products verified and ready for pickup")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Order picked up successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Order picked up successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="order_id", type="integer", example=123),
     *                 @OA\Property(property="delivery_status", type="string", example="picked_up"),
     *                 @OA\Property(property="pickup_video", type="string", example="http://domain.com/uploads/pickup/123/pickup_video_123456.mp4"),
     *                 @OA\Property(property="customer", type="object",
     *                     @OA\Property(property="user_id", type="integer", example=456),
     *                     @OA\Property(property="name", type="string", example="Customer Name"),
     *                     @OA\Property(property="mobile", type="string", example="9876543210"),
     *                     @OA\Property(property="profile_photo", type="string", example="http://domain.com/profile.jpg"),
     *                     @OA\Property(property="address", type="string", example="Customer Address"),
     *                     @OA\Property(property="latitude", type="string", example="28.7041"),
     *                     @OA\Property(property="longitude", type="string", example="77.1025"),
     *                     @OA\Property(property="distance_from_seller", type="string", example="5.2 km")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
      /**
     * Verify seller OTP and mark order as picked up (with mandatory pickup video upload)
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders/{id}/pickup",
     *     tags={"Delivery Boy - Active Orders"},
     *     summary="Verify OTP and pickup order from seller",
     *     description="Pickup order from seller/store. Requires OTP verification and mandatory pickup verification video upload. Order status will not change without video upload. Max video size: 50MB. Supported formats: mp4, mov, avi, wmv, flv, webm, 3gp",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer", example=123)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"otp", "pickup_video"},
     *             @OA\Property(property="otp", type="string", example="123456", description="6-digit OTP from seller"),
     *             @OA\Property(property="pickup_video", type="string", description="Base64 encoded video (max 50MB)", example="data:video/mp4;base64,AAAAIGZ0eXBpc29tAAACAGlzb21pc28yYXZjMW1wNDE..."),
     *             @OA\Property(property="pickup_notes", type="string", maxLength=500, description="Optional notes about the pickup verification", example="Products verified and ready for pickup")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Order picked up successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Order picked up successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="order_id", type="integer", example=123),
     *                 @OA\Property(property="delivery_status", type="string", example="picked_up"),
     *                 @OA\Property(property="pickup_video", type="string", example="http://domain.com/uploads/pickup/123/pickup_video_123456.mp4"),
     *                 @OA\Property(property="customer", type="object",
     *                     @OA\Property(property="user_id", type="integer", example=456),
     *                     @OA\Property(property="name", type="string", example="Customer Name"),
     *                     @OA\Property(property="mobile", type="string", example="9876543210"),
     *                     @OA\Property(property="profile_photo", type="string", example="http://domain.com/profile.jpg"),
     *                     @OA\Property(property="address", type="string", example="Customer Address"),
     *                     @OA\Property(property="latitude", type="string", example="28.7041"),
     *                     @OA\Property(property="longitude", type="string", example="77.1025"),
     *                     @OA\Property(property="distance_from_seller", type="string", example="5.2 km")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
   public function pickupOrder(Request $request, $id)
    {
        // Flexible validation: accept file upload or base64 string
        $videoRules = 'required';
        $videoMessages = [
            'pickup_video.required' => 'Pickup video is required',
        ];
        
        // If video is uploaded as file, validate as file
        if ($request->hasFile('pickup_video')) {
            $videoRules .= '|file|mimes:mp4,avi,mov,wmv,flv,webm,3gp|max:51200'; // Max 50MB (51200 KB)
            $videoMessages['pickup_video.file'] = 'Pickup video must be a file.';
            $videoMessages['pickup_video.mimes'] = 'Pickup video must be a valid video file (mp4, avi, mov, wmv, flv, webm, 3gp).';
            $videoMessages['pickup_video.max'] = 'Pickup video size must not exceed 50MB.';
        } else {
            // If not a file, validate as string (for base64 compatibility)
            $videoRules .= '|string';
        }
        
        $validator = Validator::make($request->all(), [
            'otp' => 'required|string|size:6',
            'pickup_video' => $videoRules,
            'pickup_notes' => 'nullable|string|max:500',
        ], $videoMessages);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get the active order with items (same as uploadDefectVideos)
            $order = Order::with(['items.productVariant.product', 'user'])
                ->where('id', $id)
                ->where('delivery_boy_id', $deliveryBoy->id)
                ->where('delivery_status', 'reached_seller')
                ->first();

            if (!$order) {
                return CommonHelper::responseError("Order not found or not in correct status");
            }

            // Verify OTP
            if ($order->seller_pickup_otp !== $request->otp) {
                return CommonHelper::responseError("Invalid OTP. Please check and try again.");
            }

            DB::beginTransaction();

            // Process and save pickup video (mandatory) - using Storage folder
            $uploadedVideo = null;
            $storagePath = 'pickup/' . $order->id;

            // Handle file upload or base64 string
            if ($request->hasFile('pickup_video')) {
                // Handle file upload
                $videoFile = $request->file('pickup_video');
                $videoSize = $videoFile->getSize();
                $maxSize = 50 * 1024 * 1024; // 50MB in bytes
                
                if ($videoSize > $maxSize) {
                    DB::rollBack();
                    return CommonHelper::responseError("Video size exceeds maximum limit of 50MB");
                }
                
                $extension = $videoFile->getClientOriginalExtension();
                $filename = 'pickup_video_' . time() . '.' . $extension;
                $fullPath = $storagePath . '/' . $filename;
                
                // Store in storage/app/public/pickup/{order_id}/
                if (Storage::disk('public')->putFileAs($storagePath, $videoFile, $filename)) {
                    $uploadedVideo = Storage::url($fullPath);
                } else {
                    DB::rollBack();
                    return CommonHelper::responseError("Failed to upload video");
                }
            } else {
                // Handle base64 string
                $base64Video = $request->pickup_video;
                
                // Remove base64 header if present
                if (preg_match('/^data:video\/(\w+);base64,/', $base64Video, $type)) {
                    $base64Video = substr($base64Video, strpos($base64Video, ',') + 1);
                    $videoType = strtolower($type[1]);
                } else {
                    $videoType = 'mp4'; // Default video format
                }

                $videoData = base64_decode($base64Video);
                
                if ($videoData === false) {
                    DB::rollBack();
                    return CommonHelper::responseError("Invalid video data");
                }

                // Check video size (max 50MB)
                $videoSize = strlen($videoData);
                $maxSize = 50 * 1024 * 1024; // 50MB in bytes
                
                if ($videoSize > $maxSize) {
                    DB::rollBack();
                    return CommonHelper::responseError("Video size exceeds maximum limit of 50MB");
                }

                $filename = 'pickup_video_' . time() . '.' . $videoType;
                $fullPath = $storagePath . '/' . $filename;
                
                // Store in storage/app/public/pickup/{order_id}/
                if (Storage::disk('public')->put($fullPath, $videoData)) {
                    $uploadedVideo = Storage::url($fullPath);
                } else {
                    DB::rollBack();
                    return CommonHelper::responseError("Failed to upload video");
                }
            }

            // Update order with pickup video information (same pattern as uploadDefectVideos)
            $order->pickup_video = $uploadedVideo;
            $pickupTime = now();
            $order->delivery_status = 'picked_up';
            $order->active_status = OrderStatusList::$outForDelivery; // 5 = Out For Delivery
            $order->order_picked_at = $pickupTime;
            $order->save();

            // Update order items status
            $order->items()->update([
                'order_picked_at' => $pickupTime,
                'active_status' => OrderStatusList::$outForDelivery,
            ]);

            // Add order status entry (same pattern as uploadDefectVideos)
            $orderStatus = [
                'order_id' => $order->id,
                'order_item_id' => 0,
                'status' => OrderStatusList::$outForDelivery, // 5 = Out For Delivery
                'created_by' => $deliveryBoy->id,
                'user_type' => 4,
                'delivery_notes' => 'Order picked up from seller. Pickup verification video uploaded: ' . ($request->pickup_notes ?? 'Product verification completed before pickup'),
            ];
            CommonHelper::setOrderStatus($orderStatus);

            // Update trip status to pickup
            $trip = DeliveryBoyTrip::where('delivery_boy_id', $deliveryBoy->id)
                ->where('order_id', $order->id)
                ->first();

            if ($trip) {
                $trip->status = 'pickup';
                $trip->picked_at = $pickupTime;
                // Update distance_pickup_km if not already set
                if (!$trip->distance_pickup_km && $deliveryBoy->latitude && $deliveryBoy->longitude) {
                    $seller = null;
                    if ($order->items && $order->items->count() > 0) {
                        $seller = $order->items->first()->seller;
                    }
                    
                    if ($seller && $seller->latitude && $seller->longitude) {
                        $distanceResult = \App\Services\LocationService::calculateDistance(
                            $deliveryBoy->latitude,
                            $deliveryBoy->longitude,
                            $seller->latitude,
                            $seller->longitude
                        );
                        $distancePickup = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                        $trip->distance_pickup_km = round($distancePickup, 2);
                    }
                }
                $trip->save();
            }

            DB::commit();

            // Send notification to customer
            try {
                CommonHelper::sendNotificationOrderStatus($order);
            } catch (\Exception $e) {
                Log::error('Customer notification error: ' . $e->getMessage());
            }

            // Get seller information for distance calculation
            $seller = null;
            $distanceToCustomer = 0;
            $durationToCustomer = null;
            $durationTextToCustomer = null;
            
            if ($order->items && $order->items->count() > 0) {
                $seller = $order->items->first()->seller;
            }

            // Calculate distance from seller to customer
            try {
                if ($seller && $seller->latitude && $seller->longitude && 
                    $order->latitude && $order->longitude) {
                    $distanceResult = \App\Services\LocationService::calculateDistance(
                        $seller->latitude,
                        $seller->longitude,
                        $order->latitude,
                        $order->longitude
                    );
                    $distanceToCustomer = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                    $durationToCustomer = is_array($distanceResult) ? $distanceResult['duration'] : null;
                    $durationTextToCustomer = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                }
            } catch (\Exception $e) {
                Log::error('Distance calculation error: ' . $e->getMessage());
            }

            // Get customer details
            $customer = $order->user;
            $customerData = [
                'user_id' => $customer->id ?? 0,
                'name' => $customer->name ?? '',
                'mobile' => $order->mobile ?? '',
                'profile_photo' => $customer->profile ?? asset('images/user_default_profile.png'),
                'address' => $order->address ?? '',
                'latitude' => $order->latitude ?? '',
                'longitude' => $order->longitude ?? '',
                'distance_from_seller' => round($distanceToCustomer, 2) . ' km',
                'duration_from_seller' => $durationTextToCustomer,
                'duration_from_seller_seconds' => $durationToCustomer
            ];

            return CommonHelper::responseSuccessWithData([
                'order_id' => $order->id,
                'delivery_status' => 'picked_up',
                'pickup_video' => $uploadedVideo,
                'customer' => $customerData
            ], "Order picked up successfully");

        } catch (\Exception $e) {
            DB::rollBack();
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }
    
    /**
     * Mark delivery boy reached at customer location
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders/{id}/reached-customer",
     *     tags={"Delivery Boy - Active Orders"},
     *     summary="Mark reached at customer location",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Status updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Reached customer location"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="items", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="can_upload_defects", type="boolean", example=true)
     *             )
     *         )
     *     )
     * )
     */
   public function reachedCustomer(Request $request, $id)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get the active order
            $order = Order::with(['items.productVariant.product', 'user'])
                ->where('id', $id)
                ->where('delivery_boy_id', $deliveryBoy->id)
                ->where('delivery_status', 'picked_up')
                ->first();

            if (!$order) {
                return CommonHelper::responseError("Order not found or not in correct status");
            }

            // Check if delivery boy is within 300 meters (0.3 km) of customer
            if ($deliveryBoy->latitude && $deliveryBoy->longitude) {
                if ($order->latitude && $order->longitude) {
                    $distanceResult = \App\Services\LocationService::calculateDistance(
                        $deliveryBoy->latitude,
                        $deliveryBoy->longitude,
                        $order->latitude,
                        $order->longitude
                    );
                    $currentDistanceToCustomer = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;

                    if ($currentDistanceToCustomer > 0.3) {
                        return CommonHelper::responseError("You are too far from the customer location (" . round($currentDistanceToCustomer, 2) . " km). You must be within 300 meters to mark reached.");
                    }
                } else {
                    return CommonHelper::responseError("Customer location information not available");
                }
            } else {
                return CommonHelper::responseError("Your location information is not available. Please enable GPS.");
            }

            DB::beginTransaction();

            // Update delivery status - active_status set to 10 (Reached) when reached customer
            $order->delivery_status = 'reached_customer';
            $order->active_status = OrderStatusList::$reached; // 10 = Reached
            $reachedCustomerTime = now();
            $order->save();

            // Update order items status
            $order->items()->update([
                'delivery_completed_at' => null,
                'delivery_boy_assigned_at' => $order->delivery_boy_assigned_at,
                'order_picked_at' => $order->order_picked_at,
                'active_status' => OrderStatusList::$reached, // 10 = Reached
            ]);

            // Add order status entry
            $orderStatus = [
                'order_id' => $order->id,
                'order_item_id' => 0,
                'status' => OrderStatusList::$reached, // 10 = Reached
                'created_by' => $deliveryBoy->id,
                'user_type' => 4,
                'delivery_notes' => 'Delivery boy reached customer location',
            ];
            CommonHelper::setOrderStatus($orderStatus);

            // Update trip status to reached_customer
            $trip = DeliveryBoyTrip::where('delivery_boy_id', $deliveryBoy->id)
                ->where('order_id', $order->id)
                ->first();

            if ($trip) {
                // Calculate distance from seller to customer if coordinates available
                $distanceDrop = null;
                if ($order->latitude && $order->longitude) {
                    $seller = null;
                    if ($order->items && $order->items->count() > 0) {
                        $seller = $order->items->first()->seller;
                    }
                    
                    if ($seller && $seller->latitude && $seller->longitude) {
                        $distanceResult = \App\Services\LocationService::calculateDistance(
                            $seller->latitude,
                            $seller->longitude,
                            $order->latitude,
                            $order->longitude
                        );
                        $distanceDrop = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                    }
                }

                $trip->status = 'reached_customer';
                $trip->distance_drop_km = $distanceDrop ? round($distanceDrop, 2) : null;
                
                // Calculate total distance if both distances are available
                if ($trip->distance_pickup_km && $trip->distance_drop_km) {
                    $trip->total_distance_km = round($trip->distance_pickup_km + $trip->distance_drop_km, 2);
                }
                
                $trip->save();
            }

            DB::commit();

            // Prepare items list
            $items = $order->items->map(function ($item) use ($order) {
                return [
                    'id' => $item->id,
                    'product_name' => $item->product_name,
                    'variant_name' => $item->variant_name,
                    'image' => $item->productVariant && $item->productVariant->product ? $item->productVariant->product->image_url : null,
                    'quantity' => $item->quantity,
                    'price' => floatval($item->price),
                    'sub_total' => floatval($item->sub_total),
                    'payment_method' => $order->payment_method ?? null
                ];
            });

            // Calculate order totals with all charges
            $sub_total = floatval($order->total ?? 0);
            $delivery_charge = floatval($order->delivery_charge ?? 0);
            $handling_fee = floatval($order->handling_fee ?? 0);
            $gst = floatval($order->gst ?? 0); // GST on handling fee
            $total_handling_fee = $handling_fee + $gst; // Handling fee + GST
            $small_cart_charge = floatval($order->small_cart_charge ?? 0);
            $promo_discount = floatval($order->promo_discount ?? 0);
            $final_total = floatval($order->final_total ?? 0);

            // If final_total is not set, calculate it
            if ($final_total == 0) {
                $final_total = round($sub_total + $delivery_charge + $total_handling_fee + $small_cart_charge - $promo_discount, 2);
            }

            $data = [
                'items' => $items,
                'can_upload_defects' => true,
                'customer_info' => [
                    'name' => $order->user->name,
                    'mobile' => $order->user->mobile,
                    'address' => $order->address,
                    'latitude' => $order->latitude,
                    'longitude' => $order->longitude,
                    'profile_photo' => $order->user->profile ?? asset('images/user_default_profile.png'),
                    'distance_from_seller' => round($distanceDrop, 2) . ' km',
                    'duration_from_seller' => $durationTextToCustomer ?? null,
                    'duration_from_seller_seconds' => $durationToCustomer ?? null
                ],
                'order_totals' => [
                    'sub_total' => round($sub_total, 2),
                    'delivery_charge' => round($delivery_charge, 2),
                    'handling_fee' => round($handling_fee, 2),
                    'handling_fee_gst' => round($gst, 2),
                    'total_handling_fee' => round($total_handling_fee, 2),
                    'small_cart_charge' => round($small_cart_charge, 2),
                    'promo_discount' => round($promo_discount, 2),
                    'total' => round($final_total, 2)
                ]
            ];

            return CommonHelper::responseSuccessWithData($data, "Reached customer location successfully");

        } catch (\Exception $e) {
            DB::rollBack();
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Upload defect images for products
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/active-orders/{id}/upload-defects",
     *     tags={"Delivery Boy - Active Orders"},
     *     summary="Upload defect images",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Order ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="defect_images", type="array", @OA\Items(type="string"), example={"base64_image_1", "base64_image_2"}),
     *             @OA\Property(property="defect_notes", type="string", example="Product packaging damaged")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Defect images uploaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Defect images uploaded successfully")
     *         )
     *     )
     * )
     */
   public function uploadDefectVideos(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'defect_video' => 'required|string',
            'defect_notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get the active order with items
            $order = Order::with(['items.productVariant.product', 'user'])
                ->where('id', $id)
                ->where('delivery_boy_id', $deliveryBoy->id)
                ->where('delivery_status', 'reached_customer')
                ->first();

            if (!$order) {
                return CommonHelper::responseError("Order not found or not in correct status");
            }

            DB::beginTransaction();

            // Process and save video - using Storage folder
            $uploadedVideo = null;
            $storagePath = 'defects/' . $order->id;

            $base64Video = $request->defect_video;
            
            // Remove base64 header if present
            if (preg_match('/^data:video\/(\w+);base64,/', $base64Video, $type)) {
                $base64Video = substr($base64Video, strpos($base64Video, ',') + 1);
                $videoType = strtolower($type[1]);
            } else {
                $videoType = 'mp4'; // Default video format
            }

            $videoData = base64_decode($base64Video);
            
            if ($videoData === false) {
                DB::rollBack();
                return CommonHelper::responseError("Invalid video data");
            }

            // Check video size (max 50MB)
            $videoSize = strlen($videoData);
            $maxSize = 50 * 1024 * 1024; // 50MB in bytes
            
            if ($videoSize > $maxSize) {
                DB::rollBack();
                return CommonHelper::responseError("Video size exceeds maximum limit of 50MB");
            }

            $filename = 'defect_video_' . time() . '.' . $videoType;
            $fullPath = $storagePath . '/' . $filename;
            
            // Store in storage/app/public/defects/{order_id}/
            if (Storage::disk('public')->put($fullPath, $videoData)) {
                $uploadedVideo = Storage::url($fullPath);
            } else {
                DB::rollBack();
                return CommonHelper::responseError("Failed to upload video");
            }

            // Update order with defect information
            $order->defect_video = $uploadedVideo;
            $order->defect_notes = $request->defect_notes;
            $order->save();

            // Add order status entry
            $orderStatus = [
                'order_id' => $order->id,
                'order_item_id' => 0,
                'status' => OrderStatusList::$outForDelivery,
                'created_by' => $deliveryBoy->id,
                'user_type' => 4,
                'delivery_notes' => 'Defect video uploaded: ' . ($request->defect_notes ?? 'Product defects reported'),
            ];
            CommonHelper::setOrderStatus($orderStatus);

            DB::commit();

            // Prepare items list
            $items = $order->items->map(function ($item) use ($order) {
                return [
                    'id' => $item->id,
                    'product_name' => $item->product_name,
                    'variant_name' => $item->variant_name,
                    'image' => $item->productVariant && $item->productVariant->product ? $item->productVariant->product->image_url : null,
                    'quantity' => $item->quantity,
                    'price' => floatval($item->price),
                    'sub_total' => floatval($item->sub_total),
                    'payment_method' => $order->payment_method ?? null
                ];
            });

            // Calculate order totals with all charges
            $sub_total = floatval($order->total ?? 0);
            $delivery_charge = floatval($order->delivery_charge ?? 0);
            $handling_fee = floatval($order->handling_fee ?? 0);
            $gst = floatval($order->gst ?? 0); // GST on handling fee
            $total_handling_fee = $handling_fee + $gst; // Handling fee + GST
            $small_cart_charge = floatval($order->small_cart_charge ?? 0);
            $promo_discount = floatval($order->promo_discount ?? 0);
            $final_total = floatval($order->final_total ?? 0);

            // If final_total is not set, calculate it
            if ($final_total == 0) {
                $final_total = round($sub_total + $delivery_charge + $total_handling_fee + $small_cart_charge - $promo_discount, 2);
            }

            return CommonHelper::responseSuccessWithData([
                'uploaded_video' => $uploadedVideo,
                'video_size' => round($videoSize / (1024 * 1024), 2) . ' MB',
                'items' => $items,
                'order_totals' => [
                    'sub_total' => round($sub_total, 2),
                    'delivery_charge' => round($delivery_charge, 2),
                    'handling_fee' => round($handling_fee, 2),
                    'handling_fee_gst' => round($gst, 2),
                    'total_handling_fee' => round($total_handling_fee, 2),
                    'small_cart_charge' => round($small_cart_charge, 2),
                    'promo_discount' => round($promo_discount, 2),
                    'total' => round($final_total, 2)
                ]
            ], "Defect video uploaded successfully");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Upload defect video error: ' . $e->getMessage());
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }
    
    /**
     * Calculate distance between two coordinates using Haversine formula
     * 
     * @param float $lat1 Latitude of first point
     * @param float $lng1 Longitude of first point
     * @param float $lat2 Latitude of second point
     * @param float $lng2 Longitude of second point
     * @return float Distance in kilometers
     */
    private function calculateDistance($lat1, $lng1, $lat2, $lng2)
    {
        $distanceResult = \App\Services\LocationService::calculateDistance($lat1, $lng1, $lat2, $lng2);
        return is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
    }
    
    
    /**
     * Get order summary for delivery boy
     * Returns summary for each order with earnings for completed orders
     * and messages for incomplete/rejected orders
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/orders/summary",
     *     tags={"Delivery Boy - Orders"},
     *     summary="Get order summary for delivery boy",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="order_id", type="integer", example=123, description="Optional: Get summary for specific order")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Order summary retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Order summary retrieved successfully"),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="order_id", type="integer", example=123),
     *                 @OA\Property(property="orders_id", type="string", example="ORD-12345"),
     *                 @OA\Property(property="is_completed", type="boolean", example=true),
     *                 @OA\Property(property="is_rejected", type="boolean", example=false),
     *                 @OA\Property(property="status_message", type="string", example="Great job! Delivery complete"),
     *                 @OA\Property(property="trip_earnings", type="number", example=10.00),
     *                 @OA\Property(property="trip_pay", type="number", example=10.00),
     *                 @OA\Property(property="details", type="object",
     *                     @OA\Property(property="trip_pay", type="number", example=10.00),
     *                     @OA\Property(property="trip_earnings", type="number", example=10.00)
     *                 )
     *             ))
     *         )
     *     )
     * )
     */
    public function getOrderSummary(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get orders assigned to this delivery boy
            $query = Order::with(['user', 'items.seller', 'orderStatus'])
                ->where('delivery_boy_id', $deliveryBoy->id);

            // If specific order_id is provided
            if ($request->has('order_id') && !empty($request->order_id)) {
                $query->where('id', $request->order_id);
            }

            $orders = $query->orderBy('created_at', 'desc')->get();

            if ($orders->isEmpty()) {
                return CommonHelper::responseSuccessWithData("No orders found", []);
            }

            $orderSummaries = $orders->map(function ($order) use ($deliveryBoy) {
                $isCompleted = $order->active_status == OrderStatusList::$delivered;
                $isRejected = $order->active_status == OrderStatusList::$cancelled || 
                              $order->active_status == OrderStatusList::$returned;
                $isIncomplete = !$isCompleted && !$isRejected;

                $summary = [
                    'order_id' => $order->id,
                    'orders_id' => $order->orders_id ?? (string) $order->id,
                    'is_completed' => $isCompleted,
                    'is_rejected' => $isRejected,
                    'is_incomplete' => $isIncomplete,
                    'active_status' => $order->active_status,
                    'status_name' => $this->getStatusName($order->active_status),
                ];

                // For completed orders, show earnings summary
                if ($isCompleted) {
                    // Calculate trip earnings
                    $tripEarnings = $this->calculateTripEarningsBreakup($deliveryBoy->id, $order->id);
                    
                    $summary['status_message'] = "Great job! Delivery complete 👍";
                    $summary['trip_earnings'] = round($tripEarnings['total'], 2);
                    $summary['trip_pay'] = round($tripEarnings['order_pay'], 2);
                    $summary['details'] = [
                        'trip_pay' => round($tripEarnings['order_pay'], 2),
                        'trip_earnings' => round($tripEarnings['total'], 2),
                    ];
                } 
                // For incomplete orders, show message
                elseif ($isIncomplete) {
                    $summary['status_message'] = "Order is not yet completed. Please complete the delivery to see earnings.";
                    $summary['trip_earnings'] = 0.00;
                    $summary['trip_pay'] = 0.00;
                    $summary['details'] = [
                        'trip_pay' => 0.00,
                        'trip_earnings' => 0.00,
                    ];
                } 
                // For rejected/cancelled orders, show message
                elseif ($isRejected) {
                    $rejectionReason = null;
                    // Try to get rejection reason from order or order request
                    if (isset($order->seller_order_reject_reason) && !empty($order->seller_order_reject_reason)) {
                        $rejectionReason = $order->seller_order_reject_reason;
                    } else {
                        // Check order request for rejection reason
                        $orderRequest = OrderRequest::where('order_id', $order->id)
                            ->where('delivery_boy_id', $deliveryBoy->id)
                            ->where('status', 'rejected')
                            ->first();
                        if ($orderRequest && !empty($orderRequest->rejection_reason)) {
                            $rejectionReason = $orderRequest->rejection_reason;
                        }
                    }
                    
                    $rejectionMessage = $rejectionReason 
                        ? "This order was cancelled or rejected. Reason: " . $rejectionReason
                        : "This order was cancelled or rejected.";
                    
                    $summary['status_message'] = $rejectionMessage;
                    $summary['trip_earnings'] = 0.00;
                    $summary['trip_pay'] = 0.00;
                    $summary['details'] = [
                        'trip_pay' => 0.00,
                        'trip_earnings' => 0.00,
                    ];
                }

                return $summary;
            });

            return CommonHelper::responseSuccessWithData("Order summary retrieved successfully", $orderSummaries);

        } catch (\Exception $e) {
            Log::error('Get order summary error: ' . $e->getMessage() . ' | Line: ' . $e->getLine() . ' | File: ' . $e->getFile());
            return CommonHelper::responseError("Unable to retrieve order summary. Please try again or contact support.");
        }
    }

    /**
     * Get status name from status ID
     */
    private function getStatusName($statusId)
    {
        $statusMap = [
            OrderStatusList::$paymentPending => OrderStatusList::$orderPaymentPending,
            OrderStatusList::$received => OrderStatusList::$orderReceived,
            OrderStatusList::$processed => OrderStatusList::$orderProcessed,
            OrderStatusList::$shipped => OrderStatusList::$orderShipped,
            OrderStatusList::$outForDelivery => OrderStatusList::$orderOutForDelivery,
            OrderStatusList::$delivered => OrderStatusList::$orderDelivered,
            OrderStatusList::$cancelled => OrderStatusList::$orderCancelled,
            OrderStatusList::$returned => OrderStatusList::$orderReturned,
            OrderStatusList::$packing => OrderStatusList::$orderPacking,
            OrderStatusList::$reached => OrderStatusList::$orderReached,
        ];

        return $statusMap[$statusId] ?? 'Unknown';
    }
    
    /**
     * Process seller wallet transactions for order items when order is delivered
     */
    private function processSellerWalletTransactions($order_id)
    {
        try {
            // Check if order was rejected by seller - if rejected, don't add earnings
            $order = Order::find($order_id);
            if (!$order || $order->seller_order_status == 2) {
                Log::info("Skipping seller wallet transaction - Order rejected by seller (Delivery Boy)", [
                    'order_id' => $order_id,
                    'seller_order_status' => $order ? $order->seller_order_status : 'order_not_found'
                ]);
                return;
            }
            
            $orderItems = OrderItem::with(['productVariant.product', 'seller'])
                ->where('order_id', $order_id)
                ->where('active_status', OrderStatusList::$delivered)
                ->where('is_credited', 0)
                ->get();
            
            if ($orderItems->isEmpty()) {
                return;
            }
            
            $productIds = $orderItems->pluck('productVariant.product_id')->filter()->unique();
            $productInfo = Product::whereIn('id', $productIds)
                ->select('id', 'return_status', 'return_days', 'seller_id', 'category_id')
                ->get()
                ->keyBy('id');
            
            foreach ($orderItems as $item) {
                try {
                    if (is_object($item->productVariant) && isset($item->productVariant->product_id)) {
                        $productId = $item->productVariant->product_id;
                        $product_info = $productInfo->get($productId);
                        
                        // Check if seller wallet transaction already exists
                        $existsInSellerWalletTransaction = SellerWalletTransaction::where('order_item_id', $item->id)->exists();
                        
                        if (!$existsInSellerWalletTransaction) {
                            // Calculate commission
                            $commission = isset($item->seller->commission) ? $item->seller->commission : 0;
                            
                            // Calculate seller amount (after deducting commission)
                            $seller_amount_after_commission = $item->sub_total - ($item->sub_total * $commission / 100);
                            
                            // Deduct 0.01% TDS from seller amount
                            $tds_percentage = 0.01;
                            $tds_amount = ($seller_amount_after_commission * $tds_percentage) / 100;
                            $seller_amount = $seller_amount_after_commission - $tds_amount;
                            $seller_id = $item->seller_id;
                            
                            // Update seller wallet balance
                            $getSellerWalletBalance = CommonHelper::getSellerWalletBalance($seller_id);
                            $new_balance = $getSellerWalletBalance + $seller_amount;
                            
                            CommonHelper::updateSellerWalletBalance($new_balance, $seller_id);
                            CommonHelper::addSellerWalletTransaction($item->order_id, $item->id, $seller_id, 'credit', $seller_amount, 'Order Item Commission (TDS 0.01% deducted)');
                            
                            // Mark order item as credited
                            OrderItem::where('id', $item->id)->update(['is_credited' => 1]);
                            
                            Log::info('Seller wallet credited for order item (Delivery Boy)', [
                                'order_id' => $order_id,
                                'order_item_id' => $item->id,
                                'seller_id' => $seller_id,
                                'sub_total' => $item->sub_total,
                                'commission_percentage' => $commission,
                                'amount_after_commission' => $seller_amount_after_commission,
                                'tds_amount' => $tds_amount,
                                'final_amount' => $seller_amount
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error("Process seller transaction error for order item {$item->id}: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            Log::error("Process seller wallet transactions error for order {$order_id}: " . $e->getMessage());
        }
    }
}

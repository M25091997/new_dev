<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\ShiprocketService;
use App\Models\Order;
use App\Models\ShiprocketOrder;
use App\Models\OrderTracking;
use App\Models\Setting;
use App\Helpers\CommonHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http; // Added for India Post API

class ShiprocketApiController extends Controller
{
    protected $shiprocketService;

    public function __construct(ShiprocketService $shiprocketService)
    {
        $this->shiprocketService = $shiprocketService;
    }

    /**
     * Test Shiprocket connection
     */
    public function testConnection()
    {
        try {
            $status = $this->shiprocketService->getCredentialsStatus();
            
            if (!$status['configured']) {
                return CommonHelper::responseError($status['message']);
            }

            $result = $this->shiprocketService->testConnection();
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Shiprocket connection successful', $result['data']);
            } else {
                return CommonHelper::responseError('Shiprocket connection failed: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Shiprocket connection test error: ' . $e->getMessage());
            return CommonHelper::responseError('Connection test failed: ' . $e->getMessage());
        }
    }

    /**
     * Create Shiprocket order from existing order
     */
    public function createOrder(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|exists:orders,id',
                'order_data' => 'nullable|array'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $orderId = $request->order_id;
            $order = Order::with(['items', 'user'])->find($orderId);
            
            if (!$order) {
                return CommonHelper::responseError('Order not found');
            }

            // Check if order already exists in Shiprocket
            $existingShiprocketOrder = ShiprocketOrder::where('order_id', $orderId)->first();
            if ($existingShiprocketOrder) {
                return CommonHelper::responseError('Order already exists in Shiprocket');
            }

            // Use custom order data if provided, otherwise prepare from order
            $orderData = $request->order_data ?? $this->prepareOrderData($order);
            // Create order in Shiprocket
            $result = $this->shiprocketService->createOrder($orderData);
            
            if (!$result['success']) {
                return CommonHelper::responseError('Failed to create order in Shiprocket: ' . $result['message']);
            }

            // Save Shiprocket order details
            $this->saveShiprocketOrderDetails($order, $result['data']);

            return CommonHelper::responseSuccessWithData('Order created successfully in Shiprocket', $result['data']);

        } catch (\Exception $e) {
            Log::error('Error creating Shiprocket order: ' . $e->getMessage(), [
                'order_id' => $request->order_id ?? null,
                'trace' => $e->getTraceAsString()
            ]);
            return CommonHelper::responseError('Error creating Shiprocket order: ' . $e->getMessage());
        }
    }

    /**
     * Get Shiprocket order details
     */
    public function getOrder(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'shiprocket_order_id' => 'required'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->getOrder($request->shiprocket_order_id);
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Order details retrieved successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to get order details: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error getting Shiprocket order: ' . $e->getMessage());
            return CommonHelper::responseError('Error getting order details: ' . $e->getMessage());
        }
    }

    /**
     * Get Shiprocket order details for view details
     */
    public function getOrderDetails(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'shiprocket_order_id' => 'required'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->getOrder($request->shiprocket_order_id);
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Order details retrieved successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to get order details: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error getting Shiprocket order details: ' . $e->getMessage());
            return CommonHelper::responseError('Error getting order details: ' . $e->getMessage());
        }
    }

    /**
     * Cancel Shiprocket order
     */
    public function cancelOrder(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|exists:orders,id',
                'shiprocket_order_id' => 'required',
                'reason' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->cancelOrder(
                $request->shiprocket_order_id, 
                $request->reason
            );
            
            if ($result['success']) {
                // Update local Shiprocket order status only
                $shiprocketOrder = ShiprocketOrder::where('order_id', $request->order_id)
                    ->where('shiprocket_order_id', $request->shiprocket_order_id)
                    ->first();
                if ($shiprocketOrder) {
                    $shiprocketOrder->update(['status' => 'cancelled']);
                }

                return CommonHelper::responseSuccessWithData('Order cancelled successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to cancel order: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error cancelling Shiprocket order: ' . $e->getMessage());
            return CommonHelper::responseError('Error cancelling order: ' . $e->getMessage());
        }
    }

    /**
     * Refresh Shiprocket order status
     */
    public function refreshStatus(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|exists:orders,id',
                'shiprocket_order_id' => 'required'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            // Get the Shiprocket order from our database
            $shiprocketOrder = ShiprocketOrder::where('order_id', $request->order_id)
                ->where('shiprocket_order_id', $request->shiprocket_order_id)
                ->first();

            if (!$shiprocketOrder) {
                return CommonHelper::responseError('Shiprocket order not found');
            }

            // Get updated order details from Shiprocket
            $result = $this->shiprocketService->getOrder($request->shiprocket_order_id);
            
            if (!$result['success']) {
                return CommonHelper::responseError('Failed to get order status from Shiprocket: ' . $result['message']);
            }

            $shiprocketData = $result['data'];
            
            // Update the Shiprocket order with new status
            $shiprocketOrder->update([
                'status' => $shiprocketData['status'] ?? $shiprocketOrder->status,
                'awb_code' => $shiprocketData['awb_code'] ?? $shiprocketOrder->awb_code,
                'courier_name' => $shiprocketData['courier_name'] ?? $shiprocketOrder->courier_name,
                'courier_id' => $shiprocketData['courier_id'] ?? $shiprocketOrder->courier_id,
                'shipping_cost' => $shiprocketData['shipping_cost'] ?? $shiprocketOrder->shipping_cost,
                'pickup_location' => $shiprocketData['pickup_location'] ?? $shiprocketOrder->pickup_location,
                'order_data' => $shiprocketData,
                'shiprocket_updated_at' => now()
            ]);

            // Update order tracking if AWB code is available
            if (!empty($shiprocketData['awb_code'])) {
                OrderTracking::updateOrCreate(
                    [
                        'order_id' => $request->order_id,
                        'shiprocket_order_id' => $request->shiprocket_order_id
                    ],
                    [
                        'awb_code' => $shiprocketData['awb_code'],
                        'tracking_url' => $shiprocketData['tracking_url'] ?? null,
                        'status' => $shiprocketData['status'] ?? 'unknown',
                        'data' => json_encode($shiprocketData),
                        'updated_at' => now()
                    ]
                );
            }

            return CommonHelper::responseSuccessWithData('Order status refreshed successfully', [
                'status' => $shiprocketData['status'] ?? 'unknown',
                'awb_code' => $shiprocketData['awb_code'] ?? null,
                'courier_name' => $shiprocketData['courier_name'] ?? null
            ]);

        } catch (\Exception $e) {
            Log::error('Error refreshing Shiprocket order status: ' . $e->getMessage(), [
                'order_id' => $request->order_id ?? null,
                'shiprocket_order_id' => $request->shiprocket_order_id ?? null,
                'trace' => $e->getTraceAsString()
            ]);
            return CommonHelper::responseError('Error refreshing order status: ' . $e->getMessage());
        }
    }

    /**
     * Check courier serviceability
     */
    public function checkServiceability(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'pickup_pincode' => 'required|string',
                'delivery_pincode' => 'required|string',
                'weight' => 'nullable|numeric|min:0.1',
                'cod' => 'nullable|boolean'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->checkServiceability(
                $request->pickup_pincode,
                $request->delivery_pincode,
                $request->weight ?? 0.5,
                $request->cod ?? 0
            );
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Serviceability checked successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to check serviceability: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error checking serviceability: ' . $e->getMessage());
            return CommonHelper::responseError('Error checking serviceability: ' . $e->getMessage());
        }
    }

    /**
     * Get courier list
     */
    public function getCourierList()
    {
        try {
            $result = $this->shiprocketService->getCourierList();
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Courier list retrieved successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to get courier list: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error getting courier list: ' . $e->getMessage());
            return CommonHelper::responseError('Error getting courier list: ' . $e->getMessage());
        }
    }

    /**
     * Assign courier to order
     */
    public function assignCourier(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'shiprocket_order_id' => 'required',
                'courier_id' => 'required',
                'pickup_location' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->assignCourier(
                $request->shiprocket_order_id,
                $request->courier_id,
                $request->pickup_location ?? 'Primary'
            );
            
            if ($result['success']) {
                // Update local order with courier details
                $shiprocketOrder = ShiprocketOrder::where('shiprocket_order_id', $request->shiprocket_order_id)->first();
                if ($shiprocketOrder) {
                    $shiprocketOrder->update([
                        'courier_id' => $request->courier_id,
                        'courier_name' => $result['data']['courier_name'] ?? null
                    ]);
                }

                return CommonHelper::responseSuccessWithData('Courier assigned successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to assign courier: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error assigning courier: ' . $e->getMessage());
            return CommonHelper::responseError('Error assigning courier: ' . $e->getMessage());
        }
    }

    /**
     * Generate pickup request
     */
    public function generatePickup(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_ids' => 'required|array',
                'order_ids.*' => 'required|string',
                'pickup_location' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->generatePickup(
                $request->order_ids,
                $request->pickup_location ?? 'Primary'
            );
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Pickup request generated successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to generate pickup request: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error generating pickup request: ' . $e->getMessage());
            return CommonHelper::responseError('Error generating pickup request: ' . $e->getMessage());
        }
    }

    /**
     * Track shipment by AWB code
     */
    public function trackShipment(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'awb_code' => 'required|string'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->trackShipment($request->awb_code);
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Shipment tracking retrieved successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to track shipment: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error tracking shipment: ' . $e->getMessage());
            return CommonHelper::responseError('Error tracking shipment: ' . $e->getMessage());
        }
    }

    /**
     * Track shipment by order ID
     */
    public function trackByOrderId(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required|string',
                'channel_id' => 'nullable|string'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->trackByOrderId($request->order_id, $request->channel_id);
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Order tracking retrieved successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to track order: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error tracking order: ' . $e->getMessage());
            return CommonHelper::responseError('Error tracking order: ' . $e->getMessage());
        }
    }

    /**
     * Get shipping rates
     */
    public function getShippingRates(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'pickup_pincode' => 'required|string',
                'delivery_pincode' => 'required|string',
                'weight' => 'nullable|numeric|min:0.1',
                'cod' => 'nullable|boolean'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->getShippingRates(
                $request->pickup_pincode,
                $request->delivery_pincode,
                $request->weight ?? 0.5,
                $request->cod ?? 0
            );
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Shipping rates retrieved successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to get shipping rates: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error getting shipping rates: ' . $e->getMessage());
            return CommonHelper::responseError('Error getting shipping rates: ' . $e->getMessage());
        }
    }

    /**
     * Get pickup locations (with debug info)
     */
    public function getPickupLocations()
    {
        try {
            $result = $this->shiprocketService->getPickupLocations();
            
            // Add debug logging
            Log::info('Pickup locations API response:', [
                'success' => $result['success'],
                'data' => $result['data'] ?? 'no_data',
                'message' => $result['message'] ?? 'no_message'
            ]);
            
            if ($result['success']) {
                // Extract pickup locations from the correct path: data.data.shipping_address
                $pickupLocations = [];
                if (isset($result['data']['data']['shipping_address'])) {
                    $pickupLocations = $result['data']['data']['shipping_address'];
                }
                
                return CommonHelper::responseSuccessWithData('Pickup locations retrieved successfully', [
                    'data' => $pickupLocations,
                    'company_name' => $result['data']['data']['company_name'] ?? '',
                    'allow_more' => $result['data']['data']['allow_more'] ?? false
                ]);
            } else {
                return CommonHelper::responseError('Failed to get pickup locations: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error getting pickup locations: ' . $e->getMessage());
            return CommonHelper::responseError('Error getting pickup locations: ' . $e->getMessage());
        }
    }

    /**
     * Create pickup location
     */
    public function createPickupLocation(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'pickup_location' => 'required|string',
                'name' => 'required|string',
                'address' => 'required|string',
                'city' => 'required|string',
                'state' => 'required|string',
                'country' => 'required|string',
                'pin_code' => 'required|string',
                'phone' => 'required|string',
                'email' => 'required|email'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->createPickupLocation($request->all());
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Pickup location created successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to create pickup location: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error creating pickup location: ' . $e->getMessage());
            return CommonHelper::responseError('Error creating pickup location: ' . $e->getMessage());
        }
    }

    /**
     * Get order manifest
     */
    public function getManifest(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_ids' => 'required|array',
                'order_ids.*' => 'required|string'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $result = $this->shiprocketService->getManifest($request->order_ids);
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Manifest generated successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to generate manifest: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error generating manifest: ' . $e->getMessage());
            return CommonHelper::responseError('Error generating manifest: ' . $e->getMessage());
        }
    }

    /**
     * Get bulk orders
     */
    public function getBulkOrders(Request $request)
    {
        try {
            $filters = $request->only([
                'start_date', 'end_date', 'status', 'channel_id', 
                'pickup_location', 'courier_id', 'page'
            ]);

            $result = $this->shiprocketService->getBulkOrders($filters);
            
            if ($result['success']) {
                return CommonHelper::responseSuccessWithData('Orders retrieved successfully', $result['data']);
            } else {
                return CommonHelper::responseError('Failed to get orders: ' . $result['message']);
            }

        } catch (\Exception $e) {
            Log::error('Error getting bulk orders: ' . $e->getMessage());
            return CommonHelper::responseError('Error getting orders: ' . $e->getMessage());
        }
    }

    /**
     * Download Shiprocket label
     */
    public function downloadLabel(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'order_id' => 'required'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $orderId = $request->order_id;
            
            // Get order details from Shiprocket
            $result = $this->shiprocketService->getOrder($orderId);
            
            if (!$result['success']) {
                return CommonHelper::responseError('Failed to get order details from Shiprocket');
            }

            $orderData = $result['data'];
            
            // Log the response structure for debugging
            Log::info('Shiprocket order data for label download:', [
                'order_id' => $orderId,
                'data_structure' => array_keys($orderData),
                'shipments' => isset($orderData['shipments']) ? array_keys($orderData['shipments']) : 'not_found'
            ]);
            
            // Try different possible paths for label URL
            $labelUrl = null;
            
            // Path 1: Direct in order data
            if (isset($orderData['label_url']) && !empty($orderData['label_url'])) {
                $labelUrl = $orderData['label_url'];
            }
            // Path 2: In shipments data
            elseif (isset($orderData['shipments']['label_url']) && !empty($orderData['shipments']['label_url'])) {
                $labelUrl = $orderData['shipments']['label_url'];
            }
            // Path 3: In shipments with different key
            elseif (isset($orderData['shipments']['invoice_link']) && !empty($orderData['shipments']['invoice_link'])) {
                $labelUrl = $orderData['shipments']['invoice_link'];
            }
            // Path 4: Try to generate label URL using Shiprocket API
            else {
                // Use Shiprocket's label generation API
                $labelResult = $this->shiprocketService->generateLabel($orderId);
                if ($labelResult['success'] && isset($labelResult['data']['label_url'])) {
                    $labelUrl = $labelResult['data']['label_url'];
                }
            }
            
            if ($labelUrl) {
                // Download and return the label
                $labelResponse = \Http::withoutVerifying()->get($labelUrl);
                
                if ($labelResponse->successful()) {
                    return response($labelResponse->body())
                        ->header('Content-Type', 'application/pdf')
                        ->header('Content-Disposition', 'attachment; filename="shiprocket-label-' . $orderId . '.pdf"');
                } else {
                    Log::error('Failed to download label from URL:', [
                        'url' => $labelUrl,
                        'status' => $labelResponse->status(),
                        'response' => $labelResponse->body()
                    ]);
                    return CommonHelper::responseError('Failed to download label from Shiprocket');
                }
            }
            
            return CommonHelper::responseError('Label not available for this order');

        } catch (\Exception $e) {
            Log::error('Shiprocket label download error: ' . $e->getMessage());
            return CommonHelper::responseError('Failed to download label: ' . $e->getMessage());
        }
    }

    /**
     * Prepare order data for Shiprocket
     */
    private function prepareOrderData($order)
    {
        $orderItems = [];
        
        foreach ($order->items as $item) {
            $orderItems[] = [
                'name' => $item->product_name,
                'sku' => $item->product_variant_id,
                'units' => $item->quantity,
                'selling_price' => $item->price,
                'discount' => $item->price - $item->discounted_price,
                'tax' => $item->tax_amount
            ];
        }

        // Parse address
        $addressParts = explode(' ', $order->address ?? '');
        $pincode = !empty($addressParts) ? end($addressParts) : '';
        
        // Validate pincode (should be 6 digits)
        if (!preg_match('/^\d{6}$/', $pincode)) {
            $pincode = $order->pincode ?? '000000'; // Use order pincode as fallback
        }
        
        $address = !empty($pincode) ? str_replace($pincode, '', $order->address ?? '') : ($order->address ?? '');

        return [
            'order_id' => $order->orders_id,
            'order_date' => $order->created_at->format('Y-m-d H:i:s'),
            'pickup_location' => 'Primary',
            'billing_customer_name' => $order->user->name ?? 'Customer',
            'billing_last_name' => '',
            'billing_address' => $address,
            'billing_address_2' => '',
            'billing_city' => $order->city ?? 'City',
            'billing_pincode' => $pincode,
            'billing_state' => $order->state ?? 'State',
            'billing_country' => 'India',
            'billing_email' => $order->user->email ?? 'customer@example.com',
            'billing_phone' => $order->mobile,
            'billing_alternate_phone' => '',
            'shipping_is_billing' => true,
            'shipping_customer_name' => $order->user->name ?? 'Customer',
            'shipping_last_name' => '',
            'shipping_address' => $address,
            'shipping_address_2' => '',
            'shipping_city' => $order->city ?? 'City',
            'shipping_pincode' => $pincode,
            'shipping_country' => 'India',
            'shipping_state' => $order->state ?? 'State',
            'shipping_email' => $order->user->email ?? 'customer@example.com',
            'shipping_phone' => $order->mobile,
            'order_items' => $orderItems,
            'payment_method' => 'Prepaid',
            'shipping_charges' => $order->delivery_charge,
            'giftwrap_charges' => 0,
            'transaction_charges' => 0,
            'total_discount' => $order->promo_discount,
            'sub_total' => $order->total,
            'length' => 10,
            'breadth' => 10,
            'height' => 10,
            'weight' => 0.5
        ];
    }

    /**
     * Save Shiprocket order details
     */
    private function saveShiprocketOrderDetails($order, $shiprocketData)
    {
        try {
            // Create or update ShiprocketOrder record
            ShiprocketOrder::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'shiprocket_order_id' => $shiprocketData['order_id'] ?? null,
                    'shiprocket_shipment_id' => $shiprocketData['shipment_id'] ?? null,
                    'awb_code' => $shiprocketData['awb_code'] ?? null,
                    'courier_name' => $shiprocketData['courier_name'] ?? null,
                    'courier_id' => $shiprocketData['courier_id'] ?? null,
                    'shipping_cost' => $shiprocketData['shipping_cost'] ?? null,
                    'pickup_location' => $shiprocketData['pickup_location'] ?? null,
                    'status' => 'pending',
                    'order_data' => $shiprocketData,
                    'shiprocket_created_at' => now(),
                    'shiprocket_updated_at' => now()
                ]
            );

            // Create or update OrderTracking record
            OrderTracking::updateOrCreate(
                ['order_id' => $order->id],
                [
                    'shiprocket_order_id' => $shiprocketData['order_id'] ?? null,
                    'shipment_id' => $shiprocketData['shipment_id'] ?? null,
                    'awb_code' => $shiprocketData['awb_code'] ?? null,
                    'tracking_url' => $shiprocketData['tracking_url'] ?? null,
                    'status' => 1, // Pending
                    'pickup_generated_date' => now(),
                    'data' => json_encode($shiprocketData),
                    'date' => now(),
                    'is_canceled' => 0
                ]
            );

            Log::info("Shiprocket order details saved for order {$order->id}");

        } catch (\Exception $e) {
            Log::error('Error saving Shiprocket order details: ' . $e->getMessage());
        }
    }

    /**
     * Handle Shiprocket webhook
     */
    public function webhook(Request $request)
    {
        $data = $request->all();        
        
        // Validate webhook token if needed
        $setting = Setting::where('variable', 'shiprocket')->first();
        if ($setting) {
            $shippingData = json_decode($setting->value, true);
            $webhookToken = $shippingData['webhook_token'] ?? '';
            
            // Check if token matches (if provided in request)
            if (isset($data['token']) && $data['token'] !== $webhookToken) {
                return response()->json(['error' => 'Invalid webhook token'], 401);
            }
        }
        
        // Process different webhook events
        $eventType = $data['event'] ?? '';
        
        switch ($eventType) {
            case 'order_status_update':
                // Handle order status update
                $this->handleOrderStatusUpdate($data);
                break;
            case 'shipment_status_update':
                // Handle shipment status update
                $this->handleShipmentStatusUpdate($data);
                break;
            default:
                // Handle other events
                Log::info('Unhandled webhook event: ' . $eventType);
        }
        
        return response()->json(['status' => 'success', 'message' => 'Webhook processed successfully']);
    }
    
    private function handleOrderStatusUpdate($data)
    {
        try {
            Log::info('Processing order status update:', $data);
            
            // Extract order details from webhook data
            $orderId = $data['order_id'] ?? null;
            $status = $data['status'] ?? null;
            $shiprocketOrderId = $data['shiprocket_order_id'] ?? null;
            
            if (!$orderId || !$status) {
                Log::error('Missing required data for order status update', $data);
                return false;
            }
            
            // Find order in database
            $order = Order::where('id', $orderId)->first();
            if (!$order) {
                Log::error('Order not found for ID: ' . $orderId);
                return false;
            }
            
            // Update order status based on Shiprocket status
            $newStatus = $this->mapShiprocketStatusToOrderStatus($status);
            if ($newStatus) {
                $order->status = $newStatus;
                $order->save();
                
                // Log the status change
                Log::info("Order {$orderId} status updated to: {$newStatus}");
                
                // Send notification to customer
                $this->sendOrderStatusNotification($order, $newStatus);
                
                return true;
            }
            
            return false;
            
        } catch (\Exception $e) {
            Log::error('Error processing order status update: ' . $e->getMessage(), [
                'data' => $data,
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }
    
    private function handleShipmentStatusUpdate($data)
    {
        try {
            Log::info('Processing shipment status update:', $data);
            
            // Extract shipment details from webhook data
            $orderId = $data['order_id'] ?? null;
            $shipmentId = $data['shipment_id'] ?? null;
            $awbCode = $data['awb_code'] ?? null;
            $status = $data['status'] ?? null;
            $trackingUrl = $data['tracking_url'] ?? null;
            $courierName = $data['courier_name'] ?? null;
            
            if (!$orderId || !$status) {
                Log::error('Missing required data for shipment status update', $data);
                return false;
            }
            
            // Find order in database
            $order = Order::where('id', $orderId)->first();
            if (!$order) {
                Log::error('Order not found for ID: ' . $orderId);
                return false;
            }
            
            // Update or create order tracking record
            $tracking = OrderTracking::updateOrCreate(
                ['order_id' => $orderId],
                [
                    'shiprocket_order_id' => $data['shiprocket_order_id'] ?? null,
                    'shipment_id' => $shipmentId,
                    'awb_code' => $awbCode,
                    'tracking_url' => $trackingUrl,
                    'status' => $this->mapShiprocketStatusToTrackingStatus($status),
                    'courier_company_id' => $this->getCourierCompanyId($courierName),
                    'pickup_status' => $data['pickup_status'] ?? 0,
                    'pickup_scheduled_date' => $data['pickup_scheduled_date'] ?? null,
                    'pickup_token_number' => $data['pickup_token_number'] ?? null,
                    'pickup_generated_date' => $data['pickup_generated_date'] ?? now(),
                    'data' => json_encode($data),
                    'date' => now(),
                    'is_canceled' => $data['is_canceled'] ?? 0
                ]
            );
            
            Log::info("Shipment tracking updated for order {$orderId}", [
                'awb_code' => $awbCode,
                'status' => $status,
                'tracking_url' => $trackingUrl
            ]);
            
            // Send tracking notification to customer
            $this->sendTrackingNotification($order, $tracking);
            
            return true;
            
        } catch (\Exception $e) {
            Log::error('Error processing shipment status update: ' . $e->getMessage(), [
                'data' => $data,
                'trace' => $e->getTraceAsString()
            ]);
            return false;
        }
    }
    
    /**
     * Map Shiprocket status to order status
     */
    private function mapShiprocketStatusToOrderStatus($shiprocketStatus)
    {
        $statusMap = [
            'pending' => 'pending',
            'confirmed' => 'confirmed',
            'processing' => 'processing',
            'shipped' => 'shipped',
            'delivered' => 'delivered',
            'cancelled' => 'cancelled',
            'returned' => 'returned',
            'lost' => 'lost',
            'damaged' => 'damaged'
        ];
        
        return $statusMap[strtolower($shiprocketStatus)] ?? null;
    }
    
    /**
     * Map Shiprocket status to tracking status
     */
    private function mapShiprocketStatusToTrackingStatus($shiprocketStatus)
    {
        $statusMap = [
            'pending' => 1,
            'confirmed' => 2,
            'processing' => 3,
            'shipped' => 4,
            'delivered' => 5,
            'cancelled' => 6,
            'returned' => 7,
            'lost' => 8,
            'damaged' => 9
        ];
        
        return $statusMap[strtolower($shiprocketStatus)] ?? 1;
    }
    
    /**
     * Get courier company ID by name
     */
    private function getCourierCompanyId($courierName)
    {
        if (!$courierName) {
            return null;
        }
        
        // You can create a courier companies table and map here
        // For now, return null
        return null;
    }
    
    /**
     * Send order status notification to customer
     */
    private function sendOrderStatusNotification($order, $status)
    {
        try {
            // Get customer details
            $customer = $order->user;
            if (!$customer) {
                return;
            }
            
            // Prepare notification data
            $notificationData = [
                'title' => 'Order Status Updated',
                'body' => "Your order #{$order->id} status has been updated to: {$status}",
                'order_id' => $order->id,
                'status' => $status
            ];
            
            // Send push notification
            if ($customer->fcm_token) {
                CommonHelper::sendPushNotification(
                    $customer->fcm_token,
                    $notificationData['title'],
                    $notificationData['body'],
                    $notificationData
                );
            }
            
            // Send email notification
            if ($customer->email) {
                \Mail::to($customer->email)->send(new \App\Mail\OrderStatusUpdate($order, $status));
            }
            
            Log::info("Order status notification sent for order {$order->id}");
            
        } catch (\Exception $e) {
            Log::error('Error sending order status notification: ' . $e->getMessage());
        }
    }
    
    /**
     * Send tracking notification to customer
     */
    private function sendTrackingNotification($order, $tracking)
    {
        try {
            // Get customer details
            $customer = $order->user;
            if (!$customer) {
                return;
            }
            
            // Prepare notification data
            $notificationData = [
                'title' => 'Shipment Tracking Updated',
                'body' => "Your order #{$order->id} tracking has been updated. AWB: {$tracking->awb_code}",
                'order_id' => $order->id,
                'awb_code' => $tracking->awb_code,
                'tracking_url' => $tracking->tracking_url
            ];
            
            // Send push notification
            if ($customer->fcm_token) {
                CommonHelper::sendPushNotification(
                    $customer->fcm_token,
                    $notificationData['title'],
                    $notificationData['body'],
                    $notificationData
                );
            }
            
            // Send email notification
            if ($customer->email) {
                \Mail::to($customer->email)->send(new \App\Mail\ShipmentTrackingUpdate($order, $tracking));
            }
            
            Log::info("Tracking notification sent for order {$order->id}");
            
        } catch (\Exception $e) {
            Log::error('Error sending tracking notification: ' . $e->getMessage());
        }
    }



    /**
     * Get location details from coordinates (latitude/longitude)
     */
    public function getLocationFromCoordinates(Request $request)
    {
        try {
            $latitude = $request->input('latitude');
            $longitude = $request->input('longitude');
            
            if (!$latitude || !$longitude) {
                return response()->json([
                    'status' => 0,
                    'message' => 'Please provide both latitude and longitude'
                ]);
            }

            // Try Google Maps Geocoding API first
            $googleApiKey = null;
            try {
                $googleApiKey = \App\Models\Setting::where('variable', 'google_place_api_key')->first()->value;
            } catch (\Exception $e) {
                // If no API key found, continue with fallback
            }
            
            if ($googleApiKey) {
                // Use Google Maps Geocoding API
                $url = "https://maps.googleapis.com/maps/api/geocode/json?latlng={$latitude},{$longitude}&key={$googleApiKey}";
                $response = Http::withoutVerifying()->get($url);
                
                if ($response->successful()) {
                    $data = $response->json();
                    
                    if ($data && isset($data['results']) && count($data['results']) > 0) {
                        $result = $data['results'][0];
                        $addressComponents = $result['address_components'];
                        
                        $locationData = [
                            'city' => '',
                            'state' => '',
                            'country' => '',
                            'pincode' => '',
                            'full_address' => $result['formatted_address'] ?? ''
                        ];
                        
                        foreach ($addressComponents as $component) {
                            $types = $component['types'];
                            
                            if (in_array('locality', $types) || in_array('administrative_area_level_2', $types)) {
                                $locationData['city'] = $component['long_name'];
                            } elseif (in_array('administrative_area_level_1', $types)) {
                                $locationData['state'] = $component['long_name'];
                            } elseif (in_array('country', $types)) {
                                $locationData['country'] = $component['long_name'];
                            } elseif (in_array('postal_code', $types)) {
                                $locationData['pincode'] = $component['long_name'];
                            }
                        }
                        
                        return response()->json([
                            'status' => 1,
                            'message' => 'Location found successfully',
                            'data' => $locationData
                        ]);
                    }
                }
            }
            
            // Fallback to OpenStreetMap (free service)
            $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$latitude}&lon={$longitude}&zoom=10";
            
            $response = Http::withoutVerifying()->get($url);
            
            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['address'])) {
                    $address = $data['address'];
                    
                    return response()->json([
                        'status' => 1,
                        'message' => 'Location found successfully',
                        'data' => [
                            'city' => $address['city'] ?? $address['town'] ?? $address['village'] ?? $address['county'] ?? '',
                            'state' => $address['state'] ?? '',
                            'country' => $address['country'] ?? '',
                            'pincode' => $address['postcode'] ?? '',
                            'full_address' => $data['display_name'] ?? ''
                        ]
                    ]);
                }
            }

            return response()->json([
                'status' => 0,
                'message' => 'Could not find location for these coordinates'
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting location from coordinates: ' . $e->getMessage());
            
            return response()->json([
                'status' => 0,
                'message' => 'Failed to get location from coordinates'
            ]);
        }
    }

}

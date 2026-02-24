<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ShiprocketService
{
    private $baseUrl = 'https://apiv2.shiprocket.in/v1/external';
    private $token = null;
    private $credentials = null;

    public function __construct()
    {
        $this->loadCredentials();
    }

    /**
     * Load Shiprocket credentials from settings
     */
    private function loadCredentials()
    {
        $setting = Setting::where('variable', 'shiprocket')->first();
        if ($setting) {
            $this->credentials = json_decode($setting->value, true);
        }
    }

    /**
     * Get authentication token (with caching)
     */
    public function getToken()
    {
        // Check if token is cached
        $cachedToken = Cache::get('shiprocket_token');
        if ($cachedToken) {
            $this->token = $cachedToken;
            return $this->token;
        }

        // Get fresh token
        return $this->authenticate();
    }

    /**
     * Authenticate with Shiprocket and get token
     */
    private function authenticate()
    {
        try {
            if (!$this->credentials || 
                empty($this->credentials['shiprocket_email']) || 
                empty($this->credentials['shiprocket_password'])) {
                Log::error('Shiprocket credentials not configured');
                return null;
            }

            $response = Http::withoutVerifying()->post($this->baseUrl . '/auth/login', [
                'email' => $this->credentials['shiprocket_email'],
                'password' => $this->credentials['shiprocket_password']
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $token = $data['token'] ?? null;
                
                if ($token) {
                    // Cache token for 23 hours (Shiprocket tokens typically last 24 hours)
                    Cache::put('shiprocket_token', $token, now()->addHours(23));
                    $this->token = $token;
                    
                    Log::info('Shiprocket authentication successful');
                    return $token;
                }
            }

            Log::error('Shiprocket authentication failed: ' . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error('Shiprocket authentication error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Make authenticated API request
     */
    private function makeRequest($method, $endpoint, $data = [])
    {
        $token = $this->getToken();
        if (!$token) {
            return [
                'success' => false,
                'message' => 'Authentication failed'
            ];
        }

        try {
            $http = Http::withoutVerifying()->withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Content-Type' => 'application/json'
            ]);
            
            // For GET requests, Laravel HTTP client automatically converts data to query parameters
            $response = $http->$method($this->baseUrl . $endpoint, $data);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json()
                ];
            }

            // If token expired, clear cache and retry once
            if ($response->status() === 401) {
                Cache::forget('shiprocket_token');
                $token = $this->authenticate();
                
                if ($token) {
                    $http = Http::withoutVerifying()->withHeaders([
                        'Authorization' => 'Bearer ' . $token,
                        'Content-Type' => 'application/json'
                    ]);
                    
                    $response = $http->$method($this->baseUrl . $endpoint, $data);
                    
                    if ($response->successful()) {
                        return [
                            'success' => true,
                            'data' => $response->json()
                        ];
                    }
                }
            }

            Log::error('Shiprocket API request failed: ' . $response->body(), [
                'endpoint' => $endpoint,
                'method' => $method,
                'status' => $response->status()
            ]);

            return [
                'success' => false,
                'message' => $response->body(),
                'status' => $response->status()
            ];

        } catch (\Exception $e) {
            Log::error('Shiprocket API request error: ' . $e->getMessage(), [
                'endpoint' => $endpoint,
                'method' => $method
            ]);
            
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Create order in Shiprocket
     */
    public function createOrder($orderData)
    {
        // First, get pickup locations to use a valid one
        $pickupLocations = $this->getPickupLocations();
        if ($pickupLocations['success'] && !empty($pickupLocations['data']['data']['shipping_address'])) {
            // Use the first available pickup location
            $firstLocation = $pickupLocations['data']['data']['shipping_address'][0];
            $orderData['pickup_location'] = $firstLocation['pickup_location'];
        }
        
        
        $result = $this->makeRequest('post', '/orders/create/adhoc', $orderData);
        
        // If we get pickup locations back, it means the pickup location was wrong
        if (!$result['success'] && isset($result['data']['data']) && is_array($result['data']['data'])) {
            // This is likely a pickup location error, try with the first available location
            if (!empty($result['data']['data'][0]['pickup_location'])) {
                $orderData['pickup_location'] = $result['data']['data'][0]['pickup_location'];
                $result = $this->makeRequest('post', '/orders/create/adhoc', $orderData);
            }
        }
        
        return $result;
    }

    /**
     * Get order details from Shiprocket
     */
    public function getOrder($orderId)
    {
        return $this->makeRequest('get', '/orders/show/' . $orderId);
    }

    /**
     * Cancel order in Shiprocket
     */
    public function cancelOrder($orderId, $reason = '')
    {
        $data = ['ids' => [$orderId]];
        if ($reason) {
            $data['reason'] = $reason;
        }
        
        return $this->makeRequest('post', '/orders/cancel', $data);
    }

    /**
     * Get courier serviceability
     */
    public function checkServiceability($pickupPincode, $deliveryPincode, $weight = 0.5, $cod = 0)
    {
        $data = [
            'pickup_postcode' => $pickupPincode,
            'delivery_postcode' => $deliveryPincode,
            'weight' => $weight,
            'cod' => $cod
        ];

        return $this->makeRequest('post', '/courier/serviceability/', $data);
    }

    /**
     * Get courier list
     */
    public function getCourierList()
    {
        return $this->makeRequest('get', '/courier/courierListWithCounts/');
    }

    /**
     * Assign courier to order
     */
    public function assignCourier($orderId, $courierId, $pickupLocation = 'Primary')
    {
        $data = [
            'shipment_id' => $orderId,
            'courier_id' => $courierId,
            'pickup_location' => $pickupLocation
        ];

        return $this->makeRequest('post', '/courier/assign/awb', $data);
    }

    /**
     * Generate pickup request
     */
    public function generatePickup($orderIds, $pickupLocation = 'Primary')
    {
        $data = [
            'shipment_id' => $orderIds,
            'pickup_location' => $pickupLocation
        ];

        return $this->makeRequest('post', '/courier/generate/pickup', $data);
    }

    /**
     * Track shipment by AWB code
     */
    public function trackShipment($awbCode)
    {
        return $this->makeRequest('get', '/courier/track/shipment/' . $awbCode);
    }

    /**
     * Track shipment by order ID
     */
    public function trackByOrderId($orderId, $channelId = null)
    {
        $data = ['order_id' => $orderId];
        if ($channelId) {
            $data['channel_id'] = $channelId;
        }
        
        return $this->makeRequest('get', '/courier/track', $data);
    }

    /**
     * Get shipping rates
     */
    public function getShippingRates($pickupPincode, $deliveryPincode, $weight = 0.5, $cod = 0)
    {
        $data = [
            'pickup_postcode' => $pickupPincode,
            'delivery_postcode' => $deliveryPincode,
            'weight' => $weight,
            'cod' => $cod
        ];

        // Use GET method with query parameters
        return $this->makeRequest('get', '/courier/serviceability', $data);
    }

    /**
     * Get pickup locations
     */
    public function getPickupLocations()
    {
        return $this->makeRequest('get', '/settings/company/pickup');
    }

    /**
     * Create pickup location
     */
    public function createPickupLocation($locationData)
    {
        return $this->makeRequest('post', '/settings/company/addpickup', $locationData);
    }

    /**
     * Get order invoice
     */
    public function getOrderInvoice($orderId)
    {
        return $this->makeRequest('get', '/orders/show/' . $orderId);
    }

    /**
     * Get manifest
     */
    public function getManifest($orderIds)
    {
        $data = ['shipment_id' => $orderIds];
        return $this->makeRequest('post', '/orders/print/manifest', $data);
    }

    /**
     * Get shipping label
     */
    public function getShippingLabel($orderId)
    {
        return $this->makeRequest('get', '/orders/show/' . $orderId);
    }

    /**
     * Generate shipping label
     */
    public function generateLabel($orderId)
    {
        $data = ['order_id' => $orderId];
        return $this->makeRequest('post', '/orders/print/invoice', $data);
    }

    /**
     * Update order
     */
    public function updateOrder($orderId, $orderData)
    {
        return $this->makeRequest('patch', '/orders/edit/adhoc/' . $orderId, $orderData);
    }

    /**
     * Get bulk orders
     */
    public function getBulkOrders($filters = [])
    {
        $query = http_build_query($filters);
        $endpoint = '/orders?' . $query;
        
        return $this->makeRequest('get', $endpoint);
    }

    /**
     * Get order status
     */
    public function getOrderStatus($orderId)
    {
        return $this->makeRequest('get', '/orders/show/' . $orderId);
    }

    /**
     * Validate webhook token
     */
    public function validateWebhookToken($token)
    {
        if (!$this->credentials) {
            return false;
        }

        $webhookToken = $this->credentials['webhook_token'] ?? '';
        return $token === $webhookToken;
    }

    /**
     * Check if Shiprocket is enabled
     */
    public function isEnabled()
    {
        return $this->credentials && 
               isset($this->credentials['shiprocket']) && 
               $this->credentials['shiprocket'] == 1;
    }

    /**
     * Get credentials status
     */
    public function getCredentialsStatus()
    {
        if (!$this->credentials) {
            return [
                'configured' => false,
                'message' => 'Shiprocket not configured'
            ];
        }

        if (empty($this->credentials['shiprocket_email']) || empty($this->credentials['shiprocket_password'])) {
            return [
                'configured' => false,
                'message' => 'Email or password not configured'
            ];
        }

        if (!isset($this->credentials['shiprocket']) || $this->credentials['shiprocket'] != 1) {
            return [
                'configured' => false,
                'message' => 'Shiprocket is disabled'
            ];
        }

        return [
            'configured' => true,
            'message' => 'Shiprocket is properly configured'
        ];
    }

    /**
     * Test connection
     */
    public function testConnection()
    {
        $token = $this->getToken();
        if (!$token) {
            return [
                'success' => false,
                'message' => 'Authentication failed'
            ];
        }

        // Try to get courier list as a test
        return $this->getCourierList();
    }
}

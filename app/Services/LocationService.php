<?php

namespace App\Services;

use App\Models\DeliveryBoy;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class LocationService
{
    /**
     * Find delivery boys within specified radius from given coordinates
     * 
     * @param float $latitude
     * @param float $longitude
     * @param float $radiusKm
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function findNearbyDeliveryBoys($latitude, $longitude, $radiusKm = 5)
    {
        // Using Haversine formula to calculate distance
        $deliveryBoys = DeliveryBoy::selectRaw("
            delivery_boys.*,
            (
                6371 * acos(
                    cos(radians(?)) 
                    * cos(radians(delivery_boys.latitude)) 
                    * cos(radians(delivery_boys.longitude) - radians(?)) 
                    + sin(radians(?)) 
                    * sin(radians(delivery_boys.latitude))
                )
            ) AS distance", [$latitude, $longitude, $latitude])
        ->where('delivery_boys.status', DeliveryBoy::$statusActive)
        ->where('delivery_boys.is_available', 1)
        ->whereNotNull('delivery_boys.latitude')
        ->whereNotNull('delivery_boys.longitude')
        ->havingRaw('distance <= ?', [$radiusKm])
        ->orderBy('distance')
        ->get();

        return $deliveryBoys;
    }

    /**
     * Calculate distance and duration between two coordinates
     * Uses Google Maps Routes API v2 if available, falls back to Haversine formula
     * Includes caching for same location pairs
     * Returns shortest route distance
     * 
     * @param float $lat1
     * @param float $lon1
     * @param float $lat2
     * @param float $lon2
     * @param string $mode Optional: DRIVE, WALK, BICYCLE, TWO_WHEELER (default: TWO_WHEELER)
     * @return array ['distance' => float (km), 'duration' => int (seconds), 'duration_text' => string]
     */
    public static function calculateDistance($lat1, $lon1, $lat2, $lon2, $mode = 'TWO_WHEELER')
    {
        // Check if Google Maps API is disabled (use Haversine directly for better performance)
        $useGoogleMaps = 1;
        
        // If Google Maps is disabled, use Haversine directly (faster, no API calls)
        if ($useGoogleMaps == 0) {
            $distance = self::calculateDistanceHaversine($lat1, $lon1, $lat2, $lon2);
            return [
                'distance' => round($distance, 2),
                'duration' => null,
                'duration_text' => null
            ];
        }
        
        // Round coordinates to 4 decimal places for caching (approximately 11 meters precision)
        $lat1_rounded = round($lat1, 4);
        $lon1_rounded = round($lon1, 4);
        $lat2_rounded = round($lat2, 4);
        $lon2_rounded = round($lon2, 4);
        
        // Create cache key for this location pair
        $cacheKey = "distance_{$lat1_rounded}_{$lon1_rounded}_{$lat2_rounded}_{$lon2_rounded}_{$mode}";
        
        // Check cache first (enable cache to reduce API calls)
        $cachedResult = Cache::get($cacheKey);
        if ($cachedResult !== null) {
            return $cachedResult;
        }
        
        $result = null;
        
        // Try Google Maps Routes API v2 first (only if enabled)
        $googleApiKey = Setting::get_value('google_place_api_key') ?? null;
        
        if (!empty($googleApiKey)) {
            try {
                $result = self::calculateDistanceUsingGoogleAPI($lat1, $lon1, $lat2, $lon2, $mode, $googleApiKey);
                
                if ($result !== null) {
                    // Cache the result for 24 hours (same locations will be cached)
                    Cache::put($cacheKey, $result, now()->addHours(24));
                    return $result;
                }
            } catch (\Exception $e) {
                Log::warning('Google Maps Routes API failed, using Haversine fallback', [
                    'error' => $e->getMessage(),
                    'lat1' => $lat1,
                    'lon1' => $lon1,
                    'lat2' => $lat2,
                    'lon2' => $lon2
                ]);
            }
        }
        
        // Fallback to Haversine formula (only distance, no duration)
        $distance = self::calculateDistanceHaversine($lat1, $lon1, $lat2, $lon2);
        
        $result = [
            'distance' => round($distance, 2),
            'duration' => null, // Haversine doesn't calculate duration
            'duration_text' => null
        ];
        
        // Cache Haversine result for 7 days (since it's static calculation)
        Cache::put($cacheKey, $result, now()->addDays(7));
        
        return $result;
    }
    
    /**
     * Calculate distance using Google Maps Routes API v2
     * 
     * @param float $lat1
     * @param float $lon1
     * @param float $lat2
     * @param float $lon2
     * @param string $mode
     * @param string $apiKey
     * @return array|null ['distance' => float (km), 'duration' => int (seconds), 'duration_text' => string] or null if API call fails
     */
    private static function calculateDistanceUsingGoogleAPI($lat1, $lon1, $lat2, $lon2, $mode, $apiKey)
    {
        try {
            // Convert mode to Routes API format (DRIVE, WALK, BICYCLE, TWO_WHEELER)
            $routeMode = 'TWO_WHEELER'; // default
            if ($mode === 'driving' || $mode === 'drive') {
                $routeMode = 'DRIVE';
            } elseif ($mode === 'walking' || $mode === 'walk') {
                $routeMode = 'WALK';
            } elseif ($mode === 'bicycling' || $mode === 'bicycle' || $mode === 'bike') {
                $routeMode = 'BICYCLE';
            } elseif ($mode === 'two_wheeler' || $mode === 'two-wheeler' || $mode === 'twoWheeler') {
                $routeMode = 'TWO_WHEELER';
            }
            
            $url = "https://routes.googleapis.com/directions/v2:computeRoutes";
            
            // Prepare request body with origin and destination using latLng
            $requestBody = [
                'origin' => [
                    'location' => [
                        'latLng' => [
                            'latitude' => $lat1,
                            'longitude' => $lon1
                        ]
                    ]
                ],
                'destination' => [
                    'location' => [
                        'latLng' => [
                            'latitude' => $lat2,
                            'longitude' => $lon2
                        ]
                    ]
                ],
                'travelMode' => $routeMode,
                'routingPreference' => 'TRAFFIC_AWARE_OPTIMAL'
            ];
            
            $response = Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Goog-Api-Key' => $apiKey,
                    'X-Goog-FieldMask' => 'routes.duration,routes.distanceMeters'
                ])
                ->post($url, $requestBody);
            
            if ($response->successful()) {
                $data = $response->json();
                
                // Check if routes exist in response
                if (isset($data['routes']) && is_array($data['routes']) && count($data['routes']) > 0) {
                    $route = $data['routes'][0];
                    
                    // Get distance in meters and convert to kilometers
                    $distanceInKm = null;
                    $durationInSeconds = null;
                    $durationText = null;
                    
                    if (isset($route['distanceMeters'])) {
                        $distanceInMeters = intval($route['distanceMeters']);
                        $distanceInKm = round($distanceInMeters / 1000, 2);
                    }
                    
                    // Get duration in seconds
                    if (isset($route['duration'])) {
                        // Duration is in format like "3600s" or just seconds as string
                        $durationString = $route['duration'];
                        if (is_string($durationString) && strpos($durationString, 's') !== false) {
                            $durationInSeconds = intval(str_replace('s', '', $durationString));
                        } elseif (is_numeric($durationString)) {
                            $durationInSeconds = intval($durationString);
                        }
                        
                        // Format duration text (e.g., "1 hour 5 mins")
                        if ($durationInSeconds !== null) {
                            $hours = floor($durationInSeconds / 3600);
                            $minutes = floor(($durationInSeconds % 3600) / 60);
                            $seconds = $durationInSeconds % 60;
                            
                            if ($hours > 0) {
                                $durationText = $hours . ' hour' . ($hours > 1 ? 's' : '');
                                if ($minutes > 0) {
                                    $durationText .= ' ' . $minutes . ' min' . ($minutes > 1 ? 's' : '');
                                }
                            } elseif ($minutes > 0) {
                                $durationText = $minutes . ' min' . ($minutes > 1 ? 's' : '');
                            } else {
                                $durationText = $seconds . ' sec' . ($seconds > 1 ? 's' : '');
                            }
                        }
                    }
                    
                    if ($distanceInKm !== null) {
                        return [
                            'distance' => $distanceInKm,
                            'duration' => $durationInSeconds,
                            'duration_text' => $durationText
                        ];
                    }
                } else {
                    Log::warning('Google Maps Routes API: No routes found in response', [
                        'response' => $data
                    ]);
                }
            } else {
                Log::warning('Google Maps Routes API: HTTP request failed', [
                    'status_code' => $response->status(),
                    'response_body' => $response->body()
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Google Maps Routes API exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
        
        return null;
    }
    
    /**
     * Calculate distance using Haversine formula (straight-line distance)
     * Fast, no API calls, consistent with product listing SQL formula
     * 
     * @param float $lat1
     * @param float $lon1
     * @param float $lat2
     * @param float $lon2
     * @return float Distance in kilometers
     */
    public static function calculateDistanceHaversine($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // Earth's radius in kilometers

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));

        return round($earthRadius * $c, 2);
    }

    /**
     * Update delivery boy location
     * 
     * @param int $deliveryBoyId
     * @param float $latitude
     * @param float $longitude
     * @return bool
     */
    public static function updateDeliveryBoyLocation($deliveryBoyId, $latitude, $longitude)
    {
        try {
            $deliveryBoy = DeliveryBoy::find($deliveryBoyId);
            if ($deliveryBoy) {
                $deliveryBoy->latitude = $latitude;
                $deliveryBoy->longitude = $longitude;
                $deliveryBoy->save();
                return true;
            }
            return false;
        } catch (\Exception $e) {
            \Log::error('Location update error: ' . $e->getMessage());
            return false;
        }
    }
}

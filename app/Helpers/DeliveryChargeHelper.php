<?php

namespace App\Helpers;

use App\Models\DeliveryChargeConfig;
use App\Models\City;
use App\Models\Seller;
use Carbon\Carbon;

class DeliveryChargeHelper
{
    /**
     * Calculate delivery charges for a given cart and delivery location
     *
     * @param float $latitude
     * @param float $longitude
     * @param array $sellerIds
     * @param float $orderAmount
     * @param array $options
     * @return array
     */
    public static function calculateDeliveryCharges($latitude, $longitude, $sellerIds, $orderAmount, $options = [])
    {
        // Get delivery distance and time
        $distanceData = self::calculateDistance($latitude, $longitude, $sellerIds);
        
        if ($distanceData['error']) {
            return [
                'status' => 0,
                'message' => $distanceData['message'],
                'data' => null
            ];
        }

        $distance = $distanceData['distance'];
        $estimatedTime = $distanceData['estimated_time'];

        // Max 4 km used for charge/display (orders beyond 4 km not accepted)
        $maxDeliverableKm = 4.0;
        $effectiveDistance = min((float) $distance, $maxDeliverableKm);

        // ----- NEW SIMPLE RATE: 0-2 km = ₹20 min, beyond 2 km = ₹20 + ₹10/km, max cap ₹60 -----
        $baseCharge = self::getSimpleDeliveryCharge($effectiveDistance);
        $peakHourCharge = 0;
        $weatherSurgeCharge = 0;
        $expressCharge = 0;
        $totalCharge = $baseCharge;
        $minOrderForFree = 499;
        $remainingForFree = max(0, $minOrderForFree - $orderAmount);
        $isFreeDelivery = ($orderAmount >= $minOrderForFree);
        if ($isFreeDelivery) {
            $totalCharge = 0;
            $baseCharge = 0;
        }
        $city = self::findDeliveryCity($latitude, $longitude);

        // ----- OLD LOGIC (commented) -----
        // $config = DeliveryChargeConfig::getDefaultConfig();
        // $city = null;
        // if (!$config) {
        //     $city = self::findDeliveryCity($latitude, $longitude);
        //     if (!$city) {
        //         return ['status' => 0, 'message' => 'Delivery configuration not found for the provided location.', 'data' => null];
        //     }
        // } else {
        //     $city = self::findDeliveryCity($latitude, $longitude);
        // }
        // $baseCharge = self::calculateBaseCharge($city, $config, $distance);
        // $peakHourCharge = 0;
        // $weatherSurgeCharge = 0;
        // $expressCharge = 0;
        // $totalCharge = $baseCharge;
        // $isFreeDelivery = self::isFreeDelivery($city, $config, $orderAmount);
        // $remainingForFree = self::getRemainingForFreeDelivery($city, $config, $orderAmount);
        // if ($isFreeDelivery) { $totalCharge = 0; }
        // ----- END OLD -----
        
        // Prepare response
        $response = [
            'status' => 1,
            'message' => 'Delivery charges calculated successfully',
            'data' => [
                'base_charge' => round($baseCharge, 2),
                'distance_charge' => round($baseCharge >= 20 ? $baseCharge - 20 : 0, 2),
                'peak_hour_charge' => round($peakHourCharge, 2),
                'weather_surge' => round($weatherSurgeCharge, 2),
                'express_charge' => round($expressCharge, 2),
                'total_charge' => round($totalCharge, 2),
                'is_free_delivery' => $isFreeDelivery,
                'min_order_for_free' => $minOrderForFree,
                'remaining_for_free' => round($remainingForFree, 2),
                'estimated_delivery_time' => $estimatedTime,
                'delivery_distance' => number_format($effectiveDistance, 1) . ' km',
                'delivery_city' => $city ? $city->name : 'Default',
                'breakdown' => [
                    'distance' => number_format($effectiveDistance, 1) . ' km',
                    'base_fare' => round($baseCharge, 2),
                    'peak_hour' => round($peakHourCharge, 2),
                    'weather_surge' => round($weatherSurgeCharge, 2),
                    'express' => round($expressCharge, 2),
                    'total' => round($totalCharge, 2)
                ],
                'sellers_info' => self::syncSellersInfoChargeWithDistance($distanceData['sellers_info'] ?? [], $totalCharge, $effectiveDistance)
            ]
        ];
        
        return $response;
    }

    /**
     * Simple delivery charge: 0–2 km = ₹20 min, beyond 2 km = ₹20 + ₹10/km, max cap ₹60
     */
    private static function getSimpleDeliveryCharge($distanceKm)
    {
        $distanceKm = floatval($distanceKm);
        if ($distanceKm <= 2) {
            return 20;
        }
        $charge = 20 + (($distanceKm - 2) * 10);
        return min($charge, 60);
    }

    /**
     * Sync sellers_info: delivery_charge = share of total_charge, distance = effective distance (on which charge is applied)
     */
    private static function syncSellersInfoChargeWithDistance($sellersInfo, $totalCharge, $effectiveDistanceKm)
    {
        if (!is_array($sellersInfo) || empty($sellersInfo)) {
            return $sellersInfo;
        }
        $n = count($sellersInfo);
        $perSeller = round($totalCharge / $n, 2);
        $distanceDisplay = number_format((float) $effectiveDistanceKm, 1) . ' km';
        foreach ($sellersInfo as $i => &$s) {
            $s['delivery_charge'] = ($i === $n - 1) ? round($totalCharge - $perSeller * ($n - 1), 2) : $perSeller;
            $s['distance'] = $distanceDisplay;
            $s['is_store_open'] = CommonHelper::isStoreOpen($s['seller_id']);
           
        }
        return $sellersInfo;
    }

    /**
     * Calculate distance and estimated delivery time
     */
    private static function calculateDistance($latitude, $longitude, $sellerIds)
    {
        $sellers = Seller::whereIn('id', $sellerIds)->get();
        
        if ($sellers->isEmpty()) {
            return [
                'error' => true,
                'message' => 'No sellers found for the given seller IDs'
            ];
        }

        $totalDistance = 0;
        $sellersInfo = [];
        $error = false;
        $message = '';

        foreach ($sellers as $seller) {
            // Try to get delivery charge using existing method
            $deliveryData = CommonHelper::getDeliveryCharge(
                $latitude, 
                $longitude, 
                $seller->latitude, 
                $seller->longitude, 
                $seller->city_id, 
                0
            );

            if ($deliveryData['error']) {
                // If Google Maps API fails, use simple distance calculation as fallback
                $distance = self::calculateDistanceBetweenPoints(
                    $latitude, $longitude, 
                    $seller->latitude, $seller->longitude
                );
                
                $sellersInfo[] = [
                    'seller_id' => $seller->id,
                    'seller_name' => $seller->name,
                    'distance' => number_format($distance, 1) . ' km',
                    'duration' => '30-45 min',
                    'delivery_charge' => 0
                ];
                
                $totalDistance = max($totalDistance, $distance);
            } else {
                $distance = floatval(str_replace(' km', '', $deliveryData['distance']));
                $totalDistance = max($totalDistance, $distance); // Use the farthest distance

                $sellersInfo[] = [
                    'seller_id' => $seller->id,
                    'seller_name' => $seller->name,
                    'distance' => $deliveryData['distance'],
                    'duration' => $deliveryData['duration'],
                    'delivery_charge' => $deliveryData['charge']
                ];
            }
        }

        // Calculate estimated delivery time based on distance
        $estimatedTime = self::calculateEstimatedTime($totalDistance);

        return [
            'error' => false,
            'distance' => $totalDistance,
            'estimated_time' => $estimatedTime,
            'sellers_info' => $sellersInfo
        ];
    }

    /**
     * Find the appropriate city for delivery charge calculation based on coordinates
     */
    private static function findDeliveryCity($latitude, $longitude)
    {
        // Get all cities with boundary points
        $cities = City::whereNotNull('boundary_points')
                     ->where('boundary_points', '!=', '')
                     ->get();

        foreach ($cities as $city) {
            if (self::isPointInCity($latitude, $longitude, $city)) {
                return $city;
            }
        }

        return null;
    }

    /**
     * Check if a point is within a city's boundary
     */
    private static function isPointInCity($latitude, $longitude, $city)
    {
        if (!$city->boundary_points || !$city->geolocation_type) {
            return false;
        }

        $boundaryPoints = json_decode($city->boundary_points, true);
        
        if ($city->geolocation_type === 'circle') {
            // Check if point is within circle
            $center = $boundaryPoints[0];
            $distance = self::calculateDistanceBetweenPoints(
                $latitude, $longitude, 
                $center['lat'], $center['lng']
            );
            return $distance <= ($city->radius / 1000); // Convert to km
        } else {
            // Check if point is within polygon
            return self::isPointInPolygon($latitude, $longitude, $boundaryPoints);
        }
    }

    /**
     * Calculate distance between two points using Haversine formula
     */
    private static function calculateDistanceBetweenPoints($lat1, $lng1, $lat2, $lng2)
    {
        $distanceResult = \App\Services\LocationService::calculateDistance($lat1, $lng1, $lat2, $lng2);
        return is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
    }

    /**
     * Check if a point is inside a polygon using ray casting algorithm
     */
    private static function isPointInPolygon($latitude, $longitude, $polygon)
    {
        $inside = false;
        $j = count($polygon) - 1;

        for ($i = 0; $i < count($polygon); $i++) {
            if ((($polygon[$i]['lng'] > $longitude) != ($polygon[$j]['lng'] > $longitude)) &&
                ($latitude < ($polygon[$j]['lat'] - $polygon[$i]['lat']) * ($longitude - $polygon[$i]['lng']) / 
                ($polygon[$j]['lng'] - $polygon[$i]['lng']) + $polygon[$i]['lat'])) {
                $inside = !$inside;
            }
            $j = $i;
        }

        return $inside;
    }

    /**
     * Calculate base delivery charge based on distance
     */
    private static function calculateBaseCharge($city, $config, $distance)
    {
        if ($config) {
            switch ($config->calculation_method) {
                case 'fixed':
                    return $config->base_charge ?? 0;
                    
                case 'per_km':
                    $baseCharge = $config->base_charge ?? 0;
                    $perKmCharge = $config->per_km_charge ?? 0;
                    return $baseCharge + ($distance * $perKmCharge);
                    
                case 'range_wise':
                    return $config->getRangeWiseCharge($distance);
                    
                case 'time_based':
                    return $config->base_charge + ($distance * ($config->per_km_charge ?? 0));

                default:
                    return $config->getRangeWiseCharge($distance);
            }
        }

        if ($city) {
            $method = $city->delivery_charge_method ?? 'fixed';

            switch ($method) {
                case 'fixed':
                    return $city->fixed_charge ?? 0;
                    
                case 'per_km':
                    $baseCharge = $city->fixed_charge ?? 0;
                    $perKmCharge = $city->per_km_charge ?? 0;
                    return $baseCharge + ($distance * $perKmCharge);
                    
                case 'range_wise':
                    return self::getCityRangeWiseCharge($city, $distance);

                default:
                    return $city->fixed_charge ?? 0;
            }
        }

        return 0;
    }

    /**
     * Get range-wise charge for city
     */
    private static function getCityRangeWiseCharge($city, $distance)
    {
        if (!$city->range_wise_charges) {
            return $city->fixed_charge ?? 0;
        }

        $rangeCharges = json_decode($city->range_wise_charges, true);
        
        if (!$rangeCharges) {
            return $city->fixed_charge ?? 0;
        }

        foreach ($rangeCharges as $range) {
            if ($distance >= $range['from_km'] && $distance <= $range['to_km']) {
                return $range['charge'];
            }
        }

        return $city->fixed_charge ?? 0;
    }

    /**
     * Check if delivery is free based on order amount
     */
    private static function isFreeDelivery($city, $config, $orderAmount)
    {
        $minAmount = $config->min_order_for_free_delivery ?? ($city->min_amount_for_free_delivery ?? 0);
        
        return $orderAmount >= $minAmount;
    }

    /**
     * Get remaining amount needed for free delivery
     */
    private static function getRemainingForFreeDelivery($city, $config, $orderAmount)
    {
        $minAmount = $config->min_order_for_free_delivery ?? ($city->min_amount_for_free_delivery ?? 0);
        
        return max(0, $minAmount - $orderAmount);
    }

    /**
     * Calculate peak hour charges
     */
    private static function calculatePeakHourCharge($city, $config, $time = null)
    {
        if (!$time) {
            $time = now()->format('H:i');
        }

        // For now, use config-based peak hour charges
        // City-based peak hour charges can be added later if needed
        if ($config && $config->peak_hour_charges) {
            foreach ($config->peak_hour_charges as $peakHour) {
                $startTime = $peakHour['start_time'];
                $endTime = $peakHour['end_time'];
                
                if (self::isTimeInRange($time, $startTime, $endTime)) {
                    return $peakHour['charge'];
                }
            }
        }

        return 0;
    }

    /**
     * Calculate weather surge charges
     */
    private static function calculateWeatherSurgeCharge($city, $config, $weatherCondition = null)
    {
        // For now, use config-based weather surge charges
        // City-based weather surge charges can be added later if needed
        if ($config && $config->weather_surge_charges) {
            foreach ($config->weather_surge_charges as $surge) {
                if ($surge['condition'] === $weatherCondition) {
                    return $surge['charge'];
                }
            }
        }

        return 0;
    }

    /**
     * Calculate express delivery charges
     */
    private static function calculateExpressCharge($city, $config, $isExpressDelivery = false)
    {
        if ($isExpressDelivery) {
            if ($city) {
                // City can have its own express delivery charge
                return $city->express_delivery_charge ?? 0;
            } else {
                return $config->express_delivery_charge ?? 0;
            }
        }

        return 0;
    }

    /**
     * Check if time is within a given range
     */
    private static function isTimeInRange($time, $startTime, $endTime)
    {
        $time = strtotime($time);
        $start = strtotime($startTime);
        $end = strtotime($endTime);

        // Handle overnight ranges (e.g., 22:00 to 06:00)
        if ($end < $start) {
            return $time >= $start || $time <= $end;
        }

        return $time >= $start && $time <= $end;
    }

    /**
     * Calculate estimated delivery time based on distance
     */
    private static function calculateEstimatedTime($distance)
    {
        if ($distance <= 2) {
            return '15-25 minutes';
        } elseif ($distance <= 5) {
            return '25-35 minutes';
        } elseif ($distance <= 8) {
            return '35-45 minutes';
        } elseif ($distance <= 10) {
            return '45-55 minutes';
        } else {
            return '55-65 minutes';
        }
    }

    /**
     * Get delivery charge breakdown for admin panel
     */
    public static function getDeliveryChargeBreakdown($config)
    {
        return [
            'range_wise_charges' => $config->range_wise_charges ?? [],
            'peak_hour_charges' => $config->peak_hour_charges ?? [],
            'weather_surge_charges' => $config->weather_surge_charges ?? [],
            'min_order_for_free_delivery' => $config->min_order_for_free_delivery,
            'express_delivery_charge' => $config->express_delivery_charge,
            'base_charge' => $config->base_charge,
            'per_km_charge' => $config->per_km_charge
        ];
    }

    /**
     * Validate delivery address
     */
    public static function validateDeliveryAddress($latitude, $longitude, $cityId)
    {
        $city = City::find($cityId);
        
        if (!$city) {
            return [
                'valid' => false,
                'message' => 'City not found'
            ];
        }

        // Check if address is within deliverable distance
        if ($city->max_deliverable_distance > 0) {
            $isDeliverable = CommonHelper::isDeliverable(
                $city->max_deliverable_distance,
                $city->longitude,
                $city->latitude,
                $longitude,
                $latitude
            );

            if (!$isDeliverable) {
                return [
                    'valid' => false,
                    'message' => 'Address is outside the deliverable area'
                ];
            }
        }

        return [
            'valid' => true,
            'message' => 'Address is valid for delivery'
        ];
    }

    /**
     * Get delivery charge preview for cart
     */
    public static function getDeliveryChargePreview($latitude, $longitude, $sellerIds, $orderAmount)
    {
        $config = DeliveryChargeConfig::getDefaultConfig();
        
        // Quick calculation without API calls
        $estimatedDistance = 3.0; // Default estimated distance
        $baseCharge = $config->getRangeWiseCharge($estimatedDistance);
        
        $isFreeDelivery = $config->isFreeDelivery($orderAmount);
        $remainingForFree = $config->getRemainingForFreeDelivery($orderAmount);
        
        return [
            'estimated_charge' => $isFreeDelivery ? 0 : round($baseCharge, 2),
            'is_free_delivery' => $isFreeDelivery,
            'min_order_for_free' => $config->min_order_for_free_delivery,
            'remaining_for_free' => round($remainingForFree, 2),
            'estimated_distance' => $estimatedDistance . ' km'
        ];
    }
}

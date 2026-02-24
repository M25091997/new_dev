<?php

namespace App\Http\Controllers\API\Customer;

use App\Http\Controllers\Controller;
use App\Helpers\DeliveryChargeHelper;
use App\Helpers\CommonHelper;
use App\Models\DeliveryChargeConfig;
use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeliveryChargeApiController extends Controller
{
    /**
     * Calculate delivery charges
     */
    public function calculateDeliveryCharges(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'seller_ids' => 'required|array',
            'seller_ids.*' => 'required|integer|exists:sellers,id',
            'order_amount' => 'required|numeric|min:0',
            'time' => 'nullable|date_format:H:i',
            'weather' => 'nullable|string',
            'express_delivery' => 'nullable|boolean'
        ], [
            'latitude.required' => 'Latitude is required',
            'latitude.numeric' => 'Latitude must be a number',
            'latitude.between' => 'Latitude must be between -90 and 90',
            'longitude.required' => 'Longitude is required',
            'longitude.numeric' => 'Longitude must be a number',
            'longitude.between' => 'Longitude must be between -180 and 180',
            'seller_ids.required' => 'Seller IDs are required',
            'seller_ids.array' => 'Seller IDs must be an array',
            'order_amount.required' => 'Order amount is required',
            'order_amount.numeric' => 'Order amount must be a number',
            'order_amount.min' => 'Order amount must be at least 0'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $options = [
                'time' => $request->time,
                'weather' => $request->weather,
                'express_delivery' => $request->express_delivery ?? false
            ];

            $result = DeliveryChargeHelper::calculateDeliveryCharges(
                $request->latitude,
                $request->longitude,
                $request->seller_ids,
                $request->order_amount,
                $options
            );

            if ($result['status'] == 0) {
                return CommonHelper::responseError($result['message']);
            }

            return CommonHelper::responseWithData($result['data'], 'Delivery charges calculated successfully');

        } catch (\Exception $e) {
            return CommonHelper::responseError('Error calculating delivery charges: ' . $e->getMessage());
        }
    }

    /**
     * Get delivery charge preview for cart
     */
    public function getDeliveryChargePreview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'seller_ids' => 'required|array',
            'seller_ids.*' => 'required|integer|exists:sellers,id',
            'order_amount' => 'required|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $preview = DeliveryChargeHelper::getDeliveryChargePreview(
                $request->latitude,
                $request->longitude,
                $request->seller_ids,
                $request->order_amount
            );

            return CommonHelper::responseWithData($preview, 'Delivery charge preview generated successfully');

        } catch (\Exception $e) {
            return CommonHelper::responseError('Error generating delivery charge preview: ' . $e->getMessage());
        }
    }

    /**
     * Get available delivery zones
     */
    public function getDeliveryZones(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'city_id' => 'nullable|integer|exists:cities,id',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $query = City::query();

            if ($request->city_id) {
                $query->where('id', $request->city_id);
            }

            $cities = $query->get();

            // Filter cities by location if coordinates provided
            if ($request->latitude && $request->longitude) {
                $cities = $cities->filter(function ($city) use ($request) {
                    return \App\Helpers\DeliveryChargeHelper::isPointInCity($request->latitude, $request->longitude, $city);
                });
            }

            $zones = $cities->map(function ($city) {
                return [
                    'id' => $city->id,
                    'name' => $city->name,
                    'city_name' => $city->name,
                    'base_charge' => $city->delivery_charge ?? 0,
                    'per_km_charge' => $city->per_km_charge ?? 0,
                    'min_order_for_free_delivery' => $city->min_order_for_free_delivery ?? 0
                ];
            });

            return CommonHelper::responseWithData($zones, 'Delivery zones retrieved successfully');

        } catch (\Exception $e) {
            return CommonHelper::responseError('Error retrieving delivery zones: ' . $e->getMessage());
        }
    }

    /**
     * Get delivery charge configuration
     */
    public function getDeliveryChargeConfig()
    {
        try {
            $config = DeliveryChargeConfig::getDefaultConfig();
            
            $configData = [
                'id' => $config->id,
                'name' => $config->name,
                'description' => $config->description,
                'calculation_method' => $config->calculation_method,
                'base_charge' => $config->base_charge,
                'per_km_charge' => $config->per_km_charge,
                'range_wise_charges' => $config->range_wise_charges,
                'min_order_for_free_delivery' => $config->min_order_for_free_delivery,
                'peak_hour_charges' => $config->peak_hour_charges,
                'weather_surge_charges' => $config->weather_surge_charges,
                'express_delivery_charge' => $config->express_delivery_charge
            ];

            return CommonHelper::responseWithData($configData, 'Delivery charge configuration retrieved successfully');

        } catch (\Exception $e) {
            return CommonHelper::responseError('Error retrieving delivery charge configuration: ' . $e->getMessage());
        }
    }

    /**
     * Validate delivery address
     */
    public function validateDeliveryAddress(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'city_id' => 'required|integer|exists:cities,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $validation = DeliveryChargeHelper::validateDeliveryAddress(
                $request->latitude,
                $request->longitude,
                $request->city_id
            );

            if ($validation['valid']) {
                return CommonHelper::responseWithData($validation, 'Address is valid for delivery');
            } else {
                return CommonHelper::responseError($validation['message']);
            }

        } catch (\Exception $e) {
            return CommonHelper::responseError('Error validating delivery address: ' . $e->getMessage());
        }
    }

    /**
     * Get delivery charge breakdown
     */
    public function getDeliveryChargeBreakdown(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'seller_ids' => 'required|array',
            'seller_ids.*' => 'required|integer|exists:sellers,id',
            'order_amount' => 'required|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $config = DeliveryChargeConfig::getDefaultConfig();
            $breakdown = DeliveryChargeHelper::getDeliveryChargeBreakdown($config);

            // Add distance calculation
            $distanceData = DeliveryChargeHelper::calculateDistance(
                $request->latitude,
                $request->longitude,
                $request->seller_ids
            );

            if (!$distanceData['error']) {
                $breakdown['distance'] = $distanceData['distance'];
                $breakdown['estimated_time'] = $distanceData['estimated_time'];
            }

            return CommonHelper::responseWithData($breakdown, 'Delivery charge breakdown retrieved successfully');

        } catch (\Exception $e) {
            return CommonHelper::responseError('Error retrieving delivery charge breakdown: ' . $e->getMessage());
        }
    }
}

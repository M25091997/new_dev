<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Helpers\CommonHelper;
use App\Models\DeliveryChargeConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeliveryChargeConfigApiController extends Controller
{
    /**
     * Get all delivery charge configurations
     */
    public function index()
    {
        try {
            $configs = DeliveryChargeConfig::orderBy('created_at', 'desc')->get();
            
            return CommonHelper::responseWithData($configs, 'Delivery charge configurations retrieved successfully');
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error retrieving delivery charge configurations: ' . $e->getMessage());
        }
    }

    /**
     * Get delivery charge configuration by ID
     */
    public function show($id)
    {
        try {
            $config = DeliveryChargeConfig::find($id);
            
            if (!$config) {
                return CommonHelper::responseError('Delivery charge configuration not found');
            }
            
            return CommonHelper::responseWithData($config, 'Delivery charge configuration retrieved successfully');
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error retrieving delivery charge configuration: ' . $e->getMessage());
        }
    }

    /**
     * Create new delivery charge configuration
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'calculation_method' => 'required|in:fixed,per_km,range_wise,time_based',
            'base_charge' => 'required|numeric|min:0',
            'per_km_charge' => 'required|numeric|min:0',
            'range_wise_charges' => 'nullable|array',
            'min_order_for_free_delivery' => 'required|numeric|min:0',
            'peak_hour_charges' => 'nullable|array',
            'weather_surge_charges' => 'nullable|array',
            'express_delivery_charge' => 'required|numeric|min:0',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            // Deactivate other configs if this one is active
            if ($request->is_active) {
                DeliveryChargeConfig::where('is_active', true)->update(['is_active' => false]);
            }

            $config = DeliveryChargeConfig::create($request->all());
            
            return CommonHelper::responseWithData($config, 'Delivery charge configuration created successfully');
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error creating delivery charge configuration: ' . $e->getMessage());
        }
    }

    /**
     * Update delivery charge configuration
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'calculation_method' => 'required|in:fixed,per_km,range_wise,time_based',
            'base_charge' => 'required|numeric|min:0',
            'per_km_charge' => 'required|numeric|min:0',
            'range_wise_charges' => 'nullable|array',
            'min_order_for_free_delivery' => 'required|numeric|min:0',
            'peak_hour_charges' => 'nullable|array',
            'weather_surge_charges' => 'nullable|array',
            'express_delivery_charge' => 'required|numeric|min:0',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $config = DeliveryChargeConfig::find($id);
            
            if (!$config) {
                return CommonHelper::responseError('Delivery charge configuration not found');
            }

            // Deactivate other configs if this one is being activated
            if ($request->is_active && !$config->is_active) {
                DeliveryChargeConfig::where('is_active', true)->update(['is_active' => false]);
            }

            $config->update($request->all());
            
            return CommonHelper::responseWithData($config, 'Delivery charge configuration updated successfully');
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error updating delivery charge configuration: ' . $e->getMessage());
        }
    }

    /**
     * Delete delivery charge configuration
     */
    public function destroy($id)
    {
        try {
            $config = DeliveryChargeConfig::find($id);
            
            if (!$config) {
                return CommonHelper::responseError('Delivery charge configuration not found');
            }

            // Don't allow deletion of active config
            if ($config->is_active) {
                return CommonHelper::responseError('Cannot delete active delivery charge configuration');
            }

            $config->delete();
            
            return CommonHelper::responseSuccess('Delivery charge configuration deleted successfully');
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error deleting delivery charge configuration: ' . $e->getMessage());
        }
    }


}

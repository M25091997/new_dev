<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Helpers\CommonHelper;
use App\Helpers\DeliveryChargeHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DeliveryChargeTestController extends Controller
{
    /**
     * Calculate delivery charge for testing purposes.
     */
    public function calculate(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'latitude' => 'required|numeric|between:-90,90',
                'longitude' => 'required|numeric|between:-180,180',
                'seller_ids' => 'required|array',
                'seller_ids.*' => 'required|integer',
                'order_amount' => 'required|numeric|min:0',
                'time' => 'nullable|date_format:H:i',
                'weather' => 'nullable|string',
                'express_delivery' => 'nullable|boolean'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $latitude = $request->latitude;
            $longitude = $request->longitude;
            $sellerIds = $request->seller_ids;
            $orderAmount = $request->order_amount;
            $options = [
                'time' => $request->time,
                'weather' => $request->weather,
                'express_delivery' => $request->express_delivery
            ];

            $result = DeliveryChargeHelper::calculateDeliveryCharges($latitude, $longitude, $sellerIds, $orderAmount, $options);

            if ($result['status'] == 1) {
                // Add additional test information
                $result['data']['calculation_method'] = 'range_wise';
                $result['data']['config_name'] = 'Default Configuration';
                $result['data']['notes'] = 'Test calculation completed successfully';
                
                return CommonHelper::responseWithData($result['data'], 'Calculation completed successfully');
            } else {
                return CommonHelper::responseError($result['message']);
            }
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error calculating delivery charge: ' . $e->getMessage());
        }
    }
}

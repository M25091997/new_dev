<?php

namespace App\Http\Controllers\API\Customer;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class DeliveryTrackingApiController extends Controller
{
    /**
     * Get delivery tracking information for customer
     */
    public function getDeliveryTracking(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user = auth()->user();
        $order = Order::where('id', $request->order_id)
            ->where('user_id', $user->id)
            ->with('deliveryBoy')
            ->first();

        if (!$order) {
            return CommonHelper::responseError('Order not found or you are not authorized to view this order');
        }

        $trackingData = [
            'order_id' => $order->id,
            'orders_id' => $order->orders_id,
            'delivery_boy_assigned' => $order->delivery_boy_assigned_at ? true : false,
            'delivery_boy_assigned_at' => $order->delivery_boy_assigned_at,
            'order_picked_at' => $order->order_picked_at,
            'delivery_completed_at' => $order->delivery_completed_at,
            'estimated_distance_km' => $order->total_distance_covered,
            'delivery_duration_minutes' => $order->delivery_duration_minutes,
            'delivery_duration_hours' => $order->delivery_duration_minutes ? round($order->delivery_duration_minutes / 60, 2) : null,
            'delivery_boy' => $order->deliveryBoy ? [
                'id' => $order->deliveryBoy->id,
                'name' => $order->deliveryBoy->name,
                'mobile' => $order->deliveryBoy->mobile,
            ] : null,
            'status' => $order->active_status,
            'delivery_status' => $order->delivery_status
        ];

        return CommonHelper::responseWithData($trackingData);
    }

    /**
     * Get order timeline with all timestamps
     */
    public function getOrderTimeline(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user = auth()->user();
        $order = Order::where('id', $request->order_id)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            return CommonHelper::responseError('Order not found or you are not authorized to view this order');
        }

        $timeline = [];

        // Order placed
        if ($order->created_at) {
            $timeline[] = [
                'status' => 'Order Placed',
                'timestamp' => $order->created_at,
                'completed' => true
            ];
        }

        // Delivery boy assigned
        if ($order->delivery_boy_assigned_at) {
            $timeline[] = [
                'status' => 'Delivery Boy Assigned',
                'timestamp' => $order->delivery_boy_assigned_at,
                'completed' => true
            ];
        }

        // Order picked
        if ($order->order_picked_at) {
            $timeline[] = [
                'status' => 'Order Picked from Seller',
                'timestamp' => $order->order_picked_at,
                'completed' => true
            ];
        }

        // Delivery completed
        if ($order->delivery_completed_at) {
            $timeline[] = [
                'status' => 'Delivery Completed',
                'timestamp' => $order->delivery_completed_at,
                'completed' => true
            ];
        }

        return CommonHelper::responseWithData([
            'order_id' => $order->id,
            'orders_id' => $order->orders_id,
            'timeline' => $timeline,
            'total_time_taken_minutes' => $order->delivery_duration_minutes,
            'total_distance_km' => $order->total_distance_covered
        ]);
    }
}


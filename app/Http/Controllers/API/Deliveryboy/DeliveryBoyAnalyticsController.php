<?php

namespace App\Http\Controllers\API\Deliveryboy;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\DeliveryBoy;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DeliveryBoyAnalyticsController extends Controller
{
    /**
     * Get delivery boy working hours analytics
     * Supports: per order, per day, per week, per month
     */
    public function getWorkingHours(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'delivery_boy_id' => 'required|exists:delivery_boys,id',
            'period' => 'required|in:order,day,week,month,custom',
            'start_date' => 'required_if:period,custom|date',
            'end_date' => 'required_if:period,custom|date|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $deliveryBoyId = $request->delivery_boy_id;
        $period = $request->period;

        try {
            $deliveryBoy = DeliveryBoy::find($deliveryBoyId);
            
            if (!$deliveryBoy) {
                return CommonHelper::responseError('Delivery boy not found');
            }

            $data = [];

            switch ($period) {
                case 'order':
                    $data = $this->getPerOrderAnalytics($deliveryBoyId, $request);
                    break;
                case 'day':
                    $data = $this->getDailyAnalytics($deliveryBoyId, $request);
                    break;
                case 'week':
                    $data = $this->getWeeklyAnalytics($deliveryBoyId);
                    break;
                case 'month':
                    $data = $this->getMonthlyAnalytics($deliveryBoyId);
                    break;
                case 'custom':
                    $data = $this->getCustomPeriodAnalytics($deliveryBoyId, $request->start_date, $request->end_date);
                    break;
            }

            return CommonHelper::responseWithData($data);
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error fetching analytics: ' . $e->getMessage());
        }
    }

    /**
     * Get per order analytics
     */
    private function getPerOrderAnalytics($deliveryBoyId, $request)
    {
        $limit = $request->limit ?? 20;
        $offset = $request->offset ?? 0;

        $orders = Order::select(
            'id',
            'orders_id',
            'delivery_boy_assigned_at',
            'order_picked_at',
            'delivery_completed_at',
            'total_distance_covered',
            'delivery_duration_minutes',
            'final_total',
            'active_status'
        )
            ->where('delivery_boy_id', $deliveryBoyId)
            ->whereNotNull('delivery_boy_assigned_at')
            ->orderBy('delivery_boy_assigned_at', 'DESC')
            ->skip($offset)
            ->take($limit)
            ->get();

        $totalOrders = Order::where('delivery_boy_id', $deliveryBoyId)
            ->whereNotNull('delivery_boy_assigned_at')
            ->count();

        return [
            'delivery_boy_id' => $deliveryBoyId,
            'total_orders' => $totalOrders,
            'orders' => $orders->map(function ($order) {
                return [
                    'order_id' => $order->id,
                    'orders_id' => $order->orders_id,
                    'assigned_at' => $order->delivery_boy_assigned_at,
                    'picked_at' => $order->order_picked_at,
                    'completed_at' => $order->delivery_completed_at,
                    'distance_km' => $order->total_distance_covered,
                    'duration_minutes' => $order->delivery_duration_minutes,
                    'duration_hours' => $order->delivery_duration_minutes ? round($order->delivery_duration_minutes / 60, 2) : null,
                    'order_value' => $order->final_total,
                    'status' => $order->active_status
                ];
            }),
            'summary' => [
                'total_distance_km' => $orders->sum('total_distance_covered'),
                'total_duration_minutes' => $orders->sum('delivery_duration_minutes'),
                'total_duration_hours' => round($orders->sum('delivery_duration_minutes') / 60, 2),
                'avg_duration_minutes' => round($orders->avg('delivery_duration_minutes'), 2),
                'avg_distance_km' => round($orders->avg('total_distance_covered'), 2)
            ]
        ];
    }

    /**
     * Get daily analytics (today's data)
     */
    private function getDailyAnalytics($deliveryBoyId, $request)
    {
        $date = $request->date ?? Carbon::today();
        $startOfDay = Carbon::parse($date)->startOfDay();
        $endOfDay = Carbon::parse($date)->endOfDay();

        $orders = Order::select(
            'id',
            'orders_id',
            'delivery_boy_assigned_at',
            'order_picked_at',
            'delivery_completed_at',
            'total_distance_covered',
            'delivery_duration_minutes',
            'final_total'
        )
            ->where('delivery_boy_id', $deliveryBoyId)
            ->whereBetween('delivery_boy_assigned_at', [$startOfDay, $endOfDay])
            ->orderBy('delivery_boy_assigned_at', 'ASC')
            ->get();

        $completedOrders = $orders->where('delivery_completed_at', '!=', null);

        return [
            'delivery_boy_id' => $deliveryBoyId,
            'date' => $date,
            'total_orders_assigned' => $orders->count(),
            'total_orders_completed' => $completedOrders->count(),
            'total_distance_km' => round($completedOrders->sum('total_distance_covered'), 2),
            'total_working_minutes' => $completedOrders->sum('delivery_duration_minutes'),
            'total_working_hours' => round($completedOrders->sum('delivery_duration_minutes') / 60, 2),
            'avg_delivery_time_minutes' => round($completedOrders->avg('delivery_duration_minutes'), 2),
            'avg_distance_per_order_km' => round($completedOrders->avg('total_distance_covered'), 2),
            'total_order_value' => round($completedOrders->sum('final_total'), 2),
            'orders' => $orders->map(function ($order) {
                return [
                    'order_id' => $order->id,
                    'orders_id' => $order->orders_id,
                    'assigned_at' => $order->delivery_boy_assigned_at,
                    'picked_at' => $order->order_picked_at,
                    'completed_at' => $order->delivery_completed_at,
                    'distance_km' => $order->total_distance_covered,
                    'duration_minutes' => $order->delivery_duration_minutes,
                    'order_value' => $order->final_total
                ];
            })
        ];
    }

    /**
     * Get weekly analytics (last 7 days)
     */
    private function getWeeklyAnalytics($deliveryBoyId)
    {
        $startOfWeek = Carbon::now()->subDays(6)->startOfDay();
        $endOfWeek = Carbon::now()->endOfDay();

        $orders = Order::select(
            DB::raw('DATE(delivery_boy_assigned_at) as date'),
            DB::raw('COUNT(*) as total_orders'),
            DB::raw('SUM(CASE WHEN delivery_completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed_orders'),
            DB::raw('SUM(total_distance_covered) as total_distance'),
            DB::raw('SUM(delivery_duration_minutes) as total_duration'),
            DB::raw('AVG(delivery_duration_minutes) as avg_duration'),
            DB::raw('SUM(final_total) as total_value')
        )
            ->where('delivery_boy_id', $deliveryBoyId)
            ->whereBetween('delivery_boy_assigned_at', [$startOfWeek, $endOfWeek])
            ->groupBy(DB::raw('DATE(delivery_boy_assigned_at)'))
            ->orderBy('date', 'ASC')
            ->get();

        $totalOrders = $orders->sum('total_orders');
        $totalCompleted = $orders->sum('completed_orders');
        $totalDistance = $orders->sum('total_distance');
        $totalDuration = $orders->sum('total_duration');

        return [
            'delivery_boy_id' => $deliveryBoyId,
            'period' => 'Last 7 days',
            'start_date' => $startOfWeek->format('Y-m-d'),
            'end_date' => $endOfWeek->format('Y-m-d'),
            'summary' => [
                'total_orders_assigned' => $totalOrders,
                'total_orders_completed' => $totalCompleted,
                'total_distance_km' => round($totalDistance, 2),
                'total_working_hours' => round($totalDuration / 60, 2),
                'avg_orders_per_day' => round($totalOrders / 7, 2),
                'avg_working_hours_per_day' => round($totalDuration / 60 / 7, 2)
            ],
            'daily_breakdown' => $orders->map(function ($order) {
                return [
                    'date' => $order->date,
                    'total_orders' => $order->total_orders,
                    'completed_orders' => $order->completed_orders,
                    'distance_km' => round($order->total_distance, 2),
                    'working_hours' => round($order->total_duration / 60, 2),
                    'avg_delivery_time_minutes' => round($order->avg_duration, 2),
                    'total_value' => round($order->total_value, 2)
                ];
            })
        ];
    }

    /**
     * Get monthly analytics (last 30 days)
     */
    private function getMonthlyAnalytics($deliveryBoyId)
    {
        $startOfMonth = Carbon::now()->subDays(29)->startOfDay();
        $endOfMonth = Carbon::now()->endOfDay();

        $orders = Order::select(
            DB::raw('DATE(delivery_boy_assigned_at) as date'),
            DB::raw('COUNT(*) as total_orders'),
            DB::raw('SUM(CASE WHEN delivery_completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed_orders'),
            DB::raw('SUM(total_distance_covered) as total_distance'),
            DB::raw('SUM(delivery_duration_minutes) as total_duration'),
            DB::raw('SUM(final_total) as total_value')
        )
            ->where('delivery_boy_id', $deliveryBoyId)
            ->whereBetween('delivery_boy_assigned_at', [$startOfMonth, $endOfMonth])
            ->groupBy(DB::raw('DATE(delivery_boy_assigned_at)'))
            ->orderBy('date', 'ASC')
            ->get();

        $totalOrders = $orders->sum('total_orders');
        $totalCompleted = $orders->sum('completed_orders');
        $totalDistance = $orders->sum('total_distance');
        $totalDuration = $orders->sum('total_duration');

        return [
            'delivery_boy_id' => $deliveryBoyId,
            'period' => 'Last 30 days',
            'start_date' => $startOfMonth->format('Y-m-d'),
            'end_date' => $endOfMonth->format('Y-m-d'),
            'summary' => [
                'total_orders_assigned' => $totalOrders,
                'total_orders_completed' => $totalCompleted,
                'total_distance_km' => round($totalDistance, 2),
                'total_working_hours' => round($totalDuration / 60, 2),
                'avg_orders_per_day' => round($totalOrders / 30, 2),
                'avg_working_hours_per_day' => round($totalDuration / 60 / 30, 2),
                'total_order_value' => round($orders->sum('total_value'), 2)
            ],
            'daily_breakdown' => $orders->map(function ($order) {
                return [
                    'date' => $order->date,
                    'total_orders' => $order->total_orders,
                    'completed_orders' => $order->completed_orders,
                    'distance_km' => round($order->total_distance, 2),
                    'working_hours' => round($order->total_duration / 60, 2),
                    'total_value' => round($order->total_value, 2)
                ];
            })
        ];
    }

    /**
     * Get custom period analytics
     */
    private function getCustomPeriodAnalytics($deliveryBoyId, $startDate, $endDate)
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $orders = Order::select(
            DB::raw('DATE(delivery_boy_assigned_at) as date'),
            DB::raw('COUNT(*) as total_orders'),
            DB::raw('SUM(CASE WHEN delivery_completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed_orders'),
            DB::raw('SUM(total_distance_covered) as total_distance'),
            DB::raw('SUM(delivery_duration_minutes) as total_duration'),
            DB::raw('SUM(final_total) as total_value')
        )
            ->where('delivery_boy_id', $deliveryBoyId)
            ->whereBetween('delivery_boy_assigned_at', [$start, $end])
            ->groupBy(DB::raw('DATE(delivery_boy_assigned_at)'))
            ->orderBy('date', 'ASC')
            ->get();

        $totalOrders = $orders->sum('total_orders');
        $totalCompleted = $orders->sum('completed_orders');
        $totalDistance = $orders->sum('total_distance');
        $totalDuration = $orders->sum('total_duration');
        $daysDiff = $start->diffInDays($end) + 1;

        return [
            'delivery_boy_id' => $deliveryBoyId,
            'period' => 'Custom Period',
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'total_days' => $daysDiff,
            'summary' => [
                'total_orders_assigned' => $totalOrders,
                'total_orders_completed' => $totalCompleted,
                'total_distance_km' => round($totalDistance, 2),
                'total_working_hours' => round($totalDuration / 60, 2),
                'avg_orders_per_day' => round($totalOrders / $daysDiff, 2),
                'avg_working_hours_per_day' => round($totalDuration / 60 / $daysDiff, 2),
                'total_order_value' => round($orders->sum('total_value'), 2)
            ],
            'daily_breakdown' => $orders->map(function ($order) {
                return [
                    'date' => $order->date,
                    'total_orders' => $order->total_orders,
                    'completed_orders' => $order->completed_orders,
                    'distance_km' => round($order->total_distance, 2),
                    'working_hours' => round($order->total_duration / 60, 2),
                    'total_value' => round($order->total_value, 2)
                ];
            })
        ];
    }

    /**
     * Update order distance and completion
     * Called from delivery boy app when order is completed
     */
    public function updateOrderDistance(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'total_distance_covered' => 'required|numeric|min:0',
            'delivery_completed_at' => 'nullable|date'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $order = Order::find($request->order_id);

            if (!$order) {
                return CommonHelper::responseError('Order not found');
            }

            // Update distance
            $order->total_distance_covered = $request->total_distance_covered;

            // Update completion timestamp if provided
            if ($request->delivery_completed_at) {
                $order->delivery_completed_at = Carbon::parse($request->delivery_completed_at);
            } else {
                $order->delivery_completed_at = Carbon::now();
            }

            // Calculate duration
            $order->calculateDeliveryDuration();
            $order->save();

            return CommonHelper::responseSuccess('Distance and delivery time updated successfully', [
                'order_id' => $order->id,
                'orders_id' => $order->orders_id,
                'total_distance_covered' => $order->total_distance_covered,
                'delivery_duration_minutes' => $order->delivery_duration_minutes,
                'delivery_duration_hours' => round($order->delivery_duration_minutes / 60, 2),
                'assigned_at' => $order->delivery_boy_assigned_at,
                'completed_at' => $order->delivery_completed_at
            ]);
        } catch (\Exception $e) {
            return CommonHelper::responseError('Error updating order: ' . $e->getMessage());
        }
    }

    /**
     * Get all delivery boys performance comparison
     * Admin API
     */
    public function getDeliveryBoysPerformance(Request $request)
    {
        $period = $request->period ?? 'month'; // day, week, month
        $limit = $request->limit ?? 20;
        $offset = $request->offset ?? 0;

        switch ($period) {
            case 'day':
                $startDate = Carbon::today()->startOfDay();
                break;
            case 'week':
                $startDate = Carbon::now()->subDays(6)->startOfDay();
                break;
            case 'month':
            default:
                $startDate = Carbon::now()->subDays(29)->startOfDay();
                break;
        }

        $endDate = Carbon::now()->endOfDay();

        $deliveryBoys = DeliveryBoy::select('delivery_boys.*')
            ->leftJoin('orders', 'orders.delivery_boy_id', '=', 'delivery_boys.id')
            ->selectRaw('COUNT(orders.id) as total_orders')
            ->selectRaw('SUM(CASE WHEN orders.delivery_completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed_orders')
            ->selectRaw('SUM(orders.total_distance_covered) as total_distance')
            ->selectRaw('SUM(orders.delivery_duration_minutes) as total_duration')
            ->selectRaw('AVG(orders.delivery_duration_minutes) as avg_duration')
            ->whereBetween('orders.delivery_boy_assigned_at', [$startDate, $endDate])
            ->groupBy('delivery_boys.id')
            ->orderBy('completed_orders', 'DESC')
            ->skip($offset)
            ->take($limit)
            ->get();

        return CommonHelper::responseWithData([
            'period' => $period,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'delivery_boys' => $deliveryBoys->map(function ($boy) {
                return [
                    'id' => $boy->id,
                    'name' => $boy->name,
                    'mobile' => $boy->mobile,
                    'total_orders' => $boy->total_orders ?? 0,
                    'completed_orders' => $boy->completed_orders ?? 0,
                    'completion_rate' => $boy->total_orders > 0 ? round(($boy->completed_orders / $boy->total_orders) * 100, 2) : 0,
                    'total_distance_km' => round($boy->total_distance ?? 0, 2),
                    'total_working_hours' => round(($boy->total_duration ?? 0) / 60, 2),
                    'avg_delivery_time_minutes' => round($boy->avg_duration ?? 0, 2)
                ];
            })
        ]);
    }
}


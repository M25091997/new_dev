<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusList;
use App\Models\Seller;
use App\Models\SellerWalletTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SellerEarningsApiController extends Controller
{
    /**
     * Get comprehensive seller earnings dashboard data
     * Includes: stats, order breakdown, platform earnings
     */
    public function getEarningsDashboard(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'seller_id' => 'required|exists:sellers,id',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
            'order_status' => 'nullable|string',
            'limit' => 'nullable|integer|min:1|max:100',
            'offset' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $sellerId = $request->seller_id;
            $seller = Seller::find($sellerId);
            
            if (!$seller) {
                return CommonHelper::responseError('Seller not found');
            }

            $commission = $seller->commission ?? 0;
            $tdsPercentage = 0.01; // 0.01% TDS

            // Build query for order items (exclude seller-rejected orders)
            $query = OrderItem::where('seller_id', $sellerId)
                ->with(['order', 'productVariant.product'])
                ->whereHas('order', function($q) {
                    $q->where('seller_order_status', '!=', 2)
                      ->whereIn('active_status', [
                        OrderStatusList::$received,
                        OrderStatusList::$processed,
                        OrderStatusList::$shipped,
                        OrderStatusList::$outForDelivery,
                        OrderStatusList::$delivered,
                        OrderStatusList::$packing,
                        OrderStatusList::$reached
                    ]);
                });

            // Apply date filters
            // For delivered orders, check order's updated_at (delivery date)
            // For other orders, check order item's created_at
            if ($request->has('start_date') && $request->has('end_date')) {
                $startDate = Carbon::parse($request->start_date)->startOfDay();
                $endDate = Carbon::parse($request->end_date)->endOfDay();
                $query->where(function($q) use ($startDate, $endDate) {
                    // Check order item created date
                    $q->whereBetween('created_at', [$startDate, $endDate])
                      // OR check order updated date (for delivered orders)
                      ->orWhereHas('order', function($orderQuery) use ($startDate, $endDate) {
                          $orderQuery->where('active_status', OrderStatusList::$delivered)
                                     ->whereBetween('updated_at', [$startDate, $endDate]);
                      });
                });
            } elseif ($request->has('start_date')) {
                $startDate = Carbon::parse($request->start_date)->startOfDay();
                $query->where(function($q) use ($startDate) {
                    $q->where('created_at', '>=', $startDate)
                      ->orWhereHas('order', function($orderQuery) use ($startDate) {
                          $orderQuery->where('active_status', OrderStatusList::$delivered)
                                     ->where('updated_at', '>=', $startDate);
                      });
                });
            } elseif ($request->has('end_date')) {
                $endDate = Carbon::parse($request->end_date)->endOfDay();
                $query->where(function($q) use ($endDate) {
                    $q->where('created_at', '<=', $endDate)
                      ->orWhereHas('order', function($orderQuery) use ($endDate) {
                          $orderQuery->where('active_status', OrderStatusList::$delivered)
                                     ->where('updated_at', '<=', $endDate);
                      });
                });
            }

            // Apply order status filter
            if ($request->has('order_status') && $request->order_status != '') {
                $statusValue = $request->order_status;
                // Map string status to integer if needed
                $statusMap = [
                    'received' => OrderStatusList::$received,
                    'processed' => OrderStatusList::$processed,
                    'shipped' => OrderStatusList::$shipped,
                    'out_for_delivery' => OrderStatusList::$outForDelivery,
                    'delivered' => OrderStatusList::$delivered,
                    'packing' => OrderStatusList::$packing,
                    'reached' => OrderStatusList::$reached,
                ];
                
                // If string, convert to integer; if already integer, use as is
                if (is_string($statusValue) && isset($statusMap[$statusValue])) {
                    $statusValue = $statusMap[$statusValue];
                } else {
                    $statusValue = (int) $statusValue;
                }
                
                $query->whereHas('order', function($q) use ($statusValue) {
                    $q->where('active_status', $statusValue);
                });
            }

            // Get all order items for calculations
            $allOrderItems = (clone $query)->get();
            
            // Calculate totals
            $totalOrderValue = 0;
            $totalSellerEarnings = 0;
            $totalPlatformEarnings = 0;
            $totalTdsDeducted = 0;
            $totalOrders = 0;

            $orderBreakdown = [];

            foreach ($allOrderItems as $item) {
                $orderValue = floatval($item->sub_total ?? 0);
                $totalOrderValue += $orderValue;

                // Calculate commission
                $commissionAmount = ($orderValue * $commission) / 100;
                
                // Seller amount after commission
                $sellerAmountAfterCommission = $orderValue - $commissionAmount;
                
                // TDS deduction
                $tdsAmount = ($sellerAmountAfterCommission * $tdsPercentage) / 100;
                
                // Final seller earnings
                $sellerEarnings = $sellerAmountAfterCommission - $tdsAmount;

                $totalSellerEarnings += $sellerEarnings;
                $totalPlatformEarnings += $commissionAmount;
                $totalTdsDeducted += $tdsAmount;

                // Get wallet transaction if exists
                $walletTransaction = SellerWalletTransaction::where('order_item_id', $item->id)->first();

                // Get status name
                $statusId = $item->order->active_status ?? 0;
                $statusName = $this->getStatusName($statusId);
                
                $orderBreakdown[] = [
                    'order_id' => $item->order_id,
                    'order_item_id' => $item->id,
                    'order_date' => $item->created_at->format('Y-m-d H:i:s'),
                    'order_status' => $statusName,
                    'order_status_id' => $statusId,
                    'product_name' => $item->product_name ?? '',
                    'variant_name' => $item->variant_name ?? '',
                    'quantity' => $item->quantity ?? 0,
                    'order_value' => round($orderValue, 2),
                    'commission_percentage' => $commission,
                    'commission_amount' => round($commissionAmount, 2),
                    'seller_amount_after_commission' => round($sellerAmountAfterCommission, 2),
                    'tds_percentage' => $tdsPercentage,
                    'tds_amount' => round($tdsAmount, 2),
                    'seller_earnings' => round($sellerEarnings, 2),
                    'platform_earnings' => round($commissionAmount, 2),
                    'is_credited' => $walletTransaction ? true : false,
                    'credited_at' => $walletTransaction ? $walletTransaction->created_at->format('Y-m-d H:i:s') : null,
                ];
            }

            // Get unique order count
            $totalOrders = $allOrderItems->pluck('order_id')->unique()->count();

            // Apply pagination to breakdown
            $limit = $request->get('limit', 20);
            $offset = $request->get('offset', 0);
            $paginatedBreakdown = array_slice($orderBreakdown, $offset, $limit);

            // Get stats for charts (last 30 days daily breakdown)
            $statsData = $this->getStatsData($sellerId, $commission, $tdsPercentage);

            $response = [
                'summary' => [
                    'total_orders' => $totalOrders,
                    'total_order_value' => round($totalOrderValue, 2),
                    'total_seller_earnings' => round($totalSellerEarnings, 2),
                    'total_platform_earnings' => round($totalPlatformEarnings, 2),
                    'total_tds_deducted' => round($totalTdsDeducted, 2),
                    'average_order_value' => $totalOrders > 0 ? round($totalOrderValue / $totalOrders, 2) : 0,
                    'average_seller_earnings_per_order' => $totalOrders > 0 ? round($totalSellerEarnings / $totalOrders, 2) : 0,
                ],
                'order_breakdown' => $paginatedBreakdown,
                'total_breakdown_records' => count($orderBreakdown),
                'stats' => $statsData,
                'filters_applied' => [
                    'start_date' => $request->start_date ?? null,
                    'end_date' => $request->end_date ?? null,
                    'order_status' => $request->order_status ?? null,
                ]
            ];

            return CommonHelper::responseWithData($response);

        } catch (\Exception $e) {
            \Log::error('Seller Earnings Dashboard Error: ' . $e->getMessage());
            return CommonHelper::responseError('Failed to fetch earnings data: ' . $e->getMessage());
        }
    }

    /**
     * Get stats data for charts (last 30 days)
     */
    private function getStatsData($sellerId, $commission, $tdsPercentage)
    {
        $endDate = Carbon::now();
        $startDate = Carbon::now()->subDays(30);

        $orderItems = OrderItem::where('seller_id', $sellerId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereHas('order', function($q) {
                $q->where('seller_order_status', '!=', 2)
                  ->whereIn('active_status', [
                    OrderStatusList::$received,
                    OrderStatusList::$processed,
                    OrderStatusList::$shipped,
                    OrderStatusList::$outForDelivery,
                    OrderStatusList::$delivered,
                    OrderStatusList::$packing,
                    OrderStatusList::$reached
                ]);
            })
            ->get();

        // Group by date
        $dailyStats = [];
        for ($i = 0; $i < 30; $i++) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $dailyStats[$date] = [
                'date' => $date,
                'orders' => 0,
                'order_value' => 0,
                'seller_earnings' => 0,
                'platform_earnings' => 0,
            ];
        }

        foreach ($orderItems as $item) {
            $date = Carbon::parse($item->created_at)->format('Y-m-d');
            if (isset($dailyStats[$date])) {
                $orderValue = floatval($item->sub_total ?? 0);
                $commissionAmount = ($orderValue * $commission) / 100;
                $sellerAmountAfterCommission = $orderValue - $commissionAmount;
                $tdsAmount = ($sellerAmountAfterCommission * $tdsPercentage) / 100;
                $sellerEarnings = $sellerAmountAfterCommission - $tdsAmount;

                $dailyStats[$date]['orders']++;
                $dailyStats[$date]['order_value'] += $orderValue;
                $dailyStats[$date]['seller_earnings'] += $sellerEarnings;
                $dailyStats[$date]['platform_earnings'] += $commissionAmount;
            }
        }

        // Convert to array and round values
        $statsArray = [];
        foreach ($dailyStats as $date => $stats) {
            $statsArray[] = [
                'date' => $stats['date'],
                'orders' => $stats['orders'],
                'order_value' => round($stats['order_value'], 2),
                'seller_earnings' => round($stats['seller_earnings'], 2),
                'platform_earnings' => round($stats['platform_earnings'], 2),
            ];
        }

        // Reverse to show oldest first
        return array_reverse($statsArray);
    }

    /**
     * Export earnings data to CSV
     */
    public function exportEarnings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'seller_id' => 'required|exists:sellers,id',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        // Get data (same as dashboard but without pagination)
        $request->merge(['limit' => 10000, 'offset' => 0]);
        $dashboardData = $this->getEarningsDashboard($request);
        
        if ($dashboardData->getData()->status != 1) {
            return $dashboardData;
        }

        $data = $dashboardData->getData()->data;
        $breakdown = $data->order_breakdown ?? [];

        // Generate CSV
        $filename = 'seller_earnings_' . $request->seller_id . '_' . date('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($breakdown) {
            $file = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($file, [
                'Order ID',
                'Order Item ID',
                'Order Date',
                'Order Status',
                'Product Name',
                'Variant Name',
                'Quantity',
                'Order Value',
                'Commission %',
                'Commission Amount',
                'Seller Amount (After Commission)',
                'TDS %',
                'TDS Amount',
                'Seller Earnings',
                'Platform Earnings',
                'Is Credited',
                'Credited At'
            ]);

            // CSV data
            foreach ($breakdown as $row) {
                fputcsv($file, [
                    $row['order_id'],
                    $row['order_item_id'],
                    $row['order_date'],
                    $row['order_status'],
                    $row['product_name'],
                    $row['variant_name'],
                    $row['quantity'],
                    $row['order_value'],
                    $row['commission_percentage'],
                    $row['commission_amount'],
                    $row['seller_amount_after_commission'],
                    $row['tds_percentage'],
                    $row['tds_amount'],
                    $row['seller_earnings'],
                    $row['platform_earnings'],
                    $row['is_credited'] ? 'Yes' : 'No',
                    $row['credited_at'] ?? ''
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Get status name from status ID
     */
    private function getStatusName($statusId)
    {
        switch ((int) $statusId) {
            case OrderStatusList::$paymentPending:
                return OrderStatusList::$orderPaymentPending;
            case OrderStatusList::$received:
                return OrderStatusList::$orderReceived;
            case OrderStatusList::$processed:
                return OrderStatusList::$orderProcessed;
            case OrderStatusList::$shipped:
                return OrderStatusList::$orderShipped;
            case OrderStatusList::$outForDelivery:
                return OrderStatusList::$orderOutForDelivery;
            case OrderStatusList::$delivered:
                return OrderStatusList::$orderDelivered;
            case OrderStatusList::$cancelled:
                return OrderStatusList::$orderCancelled;
            case OrderStatusList::$returned:
                return OrderStatusList::$orderReturned;
            case OrderStatusList::$packing:
                return OrderStatusList::$orderPacking;
            case OrderStatusList::$reached:
                return OrderStatusList::$orderReached;
            default:
                return 'Unknown';
        }
    }
}


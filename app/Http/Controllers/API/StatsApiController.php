<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderRequest;
use App\Models\OrderStatusList;
use App\Models\Seller;
use App\Models\DeliveryBoy;
use App\Models\SellerSupportTicket;
use App\Models\WithdrawalRequest;
use App\Models\ReturnRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class StatsApiController extends Controller
{
    /**
     * Get comprehensive stats for admin panel
     * Supports date filtering: today (default), yesterday, or date range
     */
    public function getStats(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'filter' => 'nullable|in:today,yesterday,date_range',
            'start_date' => 'nullable|date_format:Y-m-d|required_if:filter,date_range',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date|required_if:filter,date_range',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $filter = $request->input('filter', 'today');
            $startDate = null;
            $endDate = null;

            // Set date range based on filter
            switch ($filter) {
                case 'today':
                    $startDate = Carbon::today('Asia/Kolkata')->startOfDay();
                    $endDate = Carbon::today('Asia/Kolkata')->endOfDay();
                    break;
                case 'yesterday':
                    $startDate = Carbon::yesterday('Asia/Kolkata')->startOfDay();
                    $endDate = Carbon::yesterday('Asia/Kolkata')->endOfDay();
                    break;
                case 'date_range':
                    $startDate = Carbon::parse($request->start_date)->startOfDay();
                    $endDate = Carbon::parse($request->end_date)->endOfDay();
                    break;
            }

            $data = [
                'order_stats' => $this->getOrderStats($startDate, $endDate),
                'seller_stats' => $this->getSellerStats(),
                'delivery_boy_stats' => $this->getDeliveryBoyStats(),
                'support_ticket_stats' => $this->getSupportTicketStats($startDate, $endDate),
                'withdrawal_stats' => $this->getWithdrawalStats(),
                'filter_applied' => $filter,
                'date_range' => [
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                ]
            ];

            return CommonHelper::responseWithData($data);
        } catch (\Exception $e) {
            Log::error("Stats API Error: " . $e->getMessage());
            return CommonHelper::responseError("Failed to fetch stats: " . $e->getMessage());
        }
    }

    /**
     * Get order statistics
     */
    private function getOrderStats($startDate, $endDate)
    {
        // Total orders in date range
        $totalOrders = Order::whereBetween('created_at', [$startDate, $endDate])->count();

        // Seller accepted orders (seller_order_status = 1)
        $sellerAcceptedOrders = Order::whereBetween('created_at', [$startDate, $endDate])
            ->where('seller_order_status', 1)
            ->count();

        // Seller rejected orders (seller_order_status = 2)
        $sellerRejectedOrders = Order::whereBetween('created_at', [$startDate, $endDate])
            ->where('seller_order_status', 2)
            ->count();

        // Delivery boy accepted orders (from order_requests where status = 'accepted')
        $deliveryBoyAcceptedOrders = OrderRequest::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'accepted')
            ->count();

        // Delivery boy rejected orders (from order_requests where status = 'rejected')
        $deliveryBoyRejectedOrders = OrderRequest::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'rejected')
            ->count();

        // Active orders (not delivered - status != 6)
        $activeOrders = Order::whereBetween('created_at', [$startDate, $endDate])
            ->where('active_status', '!=', OrderStatusList::$delivered)
            ->where('active_status', '!=', OrderStatusList::$cancelled)
            ->where('active_status', '!=', OrderStatusList::$returned)
            ->count();

        // Completed/Delivered orders (status = 6)
        $completedOrders = Order::whereBetween('created_at', [$startDate, $endDate])
            ->where('active_status', OrderStatusList::$delivered)
            ->count();

        // Return orders (status = 8)
        $returnOrders = Order::whereBetween('created_at', [$startDate, $endDate])
            ->where('active_status', OrderStatusList::$returned)
            ->count();

        return [
            'total_orders' => $totalOrders,
            'seller_accepted_orders' => $sellerAcceptedOrders,
            'seller_rejected_orders' => $sellerRejectedOrders,
            'delivery_boy_accepted_orders' => $deliveryBoyAcceptedOrders,
            'delivery_boy_rejected_orders' => $deliveryBoyRejectedOrders,
            'active_orders' => $activeOrders,
            'completed_orders' => $completedOrders,
            'return_orders' => $returnOrders,
        ];
    }

    /**
     * Get seller statistics
     */
    private function getSellerStats()
    {
        // Total active sellers (status = 1)
        $totalActiveSellers = Seller::where('status', Seller::$statusActive)->count();

        // Total deactive sellers (status = 3)
        $totalDeactiveSellers = Seller::where('status', Seller::$statusDeactivated)->count();

        // Total offline sellers (status = 10 - Store Off)
        $totalOfflineSellers = Seller::where('status', Seller::$statusStoreOff)->count();

        // Total online sellers (status = 1 and not store off)
        $totalOnlineSellers = Seller::where('status', Seller::$statusActive)
            ->where('status', '!=', Seller::$statusStoreOff)
            ->count();

        // Total approved sellers (status = 1)
        $totalApprovedSellers = Seller::where('status', Seller::$statusActive)->count();

        // Total pending sellers (status = 0 - Registered)
        $totalPendingSellers = Seller::where('status', Seller::$statusRegistered)->count();

        return [
            'total_active_sellers' => $totalActiveSellers,
            'total_deactive_sellers' => $totalDeactiveSellers,
            'total_offline_sellers' => $totalOfflineSellers,
            'total_online_sellers' => $totalOnlineSellers,
            'total_approved_sellers' => $totalApprovedSellers,
            'total_pending_sellers' => $totalPendingSellers,
        ];
    }

    /**
     * Get delivery boy statistics
     */
    private function getDeliveryBoyStats()
    {
        // Total delivery boys
        $totalDeliveryBoys = DeliveryBoy::count();

        // Total pending delivery boy requests (status = 0 - Registered)
        $totalPendingRequests = DeliveryBoy::where('status', DeliveryBoy::$statusRegistered)->count();

        // Total online delivery boys (is_available = 1)
        $totalOnlineDeliveryBoys = DeliveryBoy::where('is_available', 1)
            ->where('status', DeliveryBoy::$statusActive)
            ->count();

        return [
            'total_delivery_boys' => $totalDeliveryBoys,
            'total_pending_requests' => $totalPendingRequests,
            'total_online_delivery_boys' => $totalOnlineDeliveryBoys,
        ];
    }

    /**
     * Get support ticket statistics
     */
    private function getSupportTicketStats($startDate, $endDate)
    {
        // Seller raised tickets
        $sellerRaisedTickets = SellerSupportTicket::whereBetween('created_at', [$startDate, $endDate])->count();

        // Delivery boy raised tickets (if delivery boy support tickets table exists)
        // For now, assuming there's a similar structure or we can add it later
        $deliveryBoyRaisedTickets = 0; // Placeholder - adjust based on your delivery boy support ticket model

        return [
            'seller_raised_tickets' => $sellerRaisedTickets,
            'delivery_boy_raised_tickets' => $deliveryBoyRaisedTickets,
        ];
    }

    /**
     * Get withdrawal statistics
     */
    private function getWithdrawalStats()
    {
        // Seller withdrawal stats
        $sellerWithdrawalPending = WithdrawalRequest::where('type', WithdrawalRequest::$typeSeller)
            ->where('status', WithdrawalRequest::$statusPending)
            ->count();

        $sellerWithdrawalApproved = WithdrawalRequest::where('type', WithdrawalRequest::$typeSeller)
            ->where('status', WithdrawalRequest::$statusApproved)
            ->count();

        $sellerWithdrawalRejected = WithdrawalRequest::where('type', WithdrawalRequest::$typeSeller)
            ->where('status', WithdrawalRequest::$statusRejected)
            ->count();

        // Delivery boy withdrawal stats
        $deliveryBoyWithdrawalPending = WithdrawalRequest::where('type', WithdrawalRequest::$typeDeliveryBoy)
            ->where('status', WithdrawalRequest::$statusPending)
            ->count();

        $deliveryBoyWithdrawalApproved = WithdrawalRequest::where('type', WithdrawalRequest::$typeDeliveryBoy)
            ->where('status', WithdrawalRequest::$statusApproved)
            ->count();

        $deliveryBoyWithdrawalRejected = WithdrawalRequest::where('type', WithdrawalRequest::$typeDeliveryBoy)
            ->where('status', WithdrawalRequest::$statusRejected)
            ->count();

        return [
            'seller_withdrawal' => [
                'pending' => $sellerWithdrawalPending,
                'approved' => $sellerWithdrawalApproved,
                'rejected' => $sellerWithdrawalRejected,
            ],
            'delivery_boy_withdrawal' => [
                'pending' => $deliveryBoyWithdrawalPending,
                'approved' => $deliveryBoyWithdrawalApproved,
                'rejected' => $deliveryBoyWithdrawalRejected,
            ],
        ];
    }
}

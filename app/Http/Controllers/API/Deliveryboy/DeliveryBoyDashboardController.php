<?php

namespace App\Http\Controllers\API\Deliveryboy;

use App\Http\Controllers\Controller;
use App\Models\DeliveryBoy;
use App\Models\Order;
use App\Models\OrderStatusList;
use App\Models\FundTransfer;
use App\Models\DeliveryBoyTransaction;
use App\Helpers\CommonHelper;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\DeliveryBoyTrip;

/**
 * @OA\Tag(
 *     name="Delivery Boy - Dashboard",
 *     description="Dashboard APIs for delivery boy earnings and statistics"
 * )
 */
class DeliveryBoyDashboardController extends Controller
{
    /**
     * Get earnings and statistics for specific date range
     * 
     * @OA\Get(
     *     path="/api/delivery-boy/dashboard/earnings",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get earnings and statistics with date filter",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="date",
     *         in="query",
     *         description="Specific date (YYYY-MM-DD). If not provided, defaults to today",
     *         @OA\Schema(type="string", format="date", example="2025-01-15")
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Start date for range filter (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2025-01-10")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="End date for range filter (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2025-01-15")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Earnings retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Earnings retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="period", type="string", example="2025-01-15"),
     *                 @OA\Property(property="earning", type="number", example=1250.00),
     *                 @OA\Property(property="orders", type="integer", example=12),
     *                 @OA\Property(property="hours", type="string", example="6h"),
     *                 @OA\Property(property="trips", type="integer", example=8),
     *                 @OA\Property(property="balance", type="number", example=12500.00),
     *                 @OA\Property(property="cash_in_hand", type="number", example=2500.00)
     *             )
     *         )
     *     )
     * )
     */
    public function getEarnings(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Determine date range based on request parameters
            $startDate = null;
            $endDate = null;
            $periodLabel = "";

            if ($request->has('start_date') && $request->has('end_date')) {
                // Date range filter
                $startDate = Carbon::parse($request->input('start_date'))->timezone('Asia/Kolkata')->startOfDay();
                $endDate = Carbon::parse($request->input('end_date'))->timezone('Asia/Kolkata')->endOfDay();
                $periodLabel = $startDate->format('M j, Y') . ' - ' . $endDate->format('M j, Y');
            } elseif ($request->has('date')) {
                // Specific date filter
                $startDate = Carbon::parse($request->input('date'))->timezone('Asia/Kolkata')->startOfDay();
                $endDate = Carbon::parse($request->input('date'))->timezone('Asia/Kolkata')->endOfDay();
                $periodLabel = $startDate->format('M j, Y');
            } else {
                // Default to today
                $startDate = Carbon::now('Asia/Kolkata')->startOfDay();
                $endDate = Carbon::now('Asia/Kolkata')->endOfDay();
                $periodLabel = "Today";
            }

            // Calculate net earnings (only from type = bonus)
            $netEarning = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->where('status', DeliveryBoyTransaction::$statusSuccess)
                ->where('type', DeliveryBoyTransaction::$typeBonus)
                ->whereBetween(DB::raw('COALESCE(transaction_date, created_at)'), [$startDate, $endDate])
                ->sum('amount');

            // Calculate COD collection (Cash in Hand transactions for the period)
            $codCollected = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->where('status', DeliveryBoyTransaction::$statusSuccess)
                ->where('type', DeliveryBoyTransaction::$paymentTypeCod)
                ->whereBetween(DB::raw('COALESCE(transaction_date, created_at)'), [$startDate, $endDate])
                ->sum('amount');

            // Count delivered orders
            $orders = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->where('active_status', OrderStatusList::$delivered)
                ->whereBetween('updated_at', [$startDate, $endDate])
                ->count();

            // Calculate working hours (sum of trip durations from delivery_duration_minutes column)
            $totalMinutes = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->where('active_status', OrderStatusList::$delivered)
                ->whereBetween('delivery_completed_at', [$startDate, $endDate])
                ->sum('delivery_duration_minutes');
            
            $hours = $this->formatWorkingHours($totalMinutes);

            // Count trips (delivered orders)
            $trips = $orders;

            // Get current balance and cash in hand
            $balance = floatval($deliveryBoy->balance);
            $cashInHand = floatval($deliveryBoy->cash_received);

            $data = [
                'period' => $periodLabel,
                'earning' => round($netEarning, 2),
                'cod_collected' => round($codCollected, 2),
                'orders' => $orders,
                'hours' => $hours,
                'trips' => $trips,
                'balance' => round($balance, 2),
                'cash_in_hand' => round($cashInHand, 2)
            ];

            Log::info("Earnings data: " . json_encode($data));

            return CommonHelper::responseSuccessWithData("Earnings retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error("Error in getEarnings: " . $e->getMessage());
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Get today's earnings and statistics for delivery boy dashboard
     * 
     * @OA\Get(
     *     path="/api/delivery-boy/dashboard/today-earnings",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get today's earnings and statistics",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Today's earnings retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Today's earnings retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="period", type="string", example="Today"),
     *                 @OA\Property(property="earning", type="number", example=1250.00),
     *                 @OA\Property(property="orders", type="integer", example=12),
     *                 @OA\Property(property="hours", type="string", example="6h"),
     *                 @OA\Property(property="trips", type="integer", example=8),
     *                 @OA\Property(property="balance", type="number", example=12500.00),
     *                 @OA\Property(property="cash_in_hand", type="number", example=2500.00)
     *             )
     *         )
     *     )
     * )
     */
    public function getTodayEarnings(Request $request)
    {
        // Set today as the date parameter
        $request->merge(['date' => Carbon::today()->format('Y-m-d')]);
        return $this->getEarnings($request);
    }

    /**
     * Get weekly earnings chart data with date range support
     * 
     * @OA\Get(
     *     path="/api/delivery-boy/dashboard/weekly-earnings",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get weekly earnings chart data with date range support",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="week_start",
     *         in="query",
     *         description="Week start date (YYYY-MM-DD). If not provided, defaults to current week",
     *         @OA\Schema(type="string", format="date", example="2025-01-06")
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Custom start date for range (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2025-01-06")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="Custom end date for range (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2025-01-12")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Weekly earnings retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Weekly earnings retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="period", type="string", example="Jan 6 - Jan 12, 2025"),
     *                 @OA\Property(property="total_earning", type="number", example=8750.00),
     *                 @OA\Property(property="daily_earnings", type="array", @OA\Items(
     *                     @OA\Property(property="day", type="string", example="Mon"),
     *                     @OA\Property(property="date", type="string", example="2025-01-06"),
     *                     @OA\Property(property="earning", type="number", example=120.00),
     *                     @OA\Property(property="orders", type="integer", example=2)
     *                 ))
     *             )
     *         )
     *     )
     * )
     */
    public function getWeeklyEarnings(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Determine date range
            $startDate = null;
            $endDate = null;
            $periodLabel = "";

            if ($request->has('start_date') && $request->has('end_date')) {
                // Custom date range
                $startDate = Carbon::parse($request->input('start_date'))->timezone('Asia/Kolkata')->startOfDay();
                $endDate = Carbon::parse($request->input('end_date'))->timezone('Asia/Kolkata')->endOfDay();
                $periodLabel = $startDate->format('M j') . ' - ' . $endDate->format('M j, Y');
            } else {
                // Default to current week or specified week
                $weekStart = $request->input('week_start', Carbon::now('Asia/Kolkata')->startOfWeek()->format('Y-m-d'));
                $startDate = Carbon::parse($weekStart)->timezone('Asia/Kolkata')->startOfDay();
                $endDate = $startDate->copy()->endOfWeek()->endOfDay();
                $periodLabel = $startDate->format('M j') . ' - ' . $endDate->format('M j, Y');
            }

            $dailyEarnings = [];
            $totalEarning = 0;
            $dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

            // Get earnings for each day in the range
            $currentDate = $startDate->copy();
            while ($currentDate <= $endDate) {
                $dayStart = $currentDate->copy()->startOfDay();
                $dayEnd = $currentDate->copy()->endOfDay();

                // Get earnings for this day (only type = bonus)
                $dayEarning = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                    ->where('status', DeliveryBoyTransaction::$statusSuccess)
                    ->where('type', DeliveryBoyTransaction::$typeBonus)
                    ->whereBetween(DB::raw('COALESCE(transaction_date, created_at)'), [$dayStart, $dayEnd])
                    ->sum('amount');

                // Get COD collection for this day
                $dayCodCollected = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                    ->where('status', DeliveryBoyTransaction::$statusSuccess)
                    ->where('type', DeliveryBoyTransaction::$paymentTypeCod)
                    ->whereBetween(DB::raw('COALESCE(transaction_date, created_at)'), [$dayStart, $dayEnd])
                    ->sum('amount');

                // Count orders for this day
                $dayOrders = Order::where('delivery_boy_id', $deliveryBoy->id)
                    ->where('active_status', OrderStatusList::$delivered)
                    ->whereBetween('updated_at', [$dayStart, $dayEnd])
                    ->count();

                $dailyEarnings[] = [
                    'day' => $dayNames[$currentDate->dayOfWeek],
                    'date' => $currentDate->format('Y-m-d'),
                    'earning' => round($dayEarning, 2),
                    'cod_collected' => round($dayCodCollected, 2),
                    'orders' => $dayOrders
                ];

                $totalEarning += $dayEarning;
                $currentDate->addDay();
            }

            $data = [
                'period' => $periodLabel,
                'total_earning' => round($totalEarning, 2),
                'daily_earnings' => $dailyEarnings
            ];

            return CommonHelper::responseSuccessWithData("Weekly earnings retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error("Error in getWeeklyEarnings: " . $e->getMessage());
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Get earnings chart data for a date range
     *
     * @OA\Post(
     *     path="/api/delivery-boy/dashboard/earnings-chart",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get date-wise earnings chart data",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Start date for range filter (YYYY-MM-DD). Defaults to 6 days ago",
     *         @OA\Schema(type="string", format="date", example="2025-11-01")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="End date for range filter (YYYY-MM-DD). Defaults to today",
     *         @OA\Schema(type="string", format="date", example="2025-11-07")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Earnings chart retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Earnings chart retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="filter", type="object",
     *                     @OA\Property(property="start_date", type="string", example="2025-11-01"),
     *                     @OA\Property(property="end_date", type="string", example="2025-11-07"),
     *                     @OA\Property(property="days", type="integer", example=7)
     *                 ),
     *                 @OA\Property(property="summary", type="object",
     *                     @OA\Property(property="total_balance", type="number", example=1250.50),
     *                     @OA\Property(property="total_earning", type="number", example=7800.25),
     *                     @OA\Property(property="today", type="number", example=350.00),
     *                     @OA\Property(property="this_week", type="number", example=2400.00),
     *                     @OA\Property(property="this_month", type="number", example=5400.00)
     *                 ),
     *                 @OA\Property(property="chart", type="array", @OA\Items(
     *                     @OA\Property(property="date", type="string", example="2025-11-07"),
     *                     @OA\Property(property="label", type="string", example="Fri"),
     *                     @OA\Property(property="earning", type="number", example=2000.0),
     *                     @OA\Property(property="orders", type="integer", example=5)
     *                 ))
     *             )
     *         )
     *     )
     * )
     */
    public function getEarningsChart(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            $startDate = $request->filled('start_date')
                ? Carbon::parse($request->input('start_date'))->timezone('Asia/Kolkata')->startOfDay()
                : Carbon::now('Asia/Kolkata')->subDays(6)->startOfDay();

            $endDate = $request->filled('end_date')
                ? Carbon::parse($request->input('end_date'))->timezone('Asia/Kolkata')->endOfDay()
                : Carbon::now('Asia/Kolkata')->endOfDay();

            if ($startDate->gt($endDate)) {
                [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
            }

            $rangeStart = $startDate->copy()->startOfDay();
            $rangeEnd = $endDate->copy()->endOfDay();

            $period = CarbonPeriod::create($rangeStart->copy(), '1 day', $rangeEnd->copy());

            $earningsByDate = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->where('status', DeliveryBoyTransaction::$statusSuccess)
                ->whereBetween(DB::raw('COALESCE(transaction_date, created_at)'), [$rangeStart, $rangeEnd])
                ->selectRaw("
                    DATE(COALESCE(transaction_date, created_at)) as record_date,
                    SUM(CASE WHEN type = 'bonus' THEN amount ELSE 0 END) as total_bonus,
                    SUM(CASE WHEN type = 'COD' THEN amount ELSE 0 END) as total_cod
                ")
                ->groupBy('record_date')
                ->get()
                ->keyBy('record_date');

            $chartData = [];
            $totalBonus = 0;
            $totalCod = 0;

            foreach ($period as $date) {
                $key = $date->format('Y-m-d');
                $totals = $earningsByDate->get($key);
                $dayBonus = (float) ($totals->total_bonus ?? 0);
                $dayCod = (float) ($totals->total_cod ?? 0);

                $totalBonus += $dayBonus;
                $totalCod += $dayCod;

                $chartData[] = [
                    'date' => $key,
                    'label' => $date->format('D'),
                    'bonus' => round($dayBonus, 2),
                    'cod' => round($dayCod, 2),
                    'earning' => round($dayBonus, 2),
                    'orders' => 0,
                ];
            }

            $chartTotal = $totalBonus;

            $statsForRange = function (Carbon $start, Carbon $end) use ($deliveryBoy) {
                $start = $start->copy()->startOfDay();
                $end = $end->copy()->endOfDay();
                $summary = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                    ->where('status', DeliveryBoyTransaction::$statusSuccess)
                    ->whereBetween(DB::raw('COALESCE(transaction_date, created_at)'), [$start, $end])
                    ->selectRaw("
                        SUM(CASE WHEN type = 'bonus' THEN amount ELSE 0 END) as total_bonus,
                        SUM(CASE WHEN type = 'COD' THEN amount ELSE 0 END) as total_cod
                    ")
                    ->first();
                return [
                    'bonus' => (float) ($summary->total_bonus ?? 0),
                    'cod' => (float) ($summary->total_cod ?? 0),
                ];
            };

            $todayStats = $statsForRange(Carbon::now('Asia/Kolkata'), Carbon::now('Asia/Kolkata'));
            $weekStats = $statsForRange(Carbon::now('Asia/Kolkata')->startOfWeek(), Carbon::now('Asia/Kolkata')->endOfWeek());
            $monthStats = $statsForRange(Carbon::now('Asia/Kolkata')->startOfMonth(), Carbon::now('Asia/Kolkata')->endOfMonth());

            $totalOrders = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->where('active_status', OrderStatusList::$delivered)
                ->whereBetween('updated_at', [$rangeStart, $rangeEnd])
                ->count();

            $totalOrdersToday = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->where('active_status', OrderStatusList::$delivered)
                ->whereBetween('updated_at', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()])
                ->count();

            $totalOrdersWeek = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->where('active_status', OrderStatusList::$delivered)
                ->whereBetween('updated_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])
                ->count();

            $totalOrdersMonth = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->where('active_status', OrderStatusList::$delivered)
                ->whereBetween('updated_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
                ->count();

            // update chart with actual orders per day
            foreach ($chartData as $index => $dayData) {
                $ordersCount = Order::where('delivery_boy_id', $deliveryBoy->id)
                    ->where('active_status', OrderStatusList::$delivered)
                    ->whereBetween('updated_at', [
                        Carbon::parse($dayData['date'])->startOfDay(),
                        Carbon::parse($dayData['date'])->endOfDay()
                    ])->count();
                $chartData[$index]['orders'] = $ordersCount;
            }

            $data = [
                'filter' => [
                    'start_date' => $rangeStart->format('Y-m-d'),
                    'end_date' => $rangeEnd->format('Y-m-d'),
                    'days' => $rangeStart->diffInDays($rangeEnd) + 1,
                ],
                'summary' => [
                    'total_balance' => round((float) $deliveryBoy->balance, 2),
                    'total_bonus' => round($totalBonus, 2),
                    'total_cod' => round($totalCod, 2),
                    'total_earning' => round($chartTotal, 2),
                    'orders_total' => $totalOrders,
                    'orders_today' => $totalOrdersToday,
                    'orders_this_week' => $totalOrdersWeek,
                    'orders_this_month' => $totalOrdersMonth,
                    'today' => round($todayStats['bonus'], 2),
                    'this_week' => round($weekStats['bonus'], 2),
                    'this_month' => round($monthStats['bonus'], 2),
                ],
                'chart' => $chartData,
            ];

            return CommonHelper::responseSuccessWithData('Earnings chart retrieved successfully', $data);

        } catch (\Exception $e) {
            Log::error('Error in getEarningsChart: ' . $e->getMessage());
            return CommonHelper::responseError('Error: ' . $e->getMessage());
        }
    }

    /**
     * Get recent transactions for delivery boy with date filter support
     * 
     * @OA\Get(
     *     path="/api/delivery-boy/dashboard/recent-transactions",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get recent transactions with date filter support",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Number of transactions to return",
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Start date for filtering transactions (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2025-01-10")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="End date for filtering transactions (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2025-01-15")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Recent transactions retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Recent transactions retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="period", type="string", example="Jan 10 - Jan 15, 2025"),
     *                 @OA\Property(property="transactions", type="array", @OA\Items(
     *                     @OA\Property(property="id", type="string", example="ft_1"),
     *                     @OA\Property(property="type", type="string", example="earning"),
     *                     @OA\Property(property="type_label", type="string", example="Delivery"),
     *                     @OA\Property(property="amount", type="number", example=150.00),
     *                     @OA\Property(property="order_id", type="integer", example=123),
     *                     @OA\Property(property="created_at", type="string", example="2025-01-15T14:30:00Z"),
     *                     @OA\Property(property="formatted_time", type="string", example="2:30 PM"),
     *                     @OA\Property(property="message", type="string", example="Order delivered successfully")
     *                 ))
     *             )
     *         )
     *     )
     * )
     */
    public function getRecentTransactions(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            $limit = $request->input('limit', 10);

            // Determine date filter
            $dateFilter = [];
            $periodLabel = "Recent";

            if ($request->has('start_date') && $request->has('end_date')) {
                $startDate = Carbon::parse($request->input('start_date'))->startOfDay();
                $endDate = Carbon::parse($request->input('end_date'))->endOfDay();
                $dateFilter = ['created_at', [$startDate, $endDate]];
                $periodLabel = $startDate->format('M j') . ' - ' . $endDate->format('M j, Y');
            }

            // Get fund transfers (earnings) with date filter
            $fundTransfersQuery = FundTransfer::where('delivery_boy_id', $deliveryBoy->id)
                ->where('type', FundTransfer::$typeCredit)
                ->orderBy('created_at', 'desc');

            if (!empty($dateFilter)) {
                $fundTransfersQuery->whereBetween($dateFilter[0], $dateFilter[1]);
            }

            $fundTransfers = $fundTransfersQuery->limit($limit)->get();

            // Get COD collections with date filter
            $codCollectionsQuery = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->where('type', DeliveryBoyTransaction::$paymentTypeCod)
                ->orderBy('created_at', 'desc');

            if (!empty($dateFilter)) {
                $codCollectionsQuery->whereBetween($dateFilter[0], $dateFilter[1]);
            }

            $codCollections = $codCollectionsQuery->limit($limit)->get();

            $transactions = collect();

            // Process fund transfers (earnings)
            foreach ($fundTransfers as $transfer) {
                $transactions->push([
                    'id' => 'ft_' . $transfer->id,
                    'type' => 'earning',
                    'type_label' => 'Delivery',
                    'amount' => round($transfer->amount, 2),
                    'order_id' => null,
                    'created_at' => $transfer->created_at,
                    'formatted_time' => Carbon::parse($transfer->created_at)->format('g:i A'),
                    'message' => 'Order delivered successfully',
                    'icon' => 'package'
                ]);
            }

            // Process COD collections
            foreach ($codCollections as $collection) {
                $transactions->push([
                    'id' => 'cod_' . $collection->id,
                    'type' => 'collection',
                    'type_label' => 'COD Collection',
                    'amount' => round($collection->amount, 2),
                    'order_id' => $collection->order_id,
                    'created_at' => $collection->created_at,
                    'formatted_time' => Carbon::parse($collection->created_at)->format('g:i A'),
                    'message' => 'COD amount collected',
                    'icon' => 'cash'
                ]);
            }

            // Sort all transactions by created_at desc and limit
            $sortedTransactions = $transactions->sortByDesc('created_at')->take($limit)->values();

            $data = [
                'period' => $periodLabel,
                'transactions' => $sortedTransactions
            ];

            return CommonHelper::responseSuccessWithData("Recent transactions retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error("Error in getRecentTransactions: " . $e->getMessage());
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Get total earnings summary (today, this week, this month)
     * 
     * @OA\Get(
     *     path="/api/delivery-boy/dashboard/total-earnings",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get total earnings summary",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Total earnings retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Total earnings retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="today", type="number", example=1250.00),
     *                 @OA\Property(property="this_week", type="number", example=8750.00),
     *                 @OA\Property(property="this_month", type="number", example=12500.00),
     *                 @OA\Property(property="total_balance", type="number", example=12500.00)
     *             )
     *         )
     *     )
     * )
     */
    public function getTotalEarnings(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            $today = Carbon::today();
            $thisWeek = Carbon::now()->startOfWeek();
            $thisMonth = Carbon::now()->startOfMonth();

            // Today's earnings
            $todayEarnings = FundTransfer::where('delivery_boy_id', $deliveryBoy->id)
                ->where('type', FundTransfer::$typeCredit)
                ->where('created_at', '>=', $today)
                ->sum('amount');

            // This week's earnings
            $thisWeekEarnings = FundTransfer::where('delivery_boy_id', $deliveryBoy->id)
                ->where('type', FundTransfer::$typeCredit)
                ->where('created_at', '>=', $thisWeek)
                ->sum('amount');

            // This month's earnings
            $thisMonthEarnings = FundTransfer::where('delivery_boy_id', $deliveryBoy->id)
                ->where('type', FundTransfer::$typeCredit)
                ->where('created_at', '>=', $thisMonth)
                ->sum('amount');

            $data = [
                'today' => round($todayEarnings, 2),
                'this_week' => round($thisWeekEarnings, 2),
                'this_month' => round($thisMonthEarnings, 2),
                'total_balance' => round(floatval($deliveryBoy->balance), 2)
            ];

            return CommonHelper::responseSuccessWithData("Total earnings retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error("Error in getTotalEarnings: " . $e->getMessage());
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Get comprehensive dashboard data in one API call
     * 
     * @OA\Get(
     *     path="/api/delivery-boy/dashboard/summary",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get comprehensive dashboard summary",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Dashboard summary retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Dashboard summary retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="today_stats", type="object"),
     *                 @OA\Property(property="total_earnings", type="object"),
     *                 @OA\Property(property="weekly_chart", type="object"),
     *                 @OA\Property(property="recent_transactions", type="array", @OA\Items(type="object"))
     *             )
     *         )
     *     )
     * )
     */
    public function getDashboardSummary(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get today's stats
            $todayRequest = new Request();
            $todayStats = $this->getTodayEarnings($todayRequest);
            $todayStatsData = json_decode($todayStats->getContent(), true);

            // Get total earnings
            $totalRequest = new Request();
            $totalEarnings = $this->getTotalEarnings($totalRequest);
            $totalEarningsData = json_decode($totalEarnings->getContent(), true);

            // Get weekly chart data
            $weeklyRequest = new Request();
            $weeklyChart = $this->getWeeklyEarnings($weeklyRequest);
            $weeklyChartData = json_decode($weeklyChart->getContent(), true);

            // Get recent transactions
            $transactionsRequest = new Request();
            $transactionsRequest->merge(['limit' => 5]);
            $recentTransactions = $this->getRecentTransactions($transactionsRequest);
            $recentTransactionsData = json_decode($recentTransactions->getContent(), true);

            $data = [
                'today_stats' => $todayStatsData['data'] ?? [],
                'total_earnings' => $totalEarningsData['data'] ?? [],
                'weekly_chart' => $weeklyChartData['data'] ?? [],
                'recent_transactions' => $recentTransactionsData['data'] ?? []
            ];

            return CommonHelper::responseSuccessWithData("Dashboard summary retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error("Error in getDashboardSummary: " . $e->getMessage());
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/api/delivery-boy/dashboard/transactions",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get delivery boy transactions with pagination and filters",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         description="Number of records per page (default 10, max 100)",
     *         @OA\Schema(type="integer", example=10)
     *     ),
     *     @OA\Parameter(
     *         name="offset",
     *         in="query",
     *         description="Number of records to skip (default 0)",
     *         @OA\Schema(type="integer", example=0)
     *     ),
     *     @OA\Parameter(
     *         name="transaction_type",
     *         in="query",
     *         description="Filter by transaction type (credit/debit)",
     *         @OA\Schema(type="string", enum={"credit","debit"})
     *     ),
     *     @OA\Parameter(
     *         name="transaction_category",
     *         in="query",
     *         description="Filter by transaction category (bonus, penalty, gst, payout, cash_collection, adjustment)",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Filter start date (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2025-11-01")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="Filter end date (YYYY-MM-DD)",
     *         @OA\Schema(type="string", format="date", example="2025-11-07")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Transactions retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Transactions retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="meta", type="object",
     *                     @OA\Property(property="limit", type="integer", example=10),
     *                     @OA\Property(property="offset", type="integer", example=0),
     *                     @OA\Property(property="total", type="integer", example=42)
     *                 ),
     *                 @OA\Property(property="transactions", type="array", @OA\Items(
     *                     @OA\Property(property="id", type="integer", example=101),
     *                     @OA\Property(property="transaction_date", type="string", example="2025-11-07 13:45:02"),
     *                     @OA\Property(property="transaction_type", type="string", example="credit"),
     *                     @OA\Property(property="transaction_category", type="string", example="bonus"),
     *                     @OA\Property(property="amount", type="number", example=250.00),
     *                     @OA\Property(property="balance_before", type="number", example=1025.00),
     *                     @OA\Property(property="balance_after", type="number", example=1275.00),
     *                     @OA\Property(property="reference_type", type="string", example="order"),
     *                     @OA\Property(property="reference_id", type="integer", example=4501),
     *                     @OA\Property(property="status", type="string", example="success"),
     *                     @OA\Property(property="message", type="string", example="Delivery bonus for Order #4501 - Order Amount: ₹1500")
     *                 ))
     *             )
     *         )
     *     )
     * )
     */
    public function getTransactions(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            $limit = (int) $request->input('limit', 10);
            $offset = (int) $request->input('offset', 0);

            $limit = max(1, min(100, $limit));
            $offset = max(0, $offset);

            $query = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->orderByDesc('transaction_date')
                ->orderByDesc('id');

            if ($request->filled('transaction_type')) {
                $query->where('transaction_type', $request->transaction_type);
            }

            if ($request->filled('transaction_category')) {
                $query->where('transaction_category', $request->transaction_category);
            }

            if ($request->filled('start_date')) {
                $start = Carbon::parse($request->start_date)->startOfDay();
                $query->where('transaction_date', '>=', $start);
            }

            if ($request->filled('end_date')) {
                $end = Carbon::parse($request->end_date)->endOfDay();
                $query->where('transaction_date', '<=', $end);
            }

            $total = (clone $query)->count();

            $transactions = $query->skip($offset)->take($limit)->get()->map(function (DeliveryBoyTransaction $txn) {
                return [
                    'id' => $txn->id,
                    'transaction_date' => optional($txn->transaction_date)->format('Y-m-d H:i:s'),
                    'transaction_type' => $txn->transaction_type,
                    'transaction_category' => $txn->transaction_category,
                    'amount' => round((float) $txn->amount, 2),
                    'balance_before' => round((float) $txn->balance_before, 2),
                    'balance_after' => round((float) $txn->balance_after, 2),
                    'reference_type' => $txn->reference_type,
                    'reference_id' => $txn->reference_id,
                    'status' => $txn->status,
                    'message' => $txn->message,
                    'metadata' => $txn->metadata ?? [],
                ];
            });

            $data = [
                'meta' => [
                    'limit' => $limit,
                    'offset' => $offset,
                    'total' => $total,
                ],
                'transactions' => $transactions,
            ];

            return CommonHelper::responseSuccessWithData('Transactions retrieved successfully', $data);
        } catch (\Exception $e) {
            Log::error('Error in getTransactions: ' . $e->getMessage());
            return CommonHelper::responseError('Error: ' . $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/api/delivery-boy/dashboard/transactions/{id}",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get full details for a specific transaction",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Transaction ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Transaction details retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Transaction details retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=101),
     *                 @OA\Property(property="transaction_date", type="string", example="2025-11-07 13:45:02"),
     *                 @OA\Property(property="transaction_type", type="string", example="credit"),
     *                 @OA\Property(property="transaction_category", type="string", example="bonus"),
     *                 @OA\Property(property="amount", type="number", example=250.00),
     *                 @OA\Property(property="balance_before", type="number", example=1025.00),
     *                 @OA\Property(property="balance_after", type="number", example=1275.00),
     *                 @OA\Property(property="taxable_amount", type="number", example=250.00),
     *                 @OA\Property(property="gst_percentage", type="number", example=18.00),
     *                 @OA\Property(property="gst_amount", type="number", example=45.00),
     *                 @OA\Property(property="cgst_percentage", type="number", example=9.00),
     *                 @OA\Property(property="cgst_amount", type="number", example=22.50),
     *                 @OA\Property(property="sgst_percentage", type="number", example=9.00),
     *                 @OA\Property(property="sgst_amount", type="number", example=22.50),
     *                 @OA\Property(property="igst_percentage", type="number", example=0),
     *                 @OA\Property(property="igst_amount", type="number", example=0),
     *                 @OA\Property(property="gst_number", type="string", example="29ABCDE1234F1Z5"),
     *                 @OA\Property(property="reference_type", type="string", example="order"),
     *                 @OA\Property(property="reference_id", type="integer", example=4501),
     *                 @OA\Property(property="order_item_id", type="integer", example=8899),
     *                 @OA\Property(property="penalty_reason", type="string", nullable=true),
     *                 @OA\Property(property="penalty_reference", type="string", nullable=true),
     *                 @OA\Property(property="penalty_points", type="integer", nullable=true),
     *                 @OA\Property(property="status", type="string", example="success"),
     *                 @OA\Property(property="message", type="string", example="Delivery bonus for Order #4501 - Order Amount: ₹1500"),
     *                 @OA\Property(property="metadata", type="object"),
     *                 @OA\Property(property="processed_at", type="string", example="2025-11-07 13:45:05")
     *             )
     *         )
     *     )
     * )
     */
     public function getTransactionDetail(Request $request, $id)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            $transaction = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->where('id', $id)
                ->first();

            if (!$transaction) {
                return CommonHelper::responseError("Transaction not found");
            }

            $data = [
                'id' => $transaction->id,
                'transaction_date' => optional($transaction->transaction_date)->format('Y-m-d H:i:s'),
                'processed_at' => optional($transaction->processed_at)->format('Y-m-d H:i:s'),
                'transaction_type' => $transaction->transaction_type,
                'transaction_category' => $transaction->transaction_category,
                'amount' => round((float) $transaction->amount, 2),
                'balance_before' => round((float) $transaction->balance_before, 2),
                'balance_after' => round((float) $transaction->balance_after, 2),
                'taxable_amount' => round((float) $transaction->taxable_amount, 2),
                'gst_percentage' => round((float) $transaction->gst_percentage, 2),
                'gst_amount' => round((float) $transaction->gst_amount, 2),
                'cgst_percentage' => round((float) $transaction->cgst_percentage, 2),
                'cgst_amount' => round((float) $transaction->cgst_amount, 2),
                'sgst_percentage' => round((float) $transaction->sgst_percentage, 2),
                'sgst_amount' => round((float) $transaction->sgst_amount, 2),
                'igst_percentage' => round((float) $transaction->igst_percentage, 2),
                'igst_amount' => round((float) $transaction->igst_amount, 2),
                'gst_number' => $transaction->gst_number,
                'reference_type' => $transaction->reference_type,
                'reference_id' => $transaction->reference_id,
                'order_id' => $transaction->order_id,
                'order_item_id' => $transaction->order_item_id,
                'status' => $transaction->status,
                'message' => $transaction->message,
                'penalty_reason' => $transaction->penalty_reason,
                'penalty_reference' => $transaction->penalty_reference,
                'penalty_points' => $transaction->penalty_points,
                'metadata' => $transaction->metadata ?? [],
            ];

            if ($request->expectsJson()) {
                return CommonHelper::responseSuccessWithData('Transaction details retrieved successfully', $data);
            }

            return view('deliveryboy.transactions.show', ['transaction' => $data]);
        } catch (\Exception $e) {
            Log::error('Error in getTransactionDetail: ' . $e->getMessage());
            return CommonHelper::responseError('Error: ' . $e->getMessage());
        }
    }
    
    
    /**
     * Get dashboard summary for today
     * Returns today's earning, today's orders, and today's cancelled orders
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/dashboard/today-summary",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get today's dashboard summary",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Dashboard summary retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Dashboard summary retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="today_earning", type="number", example=1250.00),
     *                 @OA\Property(property="today_orders", type="integer", example=12),
     *                 @OA\Property(property="today_cancelled_orders", type="integer", example=2)
     *             )
     *         )
     *     )
     * )
     */
    public function getTodaySummary(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get today's date in India timezone
            $today = Carbon::now('Asia/Kolkata')->startOfDay();
            $endOfDay = Carbon::now('Asia/Kolkata')->endOfDay();

            // Calculate today's earnings (only type = bonus)
            $todayEarning = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->where('status', DeliveryBoyTransaction::$statusSuccess)
                ->where('type', DeliveryBoyTransaction::$typeBonus)
                ->whereBetween(DB::raw('COALESCE(transaction_date, created_at)'), [$today, $endOfDay])
                ->sum('amount');

            // Calculate today's COD collection
            $todayCodCollected = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->where('status', DeliveryBoyTransaction::$statusSuccess)
                ->where('type', DeliveryBoyTransaction::$paymentTypeCod)
                ->whereBetween(DB::raw('COALESCE(transaction_date, created_at)'), [$today, $endOfDay])
                ->sum('amount');

            // Count today's orders (assigned to delivery boy)
            $todayOrders = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->whereBetween('delivery_boy_assigned_at', [$today, $endOfDay])
                ->count();

            // Count today's cancelled orders
            $todayCancelledOrders = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->where('active_status', OrderStatusList::$cancelled)
                ->whereBetween('updated_at', [$today, $endOfDay])
                ->count();

            $data = [
                'today_earning' => round($todayEarning, 2),
                'today_cod_collected' => round($todayCodCollected, 2),
                'today_orders' => $todayOrders,
                'today_cancelled_orders' => $todayCancelledOrders
            ];

            return CommonHelper::responseSuccessWithData("Dashboard summary retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error("Error in getTodaySummary: " . $e->getMessage());
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Get daily performance summary
     * Returns order_assigned, order_delivered, and working_hours for a specific date
     * 
     * @OA\Post(
     *     path="/api/delivery-boy/dashboard/daily-performance",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get daily performance summary",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="date",
     *         in="query",
     *         description="Date in YYYY-MM-DD format (optional, defaults to current India date)",
     *         @OA\Schema(type="string", format="date", example="2025-12-02")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Daily performance retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Daily performance retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="order_assigned", type="integer", example=3),
     *                 @OA\Property(property="order_delivered", type="integer", example=2),
     *                 @OA\Property(property="working_hours", type="string", example="10 hr")
     *             )
     *         )
     *     )
     * )
     */
  public function getDailyPerformance(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get date from request or use current India date
            if ($request->filled('date')) {
                $targetDate = Carbon::parse($request->input('date'))->timezone('Asia/Kolkata');
            } else {
                $targetDate = Carbon::now('Asia/Kolkata');
            }

            $startOfDay = $targetDate->copy()->startOfDay();
            $endOfDay = $targetDate->copy()->endOfDay();

            // Count orders assigned on this date
            $orderAssigned = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->whereNotNull('delivery_boy_assigned_at')
                ->whereBetween('delivery_boy_assigned_at', [$startOfDay, $endOfDay])
                ->count();

            // Count orders delivered on this date
            $orderDelivered = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->where('active_status', OrderStatusList::$delivered)
                ->whereNotNull('delivery_completed_at')
                ->whereBetween('delivery_completed_at', [$startOfDay, $endOfDay])
                ->count();

            // Count trips from DeliveryBoyTrip table using service_date (same as trips API)
            $targetDateString = $targetDate->format('Y-m-d');
            $trips = DeliveryBoyTrip::where('delivery_boy_id', $deliveryBoy->id)
                ->where('service_date', $targetDateString)
                ->count();

            // Calculate working hours from Orders table
            $totalMinutes = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->where('active_status', OrderStatusList::$delivered)
                ->whereBetween('delivery_completed_at', [$startOfDay, $endOfDay])
                ->sum('delivery_duration_minutes');

            // Format working hours consistently
            $hours = $this->formatWorkingHours($totalMinutes);

            $data = [
                'order_assigned' => $orderAssigned,
                'order_delivered' => $orderDelivered,
                'working_hours' => $hours,
                'hours' => $hours,
                'trips' => $trips,
                'total_trip' => $trips
            ];

            Log::info("Daily performance data: " . json_encode($data));

            return CommonHelper::responseSuccessWithData("Daily performance retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error("Error in getDailyPerformance: " . $e->getMessage());
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }
    
  /**
     * Get earnings history with date, weekly, and monthly filters
     * 
     * @OA\Get(
     *     path="/api/delivery-boy/dashboard/earnings-history",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get earnings history with date, weekly, and monthly filters",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="period",
     *         in="query",
     *         description="Period type: date, weekly, or monthly",
     *         @OA\Schema(type="string", enum={"date", "weekly", "monthly"}, example="date")
     *     ),
     *     @OA\Parameter(
     *         name="date",
     *         in="query",
     *         description="Specific date (YYYY-MM-DD). Required for 'date' period, optional for others",
     *         @OA\Schema(type="string", format="date", example="2025-12-02")
     *     ),
     *     @OA\Parameter(
     *         name="start_date",
     *         in="query",
     *         description="Start date (YYYY-MM-DD). Required for 'weekly' period",
     *         @OA\Schema(type="string", format="date", example="2025-12-01")
     *     ),
     *     @OA\Parameter(
     *         name="end_date",
     *         in="query",
     *         description="End date (YYYY-MM-DD). Required for 'weekly' period",
     *         @OA\Schema(type="string", format="date", example="2025-12-07")
     *     ),
     *     @OA\Parameter(
     *         name="month",
     *         in="query",
     *         description="Month (YYYY-MM). Used for 'monthly' period",
     *         @OA\Schema(type="string", format="date", example="2025-12")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Earnings history retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Earnings history retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="period_type", type="string", example="date"),
     *                 @OA\Property(property="period_label", type="string", example="Dec 2, 2025"),
     *                 @OA\Property(property="total_earning", type="number", example=1250.50),
     *                 @OA\Property(property="total_credit", type="number", example=1300.00),
     *                 @OA\Property(property="total_debit", type="number", example=49.50),
     *                 @OA\Property(property="total_orders", type="integer", example=15),
     *                 @OA\Property(property="total_trips", type="integer", example=15),
     *                 @OA\Property(property="total_working_hours", type="string", example="8hr 30 min"),
     *                 @OA\Property(property="items", type="array", @OA\Items(
     *                     @OA\Property(property="date", type="string", example="2025-12-02"),
     *                     @OA\Property(property="date_label", type="string", example="Dec 2, 2025"),
     *                     @OA\Property(property="day", type="string", example="Mon"),
     *                     @OA\Property(property="earning", type="number", example=1250.50),
     *                     @OA\Property(property="credit", type="number", example=1300.00),
     *                     @OA\Property(property="debit", type="number", example=49.50),
     *                     @OA\Property(property="orders", type="integer", example=15),
     *                     @OA\Property(property="trips", type="integer", example=15),
     *                     @OA\Property(property="working_hours", type="string", example="8hr 30 min"),
     *                     @OA\Property(property="first_order_completed_at", type="string", example="2025-12-02 09:30:00", description="First order completion time of the day"),
     *                     @OA\Property(property="last_order_completed_at", type="string", example="2025-12-02 18:45:00", description="Last order completion time of the day"),
     *                     @OA\Property(property="order_details", type="array", @OA\Items(
     *                         @OA\Property(property="order_id", type="integer", example=123),
     *                         @OA\Property(property="order_reference", type="string", example="Order #123"),
     *                         @OA\Property(property="order_amount", type="number", example=500.00),
     *                         @OA\Property(property="payment_method", type="string", example="cod"),
     *                         @OA\Property(property="cash_collected", type="number", example=500.00),
     *                         @OA\Property(property="earning", type="number", example=50.00),
     *                         @OA\Property(property="order_pay", type="number", example=45.00),
     *                         @OA\Property(property="surge_pay", type="number", example=0.00),
     *                         @OA\Property(property="other_earning", type="number", example=5.00),
     *                         @OA\Property(property="debit", type="number", example=0.00),
     *                         @OA\Property(property="order_picked_at", type="string", example="2025-12-02 10:30:00"),
     *                         @OA\Property(property="order_completed_at", type="string", example="2025-12-02 11:15:00"),
     *                         @OA\Property(property="delivery_time_minutes", type="integer", example=45),
     *                         @OA\Property(property="customer_name", type="string", example="John Doe"),
     *                         @OA\Property(property="customer_mobile", type="string", example="9876543210")
     *                     ), description="Order-wise earning details for this date")
     *                 ))
     *             )
     *         )
     *     )
     * )
     */
    public function getEarningsHistory(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get period type: date, weekly, or monthly (default: date)
            $periodType = $request->input('period', 'date');
            $periodType = in_array($periodType, ['date', 'weekly', 'monthly']) ? $periodType : 'date';

            $startDate = null;
            $endDate = null;
            $periodLabel = "";
            $items = [];

            // Determine date range based on period type
            if ($periodType === 'monthly') {
                // Monthly period
                if ($request->filled('month')) {
                    $monthDate = Carbon::parse($request->input('month') . '-01')->timezone('Asia/Kolkata');
                } else {
                    $monthDate = Carbon::now('Asia/Kolkata');
                }
                $startDate = $monthDate->copy()->startOfMonth()->startOfDay();
                $endDate = $monthDate->copy()->endOfMonth()->endOfDay();
                $periodLabel = $monthDate->format('M Y');

                // Get daily breakdown for the month
                $currentDate = $startDate->copy();
                while ($currentDate <= $endDate) {
                    $dayStart = $currentDate->copy()->startOfDay();
                    $dayEnd = $currentDate->copy()->endOfDay();
                    
                    $dayData = $this->getDayEarningsData($deliveryBoy, $dayStart, $dayEnd, $currentDate);
                    if ($dayData['earning'] > 0 || $dayData['orders'] > 0) {
                        $items[] = $dayData;
                    }
                    $currentDate->addDay();
                }

            } elseif ($periodType === 'weekly') {
                // Weekly period - use start_date and end_date from request body
                if ($request->filled('start_date') && $request->filled('end_date')) {
                    $startDate = Carbon::parse($request->input('start_date'))->timezone('Asia/Kolkata')->startOfDay();
                    $endDate = Carbon::parse($request->input('end_date'))->timezone('Asia/Kolkata')->endOfDay();
                } else {
                    // Default to current week if not provided
                    $weekStart = Carbon::now('Asia/Kolkata')->startOfWeek();
                    $startDate = $weekStart->copy()->startOfDay();
                    $endDate = $weekStart->copy()->endOfWeek()->endOfDay();
                }
                $periodLabel = $startDate->format('M j') . ' - ' . $endDate->format('M j, Y');

                // Get daily breakdown for the week
                $currentDate = $startDate->copy();
                while ($currentDate <= $endDate) {
                    $dayStart = $currentDate->copy()->startOfDay();
                    $dayEnd = $currentDate->copy()->endOfDay();
                    
                    $dayData = $this->getDayEarningsData($deliveryBoy, $dayStart, $dayEnd, $currentDate);
                    if ($dayData['earning'] > 0 || $dayData['orders'] > 0) {
                        $items[] = $dayData;
                    }
                    $currentDate->addDay();
                }

            } else {
                // Date period (default)
                if ($request->filled('date')) {
                    $targetDate = Carbon::parse($request->input('date'))->timezone('Asia/Kolkata');
                } else {
                    $targetDate = Carbon::now('Asia/Kolkata');
                }
                $startDate = $targetDate->copy()->startOfDay();
                $endDate = $targetDate->copy()->endOfDay();
                $periodLabel = $targetDate->format('M j, Y');

                // Get single day data
                $dayData = $this->getDayEarningsData($deliveryBoy, $startDate, $endDate, $targetDate);
                $items[] = $dayData;
            }

            // Calculate totals
            $totalEarning = 0;
            $totalCredit = 0;
            $totalDebit = 0;
            $totalOrders = 0;
            $totalTrips = 0;
            $totalMinutes = 0;

            foreach ($items as $item) {
                $totalEarning += $item['earning'];
                $totalCredit += $item['credit'];
                $totalDebit += $item['debit'];
                $totalOrders += $item['orders'];
                $totalTrips += $item['trips'];
                
                // Parse working hours to minutes
                if (isset($item['working_hours_minutes'])) {
                    $totalMinutes += $item['working_hours_minutes'];
                }
            }

            // Format total working hours
            $totalWorkingHours = $this->formatWorkingHours($totalMinutes);

            $data = [
                'period_type' => $periodType,
                'period_label' => $periodLabel,
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
                'total_earning' => round($totalEarning, 2),
                'total_credit' => round($totalCredit, 2),
                'total_debit' => round($totalDebit, 2),
                'total_orders' => $totalOrders,
                'total_trips' => $totalTrips,
                'total_working_hours' => $totalWorkingHours,
                'items' => $items
            ];

            return CommonHelper::responseSuccessWithData("Earnings history retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error("Error in getEarningsHistory: " . $e->getMessage());
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }

    /**
     * Get earnings data for a specific day
     */
    private function getDayEarningsData($deliveryBoy, $startDate, $endDate, $date)
    {
        // Get earnings summary (only type = bonus)
        $dayBonus = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
            ->where('status', DeliveryBoyTransaction::$statusSuccess)
            ->where('type', DeliveryBoyTransaction::$typeBonus)
            ->whereBetween(DB::raw('COALESCE(transaction_date, created_at)'), [$startDate, $endDate])
            ->sum('amount');

        // Get COD collection summary
        $dayCod = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
            ->where('status', DeliveryBoyTransaction::$statusSuccess)
            ->where('type', DeliveryBoyTransaction::$paymentTypeCod)
            ->whereBetween(DB::raw('COALESCE(transaction_date, created_at)'), [$startDate, $endDate])
            ->sum('amount');

        $netEarning = $dayBonus;

        // Get orders delivered with completion times
        $ordersBaseQuery = Order::where('delivery_boy_id', $deliveryBoy->id)
            ->where('active_status', OrderStatusList::$delivered)
            ->whereNotNull('delivery_completed_at')
            ->whereBetween('delivery_completed_at', [$startDate, $endDate]);
        
        $orders = $ordersBaseQuery->count();
        
        // Get first and last order completion times
        $firstOrder = (clone $ordersBaseQuery)->orderBy('delivery_completed_at', 'asc')->first();
        $lastOrder = (clone $ordersBaseQuery)->orderBy('delivery_completed_at', 'desc')->first();
        
        $firstOrderCompletedAt = null;
        $lastOrderCompletedAt = null;
        
        if ($firstOrder && $firstOrder->delivery_completed_at) {
            $firstOrderCompletedAt = Carbon::parse($firstOrder->delivery_completed_at)
                ->timezone('Asia/Kolkata')
                ->format('Y-m-d H:i:s');
        }
        
        if ($lastOrder && $lastOrder->delivery_completed_at) {
            $lastOrderCompletedAt = Carbon::parse($lastOrder->delivery_completed_at)
                ->timezone('Asia/Kolkata')
                ->format('Y-m-d H:i:s');
        }

        // Count trips
        $targetDateString = $date->format('Y-m-d');
        $trips = DeliveryBoyTrip::where('delivery_boy_id', $deliveryBoy->id)
            ->where('service_date', $targetDateString)
            ->count();

        // Get all orders for this date with details
        $ordersForDate = Order::where('delivery_boy_id', $deliveryBoy->id)
            ->where('active_status', OrderStatusList::$delivered)
            ->whereNotNull('delivery_completed_at')
            ->whereBetween('delivery_completed_at', [$startDate, $endDate])
            ->with(['user'])
            ->orderBy('delivery_completed_at', 'desc')
            ->get();

        // Get all transactions for these orders
        $orderIds = $ordersForDate->pluck('id')->toArray();
        $transactions = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
            ->whereIn('order_id', $orderIds)
            ->where('status', DeliveryBoyTransaction::$statusSuccess)
            ->get()
            ->groupBy('order_id');

            // Calculate working hours and build order-wise details
            $totalMinutes = 0;
            $orderWiseDetails = [];

            foreach ($ordersForDate as $order) {
                $orderTransactions = $transactions->get($order->id, collect());
                
                // Calculate earnings breakdown for this order (only type = bonus)
                $orderBonus = 0;
                $orderCod = 0;

                foreach ($orderTransactions as $transaction) {
                    if ($transaction->type === 'bonus') {
                        $orderBonus += (float) $transaction->amount;
                    } elseif ($transaction->type === 'COD') {
                        $orderCod += (float) $transaction->amount;
                    }
                }

                $orderNetEarning = $orderBonus;

                // Use delivery_duration_minutes from DB if available, otherwise fallback to calculation
                $deliveryTimeMinutes = $order->delivery_duration_minutes;
                if ($deliveryTimeMinutes === null && $order->delivery_boy_assigned_at && $order->delivery_completed_at) {
                    $startTime = $order->delivery_boy_assigned_at;
                    $endTime = $order->delivery_completed_at;
                    if ($startTime->lt($endTime)) {
                        $deliveryTimeMinutes = $startTime->diffInMinutes($endTime);
                    }
                }
                
                if ($deliveryTimeMinutes > 0) {
                    $totalMinutes += $deliveryTimeMinutes;
                }

                $orderWiseDetails[] = [
                    'order_id' => $order->id,
                    'order_reference' => $order->orders_id ?? ('Order #' . $order->id),
                    'order_amount' => round((float) ($order->final_total ?? $order->total ?? 0), 2),
                    'payment_method' => $order->payment_method,
                    'cash_collected' => round($orderCod, 2),
                    'earning' => round($orderNetEarning, 2),
                    'order_pay' => round($orderBonus, 2), // Simplified for now
                    'order_picked_at' => $order->order_picked_at 
                        ? $order->order_picked_at->timezone('Asia/Kolkata')->format('Y-m-d H:i:s')
                        : null,
                    'order_completed_at' => $order->delivery_completed_at 
                        ? $order->delivery_completed_at->timezone('Asia/Kolkata')->format('Y-m-d H:i:s')
                        : null,
                    'delivery_time_minutes' => $deliveryTimeMinutes,
                    'customer_name' => $order->user->name ?? null,
                    'customer_mobile' => $order->user->mobile ?? null,
                ];
            }

        $workingHours = $this->formatWorkingHours($totalMinutes);

        return [
            'date' => $date->format('Y-m-d'),
            'date_label' => $date->format('M j, Y'),
            'day' => $date->format('D'),
            'earning' => round($netEarning, 2),
            'cod_collected' => round($dayCod, 2),
            'credit' => round($dayBonus, 2),
            'debit' => 0, // Simplified
            'orders' => $orders,
            'trips' => $trips,
            'working_hours' => $workingHours,
            'working_hours_minutes' => $totalMinutes, // For total calculation
            'first_order_completed_at' => $firstOrderCompletedAt,
            'last_order_completed_at' => $lastOrderCompletedAt,
            'order_details' => $orderWiseDetails // Order-wise earning data
        ];
    }

    /**
     * Format working hours from minutes
     */
    private function formatWorkingHours($totalMinutes)
    {
        if ($totalMinutes <= 0) {
            return "0 min";
        }

        $hoursValue = intval($totalMinutes / 60);
        $minutesValue = $totalMinutes % 60;
        
        if ($hoursValue > 0 && $minutesValue > 0) {
            return $hoursValue . "hr " . $minutesValue . " min";
        } elseif ($hoursValue > 0) {
            return $hoursValue . "hr";
        } else {
            return $minutesValue . " min";
        }
    }

     /**
     * Get detailed earnings list for a specific date - order wise breakdown
     * 
     * @OA\Get(
     *     path="/api/delivery-boy/dashboard/earnings-details",
     *     tags={"Delivery Boy - Dashboard"},
     *     summary="Get detailed earnings list order-wise for a specific date",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="date",
     *         in="query",
     *         description="Specific date (YYYY-MM-DD). Defaults to today if not provided",
     *         @OA\Schema(type="string", format="date", example="2025-12-02")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Earnings details retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Earnings details retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="date", type="string", example="2025-12-02"),
     *                 @OA\Property(property="date_label", type="string", example="Dec 2, 2025"),
     *                 @OA\Property(property="total_earning", type="number", example=1250.50),
     *                 @OA\Property(property="total_orders", type="integer", example=15),
     *                 @OA\Property(property="orders", type="array", @OA\Items(
     *                     @OA\Property(property="order_id", type="integer", example=123),
     *                     @OA\Property(property="order_reference", type="string", example="Order #123"),
     *                     @OA\Property(property="order_amount", type="number", example=500.00),
     *                     @OA\Property(property="payment_method", type="string", example="cod"),
     *                     @OA\Property(property="cash_collected", type="number", example=500.00),
     *                     @OA\Property(property="earning", type="number", example=50.00),
     *                     @OA\Property(property="order_pay", type="number", example=45.00),
     *                     @OA\Property(property="surge_pay", type="number", example=0.00),
     *                     @OA\Property(property="other_earning", type="number", example=5.00),
     *                     @OA\Property(property="order_picked_at", type="string", example="2025-12-02 10:30:00"),
     *                     @OA\Property(property="order_completed_at", type="string", example="2025-12-02 11:15:00"),
     *                     @OA\Property(property="delivery_time_minutes", type="integer", example=45),
     *                     @OA\Property(property="customer_name", type="string", example="John Doe"),
     *                     @OA\Property(property="store_name", type="string", example="ABC Store"),
     *                     @OA\Property(property="address", type="string", example="123 Main St, City")
     *                 ))
     *             )
     *         )
     *     )
     * )
     */
    public function getEarningsDetails(Request $request)
    {
        try {
            $user = auth('api')->user();
            $deliveryBoy = $user->deliveryBoy;

            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found");
            }

            // Get date from request or use current date
            if ($request->filled('date')) {
                $targetDate = Carbon::parse($request->input('date'))->timezone('Asia/Kolkata');
            } else {
                $targetDate = Carbon::now('Asia/Kolkata');
            }

            $startOfDay = $targetDate->copy()->startOfDay();
            $endOfDay = $targetDate->copy()->endOfDay();

            // Get all delivered orders for this date
            $orders = Order::where('delivery_boy_id', $deliveryBoy->id)
                ->where('active_status', OrderStatusList::$delivered)
                ->whereNotNull('delivery_completed_at')
                ->whereBetween('delivery_completed_at', [$startOfDay, $endOfDay])
                ->with(['user', 'items.seller'])
                ->orderBy('delivery_completed_at', 'desc')
                ->get();

            // Get all transactions for these orders
            $orderIds = $orders->pluck('id')->toArray();
            $transactions = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->whereIn('order_id', $orderIds)
                ->where('status', DeliveryBoyTransaction::$statusSuccess)
                ->get()
                ->groupBy('order_id');

            $orderDetails = [];
            $totalEarning = 0;

            foreach ($orders as $order) {
                $orderTransactions = $transactions->get($order->id, collect());
                
                // Calculate earnings breakdown (only type = bonus)
                $orderBonus = 0;
                $orderCod = 0;

                foreach ($orderTransactions as $transaction) {
                    if ($transaction->type === 'bonus') {
                        $orderBonus += (float) $transaction->amount;
                    } elseif ($transaction->type === 'COD') {
                        $orderCod += (float) $transaction->amount;
                    }
                }

                $netEarning = $orderBonus;
                $totalEarning += $netEarning;

                // Use delivery_duration_minutes from DB if available, otherwise fallback to calculation
                $deliveryTimeMinutes = $order->delivery_duration_minutes;
                if ($deliveryTimeMinutes === null && $order->delivery_boy_assigned_at && $order->delivery_completed_at) {
                    $startTime = $order->delivery_boy_assigned_at;
                    $endTime = $order->delivery_completed_at;
                    if ($startTime->lt($endTime)) {
                        $deliveryTimeMinutes = $startTime->diffInMinutes($endTime);
                    }
                }

                // Get store name from order items (first item's seller or combine all unique store names)
                $storeName = null;
                if ($order->items && $order->items->count() > 0) {
                    $storeNames = $order->items->map(function($item) {
                        return $item->seller->store_name ?? null;
                    })->filter()->unique()->values();
                    
                    if ($storeNames->count() > 0) {
                        $storeName = $storeNames->count() === 1 
                            ? $storeNames->first() 
                            : $storeNames->join(', ');
                    }
                }

                // Get delivery address
                $address = $order->delivery_address ?? $order->address ?? null;

                $orderDetails[] = [
                    'order_id' => $order->id,
                    'order_reference' => $order->orders_id ?? ('Order #' . $order->id),
                    'order_amount' => round((float) ($order->final_total ?? $order->total ?? 0), 2),
                    'payment_method' => $order->payment_method,
                    'cash_collected' => round($orderCod, 2),
                    'earning' => round($netEarning, 2),
                    'order_pay' => round($orderBonus, 2),
                    'order_picked_at' => $order->order_picked_at 
                        ? $order->order_picked_at->timezone('Asia/Kolkata')->format('Y-m-d H:i:s')
                        : null,
                    'order_completed_at' => $order->delivery_completed_at 
                        ? $order->delivery_completed_at->timezone('Asia/Kolkata')->format('Y-m-d H:i:s')
                        : null,
                    'delivery_time_minutes' => $deliveryTimeMinutes,
                    'customer_name' => $order->user->name ?? null,
                    'store_name' => $storeName,
                    'address' => $address,
                ];
            }

            $data = [
                'date' => $targetDate->format('Y-m-d'),
                'date_label' => $targetDate->format('M j, Y'),
                'day' => $targetDate->format('D'),
                'total_earning' => round($totalEarning, 2),
                'total_orders' => count($orderDetails),
                'orders' => $orderDetails
            ];

            return CommonHelper::responseSuccessWithData("Earnings details retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error("Error in getEarningsDetails: " . $e->getMessage());
            return CommonHelper::responseError("Error: " . $e->getMessage());
        }
    }
}

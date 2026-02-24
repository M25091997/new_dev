<?php

namespace App\Http\Controllers\API\Deliveryboy;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\DeliveryBoy;
use App\Models\DeliveryBoyTransaction;
use App\Models\DeliveryBoyTrip;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusList;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DeliveryBoyTripController extends Controller
{
    private string $timezone;

    private const DEFAULT_FILTER = 'all_trips';

    private const AVAILABLE_FILTERS = [
        'all_trips' => 'All Trips',
        'multi_order' => 'Multi Order',
        'multi_pickup' => 'Multi Pickup',
        'all_disputes' => 'All Disputes',
        'denials' => 'Denials',
        'cancellations' => 'Cancellations',
        'food_not_delivered' => 'Food Not Delivered',
        'order_spilled' => 'Order Spilled',
    ];

    public function __construct()
    {
        $this->timezone = config('app.timezone', 'UTC');
    }

    /**
     * Get delivery boy trip summary for daily, weekly and monthly tabs.
     */
    public function summary(Request $request)
    {
        $deliveryBoy = $this->resolveDeliveryBoy();
        if (!$deliveryBoy) {
            return CommonHelper::responseError('Delivery boy profile not found');
        }

        $limit = (int) $request->input('limit', 7);
        $offset = (int) $request->input('offset', 0);
        $limit = max(1, min(31, $limit));
        $offset = max(0, $offset);

        $referenceDate = $request->filled('date')
            ? Carbon::parse($request->input('date'), $this->timezone)->startOfDay()
            : Carbon::today($this->timezone);

        $dailyItems = $this->buildDailySummaryItems($deliveryBoy, $referenceDate, $limit, $offset);
        $weeklyItems = $this->buildWeeklySummaryItems($deliveryBoy, $referenceDate, $limit, $offset);
        $monthlyItems = $this->buildMonthlySummaryItems($deliveryBoy, $referenceDate, $limit, $offset);

        return CommonHelper::responseSuccessWithData('Trip summary retrieved successfully', [
            'timezone' => $this->timezone,
            'meta' => [
                'reference_date' => $referenceDate->format('Y-m-d'),
                'limit' => $limit,
                'offset' => $offset,
            ],
            'daily' => [
                'items' => $dailyItems->values(),
            ],
            'weekly' => [
                'items' => $weeklyItems,
            ],
            'monthly' => [
                'items' => $monthlyItems,
            ],
        ]);
    }

    /**
     * Fetch trips for a specific date with pagination.
     */
    public function dailyTrips(Request $request)
    {
        $deliveryBoy = $this->resolveDeliveryBoy();
        if (!$deliveryBoy) {
            return CommonHelper::responseError('Delivery boy profile not found');
        }

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'limit' => ['required', 'integer', 'min:1', 'max:100'],
            'offset' => ['required', 'integer', 'min:0'],
        ]);

        $date = Carbon::parse($validated['date'], $this->timezone)->startOfDay();
        $limit = (int) $validated['limit'];
        $offset = (int) $validated['offset'];

        $rangeStart = $date->copy()->startOfDay();
        $rangeEnd = $date->copy()->endOfDay();

        $result = $this->getTripsForRange($deliveryBoy, $rangeStart, $rangeEnd, $limit, $offset);
        $summary = $result['summary'];
        $summary['total_trips_all_time'] = $this->totalTripsOverall($deliveryBoy);

        return CommonHelper::responseSuccessWithData('Daily trips retrieved successfully', [
            'date' => $date->format('Y-m-d'),
            'label' => $date->format('d M, Y'),
            'summary' => $summary,
            'pagination' => $result['pagination'],
            'trips' => $result['items'],
        ]);
    }

    /**
     * Fetch trips between start and end dates with pagination.
     */
    public function weeklyTrips(Request $request)
    {
        $deliveryBoy = $this->resolveDeliveryBoy();
        if (!$deliveryBoy) {
            return CommonHelper::responseError('Delivery boy profile not found');
        }

        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date'],
            'limit' => ['required', 'integer', 'min:1', 'max:100'],
            'offset' => ['required', 'integer', 'min:0'],
        ]);

        $startDate = Carbon::parse($validated['start_date'], $this->timezone)->startOfDay();
        $endDate = Carbon::parse($validated['end_date'], $this->timezone)->endOfDay();

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $limit = (int) $validated['limit'];
        $offset = (int) $validated['offset'];

        $result = $this->getTripsForRange($deliveryBoy, $startDate, $endDate, $limit, $offset);
        $summary = $result['summary'];
        $summary['total_trips_all_time'] = $this->totalTripsOverall($deliveryBoy);

        return CommonHelper::responseSuccessWithData('Weekly trips retrieved successfully', [
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'summary' => $summary,
            'pagination' => $result['pagination'],
            'trips' => $result['items'],
        ]);
    }

    /**
     * Fetch trips for a given month with pagination.
     */
    public function monthlyTrips(Request $request)
    {
        $deliveryBoy = $this->resolveDeliveryBoy();
        if (!$deliveryBoy) {
            return CommonHelper::responseError('Delivery boy profile not found');
        }

        $validated = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'limit' => ['required', 'integer', 'min:1', 'max:100'],
            'offset' => ['required', 'integer', 'min:0'],
        ]);

        $monthDate = Carbon::createFromFormat('Y-m', $validated['month'], $this->timezone)->startOfMonth();
        $limit = (int) $validated['limit'];
        $offset = (int) $validated['offset'];

        $rangeStart = $monthDate->copy()->startOfMonth();
        $rangeEnd = $monthDate->copy()->endOfMonth();

        $result = $this->getTripsForRange($deliveryBoy, $rangeStart, $rangeEnd, $limit, $offset);
        $summary = $result['summary'];
        $summary['total_trips_all_time'] = $this->totalTripsOverall($deliveryBoy);

        return CommonHelper::responseSuccessWithData('Monthly trips retrieved successfully', [
            'month' => $monthDate->format('Y-m'),
            'label' => $monthDate->format('F Y'),
            'summary' => $summary,
            'pagination' => $result['pagination'],
            'trips' => $result['items'],
        ]);
    }

    /**
     * List trip history grouped by date for the selected period.
     */
    public function history(Request $request)
    {
        $deliveryBoy = $this->resolveDeliveryBoy();
        if (!$deliveryBoy) {
            return CommonHelper::responseError('Delivery boy profile not found');
        }

        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['daily', 'weekly', 'monthly'])],
            'date' => ['nullable', 'date'],
            'filter' => ['nullable', Rule::in(array_keys(self::AVAILABLE_FILTERS))],
        ]);

        $period = $validated['period'] ?? 'daily';
        $filter = $validated['filter'] ?? self::DEFAULT_FILTER;

        $referenceDate = isset($validated['date'])
            ? Carbon::parse($validated['date'], $this->timezone)
            : Carbon::today($this->timezone);

        [$startDate, $endDate] = $this->resolveRange($period, $referenceDate);

        $trips = $this->collectTripsForRange($deliveryBoy, $startDate, $endDate, $filter);

        $grouped = $trips->groupBy(function (array $trip) {
            return Carbon::parse($trip['service_date'], $this->timezone)->format('Y-m-d');
        })->sortKeysDesc();

        $sections = $grouped->map(function (Collection $items, string $rawDate) {
            $displayDate = Carbon::parse($rawDate, $this->timezone)->format('d M, Y');

            return [
                'date' => $rawDate,
                'label' => $displayDate,
                'total_earning' => round($items->sum('total_earning'), 2),
                'cash_collected' => round($items->sum('cash_collected'), 2),
                'trips' => $items->map(function (array $trip) {
                    return [
                        'id' => $trip['id'],
                        'resource_type' => $trip['resource_type'],
                        'resource_id' => $trip['resource_id'],
                        'order_reference' => $trip['order_reference'],
                        'title' => $trip['title'],
                        'time' => $trip['display_time'],
                        'total_earning' => $trip['total_earning'],
                        'cash_collected' => $trip['cash_collected'],
                        'trip_type' => $trip['trip_type'],
                        'badge' => $trip['badge'],
                        'metadata' => $trip['metadata'],
                    ];
                })->values(),
            ];
        })->values();

        $response = [
            'period' => [
                'key' => $period,
                'label' => ucfirst($period),
                'start_date' => $startDate->format('Y-m-d'),
                'end_date' => $endDate->format('Y-m-d'),
            ],
            'filter' => [
                'selected' => $filter,
                'options' => collect(self::AVAILABLE_FILTERS)->map(function (string $label, string $key) use ($filter) {
                    return [
                        'key' => $key,
                        'label' => $label,
                        'selected' => $key === $filter,
                    ];
                })->values(),
            ],
            'summary' => [
                'total_trips' => $trips->count(),
                'total_earning' => round($trips->sum('total_earning'), 2),
                'cash_collected' => round($trips->sum('cash_collected'), 2),
            ],
            'sections' => $sections,
        ];

        return CommonHelper::responseSuccessWithData('Trip history retrieved successfully', $response);
    }

    /**
     * Fetch detailed information for a specific trip card.
     */
    public function detail(Request $request)
    {
        $deliveryBoy = $this->resolveDeliveryBoy();
        if (!$deliveryBoy) {
            return CommonHelper::responseError('Delivery boy profile not found');
        }

        $validated = $request->validate([
            'trip_id' => ['required', 'integer'],
        ]);

        $tripId = $validated['trip_id'];

        // Fetch trip with complete order details
        $trip = DeliveryBoyTrip::with([
            'order.items.seller',
            'order.user',
            'order.deliveryBoy',
            'order.items.productVariant.product'
        ])
            ->where('delivery_boy_id', $deliveryBoy->id)
            ->where('id', $tripId)
            ->first();

        if (!$trip) {
            return CommonHelper::responseError('Trip not found');
        }

        // Build complete detail from trip and order data
        $detail = $this->buildDetailFromTrip($trip, $deliveryBoy);

        return CommonHelper::responseSuccessWithData('Trip details retrieved successfully', $detail);
    }

    /**
     * Resolve authenticated delivery boy.
     */
    private function resolveDeliveryBoy(): ?DeliveryBoy
    {
        $user = auth('api')->user();
        return $user ? $user->deliveryBoy : null;
    }

    /**
     * Determine time range for requested period.
     */
    private function resolveRange(string $period, Carbon $referenceDate): array
    {
        return match ($period) {
            'weekly' => [
                $referenceDate->copy()->startOfWeek(),
                $referenceDate->copy()->endOfWeek(),
            ],
            'monthly' => [
                $referenceDate->copy()->startOfMonth(),
                $referenceDate->copy()->endOfMonth(),
            ],
            default => [
                $referenceDate->copy()->startOfDay(),
                $referenceDate->copy()->endOfDay(),
            ],
        };
    }

    /**
     * Build roll-up summary for the supplied range.
     */
    private function buildSummary(DeliveryBoy $deliveryBoy, Carbon $start, Carbon $end, ?Collection $trips = null): array
    {
        $summaryTrips = $trips ?? $this->collectTripsForRange($deliveryBoy, $start->copy(), $end->copy(), self::DEFAULT_FILTER);

        return [
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'total_trips' => $summaryTrips->count(),
            'total_earning' => round($summaryTrips->sum(function ($trip) {
                return (float) ($trip['total_earning'] ?? 0);
            }), 2),
            'order_pay' => round($summaryTrips->sum(function ($trip) {
                return (float) ($trip['order_pay'] ?? 0);
            }), 2),
            'surge_pay' => round($summaryTrips->sum(function ($trip) {
                return (float) ($trip['surge_pay'] ?? 0);
            }), 2),
            'other_earning' => round($summaryTrips->sum(function ($trip) {
                return (float) ($trip['other_earning'] ?? 0);
            }), 2),
            'cash_collected' => round($summaryTrips->sum(function ($trip) {
                return (float) ($trip['cash_collected'] ?? 0);
            }), 2),
        ];
    }

    /**
     * Build paginated list of daily summaries.
     */
    private function buildDailySummaryItems(DeliveryBoy $deliveryBoy, Carbon $referenceDate, int $limit, int $offset): Collection
    {
        $rangeEnd = $referenceDate->copy()->endOfDay();
        $rangeStart = $referenceDate->copy()->subDays($offset + $limit - 1)->startOfDay();

        $dailyData = $this->aggregateTripDays($deliveryBoy, $rangeStart, $rangeEnd)
            ->sortByDesc('date')
            ->values();

        return $dailyData->slice($offset, $limit)->values();
    }

    /**
     * Build weekly summary array, each item containing daily breakdown.
     */
    private function buildWeeklySummaryItems(DeliveryBoy $deliveryBoy, Carbon $referenceDate, int $limit, int $offset): array
    {
        $items = [];

        for ($i = $offset; $i < $offset + $limit; $i++) {
            $weekReference = $referenceDate->copy()->subWeeks($i);
            $weekStart = $weekReference->copy()->startOfWeek();
            $weekEnd = $weekReference->copy()->endOfWeek();

            $dayData = $this->aggregateTripDays($deliveryBoy, $weekStart, $weekEnd)
                ->sortByDesc('date')
                ->values();

            $totalEarning = round($dayData->sum(function ($day) {
                return $day['total_earning'] ?? 0;
            }), 2);
            $orderPay = round($dayData->sum(function ($day) {
                return $day['order_pay'] ?? 0;
            }), 2);
            $surgePay = round($dayData->sum(function ($day) {
                return $day['surge_pay'] ?? 0;
            }), 2);
            $otherEarning = round($dayData->sum(function ($day) {
                return $day['other_earning'] ?? 0;
            }), 2);
            $cashCollected = round($dayData->sum(function ($day) {
                return $day['cash_collected'] ?? 0;
            }), 2);
            $tripCount = $dayData->sum(function ($day) {
                return $day['trips'] ?? 0;
            });

            $items[] = [
                'week_start' => $weekStart->format('Y-m-d'),
                'week_end' => $weekEnd->format('Y-m-d'),
                'label' => $weekStart->format('d M') . ' - ' . $weekEnd->format('d M, Y'),
                'total_earning' => $totalEarning,
                'order_pay' => $orderPay,
                'surge_pay' => $surgePay,
                'other_earning' => $otherEarning,
                'cash_collected' => $cashCollected,
                'trips' => $tripCount,
                'days' => $dayData,
            ];
        }

        return $items;
    }

    /**
     * Build monthly summary array, each item containing daily breakdown.
     */
    private function buildMonthlySummaryItems(DeliveryBoy $deliveryBoy, Carbon $referenceDate, int $limit, int $offset): array
    {
        $items = [];

        for ($i = $offset; $i < $offset + $limit; $i++) {
            $monthReference = $referenceDate->copy()->subMonths($i);
            $monthStart = $monthReference->copy()->startOfMonth();
            $monthEnd = $monthReference->copy()->endOfMonth();

            $dayData = $this->aggregateTripDays($deliveryBoy, $monthStart, $monthEnd)
                ->sortByDesc('date')
                ->values();

            $totalEarning = round($dayData->sum(function ($day) {
                return $day['total_earning'] ?? 0;
            }), 2);
            $orderPay = round($dayData->sum(function ($day) {
                return $day['order_pay'] ?? 0;
            }), 2);
            $surgePay = round($dayData->sum(function ($day) {
                return $day['surge_pay'] ?? 0;
            }), 2);
            $otherEarning = round($dayData->sum(function ($day) {
                return $day['other_earning'] ?? 0;
            }), 2);
            $cashCollected = round($dayData->sum(function ($day) {
                return $day['cash_collected'] ?? 0;
            }), 2);
            $tripCount = $dayData->sum(function ($day) {
                return $day['trips'] ?? 0;
            });

            $items[] = [
                'month' => $monthStart->format('Y-m'),
                'label' => $monthStart->format('M Y'),
                'total_earning' => $totalEarning,
                'order_pay' => $orderPay,
                'surge_pay' => $surgePay,
                'other_earning' => $otherEarning,
                'cash_collected' => $cashCollected,
                'trips' => $tripCount,
                'days' => $dayData,
            ];
        }

        return $items;
    }

    /**
     * Collect and paginate trip entries for a given range.
     */
    private function getTripsForRange(DeliveryBoy $deliveryBoy, Carbon $start, Carbon $end, int $limit, int $offset): array
    {
        $allTrips = $this->sortTripsCollection(
            $this->collectTripsForRange($deliveryBoy, $start->copy(), $end->copy(), self::DEFAULT_FILTER)
        );

        $total = $allTrips->count();
        $slice = $allTrips->slice($offset, $limit)->values();
        $items = $slice->map(function ($trip) {
            return $trip;
        })->toArray();

        return [
            'items' => $items,
            'summary' => $this->buildSummary($deliveryBoy, $start->copy(), $end->copy(), $allTrips),
            'pagination' => [
                'limit' => $limit,
                'offset' => $offset,
                'count' => count($items),
                'total' => $total,
                'next_offset' => ($offset + $limit) < $total ? $offset + $limit : null,
            ],
        ];
    }

    /**
     * Sort trips by service date and time (most recent first).
     */
    private function sortTripsCollection(Collection $trips): Collection
    {
        return $trips->sortByDesc(function (array $trip) {
            return $this->tripSortKey($trip);
        })->values();
    }

    private function tripSortKey(array $trip): int
    {
        $date = $trip['service_date'] ?? null;
        if (!$date) {
            return PHP_INT_MIN;
        }

        $time = $trip['display_time'] ?? null;
        $dateTimeString = trim($date . ' ' . ($time ?? '00:00'));

        try {
            return Carbon::parse($dateTimeString, $this->timezone)->timestamp;
        } catch (\Exception $e) {
            try {
                return Carbon::parse($date, $this->timezone)->startOfDay()->timestamp;
            } catch (\Exception $ignored) {
                return PHP_INT_MIN;
            }
        }
    }

    /**
     * Get total delivered trips for the delivery boy across all time.
     */
    private function totalTripsOverall(DeliveryBoy $deliveryBoy): int
    {
        $tripCount = DeliveryBoyTrip::where('delivery_boy_id', $deliveryBoy->id)->count();
        $orderCount = Order::where('delivery_boy_id', $deliveryBoy->id)
            ->where('active_status', OrderStatusList::$delivered)
            ->count();

        return max($tripCount, $orderCount);
    }

    /**
     * Aggregate trip data by individual service date within a range.
     */
    private function aggregateTripDays(DeliveryBoy $deliveryBoy, Carbon $start, Carbon $end): Collection
    {
        $trips = $this->collectTripsForRange($deliveryBoy, $start, $end, self::DEFAULT_FILTER);
        $aggregated = [];

        foreach ($trips as $trip) {
            $date = $trip['service_date'] ?? null;
            if (!$date) {
                continue;
            }

            if (!isset($aggregated[$date])) {
                $dateCarbon = Carbon::parse($date, $this->timezone);
                $aggregated[$date] = [
                    'date' => $date,
                    'label' => $dateCarbon->format('d M, Y'),
                    'total_earning' => 0.0,
                    'order_pay' => 0.0,
                    'surge_pay' => 0.0,
                    'other_earning' => 0.0,
                    'cash_collected' => 0.0,
                    'trips' => 0,
                ];
            }

            $aggregated[$date]['total_earning'] += (float) ($trip['total_earning'] ?? 0);
            $aggregated[$date]['order_pay'] += (float) ($trip['order_pay'] ?? 0);
            $aggregated[$date]['surge_pay'] += (float) ($trip['surge_pay'] ?? 0);
            $aggregated[$date]['other_earning'] += (float) ($trip['other_earning'] ?? 0);
            $aggregated[$date]['cash_collected'] += (float) ($trip['cash_collected'] ?? 0);
            $aggregated[$date]['trips'] += 1;
        }

        return collect($aggregated)->map(function (array $item) {
            $item['total_earning'] = round($item['total_earning'], 2);
            $item['order_pay'] = round($item['order_pay'], 2);
            $item['surge_pay'] = round($item['surge_pay'], 2);
            $item['other_earning'] = round($item['other_earning'], 2);
            $item['cash_collected'] = round($item['cash_collected'], 2);
            return $item;
        })->sortByDesc('date');
    }

    /**
     * Collect trip rows for the given range, reading from the delivery_boy_trips table as primary source.
     */
    private function collectTripsForRange(DeliveryBoy $deliveryBoy, Carbon $start, Carbon $end, string $filter): Collection
    {
        // Primary source: delivery_boy_trips table
        $tripQuery = DeliveryBoyTrip::with(['order.items.seller', 'order.user', 'order.deliveryBoy'])
            ->where('delivery_boy_id', $deliveryBoy->id)
            ->whereBetween('service_date', [$start->toDateString(), $end->toDateString()]);

        $tripQuery = $this->applyFilter($tripQuery, $filter);

        $tripRecords = $tripQuery->orderByDesc('service_date')
            ->orderByDesc('started_at')
            ->get();

        // Always return trips from delivery_boy_trips table, even if empty
        return $tripRecords->map(function (DeliveryBoyTrip $trip) {
            return $this->mapTripRecord($trip);
        });
    }

    /**
     * Apply filter to trip query builder.
     */
    private function applyFilter($query, string $filter)
    {
        return match ($filter) {
            'multi_order' => $query->where('trip_type', 'multi_order'),
            'multi_pickup' => $query->where('trip_type', 'multi_pickup'),
            'denials' => $query->where('trip_type', 'denial'),
            'cancellations' => $query->where('trip_type', 'cancellation'),
            'food_not_delivered' => $query->where('trip_type', 'food_not_delivered'),
            'order_spilled' => $query->where('trip_type', 'order_spilled'),
            'all_disputes' => $query->whereIn('trip_type', [
                'denial',
                'cancellation',
                'food_not_delivered',
                'order_spilled',
                'dispute',
            ]),
            default => $query,
        };
    }

    /**
     * Map DeliveryBoyTrip model to response row.
     */
    private function mapTripRecord(DeliveryBoyTrip $trip): array
    {
        $orderReference = $trip->trip_reference ?? optional($trip->order)->orders_id ?? 'Trip #' . $trip->id;
        $title = $this->resolveRestaurantName($trip->order ? $trip->order->items : collect(), data_get($trip->metadata, 'seller.name'));
        $startTime = $trip->started_at ?? optional($trip->order)->delivery_boy_assigned_at ?? optional($trip->order)->created_at;
        $displayTime = $startTime ? $startTime->copy()->setTimezone($this->timezone)->format('g:i a') : null;

        return [
            'id' => 'trip-' . $trip->id,
            'resource_type' => 'trip',
            'resource_id' => $trip->id,
            'order_id' => $trip->order_id,
            'order_reference' => $orderReference,
            'service_date' => ($trip->service_date instanceof Carbon ? $trip->service_date : Carbon::parse($trip->service_date))->format('Y-m-d'),
            'title' => $title,
            'display_time' => $displayTime,
            'trip_type' => $trip->trip_type,
            'badge' => $this->resolveBadge($trip->trip_type, $trip->metadata),
            'total_earning' => round((float) $trip->total_earning, 2),
            'order_pay' => round((float) $trip->order_pay, 2),
            'surge_pay' => round((float) $trip->surge_pay, 2),
            'other_earning' => round((float) $trip->other_earning, 2),
            'cash_collected' => round((float) $trip->cash_collected, 2),
            'metadata' => $trip->metadata ?? [],
        ];
    }

    /**
     * Collect trips using delivered orders when trip table lacks records.
     */
    private function collectTripsFromOrders(DeliveryBoy $deliveryBoy, Carbon $start, Carbon $end, string $filter): Collection
    {
        $orderQuery = Order::with(['items.seller', 'user'])
            ->where('delivery_boy_id', $deliveryBoy->id)
            ->where('active_status', OrderStatusList::$delivered)
            ->whereBetween(DB::raw('COALESCE(delivery_completed_at, updated_at)'), [$start, $end]);

        if ($filter === 'multi_order') {
            $orderQuery->whereNotNull('parent_order_id');
        }

        $orders = $orderQuery->orderByDesc(DB::raw('COALESCE(delivery_completed_at, updated_at)'))
            ->get();

        if ($orders->isEmpty()) {
            return collect();
        }

        $transactionMap = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
            ->whereIn('order_id', $orders->pluck('id'))
            ->where('status', $this->transactionStatusSuccess())
            ->get()
            ->groupBy('order_id');

        return $orders->map(function (Order $order) use ($transactionMap) {
            $transactions = $transactionMap->get($order->id, collect());
            $earnings = $this->buildEarningBreakup($transactions);

            $serviceDate = ($order->delivery_completed_at ?? $order->updated_at ?? $order->created_at)
                ->copy()->setTimezone($this->timezone);

            $startTime = $order->delivery_boy_assigned_at ?? $order->order_picked_at ?? $order->created_at;

            $title = $this->resolveRestaurantName($order->items);

            $tripType = $order->parent_order_id ? 'multi_order' : 'single';

            $cashCollected = strtolower((string) $order->payment_method) === 'cod'
                ? (float) ($order->final_total ?? $order->total ?? 0)
                : 0;

            return [
                'id' => 'order-' . $order->id,
                'resource_type' => 'order',
                'resource_id' => $order->id,
                'order_id' => $order->id,
                'order_reference' => $order->orders_id ?? ('Order #' . $order->id),
                'service_date' => $serviceDate->format('Y-m-d'),
                'title' => $title,
                'display_time' => $startTime ? Carbon::parse($startTime, $this->timezone)->format('g:i a') : null,
                'trip_type' => $tripType,
                'badge' => $this->resolveBadge($tripType),
                'total_earning' => round($earnings['total'], 2),
                'order_pay' => round($earnings['order_pay'], 2),
                'surge_pay' => round($earnings['surge_pay'], 2),
                'other_earning' => round($earnings['other'], 2),
                'cash_collected' => round($cashCollected, 2),
                'metadata' => [
                    'fallback' => true,
                ],
            ];
        });
    }

    /**
     * Build earning breakup from order transactions.
     */
    private function buildEarningBreakup(Collection $transactions): array
    {
        if ($transactions->isEmpty()) {
            return [
                'order_pay' => 0.0,
                'surge_pay' => 0.0,
                'other' => 0.0,
                'debit' => 0.0,
                'total' => 0.0,
            ];
        }

        $orderPay = 0;
        $surgePay = 0;
        $other = 0;
        $debit = 0;

        $debitType = strtolower($this->getTransactionProperty('typeDebit', 'debit'));
        $creditType = strtolower($this->getTransactionProperty('typeCredit', 'credit'));

        foreach ($transactions as $txn) {
            $amount = (float) $txn->amount;
            $transactionType = strtolower((string) $txn->transaction_type);
            if ($transactionType === $debitType) {
                $debit += $amount;
                continue;
            }

            $category = strtolower((string) $txn->transaction_category);
            $message = strtolower((string) $txn->message);
            $metadata = $txn->metadata ?? [];
            $component = strtolower((string) data_get($metadata, 'component'));
            $type = strtolower((string) data_get($metadata, 'type'));

            if ($category === 'bonus' || $category === 'payout' || $transactionType === $creditType) {
                $orderPay += $amount;
            } elseif (str_contains($component, 'surge')
                || str_contains($type, 'surge')
                || str_contains($message, 'surge')) {
                $surgePay += $amount;
            } elseif ($category === 'adjustment') {
                $other += $amount;
            } else {
                $orderPay += $amount;
            }
        }

        $total = max(0, ($orderPay + $surgePay + $other) - $debit);

        return [
            'order_pay' => $orderPay,
            'surge_pay' => $surgePay,
            'other' => $other,
            'debit' => $debit,
            'total' => $total,
        ];
    }

    /**
     * Compose trip detail response from stored trip record with complete order details.
     */
    private function buildDetailFromTrip(DeliveryBoyTrip $trip, DeliveryBoy $deliveryBoy): array
    {
        $order = $trip->order;
        $base = $this->mapTripRecord($trip);

        // Build pickup section with trip and order data
        $pickup = $this->buildPickupSection($order, $trip->metadata, $trip);

        // Build drop section with trip and order data
        $drop = $this->buildDropSection($order, $deliveryBoy, $trip->metadata, $trip);

        // Build order block with complete order details
        $orderBlock = $this->buildOrderBlock($order, $base['order_pay'], $base['surge_pay'], $base['other_earning'], $base['total_earning']);
        
        // Add trip-specific information to order block
        $orderBlock['trip_id'] = $trip->id;
        $orderBlock['trip_reference'] = $trip->trip_reference;
        $orderBlock['trip_type'] = $trip->trip_type;
        $orderBlock['status'] = $trip->status;
        $orderBlock['service_date'] = $trip->service_date instanceof Carbon 
            ? $trip->service_date->format('Y-m-d') 
            : Carbon::parse($trip->service_date)->format('Y-m-d');
        
        // Add order items details if available
        if ($order && $order->items) {
            $orderBlock['items'] = $order->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'product_name' => $item->product_name,
                    'variant_name' => $item->variant_name,
                    'quantity' => $item->quantity,
                    'price' => round((float) $item->price, 2),
                    'sub_total' => round((float) $item->sub_total, 2),
                    'seller' => $item->seller ? [
                        'id' => $item->seller->id,
                        'name' => $item->seller->name,
                        'store_name' => $item->seller->store_name ?? $item->seller->name,
                    ] : null,
                ];
            });
        }

        // Add customer details if available
        if ($order && $order->user) {
            $orderBlock['customer'] = [
                'id' => $order->user->id,
                'name' => $order->user->name,
                'mobile' => $order->user->mobile,
                'email' => $order->user->email,
            ];
        }

        $orders = [$orderBlock];

        $tag = data_get($trip->metadata, 'tag') ?? $this->resolveBadge($trip->trip_type, $trip->metadata);

        $detail = $this->composeDetailPayload(
            $tag,
            $base['total_earning'],
            $base['order_pay'],
            $base['surge_pay'],
            $base['other_earning'],
            $orders,
            $pickup,
            $drop
        );

        // Add trip-specific metadata
        $detail['trip'] = [
            'id' => $trip->id,
            'trip_reference' => $trip->trip_reference,
            'trip_type' => $trip->trip_type,
            'status' => $trip->status,
            'service_date' => $trip->service_date instanceof Carbon 
                ? $trip->service_date->format('Y-m-d') 
                : Carbon::parse($trip->service_date)->format('Y-m-d'),
            'started_at' => $this->formatTime($trip->started_at),
            'picked_at' => $this->formatTime($trip->picked_at),
            'delivered_at' => $this->formatTime($trip->delivered_at),
            'distance_pickup_km' => $trip->distance_pickup_km ? round((float) $trip->distance_pickup_km, 2) : null,
            'distance_drop_km' => $trip->distance_drop_km ? round((float) $trip->distance_drop_km, 2) : null,
            'total_distance_km' => $trip->total_distance_km ? round((float) $trip->total_distance_km, 2) : null,
            'cash_collected' => round((float) $trip->cash_collected, 2),
        ];

        return $detail;
    }

    /**
     * Compose trip detail response from order model.
     */
    private function buildDetailFromOrder(Order $order, DeliveryBoy $deliveryBoy): array
    {
        $transactions = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
            ->where('order_id', $order->id)
            ->where('status', $this->transactionStatusSuccess())
            ->get();

        $earnings = $this->buildEarningBreakup($transactions);

        $tag = $order->parent_order_id ? 'Multi Order' : 'Order';

        $orders = [
            $this->buildOrderBlock(
                $order,
                $earnings['order_pay'],
                $earnings['surge_pay'],
                $earnings['other'],
                $earnings['total']
            ),
        ];

        $pickup = $this->buildPickupSection($order);
        $drop = $this->buildDropSection($order, $deliveryBoy);

        return $this->composeDetailPayload(
            $tag,
            $earnings['total'],
            $earnings['order_pay'],
            $earnings['surge_pay'],
            $earnings['other'],
            $orders,
            $pickup,
            $drop
        );
    }

    /**
     * Helper to compose detail payload skeleton.
     */
    private function composeDetailPayload(
        ?string $tag,
        float $total,
        float $orderPay,
        float $surgePay,
        float $other,
        array $orders,
        array $pickup,
        array $drop
    ): array {
        return [
            'tag' => $tag,
            'earnings' => [
                'total' => round($total, 2),
                'order_pay' => round($orderPay, 2),
                'surge_pay' => round($surgePay, 2),
                'other_earning' => round($other, 2),
            ],
            'orders' => $orders,
            'pickup' => $pickup,
            'drop' => $drop,
        ];
    }

    /**
     * Build individual order block for detail screen.
     */
    private function buildOrderBlock(?Order $order, float $orderPay, float $surgePay, float $other, float $total): array
    {
        $reference = $order ? ($order->orders_id ?? 'Order #' . $order->id) : null;
        $serviceDate = $order
            ? ($order->delivery_completed_at ?? $order->updated_at ?? $order->created_at)
                ->copy()->setTimezone($this->timezone)->format('d M Y, g:i a')
            : null;

        return [
            'order_id' => $order?->id,
            'reference' => $reference,
            'service_time' => $serviceDate,
            'order_pay' => round($orderPay, 2),
            'surge_pay' => round($surgePay, 2),
            'other_earning' => round($other, 2),
            'total_earning' => round($total, 2),
        ];
    }

    /**
     * Prepare pickup information block.
     */
    private function buildPickupSection(?Order $order, ?array $metadata = null, ?DeliveryBoyTrip $trip = null): array
    {
        $sellerName = null;
        if ($metadata && isset($metadata['pickup']['seller_name'])) {
            $sellerName = $metadata['pickup']['seller_name'];
        } elseif ($order && $order->items) {
            $sellerName = $this->resolveRestaurantName($order->items);
        }

        // Use trip data if available, otherwise fall back to metadata or order
        $assignedAt = $trip?->started_at 
            ?? ($metadata && isset($metadata['pickup']['assigned_at']) ? $metadata['pickup']['assigned_at'] : null) 
            ?? ($order ? $order->delivery_boy_assigned_at : null);
        $reachedAt = ($metadata && isset($metadata['pickup']['reached_at'])) ? $metadata['pickup']['reached_at'] : null;
        $pickedAt = $trip?->picked_at 
            ?? ($metadata && isset($metadata['pickup']['picked_at']) ? $metadata['pickup']['picked_at'] : null) 
            ?? ($order ? $order->order_picked_at : null);
        $distance = $trip?->distance_pickup_km 
            ?? ($metadata && isset($metadata['pickup']['distance_km']) ? $metadata['pickup']['distance_km'] : null) 
            ?? ($order?->total_distance_covered);

        return [
            'seller' => $sellerName,
            'assigned_at' => $this->formatTime($assignedAt),
            'reached_at' => $this->formatTime($reachedAt),
            'picked_at' => $this->formatTime($pickedAt),
            'distance_travelled_km' => $this->formatDistance($distance),
        ];
    }

    /**
     * Prepare drop information block.
     */
    private function buildDropSection(?Order $order, DeliveryBoy $deliveryBoy, ?array $metadata = null, ?DeliveryBoyTrip $trip = null): array
    {
        $customerName = ($metadata && isset($metadata['drop']['customer_name'])) 
            ? $metadata['drop']['customer_name'] 
            : ($order?->user?->name);

        // Use trip data if available, otherwise fall back to metadata or order
        $pickedAt = $trip?->picked_at 
            ?? ($metadata && isset($metadata['drop']['picked_at']) ? $metadata['drop']['picked_at'] : null) 
            ?? ($order ? $order->order_picked_at : null);
        $deliveredAt = $trip?->delivered_at 
            ?? ($metadata && isset($metadata['drop']['delivered_at']) ? $metadata['drop']['delivered_at'] : null) 
            ?? ($order ? $order->delivery_completed_at : null);
        $distance = $trip?->distance_drop_km 
            ?? ($metadata && isset($metadata['drop']['distance_km']) ? $metadata['drop']['distance_km'] : null) 
            ?? ($order?->total_distance_covered);
        $totalDistance = $trip?->total_distance_km ?? null;

        $dropSection = [
            'customer' => $customerName,
            'picked_at' => $this->formatTime($pickedAt),
            'delivered_at' => $this->formatTime($deliveredAt),
            'distance_travelled_km' => $this->formatDistance($distance),
            'delivery_boy' => [
                'id' => $deliveryBoy->id,
                'name' => $deliveryBoy->name,
            ],
        ];

        // Add total distance if available from trip
        if ($totalDistance !== null) {
            $dropSection['total_distance_km'] = $this->formatDistance($totalDistance);
        }

        return $dropSection;
    }

    private function resolveRestaurantName($items, ?string $fallback = null): string
    {
        if ($items instanceof Collection) {
            $names = $items->map(function (OrderItem $item) {
                return $item->seller?->store_name ?? $item->seller?->name;
            })->filter()->unique();

            if ($names->isNotEmpty()) {
                return $names->implode(', ');
            }
        }

        return $fallback ?? 'Order';
    }

    private function resolveBadge(string $tripType, ?array $metadata = null): ?string
    {
        return match ($tripType) {
            'multi_order' => 'Multi Order',
            'multi_pickup' => 'Multi Pickup',
            'denial' => 'Denial',
            'cancellation' => 'Cancellation',
            'food_not_delivered' => 'Food Not Delivered',
            'order_spilled' => 'Order Spilled',
            default => $metadata['badge'] ?? null,
        };
    }

    private function formatTime($value): ?string
    {
        if (!$value) {
            return null;
        }

        $time = $value instanceof Carbon ? $value : Carbon::parse($value, $this->timezone);

        return $time->copy()->setTimezone($this->timezone)->format('g:i a');
    }

    private function formatDistance($value): ?float
    {
        if ($value === null) {
            return null;
        }

        return round((float) $value, 2);
    }

    private function transactionStatusSuccess(): string
    {
        return $this->getTransactionProperty('statusSuccess', 'success');
    }

    private function getTransactionProperty(string $property, $default)
    {
        if (property_exists(DeliveryBoyTransaction::class, $property)) {
            return DeliveryBoyTransaction::${$property};
        }

        return $default;
    }
}



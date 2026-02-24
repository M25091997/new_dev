<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Admin;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ProductTrackingApiController extends Controller
{
    /**
     * Get product tracking report
     */
    public function getProductTrackingReport(Request $request)
    {
        try {
            $filter = $request->get('filter', 'all'); // all, daily, weekly, monthly
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');
            
            // First, get all admins who have added products
            $usersWithProducts = Product::select('added_by')
                ->whereNotNull('added_by')
                ->distinct()
                ->pluck('added_by')
                ->toArray();

            if (empty($usersWithProducts)) {
                return response()->json([
                    'status' => true,
                    'message' => 'No products found with user tracking data',
                    'data' => [
                        'users' => [],
                        'summary' => $this->getSummaryStatistics($filter, $startDate, $endDate)
                    ]
                ]);
            }

            $query = Product::select(
                'products.added_by',
                'admins.username',
                'admins.email',
                DB::raw('COUNT(products.id) as total_products'),
                DB::raw('COUNT(CASE WHEN DATE(products.created_at) = CURDATE() THEN 1 END) as today_products'),
                DB::raw('COUNT(CASE WHEN DATE(products.created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) THEN 1 END) as yesterday_products'),
                DB::raw('COUNT(CASE WHEN products.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as last_week_products'),
                DB::raw('COUNT(CASE WHEN products.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as last_month_products')
            )
            ->leftJoin('admins', 'products.added_by', '=', 'admins.id')
            ->whereIn('products.added_by', $usersWithProducts)
            ->groupBy('products.added_by', 'admins.username', 'admins.email');

            // Apply date filters
            if ($filter === 'daily') {
                $query->whereDate('products.created_at', Carbon::today());
            } elseif ($filter === 'yesterday') {
                $query->whereDate('products.created_at', Carbon::yesterday());
            } elseif ($filter === 'weekly') {
                $query->whereBetween('products.created_at', [
                    Carbon::now()->startOfWeek(),
                    Carbon::now()->endOfWeek()
                ]);
            } elseif ($filter === 'monthly') {
                $query->whereBetween('products.created_at', [
                    Carbon::now()->startOfMonth(),
                    Carbon::now()->endOfMonth()
                ]);
            } elseif ($startDate && $endDate) {
                $query->whereBetween('products.created_at', [
                    Carbon::parse($startDate)->startOfDay(),
                    Carbon::parse($endDate)->endOfDay()
                ]);
            }

            $results = $query->orderBy('total_products', 'desc')->get();

            // If no results found, try to get at least the admin information
            if ($results->isEmpty()) {
                $admins = Admin::whereIn('id', $usersWithProducts)->get();
                $results = $admins->map(function($admin) {
                    return [
                        'added_by' => $admin->id,
                        'username' => $admin->username,
                        'email' => $admin->email,
                        'total_products' => 0,
                        'today_products' => 0,
                        'yesterday_products' => 0,
                        'last_week_products' => 0,
                        'last_month_products' => 0
                    ];
                });
            }

            // Get summary statistics
            $summary = $this->getSummaryStatistics($filter, $startDate, $endDate);

            return response()->json([
                'status' => true,
                'message' => 'Product tracking report retrieved successfully',
                'data' => [
                    'users' => $results,
                    'summary' => $summary
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error retrieving product tracking report: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get summary statistics
     */
    private function getSummaryStatistics($filter, $startDate = null, $endDate = null)
    {
        $query = Product::query();

        // Apply date filters
        if ($filter === 'daily') {
            $query->whereDate('created_at', Carbon::today());
        } elseif ($filter === 'yesterday') {
            $query->whereDate('created_at', Carbon::yesterday());
        } elseif ($filter === 'weekly') {
            $query->whereBetween('created_at', [
                Carbon::now()->startOfWeek(),
                Carbon::now()->endOfWeek()
            ]);
        } elseif ($filter === 'monthly') {
            $query->whereBetween('created_at', [
                Carbon::now()->startOfMonth(),
                Carbon::now()->endOfMonth()
            ]);
        } elseif ($startDate && $endDate) {
            $query->whereBetween('created_at', [
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay()
            ]);
        }

        $totalProducts = $query->count();
        $todayProducts = Product::whereDate('created_at', Carbon::today())->count();
        $yesterdayProducts = Product::whereDate('created_at', Carbon::yesterday())->count();
        $thisWeekProducts = Product::whereBetween('created_at', [
            Carbon::now()->startOfWeek(),
            Carbon::now()->endOfWeek()
        ])->count();
        $thisMonthProducts = Product::whereBetween('created_at', [
            Carbon::now()->startOfMonth(),
            Carbon::now()->endOfMonth()
        ])->count();

        return [
            'total_products' => $totalProducts,
            'today_products' => $todayProducts,
            'yesterday_products' => $yesterdayProducts,
            'this_week_products' => $thisWeekProducts,
            'this_month_products' => $thisMonthProducts,
            'filter_applied' => $filter
        ];
    }

    /**
     * Get product details by user
     */
    public function getUserProductDetails(Request $request)
    {
        try {
            $userId = $request->get('user_id');
            $filter = $request->get('filter', 'all');
            $startDate = $request->get('start_date');
            $endDate = $request->get('end_date');
            $page = $request->get('page', 1);
            $perPage = $request->get('per_page', 50); // Increased from 20 to 50

            $query = Product::where('added_by', $userId)
                ->with(['category', 'brand', 'seller']);

            // Apply date filters
            if ($filter === 'daily') {
                $query->whereDate('created_at', Carbon::today());
            } elseif ($filter === 'yesterday') {
                $query->whereDate('created_at', Carbon::yesterday());
            } elseif ($filter === 'weekly') {
                $query->whereBetween('created_at', [
                    Carbon::now()->startOfWeek(),
                    Carbon::now()->endOfWeek()
                ]);
            } elseif ($filter === 'monthly') {
                $query->whereBetween('created_at', [
                    Carbon::now()->startOfMonth(),
                    Carbon::now()->endOfMonth()
                ]);
            } elseif ($startDate && $endDate) {
                $query->whereBetween('created_at', [
                    Carbon::parse($startDate)->startOfDay(),
                    Carbon::parse($endDate)->endOfDay()
                ]);
            }

            $products = $query->orderBy('created_at', 'desc')->paginate($perPage, ['*'], 'page', $page);

            $user = Admin::find($userId);

            return response()->json([
                'status' => true,
                'message' => 'User product details retrieved successfully',
                'data' => [
                    'user' => $user,
                    'products' => $products
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error retrieving user product details: ' . $e->getMessage()
            ], 500);
        }
    }
} 
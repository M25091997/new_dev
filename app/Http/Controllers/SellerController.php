<?php

namespace App\Http\Controllers;

use App\Helpers\CommonHelper;
use App\Http\Controllers\API\OrdersApiController;
use App\Http\Controllers\API\OrderStatusApiController;
use App\Models\Category;
use App\Models\City;
use App\Models\DeliveryBoy;
use App\Models\Favorite;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderModification;
use App\Models\OrderStatusList;
use App\Models\PanelNotification;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ReturnRequest;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\User;
use App\Models\Admin;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class SellerController extends BaseController
{
    public function index()
    {

        $seller_id = auth()->user()->seller->id;
        $orderIds = OrderItem::where('seller_id', $seller_id)->get()->pluck('order_id')->toArray() ?? [];
        $productsIds = Product::where('seller_id', $seller_id)->get()->pluck('id')->toArray() ?? [];
        $productsIds_stock = Product::where('seller_id', $seller_id)->where('is_unlimited_stock', 0)->get()->pluck('id')->toArray() ?? [];

        $data = array();

        $data['order_count'] = Order::whereIn('id', $orderIds)->count() ?? 0;

        $ignoreStatus = array(
            OrderStatusList::$paymentPending,
            OrderStatusList::$delivered,
            OrderStatusList::$cancelled,
            OrderStatusList::$returned,
        );
        $data['pending_order_count'] = Order::whereIn('id', $orderIds)->whereNotIn('active_status', $ignoreStatus)->count() ?? 0;

        $data['product_count'] = Product::where('seller_id', $seller_id)->get()->count() ?? 0;

        // Count unlimited products for seller
        $data['unlimited_product_count'] = Product::where('seller_id', $seller_id)->where('is_unlimited_stock', 1)->get()->count() ?? 0;

        $categoryIds = Seller::select('categories')->where('id', $seller_id)->value('categories') ?? "";

        if ($categoryIds != "") {
            $data['category_count'] = count(explode(',', $categoryIds));
        } else {
            $data['category_count'] = 0;
        }
        $data['packet_products'] = ProductVariant::select("*")->leftJoin('products', 'product_variants.product_id', '=', 'products.id')->where('products.type', 'packet')->whereIn('product_id', $productsIds)->get()->count();
        $data['loose_products'] = ProductVariant::select("*")->leftJoin('products', 'product_variants.product_id', '=', 'products.id')->where('products.type', 'loose')->whereIn('product_id', $productsIds)->get()->count();
        $data['sold_out_count'] = ProductVariant::where('status', ProductVariant::$statusSoldOut)
            ->whereIn('product_id', $productsIds_stock)
            ->where('stock', '<=', 0)
            ->where('stock', '<=', 0)->get()->count();

        $low_stock = Setting::where('variable', 'low_stock_limit')->first();
        $low_stock_limit = 0;
        if ($low_stock) {
            $low_stock_limit = $low_stock->value;
        }
        $data['low_stock_count'] = ProductVariant::where('status', ProductVariant::$statusAvailable)->whereIn('product_id', $productsIds_stock);
        if ($low_stock_limit !== 0) {
            $data['low_stock_count'] = $data['low_stock_count']->where('stock', '<=', $low_stock_limit);
        }
        $data['low_stock_count'] = $data['low_stock_count']->get()->count();


        $data['balance'] = number_format(Seller::where('id', $seller_id)->value('balance'), 2);


        if ($categoryIds != "") {

            $categoryIdsArray = explode(',', $categoryIds);
            $categoryIdsArrayString = implode(',', $categoryIdsArray); // Convert to comma-separated string for raw SQL

            $categories = DB::select("
    WITH RECURSIVE category_hierarchy AS (
        SELECT id, parent_id FROM categories WHERE id IN ($categoryIdsArrayString)
        UNION
        SELECT c.id, c.parent_id FROM categories c
        INNER JOIN category_hierarchy ch ON ch.parent_id = c.id
    )
    SELECT id FROM category_hierarchy;
");

            $categoryIds = collect($categories)->pluck('id')->implode(',');

            $category_product_count = Category::select('id', 'name', DB::raw('(SELECT count(id) from `products` WHERE categories.id IN(' . $categoryIds . ') and products.seller_id = ' . $seller_id . ') AS product_count'))
                ->having('product_count', '!=', 0)
                ->orderBy('id', 'ASC')->get()->makeHidden(['image_url', 'has_child', 'has_active_child']);
            // dd($category_product_count);
        } else {
            $category_product_count = Category::select('id', 'name')->get()->makeHidden(['image_url']);
        }

        $data['category_product_count'] = $category_product_count;

        $year = date("Y");
        $curdate = date('Y-m-d');

        $data['weekly_sales'] = Order::select(DB::raw('ROUND(SUM(final_total), 2) AS total_sale'), DB::raw('DATE(created_at) AS order_date'))
            ->where(DB::raw('YEAR(created_at)'), '=', $year)
            ->where(DB::raw('DATE(created_at)'), '<=', $curdate)
            ->whereIn('orders.id', $orderIds)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy(DB::raw('DATE(created_at)'), 'DESC')
            ->limit(7)->get();

        $orderIdsString = 0;
        if (count($orderIds) != 0) {
            $orderIdsString = implode(",", array_unique($orderIds));
        }
        $data['status_order_count'] = OrderStatusList::select(
            'order_status_lists.id',
            'order_status_lists.status',
            DB::raw('(select count(orders.id) from orders where orders.active_status = order_status_lists.id and orders.id IN (' . $orderIdsString . ')) AS order_count')
        )
            ->orderBy('order_status_lists.id', 'asc')
            ->get();

        // Today's orders and earnings (exclude seller-rejected orders: seller_order_status = 2)
        $today = Carbon::today();
        $todayOrderIds = OrderItem::where('seller_id', $seller_id)
            ->whereDate('created_at', $today)
            ->whereHas('order', function ($q) {
                $q->where('seller_order_status', '!=', 2);
            })
            ->get()
            ->pluck('order_id')
            ->unique()
            ->toArray();

        $data['todays_orders'] = Order::whereIn('id', $todayOrderIds)
            ->with(['items' => function ($query) use ($seller_id) {
                $query->where('seller_id', $seller_id);
            }])
            ->orderBy('id', 'DESC')
            ->get();

        // Calculate today's earnings (only from orders not rejected by seller)
        $seller = Seller::find($seller_id);
        $commission = $seller->commission ?? 0;

        $todaysOrderItems = OrderItem::where('seller_id', $seller_id)
            ->whereDate('created_at', $today)
            ->whereHas('order', function ($q) {
                $q->where('seller_order_status', '!=', 2);
            })
            ->get();

        $todaysEarnings = 0;
        foreach ($todaysOrderItems as $item) {
            $seller_amount = $item->sub_total - ($item->sub_total * $commission / 100);
            $todaysEarnings += $seller_amount;
        }

        $data['todays_earnings'] = round($todaysEarnings, 2);

        // dd($categoryIds, $categoryIdsArray, $categories, $category_product_count->toArray());
        return CommonHelper::responseWithData($data);
    }

    /**
     * Update product variant stock for seller
     * Seller can only update stock for their own products
     */
    public function updateStock(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_variant_id' => 'required|integer|exists:product_variants,id',
            'stock' => 'required|numeric|min:0',
        ], [
            'product_variant_id.required' => 'The product variant ID is required.',
            'product_variant_id.integer' => 'The product variant ID must be a valid integer.',
            'product_variant_id.exists' => 'The selected product variant does not exist.',
            'stock.required' => 'The stock quantity is required.',
            'stock.numeric' => 'The stock quantity must be a number.',
            'stock.min' => 'The stock quantity cannot be less than 0.'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            // Get authenticated seller
            $seller = auth()->user()->seller;
            if (!$seller) {
                return CommonHelper::responseError("Seller not found!");
            }

            $seller_id = $seller->id;

            // Fetch the product variant with product relationship
            $variant = ProductVariant::with('product')->find($request->product_variant_id);

            if (!$variant) {
                return CommonHelper::responseError("Product variant not found!");
            }

            // Check if the product belongs to the authenticated seller
            if (!$variant->product || $variant->product->seller_id != $seller_id) {
                return CommonHelper::responseError("You don't have permission to update this product's stock!");
            }

            // Get product type
            $productType = $variant->product->type ?? 'packet';

            // If product has unlimited stock, convert it to limited stock by setting is_unlimited_stock to 0
            if ($variant->product->is_unlimited_stock == 1) {
                $variant->product->is_unlimited_stock = 0;
                $variant->product->save();
            }

            // Update stock based on product type
            if ($productType == 'packet') {
                // For packet products, update individual variant stock
                $variant->stock = $request->stock;
                $variant->save();

                // Update variant status based on stock
                if ($variant->stock <= 0) {
                    $variant->status = ProductVariant::$statusSoldOut; // 0 = Sold Out
                } else {
                    $variant->status = ProductVariant::$statusAvailable; // 1 = Available
                }
                $variant->save();
            } else if ($productType == 'loose') {
                // For loose products, update all variants of the product with the same stock
                $product_id = $variant->product_id;
                $product = $variant->product;

                // Update product status based on stock
                $product->status = $request->stock <= 0 ? 0 : 1; // 0 = Sold Out, 1 = Available
                $product->save();

                // Update all loose variants for the product
                $loose_variants = ProductVariant::where('product_id', $product_id)->get();

                foreach ($loose_variants as $loose_variant) {
                    $loose_variant->stock = $request->stock;
                    $loose_variant->status = $request->stock <= 0 ? ProductVariant::$statusSoldOut : ProductVariant::$statusAvailable;
                    $loose_variant->save();
                }
            }

            return CommonHelper::responseSuccess('Stock updated successfully');
        } catch (\Exception $e) {
            Log::error('Stock update error: ' . $e->getMessage());
            return CommonHelper::responseError('Failed to update stock. Please try again later.');
        }
    }



    /**
     * Get orders and earnings by date/week/month
     * Accepts: date (2025-11-18) OR start_date & end_date (for week) OR month (nov)
     * type: 'orders' for orders only, 'earnings' for earnings only
     */
    public function getOrdersAndEarningsByDate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'date' => 'nullable|date_format:Y-m-d',
            'start_date' => 'nullable|date_format:Y-m-d|required_with:end_date',
            'end_date' => 'nullable|date_format:Y-m-d|required_with:start_date|after_or_equal:start_date',
            'month' => 'nullable|string|in:jan,feb,mar,apr,may,jun,jul,aug,sep,oct,nov,dec',
            'type' => 'required|in:orders,earnings'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $seller_id = auth()->user()->seller->id;
        $seller = Seller::find($seller_id);
        $commission = $seller->commission ?? 0;

        $query = OrderItem::where('seller_id', $seller_id);

        // Determine date range based on input
        if ($request->has('date')) {
            // Single date filter
            $query->whereDate('created_at', $request->date);
        } elseif ($request->has('start_date') && $request->has('end_date')) {
            // Week filter
            $startDate = Carbon::parse($request->start_date)->startOfDay();
            $endDate = Carbon::parse($request->end_date)->endOfDay();
            $query->whereBetween('created_at', [$startDate, $endDate]);
        } elseif ($request->has('month')) {
            // Month filter
            $monthMap = [
                'jan' => 1,
                'feb' => 2,
                'mar' => 3,
                'apr' => 4,
                'may' => 5,
                'jun' => 6,
                'jul' => 7,
                'aug' => 8,
                'sep' => 9,
                'oct' => 10,
                'nov' => 11,
                'dec' => 12
            ];
            $monthNumber = $monthMap[strtolower($request->month)];
            $currentYear = date('Y');
            $query->whereMonth('created_at', $monthNumber)
                ->whereYear('created_at', $currentYear);
        } else {
            return CommonHelper::responseError('Please provide date, start_date & end_date, or month parameter');
        }

        $type = $request->input('type'); // 'orders' or 'earnings'

        if ($type === 'orders') {
            // Get total orders count only (summary)
            $orderIds = (clone $query)->get()->pluck('order_id')->unique()->toArray();
            $totalOrders = count($orderIds);

            return CommonHelper::responseWithData([
                'total_orders' => $totalOrders
            ]);
        }

        if ($type === 'earnings') {
            // Calculate total earnings only (summary)
            $orderItems = (clone $query)->get();

            $totalEarnings = 0;

            foreach ($orderItems as $item) {
                $seller_amount = $item->sub_total - ($item->sub_total * $commission / 100);
                $totalEarnings += $seller_amount;
            }

            return CommonHelper::responseWithData([
                'total_earnings' => round($totalEarnings, 2)
            ]);
        }

        return CommonHelper::responseError('Invalid type parameter. Use "orders" or "earnings"');
    }

    public function getProducts(Request $request)
    {
        $limit = $request->limit;
        $offset = $request->offset;
        $seller_id = auth()->user()->seller->id;

        $join = "LEFT JOIN `categories` c ON c.id = p.category_id
        LEFT JOIN `product_variants` pv ON pv.product_id = p.id
            LEFT JOIN `units` u ON u.id = pv.stock_unit_id
            LEFT JOIN `sellers` s ON s.id = p.seller_id
            LEFT JOIN `order_status_lists` osl ON osl.id = p.till_status
            ";
        $where = " WHERE p.seller_id=" . $seller_id;

        //here Sold Out as 0
        if (isset($request->type) && $request->type === 'sold_out') {
            $where .= empty($where) ? " WHERE pv.stock <=0 AND pv.status = '0' AND p.is_unlimited_stock = '0' " : " AND pv.stock <=0 AND pv.status = '0' AND p.is_unlimited_stock = '0'";
        }
        //here Available as 1, low_stock_limit
        if (isset($request->type) && $request->type === 'low_stock') {
            $low_stock_limit = Setting::where('variable', 'low_stock_limit')->first();
            $where .= empty($where) ? " WHERE pv.stock <= " . $low_stock_limit['value'] . " AND pv.status = '1' AND p.is_unlimited_stock = '0'" : " AND pv.stock <= " . $low_stock_limit['value'] . " AND pv.status = '1' AND p.is_unlimited_stock = '0'";
        }
        //here packet paroducts
        if (isset($request->type) && $request->type === 'packet_products') {
            $where .= empty($where) ? " WHERE p.type = 'packet'" : " AND p.type ='packet'";
        }
        //here loose paroducts
        if (isset($request->type) && $request->type === 'loose_products') {
            $where .= empty($where) ? " WHERE p.type = 'loose'" : " AND p.type ='loose'";
        }

        $products  = \DB::select(\DB::raw("SELECT p.id AS product_id,p.*, p.name,p.seller_id,p.status,p.tax_id, p.image,CONCAT('" . asset('storage/') . "/', p.image) as image_url,
        s.name as seller_name, p.indicator, p.manufacturer, p.made_in, p.return_status, p.cancelable_status, p.till_status, osl.status as till_status_name ,p.description,
        pv.id as product_variant_id, pv.price, pv.discounted_price, pv.measurement, pv.status as pv_status , pv.stock,pv.stock_unit_id, u.short_code,
        (select short_code from units where units.id = pv.stock_unit_id) as stock_unit
        FROM `products` p $join $where  order by p.id desc, pv.id asc "));
        $total = count($products);
        if (isset($request->limit)) {
            $products = array_slice($products, $offset, $limit);
        }
        $data = array(
            "products" => $products
        );

        return CommonHelper::responseWithData($data, $total);
    }

    public function getUnlimitedStockProducts(Request $request)
    {
        $limit = $request->limit ?? null;
        $offset = $request->offset ?? 0;
        $seller_id = auth()->user()->seller->id;

        $join = "LEFT JOIN `categories` c ON c.id = p.category_id
        LEFT JOIN `product_variants` pv ON pv.product_id = p.id
            LEFT JOIN `units` u ON u.id = pv.stock_unit_id
            LEFT JOIN `sellers` s ON s.id = p.seller_id
            LEFT JOIN `order_status_lists` osl ON osl.id = p.till_status
            ";
        $where = " WHERE p.seller_id=" . $seller_id . " AND p.is_unlimited_stock = 1";

        $products  = \DB::select(\DB::raw("SELECT p.id AS product_id,p.*, p.name,p.seller_id,p.status,p.tax_id, p.image,CONCAT('" . asset('storage/') . "/', p.image) as image_url,
        s.name as seller_name, p.indicator, p.manufacturer, p.made_in, p.return_status, p.cancelable_status, p.till_status, osl.status as till_status_name ,p.description,
        pv.id as product_variant_id, pv.price, pv.discounted_price, pv.measurement, pv.status as pv_status , pv.stock,pv.stock_unit_id, u.short_code,
        (select short_code from units where units.id = pv.stock_unit_id) as stock_unit
        FROM `products` p $join $where  order by p.id desc, pv.id asc "));
        $total = count($products);
        if (isset($request->limit)) {
            $products = array_slice($products, $offset, $limit);
        }
        $data = array(
            "products" => $products
        );

        return CommonHelper::responseWithData($data, $total);
    }

    public function getWeeklySales()
    {

        $seller_id = auth()->user()->seller->id;
        $year = date("Y");
        $curdate = date('Y-m-d');
        $orders = Order::select(
            DB::raw('ROUND(SUM(final_total), 2) AS total_sale'),
            DB::raw('DATE(orders.created_at) AS order_date')
        )
            ->where(DB::raw('YEAR(orders.created_at)'), '=', $year)
            ->where(DB::raw('DATE(orders.created_at)'), '<=', $curdate)
            ->leftJoin('order_items', 'order_items.order_id', '=', 'orders.id')
            ->where('order_items.seller_id', $seller_id)
            ->groupBy(DB::raw('DATE(orders.created_at)'))
            ->orderBy(DB::raw('DATE(orders.created_at)'), 'DESC')
            ->limit(7)
            ->get();

        return CommonHelper::responseWithData($orders);
    }

    public function countProductCategoryWise()
    {
        $sellerCategoryIds = auth()->user()->seller->categories;
        $categories = Category::select('name', DB::raw('(SELECT count(id) from `products` WHERE products.category_id = categories.id) AS product_count'))
            ->whereIn('id', explode(',', $sellerCategoryIds))
            ->orderBy('id', 'ASC')->get();
        return CommonHelper::responseWithData($categories);
    }

    public function doLanguageChange(Request $request)
    {
        Session::put('lang', $request->language);
        // Log::info('session : '.Session::get('lang'));
        return response()->json(['status' => true]);
    }
    public function createSlug($text)
    {
        $slug = CommonHelper::slugify($text);
        return CommonHelper::responseWithData($slug);
    }

    public function getTopNotifications()
    {
        $notifications = PanelNotification::where('notifiable_id', auth()->user()->id);
        $unReadCount = (clone $notifications)->where('read_at', NULL)->get()->count();
        $notifications = $notifications->orderBy('created_at', 'DESC')->get();

        $data = array();
        $data['unread'] = $unReadCount;
        $data['notifications'] = $notifications;
        return CommonHelper::responseWithData($data);
    }

    public function markAsReadNotifications(Request $request)
    {

        //$notification = PanelNotification::where('id',$request->id)->first();
        auth()->user()
            ->unreadNotifications
            ->when($request->input('id'), function ($query) use ($request) {
                return $query->where('id', $request->input('id'));
            })
            ->markAsRead();
        return CommonHelper::responseWithData("Notification Mark as Read Successfully!");
    }

    public function getOrders(Request $request)
    {
        $seller_id = auth()->user()->seller->id;

        $limit = ($request->limit);
        $offset = ($request->offset) ?? 0;
        $filter = $request->search; // Filter query

        $startDate = Carbon::parse($request->input('startDate'))->startOfDay();
        $endDate = Carbon::parse($request->input('endDate'))->endOfDay();

        $startDeliveryDate = Carbon::parse($request->input('startDeliveryDate'))->startOfDay();
        $endDeliveryDate = Carbon::parse($request->input('endDeliveryDate'))->endOfDay();

        $orders = Order::select(
            'orders.*',
            'orders.id as order_id',
            'delivery_boys.name as delivery_boy_name',
            'sellers.name as seller_name',
            'users.name as user_name',
            'order_items.active_status as order_status'
        )
            ->leftJoin('order_items', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->leftJoin('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('delivery_boys', 'orders.delivery_boy_id', '=', 'delivery_boys.id')
            ->leftJoin('sellers', 'order_items.seller_id', '=', 'sellers.id')->where('order_items.seller_id', $seller_id);

        if (isset($request->startDate) && $request->startDate != "" && isset($request->endDate) && $request->endDate != "") {
            $orders = $orders->whereBetween('order_items.created_at', [$startDate, $endDate]);
        }

        if (isset($request->startDeliveryDate) && $request->startDeliveryDate != "" && isset($request->endDeliveryDate) && $request->endDeliveryDate != "") {
            // Convert start and end dates from request to Y-m-d format
            $startDeliveryDate = date('Y-m-d', strtotime($request->startDeliveryDate));
            $endDeliveryDate = date('Y-m-d', strtotime($request->endDeliveryDate));

            // Define a callback function to extract and format the delivery_time date
            $orders = $orders->where(function ($query) use ($startDeliveryDate, $endDeliveryDate) {
                $query->whereRaw("STR_TO_DATE(SUBSTRING_INDEX(orders.delivery_time, ' ', 1), '%d-%m-%Y') BETWEEN ? AND ?", [$startDeliveryDate, $endDeliveryDate]);
            });
        }

        if (isset($request->status) && $request->status != "" && $request->status != 0) {
            $orders = $orders->where('orders.active_status', $request->status);
        }

        // Apply filter to all columns in all joined tables
        if ($filter) {
            $columns = [
                'orders.payment_method',
                'orders.id',
                'delivery_boys.name',
                'orders.delivery_charge',
                'orders.wallet_balance',
                'orders.final_total',
                'orders.total',
                'orders.delivery_time',
                'sellers.name',
                'users.name',
                'order_items.active_status',
                'products.name'
                // Add more columns as needed
            ];

            $orders = $orders->where(function ($query) use ($filter, $columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', "%{$filter}%");
                }
            });
        }

        $totalOrder = $orders->get()->count();

        if (isset($limit) &&  $limit > 0) {
            $orders = $orders->groupBy('orders.id')->orderBy('orders.id', 'DESC')->skip($offset)->take($limit)->get();
        } else {
            $orders = $orders->groupBy('orders.id')->orderBy('orders.id', 'DESC')->get();
        }
        //$orders = $orders->makeHidden(['image','updated_at','deleted_at','current_status']);
        $item_limit = ($request->item_limit);
        $item_offset = ($request->item_offset) ?? 0;
        $order_items = Order::select(
            'order_items.*',
            'orders.mobile',
            'orders.total',
            'orders.delivery_charge',
            'orders.discount',
            'orders.promo_code',
            'orders.promo_discount',
            'orders.wallet_balance',
            'orders.final_total',
            'orders.payment_method',
            'orders.address',
            'orders.delivery_time',
            'users.name as user_name',
            'order_items.status as order_status',
            'sellers.name as seller_name',
            'products.image as product_image',
            'products.id as product_id'
        )
            ->leftJoin('order_items', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->leftJoin('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('delivery_boys', 'orders.delivery_boy_id', '=', 'delivery_boys.id')
            ->leftJoin('sellers', 'order_items.seller_id', '=', 'sellers.id')
            ->where('order_items.seller_id', $seller_id);

        if (isset($request->startDate) && $request->startDate != "" && isset($request->endDate) && $request->endDate != "") {
            $order_items = $order_items->whereBetween('order_items.created_at', [$startDate, $endDate]);
        }

        if (isset($request->startDeliveryDate) && $request->startDeliveryDate != "" && isset($request->endDeliveryDate) && $request->endDeliveryDate != "") {
            // Convert start and end dates from request to Y-m-d format
            $startDeliveryDate = date('Y-m-d', strtotime($request->startDeliveryDate));
            $endDeliveryDate = date('Y-m-d', strtotime($request->endDeliveryDate));

            // Define a callback function to extract and format the delivery_time date
            $order_items = $order_items->where(function ($query) use ($startDeliveryDate, $endDeliveryDate) {
                $query->whereRaw("STR_TO_DATE(SUBSTRING_INDEX(orders.delivery_time, ' ', 1), '%d-%m-%Y') BETWEEN ? AND ?", [$startDeliveryDate, $endDeliveryDate]);
            });
        }

        if (isset($request->status) && $request->status != "" && $request->status != 0) {
            $order_items = $order_items->where('orders.active_status', $request->status);
        }
        // Apply filter to all columns in all joined tables
        if ($filter) {
            $columns = [
                'orders.payment_method',
                'orders.id',
                'delivery_boys.name',
                'orders.delivery_charge',
                'orders.wallet_balance',
                'orders.final_total',
                'orders.total',
                'orders.delivery_time',
                'sellers.name',
                'users.name',
                'order_items.active_status',
                'products.name',
                'order_items.id',
                'order_items.is_credited'
                // Add more columns as needed
            ];

            $order_items = $order_items->where(function ($query) use ($filter, $columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', "%{$filter}%");
                }
            });
        }

        $totalOrderItem = $order_items->count();
        if (isset($item_limit) &&  $item_limit > 0) {
            $order_items = $order_items->orderBy('order_items.id', 'DESC')->skip($item_offset)->take($item_limit)->get();
        } else {
            $order_items = $order_items->orderBy('order_items.id', 'DESC')->get();
        }
        //$order_items = $order_items->makeHidden(['image','updated_at','deleted_at','current_status']);

        // Add image_url to each order item
        // First try variant-specific image, then fall back to product image
        $order_items = $order_items->map(function ($item) {
            // Get variant images first
            $variantImages = CommonHelper::getImages($item->product_id ?? 0, $item->product_variant_id ?? 0);
            if (!empty($variantImages) && isset($variantImages[0])) {
                $item->image_url = $variantImages[0];
            } elseif (isset($item->product_image) && $item->product_image) {
                $item->image_url = asset('storage/' . $item->product_image);
            } else {
                $item->image_url = null;
            }
            return $item;
        });

        $statusOrderCount = CommonHelper::getStatusOrderCount($seller_id)->toArray() ?? [];
        array_unshift($statusOrderCount, array("id" => 0, "status" => "All Orders", "order_count" => $totalOrder));


        // Check which order_ids exist in order_modifications table
        $orderIds = $orders->pluck('order_id')->toArray();
        $orderModificationIds = OrderModification::whereIn('order_id', $orderIds)
            ->pluck('order_id')
            ->toArray();

        // Add modification flag to each order
        // modification = 0 if order_status is 6 OR order_id exists in order_modifications
        // modification = 1 otherwise
        $orders = $orders->map(function ($order) use ($orderModificationIds) {
            if ($order->order_status == 6 || in_array($order->order_id, $orderModificationIds)) {
                $order->modification = 0;
            } else {
                $order->modification = 1;
            }
            return $order;
        });


        if ($orders) {
            $data = array(
                "status_order_count" => $statusOrderCount,
                "orders" => $orders,
                "total_order_item" => $totalOrderItem,
                "order_items" => $order_items
            );
            return CommonHelper::responseWithData($data, $totalOrder);
        } else {
            return CommonHelper::responseSuccess('Order not found');
        }
    }

    public function getOrder(Request $request)
    {
        //app(TwitterController::class)->functionName($request);
        //return app(OrdersApiController::class)->view($request->order_id);
        $data = CommonHelper::getOrderDetails($request->order_id);
        return CommonHelper::responseWithData($data);
    }

    public function getOrderStatus()
    {
        return app(OrderStatusApiController::class)->getOrderStatus();
    }

    public function getCategories(Request $request)
    {
        $seller_categories = auth()->user()->seller->categories;
        $category_id = $request->get('category_id', 0);
        if (isset($request->category_id)) {
            $categories =  Category::where('parent_id', $category_id)->orderBy('name', 'ASC')->get();
        } else {
            $categories =  Category::whereIn('id', explode(",", $seller_categories))->where('parent_id', $category_id)->orderBy('name', 'ASC')->get();
        }
        return CommonHelper::responseWithData($categories);
    }

    public function getReturnRequests()
    {
        // Use api guard for API requests, fallback to default guard for web requests
        $user = auth('api')->user() ?? auth()->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }
        $seller_id = $user->seller->id ?? $user->seller_id ?? $user->id;
        $ReturnRequests = ReturnRequest::select(
            'return_requests.*',
            'users.name',
            'order_items.product_variant_id',
            'order_items.quantity',
            'order_items.price',
            'order_items.discounted_price',
            'order_items.product_name',
            'order_items.variant_name'
        )
            ->leftJoin('users', 'return_requests.user_id', '=', 'users.id')
            ->leftJoin('order_items', 'return_requests.order_item_id', '=', 'order_items.id')
            ->leftJoin('product_variants', 'return_requests.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->where('products.seller_id', $seller_id)
            ->orderBy('return_requests.id', 'DESC')
            ->get();
        return CommonHelper::responseWithData($ReturnRequests);
    }

    public function getProductSalesReport(Request $request)
    {
        $seller_id = auth()->user()->seller->id;
        $startDate = Carbon::parse($request->input('startDate'))->startOfDay();
        $endDate = Carbon::parse($request->input('endDate'))->endOfDay();
        $ProductSalesReports = OrderItem::select(
            'product_variants.product_id',
            'products.name as product_name',
            'sellers.name as seller_name',
            'product_variants.measurement',
            'units.short_code AS unit_name',
            'order_items.*',
            'orders.*',
            DB::raw('(SELECT COUNT(order_items.product_variant_id) FROM order_items WHERE product_variants.id = order_items.product_variant_id) as total_sales'),
            DB::raw('(SELECT SUM(order_items.sub_total) FROM `order_items` WHERE product_variants.id = order_items.product_variant_id) as total_price')
        )
            ->leftJoin('orders', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('units', 'product_variants.stock_unit_id', '=', 'units.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('sellers', 'products.seller_id', '=', 'sellers.id')
            ->where('products.seller_id', $seller_id)
            ->where('orders.active_status', OrderStatusList::$delivered)
            ->whereBetween('order_items.created_at', [$startDate, $endDate])
            ->orderBy('order_items.id', 'DESC')
            ->groupBy('product_variants.id')
            ->get();
        return CommonHelper::responseWithData($ProductSalesReports);
    }

    public function getSalesReport(Request $request)
    {
        $seller_id = auth()->user()->seller->id;
        $startDate = Carbon::parse($request->input('startDate'))->startOfDay();
        $endDate = Carbon::parse($request->input('endDate'))->endOfDay();
        $categories = CommonHelper::getSellerCategories($seller_id);
        $SalesReports = OrderItem::select(
            'order_items.id',
            'orders.total',
            'order_items.seller_id',
            'order_items.sub_total',
            'orders.user_id',
            'orders.mobile',
            'products.name as product_name',
            'orders.final_total',
            'orders.address',
            'users.name as user_name',
            'order_items.status',
            DB::raw('DATE_FORMAT(order_items.created_at,"%d-%m-%Y") as added_date')
        )
            ->leftJoin('users', 'order_items.user_id', '=', 'users.id')
            ->leftJoin('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('products.seller_id', $seller_id)
            ->whereBetween('order_items.created_at', [$startDate, $endDate])
            ->where('orders.active_status', OrderStatusList::$delivered);
        if (isset($request->category) && $request->category != "") {
            $SalesReports = $SalesReports->where('products.category_id', $request->category);
        }
        $SalesReports = $SalesReports->orderBy('order_items.id', 'DESC')->get();
        $data = array(
            "categories" => $categories,
            "salesReports" => $SalesReports
        );
        return CommonHelper::responseWithData($data);
    }

    public function getSettings()
    {
        $variables = array(
            "app_name",
            "support_number",
            "support_email",
            "current_version",
            "minimum_version_required",
            "is_version_system_on",
            "ios_is_version_system_on",
            "currency",
            "currency_code",
            "decimal_point",
            "low_stock_limit",
            "app_mode_seller",
            "privacy_policy_seller",
            "terms_conditions_seller",
            "google_place_api_key",
            "app_mode_seller",
            "app_mode_seller_remark",
            "seller_commission"
        );
        $settings = CommonHelper::getSettings($variables);
        $settings["allPermissions"] = auth()->user()->allPermissions;
        $settings["view_customer_detail"] = Seller::select('customer_privacy')->where('admin_id', auth()->user()->id)->first()->customer_privacy;
        $settings["assign_delivery_boy"] = Seller::select('assign_delivery_boy')->where('admin_id', auth()->user()->id)->first()->assign_delivery_boy;
        $settings["view_order_otp"] = Seller::select('view_order_otp')->where('admin_id', auth()->user()->id)->first()->view_order_otp;
        $settings["change_order_status_delivered"] = Seller::select('change_order_status_delivered')->where('admin_id', auth()->user()->id)->first()->change_order_status_delivered;

        if (!empty($settings)) {
            return CommonHelper::responseWithData($settings);
        } else {
            return  CommonHelper::responseError('No settings found!');
        }
    }
    public function getPrivacyPolicy()
    {
        $variables = array(
            "privacy_policy_seller",
            "terms_conditions_seller",
        );
        $settings = CommonHelper::getSettings($variables);
        if (!empty($settings)) {
            return CommonHelper::responseWithData($settings);
        } else {
            return  CommonHelper::responseError('No settings found!');
        }
    }

    public function getDeliveryBoys(Request $request)
    {
        $limit = ($request->limit) ?? 10;
        $offset = ($request->offset) ?? 0;

        $city_id = auth()->user()->seller->city_id;

        $deliveryBoys = DeliveryBoy::select('id', 'name')->where('city_id', $city_id);

        $totalDeliveryBoys = clone $deliveryBoys;
        $totalDeliveryBoys = $totalDeliveryBoys->count();

        $deliveryBoys = $deliveryBoys->orderBy('id', 'DESC')->skip($offset)->take($limit)->get();
        return CommonHelper::responseWithData($deliveryBoys, $totalDeliveryBoys);
    }

    public function getCities()
    {
        $cities = City::select('id', 'name', 'state', 'formatted_address', 'latitude', 'longitude')->orderBy('id', 'DESC')->get();
        if (empty($cities)) {
            return  CommonHelper::responseError('Cities not found.');
        }
        return CommonHelper::responseWithData($cities);
    }
    public function getMainCategories(Request $request)
    {
        $seller_id = auth()->user()->seller->id;
        $seller = Seller::where('id', $seller_id)->first();

        // Initialize the query for categories
        $query = Category::orderBy('name', 'ASC');

        // Check if category_id is set
        if (isset($request->category_id) && $request->category_id !== 0) {
            // Get subcategories of the selected category
            $query->where("parent_id", $request->category_id);
        } else {
            // Get categories that belong to the seller
            $query->whereIn('id', explode(",", $seller->categories));
        }

        // Add search filter if search term is provided
        if (isset($request->search) && !empty($request->search)) {
            $searchTerm = $request->search;
            $query->where('name', 'LIKE', '%' . $searchTerm . '%');
        }

        // Get the results and count
        $userCategories = $query->get();
        $total = $userCategories->count();

        // Return the response with data
        return CommonHelper::responseWithData($userCategories, $total);
    }
    public function verifyGstNumber(Request $request)
    {
        $gstNumber = $request->gst_number;
    }
    public function getSelectedSellerCategories(Request $request)
    {
        // get seller id from auth
        $sellerID = auth()->user()->id;
        if (!$sellerID) {
            return CommonHelper::responseError('Seller not found.');
        }

        // Get pagination parameters
        $limit = $request->input('limit', 10); // Default 10 records per page
        $offset = $request->input('offset', 0); // Default offset 0

        $allCategories = array();
        // geting parent categories from database
        $seller = Seller::where('admin_id', $sellerID)->first();
        // exlodoe categories by comma
        $categories = explode(',', $seller->categories);

        foreach ($categories as $category) {
            $allCategories = array_merge($allCategories, CommonHelper::getCategoriesBasedOnParent($category));
        }

        $total = count($allCategories);

        if (empty($allCategories)) {
            return  CommonHelper::responseError('Category not found.');
        }

        // Apply pagination
        $paginatedCategories = array_slice($allCategories, $offset, $limit);

        return CommonHelper::responseWithData($paginatedCategories, $total);
    }
    public function deploy()
    {
        //exec("git reset --hard");
        exec("git pull");
        exec("composer install --no-interaction --prefer-dist --optimize-autoloader --no-dev");
        exec("php artisan migrate");
        echo "Done";
    }
    /**
     * Get the current store status for the authenticated seller
     */
    public function getStoreStatus(Request $request)
    {
        $seller = auth()->user()->seller;
        if (!$seller) {
            return response()->json(['status' => 0, 'message' => 'Seller not found.']);
        }
        return response()->json(['status' => 1, 'data' => ['status' => (int)$seller->status]]);
    }

    /**
     * Toggle the store status for the authenticated seller
     * Accepts: status (1 for on, 10 for off)
     */
    public function toggleStoreStatus(Request $request)
    {
        $seller = auth()->user()->seller;
        if (!$seller) {
            return response()->json(['status' => 0, 'message' => 'Seller not found.']);
        }
        $validated = $request->validate([
            'status' => 'required|integer|in:1,10',
        ]);
        $seller->status = $validated['status'];
        $seller->save();
        $msg = $seller->status == 1 ? 'Store is now ON.' : 'Store is now OFF.';
        return response()->json(['status' => 1, 'message' => $msg]);
    }

    public function getCancelOrder(Request $request)
    {

        $seller_id = auth()->user()->seller->id;

        $limit = ($request->limit);
        $offset = ($request->offset) ?? 0;
        $filter = $request->search; // Filter query

        $startDate = Carbon::parse($request->input('startDate'))->startOfDay();
        $endDate = Carbon::parse($request->input('endDate'))->endOfDay();

        $startDeliveryDate = Carbon::parse($request->input('startDeliveryDate'))->startOfDay();
        $endDeliveryDate = Carbon::parse($request->input('endDeliveryDate'))->endOfDay();

        $orders = Order::select(
            'orders.*',
            'orders.id as order_id',
            'delivery_boys.name as delivery_boy_name',
            'sellers.name as seller_name',
            'users.name as user_name',
            'order_items.active_status as order_status'
        )
            ->leftJoin('order_items', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->leftJoin('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('delivery_boys', 'orders.delivery_boy_id', '=', 'delivery_boys.id')
            ->leftJoin('sellers', 'order_items.seller_id', '=', 'sellers.id')->where('order_items.seller_id', $seller_id)
             ->where('orders.seller_order_status', 2);

        if (isset($request->startDate) && $request->startDate != "" && isset($request->endDate) && $request->endDate != "") {
            $orders = $orders->whereBetween('order_items.created_at', [$startDate, $endDate]);
        }

        if (isset($request->startDeliveryDate) && $request->startDeliveryDate != "" && isset($request->endDeliveryDate) && $request->endDeliveryDate != "") {
            // Convert start and end dates from request to Y-m-d format
            $startDeliveryDate = date('Y-m-d', strtotime($request->startDeliveryDate));
            $endDeliveryDate = date('Y-m-d', strtotime($request->endDeliveryDate));

            // Define a callback function to extract and format the delivery_time date
            $orders = $orders->where(function ($query) use ($startDeliveryDate, $endDeliveryDate) {
                $query->whereRaw("STR_TO_DATE(SUBSTRING_INDEX(orders.delivery_time, ' ', 1), '%d-%m-%Y') BETWEEN ? AND ?", [$startDeliveryDate, $endDeliveryDate]);
            });
        }

        if (isset($request->status) && $request->status != "" && $request->status != 0) {
            $orders = $orders->where('orders.active_status', $request->status);
        }

        // Apply filter to all columns in all joined tables
        if ($filter) {
            $columns = [
                'orders.payment_method',
                'orders.id',
                'delivery_boys.name',
                'orders.delivery_charge',
                'orders.wallet_balance',
                'orders.final_total',
                'orders.total',
                'orders.delivery_time',
                'sellers.name',
                'users.name',
                'order_items.active_status',
                'products.name'
                // Add more columns as needed
            ];

            $orders = $orders->where(function ($query) use ($filter, $columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', "%{$filter}%");
                }
            });
        }

        $totalOrder = $orders->get()->count();

        if (isset($limit) &&  $limit > 0) {
            $orders = $orders->groupBy('orders.id')->orderBy('orders.id', 'DESC')->skip($offset)->take($limit)->get();
        } else {
            $orders = $orders->groupBy('orders.id')->orderBy('orders.id', 'DESC')->get();
        }
        //$orders = $orders->makeHidden(['image','updated_at','deleted_at','current_status']);
        $item_limit = ($request->item_limit);
        $item_offset = ($request->item_offset) ?? 0;
        $order_items = Order::select(
            'order_items.*',
            'orders.mobile',
            'orders.total',
            'orders.delivery_charge',
            'orders.discount',
            'orders.promo_code',
            'orders.promo_discount',
            'orders.wallet_balance',
            'orders.final_total',
            'orders.payment_method',
            'orders.address',
            'orders.delivery_time',
            'users.name as user_name',
            'order_items.status as order_status',
            'sellers.name as seller_name',
            'products.image as product_image',
            'products.id as product_id'
        )
            ->leftJoin('order_items', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->leftJoin('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('delivery_boys', 'orders.delivery_boy_id', '=', 'delivery_boys.id')
            ->leftJoin('sellers', 'order_items.seller_id', '=', 'sellers.id')
            ->where('order_items.seller_id', $seller_id)
             ->where('orders.seller_order_status', 2);

        if (isset($request->startDate) && $request->startDate != "" && isset($request->endDate) && $request->endDate != "") {
            $order_items = $order_items->whereBetween('order_items.created_at', [$startDate, $endDate]);
        }

        if (isset($request->startDeliveryDate) && $request->startDeliveryDate != "" && isset($request->endDeliveryDate) && $request->endDeliveryDate != "") {
            // Convert start and end dates from request to Y-m-d format
            $startDeliveryDate = date('Y-m-d', strtotime($request->startDeliveryDate));
            $endDeliveryDate = date('Y-m-d', strtotime($request->endDeliveryDate));

            // Define a callback function to extract and format the delivery_time date
            $order_items = $order_items->where(function ($query) use ($startDeliveryDate, $endDeliveryDate) {
                $query->whereRaw("STR_TO_DATE(SUBSTRING_INDEX(orders.delivery_time, ' ', 1), '%d-%m-%Y') BETWEEN ? AND ?", [$startDeliveryDate, $endDeliveryDate]);
            });
        }

        if (isset($request->status) && $request->status != "" && $request->status != 0) {
            $order_items = $order_items->where('orders.active_status', $request->status);
        }
        // Apply filter to all columns in all joined tables
        if ($filter) {
            $columns = [
                'orders.payment_method',
                'orders.id',
                'delivery_boys.name',
                'orders.delivery_charge',
                'orders.wallet_balance',
                'orders.final_total',
                'orders.total',
                'orders.delivery_time',
                'sellers.name',
                'users.name',
                'order_items.active_status',
                'products.name',
                'order_items.id',
                'order_items.is_credited'
                // Add more columns as needed
            ];

            $order_items = $order_items->where(function ($query) use ($filter, $columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', "%{$filter}%");
                }
            });
        }

        $totalOrderItem = $order_items->count();
        if (isset($item_limit) &&  $item_limit > 0) {
            $order_items = $order_items->orderBy('order_items.id', 'DESC')->skip($item_offset)->take($item_limit)->get();
        } else {
            $order_items = $order_items->orderBy('order_items.id', 'DESC')->get();
        }
        //$order_items = $order_items->makeHidden(['image','updated_at','deleted_at','current_status']);

        // Add image_url to each order item
        // First try variant-specific image, then fall back to product image
        $order_items = $order_items->map(function ($item) {
            // Get variant images first
            $variantImages = CommonHelper::getImages($item->product_id ?? 0, $item->product_variant_id ?? 0);
            if (!empty($variantImages) && isset($variantImages[0])) {
                $item->image_url = $variantImages[0];
            } elseif (isset($item->product_image) && $item->product_image) {
                $item->image_url = asset('storage/' . $item->product_image);
            } else {
                $item->image_url = null;
            }
            return $item;
        });

        $statusOrderCount = CommonHelper::getStatusOrderCount($seller_id)->toArray() ?? [];
        array_unshift($statusOrderCount, array("id" => 0, "status" => "All Orders", "order_count" => $totalOrder));


        // Check which order_ids exist in order_modifications table
        $orderIds = $orders->pluck('order_id')->toArray();
        $orderModificationIds = OrderModification::whereIn('order_id', $orderIds)
            ->pluck('order_id')
            ->toArray();

        // Add modification flag to each order
        // modification = 0 if order_status is 6 OR order_id exists in order_modifications
        // modification = 1 otherwise
        $orders = $orders->map(function ($order) use ($orderModificationIds) {
            if ($order->order_status == 6 || in_array($order->order_id, $orderModificationIds)) {
                $order->modification = 0;
            } else {
                $order->modification = 1;
            }
            return $order;
        });


        if ($orders) {
            $data = array(
                // "status_order_count" => $statusOrderCount,
                "orders" => $orders,
                "total_order_item" => $totalOrderItem,
                "order_items" => $order_items
            );
            return CommonHelper::responseWithData($data, $totalOrder);
        } else {
            return CommonHelper::responseSuccess('Order not found');
        }
    }




    public function getCancelOrder_v1(Request $request)
    {

        // Use api guard for API requests, fallback to default guard for web requests
        $user = auth('api')->user() ?? auth()->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }

        // Get seller_id - check seller relationship first, then seller_id field, then user id
        $seller_id = $user->seller->id ?? $user->seller_id ?? $user->id;

        if (!$seller_id) {
            return CommonHelper::responseError("Seller not found.");
        }

        $limit = $request->input('limit', 10);
        $offset = $request->input('offset', 0);
        $filter = $request->search; // Filter query
        $startDate = Carbon::parse($request->input('startDate'))->startOfDay();
        $endDate = Carbon::parse($request->input('endDate'))->endOfDay();


        $order_items = Order::select(
            'order_items.*',
            'orders.mobile',
            'orders.total',
            'orders.delivery_charge',
            'orders.discount',
            'orders.promo_code',
            'orders.promo_discount',
            'orders.wallet_balance',
            'orders.final_total',
            'orders.payment_method',
            'orders.address',
            'orders.delivery_time',
            'users.name as user_name',
            'order_items.status as order_status',
            'sellers.name as seller_name',
            'products.image as product_image',
            'products.id as product_id'
        )
            ->leftJoin('order_items', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->leftJoin('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('delivery_boys', 'orders.delivery_boy_id', '=', 'delivery_boys.id')
            ->leftJoin('sellers', 'order_items.seller_id', '=', 'sellers.id')
            ->where('order_items.seller_id', $seller_id)
            ->where('orders.seller_order_status', 2);

        if (isset($request->startDate) && $request->startDate != "" && isset($request->endDate) && $request->endDate != "") {
            $order_items = $order_items->whereBetween('order_items.created_at', [$startDate, $endDate]);
        }

        if (isset($request->startDeliveryDate) && $request->startDeliveryDate != "" && isset($request->endDeliveryDate) && $request->endDeliveryDate != "") {
            // Convert start and end dates from request to Y-m-d format
            $startDeliveryDate = date('Y-m-d', strtotime($request->startDeliveryDate));
            $endDeliveryDate = date('Y-m-d', strtotime($request->endDeliveryDate));

            // Define a callback function to extract and format the delivery_time date
            $order_items = $order_items->where(function ($query) use ($startDeliveryDate, $endDeliveryDate) {
                $query->whereRaw("STR_TO_DATE(SUBSTRING_INDEX(orders.delivery_time, ' ', 1), '%d-%m-%Y') BETWEEN ? AND ?", [$startDeliveryDate, $endDeliveryDate]);
            });
        }

        if (isset($request->status) && $request->status != "" && $request->status != 0) {
            $order_items = $order_items->where('orders.active_status', $request->status);
        }
        // Apply filter to all columns in all joined tables
        if ($filter) {
            $columns = [
                'orders.payment_method',
                'orders.id',
                'delivery_boys.name',
                'orders.delivery_charge',
                'orders.wallet_balance',
                'orders.final_total',
                'orders.total',
                'orders.delivery_time',
                'sellers.name',
                'users.name',
                'order_items.active_status',
                'products.name',
                'order_items.id',
                'order_items.is_credited'
                // Add more columns as needed
            ];

            $order_items = $order_items->where(function ($query) use ($filter, $columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', "%{$filter}%");
                }
            });
        }


        $totalOrderItem = $order_items->count();
        if (isset($item_limit) &&  $item_limit > 0) {
            $order_items = $order_items->orderBy('order_items.id', 'DESC')->skip($offset)->take($item_limit)->get();
        } else {
            $order_items = $order_items->orderBy('order_items.id', 'DESC')->get();
        }
        //$order_items = $order_items->makeHidden(['image','updated_at','deleted_at','current_status']);

        // Add image_url to each order item
        // First try variant-specific image, then fall back to product image
        $order_items = $order_items->map(function ($item) {
            // Get variant images first
            $variantImages = CommonHelper::getImages($item->product_id ?? 0, $item->product_variant_id ?? 0);
            if (!empty($variantImages) && isset($variantImages[0])) {
                $item->image_url = $variantImages[0];
            } elseif (isset($item->product_image) && $item->product_image) {
                $item->image_url = asset('storage/' . $item->product_image);
            } else {
                $item->image_url = null;
            }
            return $item;
        });






        if ($order_items) {
            $data = array(
                "total_order_item" => $totalOrderItem,
                "order_items" => $order_items
            );
            return CommonHelper::responseWithData($data);
        } else {
            return CommonHelper::responseSuccess('Order not found');
        }



        // // Use whereHas to filter by seller_id through orderItem relationship
        // $query = Order::with([
        //     'user',
        //     'productVariant.product'
        // ])->where('seller_order_status', 2)


        // $return_requests = $query->orderBy('created_at', 'DESC')
        //     ->skip($offset)
        //     ->take($limit)
        //     ->get();

        // $data = [];
        // foreach ($return_requests as $rr) {
        //     $data[] = [
        //         'id' => $rr->id,
        //         'order_id' => $rr->order_id,
        //         'order_item_id' => $rr->order_item_id,
        //         'request_status' => $rr->request_status,
        //         'status_message' => $this->getStatusMessage($rr->request_status),
        //         'reason' => $rr->reason,
        //         'video_url' => $rr->video_url,
        //         'customer' => [
        //             'id' => $rr->user->id ?? null,
        //             'name' => $rr->user->name ?? '',
        //             'mobile' => $rr->user->mobile ?? '',
        //         ],
        //         'product' => [
        //             'name' => $rr->orderItem->product_name ?? '',
        //             'variant_name' => $rr->orderItem->variant_name ?? '',
        //             'quantity' => $rr->orderItem->quantity ?? 0,
        //             'price' => $rr->orderItem->price ?? 0,
        //         ],
        //         'submitted_at' => $rr->created_at->format('Y-m-d H:i:s'),
        //         'seller_verified_at' => $rr->seller_verified_at ? $rr->seller_verified_at->format('Y-m-d H:i:s') : null,
        //         'seller_rejection_reason' => $rr->seller_rejection_reason,
        //     ];
        // }

        // return CommonHelper::responseSuccessWithData("Return requests retrieved successfully.", $data);
    }
}

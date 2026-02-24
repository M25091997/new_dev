<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Jobs\SendEmailJob;
use App\Models\Admin;
use App\Models\DeliveryBoy;
use App\Models\FundTransfer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\OrderStatusList;
use App\Models\Role;
use App\Models\Seller;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\DeliveryBoyTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SellerWalletTransaction;
use App\Models\SellerOrderActionHistory;
use App\Models\SellerRating;
use App\Models\CustomerRating;
use App\Services\LocationService;
use App\Notifications\OrderNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OrdersApiController extends Controller
{
    public function getOrders(Request $request){
        $limit = $request->input('per_page', 10); // Default items per page
        $offset = (($request->input('page', 0))-1)*$limit; // Default page
        $search = $request->input('search', ''); // Filter query

        $sellers = Seller::where('status',1)->orderBy('id','DESC')->get()->toArray();

        $startDate = Carbon::parse($request->input('startDate'))->startOfDay();
        $endDate = Carbon::parse($request->input('endDate'))->endOfDay();

        $startDeliveryDate = Carbon::parse($request->input('startDeliveryDate'))->startOfDay();
        $endDeliveryDate = Carbon::parse($request->input('endDeliveryDate'))->endOfDay();

        $orders = Order::select(
            'orders.id',
            'orders.created_at',
            'orders.mobile',
            'orders.total',
            'orders.delivery_charge',
            'orders.wallet_balance',
            'orders.final_total',
            'orders.payment_method',
            'orders.transaction_id',
            'orders.delivery_time',
            'orders.active_status',
            'orders.seller_order_status',
            'sellers.name as seller_name',
            'sellers.store_name as seller_store_name',
            'sellers.mobile as seller_mobile',
            'users.name as user_name',
            'transactions.status as transaction_status',
            'transactions.txn_id as transaction_txn_id',
            'os.status as status_name',
            DB::raw('MAX(delivery_boys.name) as delivery_boy_name')
        )
        ->leftJoin('users', 'orders.user_id', '=', 'users.id')
        ->leftJoin('order_items', 'orders.id', '=', 'order_items.order_id')  // Join the order_items table
        ->leftJoin('sellers', 'order_items.seller_id', '=', 'sellers.id')   // Now join sellers table
        ->leftJoin('transactions', 'orders.transaction_id', '=', 'transactions.id')
        ->leftJoin('order_status_lists as os', 'orders.active_status', '=', 'os.id')
        ->leftJoin('delivery_boys', 'orders.delivery_boy_id', '=', 'delivery_boys.id');
            
        if(isset($request->startDate) && $request->startDate != "" && isset($request->endDate) && $request->endDate != ""){
            $orders = $orders->whereBetween('order_items.created_at', [$startDate, $endDate]);
        }

        if(isset($request->startDeliveryDate) && $request->startDeliveryDate != "" && isset($request->endDeliveryDate) && $request->endDeliveryDate != ""){
            // Convert start and end dates from request to Y-m-d format
            $startDeliveryDate = date('Y-m-d', strtotime($request->startDeliveryDate));
            $endDeliveryDate = date('Y-m-d', strtotime($request->endDeliveryDate));
        
            // Define a callback function to extract and format the delivery_time date
            $orders = $orders->where(function($query) use ($startDeliveryDate, $endDeliveryDate) {
                $query->whereRaw("STR_TO_DATE(SUBSTRING_INDEX(orders.delivery_time, ' ', 1), '%d-%m-%Y') BETWEEN ? AND ?", [$startDeliveryDate, $endDeliveryDate]);
            });
        }

        if(isset($request->seller) && $request->seller != ""){
            $orders = $orders->where('order_items.seller_id', $request->seller);
        }
        if(isset($request->status) && $request->status != ""){
            $orders = $orders->where('orders.active_status', $request->status);
        }
        
        // Apply filter to all columns in all joined tables
        if ($search) {
            $columns = [
                'orders.payment_method', 'orders.id', 'delivery_boys.name','orders.delivery_charge','orders.wallet_balance', 'orders.final_total','orders.total','orders.delivery_time','sellers.name',
                'users.name', 'order_items.active_status', 'products.name'
                // Add more columns as needed
            ];
            
            $orders = $orders->where(function($query) use ($search, $columns) {
                foreach ($columns as $column) {
                    $query->orWhere($column, 'like', "%{$search}%");
                }
            });
        }
        $orders = $orders->orderBy('orders.id', 'DESC')->groupBy('orders.id');

        $orders_total = $orders->get()->count();
        $orders = $orders->skip($offset)->take($limit)->get();

        // Calculate payment status for each order
        foreach ($orders as $order) {
            if ($order->payment_method == 'COD' || $order->payment_method == 'cod') {
                $order->payment_status = 'COD';
            } elseif ($order->payment_method == 'Wallet' || $order->payment_method == 'WALLET' || $order->payment_method == 'wallet') {
                // Wallet payments are always paid (money deducted immediately)
                $order->payment_status = 'Paid';
            } else {
                // For other online payments, check transaction status or active_status
                // If active_status is 'received' (2), it means payment is confirmed
                if ($order->transaction_status == 1 || $order->transaction_status == 'success' || 
                    $order->active_status == OrderStatusList::$received) {
                    $order->payment_status = 'Paid';
                } else {
                    $order->payment_status = 'Unpaid';
                }
            }
        }

        $item_limit = $request->input('item_per_page', 10); // Default items per page
        $item_offset = (($request->input('item_page', 0))-1)*$item_limit; // Default page
        $data = array(
            "sellers" => $sellers,
            "orders" => $orders,
            "orders_total" => $orders_total
        );
        return CommonHelper::responseWithData($data);
    }

    public function view($id){
        /*$order = Order::select('orders.*','orders.id as order_id','orders.created_at as created_at','users.*','users.name as user_name','users.email as user_email'
             ,'users.email as user_email','users.mobile as user_mobile','address.*', 'sellers.*', 'sellers.name as seller_name', 'delivery_boys.name as delivery_boy_name',
            'order_items.id as order_item_id','os.status as active_status', 'cities.id as city_id', 'cities.name as city_name')
            ->leftJoin('order_items', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->leftJoin('user_addresses as address', 'orders.address_id', '=', 'address.id')
            ->leftJoin('cities', 'address.city_id', '=', 'cities.id')
            ->leftJoin('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('delivery_boys', 'orders.delivery_boy_id', '=', 'delivery_boys.id')
            ->leftJoin('sellers', 'order_items.seller_id', '=', 'sellers.id')
            ->leftJoin('order_status_lists as os', 'orders.active_status', '=', 'os.id')
            ->where('orders.id','=',$id)
            ->groupBy('orders.id')
            ->first();

        $order_items = Order::select('order_items.*','orders.mobile','orders.total' ,'orders.delivery_charge','orders.discount','orders.promo_code',
            'orders.promo_discount','orders.wallet_balance','orders.final_total','orders.payment_method','orders.address','orders.delivery_time',
            'users.name as user_name','order_items.status as order_status','sellers.name as seller_name','products.id as product_id', 'os.status as active_status')
            ->leftJoin('order_items', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->leftJoin('product_variants', 'order_items.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('products', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('sellers', 'order_items.seller_id', '=', 'sellers.id')
            ->leftJoin('order_status_lists as os', 'order_items.active_status', '=', 'os.id')
            ->where('orders.id','=',$id)
            ->orderBy('order_items.id','DESC')
            ->get();*/
        $data = CommonHelper::getOrderDetails($id);
        if(!$data["order"]){
            return CommonHelper::responseError("Order Not found!");
        }
        
        // Get city_id from order's address
        $city_id = null;
        if (isset($data["order"]->city_id)) {
            $city_id = $data["order"]->city_id;
        } elseif (isset($data["order"]->address_id) && $data["order"]->address_id) {
            // Get city_id from address if not directly available
            $address = UserAddress::find($data["order"]->address_id);
            if ($address && $address->city_id) {
                $city_id = $address->city_id;
            }
        }
        
        // Get delivery boys based on city_id, or all active delivery boys if city_id is null
        if ($city_id) {
            $deliveryBoys = DeliveryBoy::select('id','name')
                ->where('city_id', $city_id)
                ->where('status', 1)
                ->get();
        } else {
            // Fallback: get all active delivery boys if city_id is not available
            $deliveryBoys = DeliveryBoy::select('id','name')
                ->where('status', 1)
                ->get();
        }
       
        $data["deliveryBoys"] = $deliveryBoys;
        return CommonHelper::responseWithData($data);
    }


    public function generateOrderInvoice(Request $request){
        $data = CommonHelper::getOrderDetails($request->order_id);
        if(!$data["order"]){
            return CommonHelper::responseError("Order Not found!");
        }
        $invoice = CommonHelper::generateOrderInvoice($data);
        return CommonHelper::responseWithData($invoice);
    }
    public function downloadOrderInvoice(Request $request){
        return CommonHelper::downloadOrderInvoice($request->order_id);
    }

    public function delete(Request $request){
        if(isset($request->id)){
            $order = Order::find($request->id);
            if($order){
                $order->delete();
                return CommonHelper::responseSuccess("Order Deleted Successfully!");
            }else{
                return CommonHelper::responseSuccess("Order Already Deleted!");
            }
        }
    }

    public function deleteItem(Request $request){
        if(isset($request->id)){
            $orderItem = OrderItem::find($request->id);
            if($orderItem){
                $orderItem->delete();
                return CommonHelper::responseSuccess("Order Item Deleted Successfully!");
            }else{
                return CommonHelper::responseSuccess("Order Item Already Deleted!");
            }
        }
    }

    public function getWeeklySales(){
        $year = date("Y");
        $curdate = date('Y-m-d');
        $orders = Order::select(DB::raw('ROUND(SUM(final_total), 2) AS total_sale'), DB::raw('DATE(created_at) AS order_date'))
        ->where(DB::raw('YEAR(created_at)'),'=', $year)
        ->where(DB::raw('DATE(created_at)'),'<=', $curdate);

        $orders = $orders->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy(DB::raw('DATE(created_at)'),'DESC')
            ->limit(7)->get();
        return CommonHelper::responseWithData($orders);
    }

    public function updateStatus(Request $request){
        $validator = Validator::make($request->all(),[
            'order_id' => 'required',
            'status_id' => 'required',
        ], [
            'order_id.required' => 'The Order id field is required.',
            'status_id.required' => 'The status field is required.',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $order = Order::find($request->order_id);
        if(empty($order)){
            return CommonHelper::responseError("Order Not found!");
        }
        $selectedStatus = OrderStatusList::where('id',$request->status_id)->value('status');
        
        if($order->active_status == $request->status_id){
            return CommonHelper::responseError("This Order is already ".$selectedStatus."!");
        }

        if($order->active_status == 6 && $request->status_id < 6){
            return CommonHelper::responseError("This Order is Delivered");
        }

        if($order->active_status == OrderStatusList::$paymentPending){
            return CommonHelper::responseError("Payment is pending. Without payment order can not receive");
        }

        if($order->active_status == OrderStatusList::$returned || $order->active_status == OrderStatusList::$cancelled){
            return CommonHelper::responseError("Order is Cancelled OR Returned.");
        }

        if(auth()->user()->role_id != Role::$roleSuperAdmin ){
            if($order->active_status > $request->status_id){
                return CommonHelper::responseError("You can not update this order status to ".$selectedStatus."!");
            }
        }

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
           
            if($order->active_status != $request->status_id){
                
                if(isset($request->delivery_boy_id) && $request->delivery_boy_id != "" && $request->delivery_boy_id != 0){
                   
                    // Delivery Boy cash collection add and cash_received update with update balance of delivery boy start
                    if($request->status_id == OrderStatusList::$delivered) {
                        
                        $deliveryBoy = DeliveryBoy::find($request->delivery_boy_id);

                        // ⚠️ SAFETY CHECK: Only credit bonus if not already credited for this order
                        // Check if fund transfer already exists for this order
                        $alreadyCredited = \App\Models\FundTransfer::where('delivery_boy_id', $deliveryBoy->id)
                            ->where('type', \App\Models\FundTransfer::$typeCredit)
                            ->where('message', 'like', '%Order #' . $order->id . '%')
                            ->exists();

                        if (!$alreadyCredited && $order->delivery_boy_bonus_amount > 0) {
                            // Add fund transfer - THIS WILL UPDATE BALANCE AUTOMATICALLY
                            // Don't manually update balance, addFundTransfers handles it
                            $fundTransferMessage = "Delivery bonus for Order #{$order->id} - Order Amount: ₹{$order->final_total}";
                            CommonHelper::addFundTransfers($deliveryBoy->id, $order->delivery_boy_bonus_amount, FundTransfer::$typeCredit, $fundTransferMessage);

                            \Log::info('Admin panel - Bonus credited to delivery boy', [
                                'order_id' => $order->id,
                                'delivery_boy_id' => $deliveryBoy->id,
                                'bonus_amount' => $order->delivery_boy_bonus_amount,
                                'credited_via' => 'admin_panel'
                            ]);
                        } else {
                            \Log::warning('Admin panel - Bonus already credited, skipping', [
                                'order_id' => $order->id,
                                'delivery_boy_id' => $deliveryBoy->id,
                                'already_credited' => $alreadyCredited
                            ]);
                        }

                        // Update COD cash received (separate from bonus)
                        // NOTE: Only update cash_received if payment was made via CASH, not QR code
                        if ($order->payment_method == DeliveryBoyTransaction::$paymentTypeCod) {
                            
                            // Check if payment was made via QR code (Razorpay)
                            // If a Razorpay transaction exists OR QR code payment record exists with paid status,
                            // then payment was made online and should NOT be added to cash_received
                            $qrCodePaymentExists = \App\Models\QRCodePayment::where('order_id', $order->id)
                                ->where('status', \App\Models\QRCodePayment::$statusPaid)
                                ->exists();
                            
                            $razorpayTransactionExists = Transaction::where('order_id', $order->id)
                                ->where('type', Transaction::$paymentTypeRazorpay)
                                ->exists();
                            
                            // Only add to cash_received if payment was NOT made via QR code
                            if (!$qrCodePaymentExists && !$razorpayTransactionExists) {
                                // Payment was made via cash, so add to cash_received
                                $transactionData = array();
                                $transactionData['user_id'] = $order->user_id;
                                $transactionData['order_id'] = $order->id;
                                $transactionData['delivery_boy_id'] = $deliveryBoy->id;
                                $transactionData['type'] = $order->payment_method;
                                $transactionData['amount'] = $order->final_total;
                                $transactionData['status'] = Transaction::$statusSuccess;;
                                $transactionData['message'] = "Delivery boy ".OrderStatusList::$orderDelivered." this order. Order payment method was ".Transaction::$paymentTypeCod;
                                $transactionData['transaction_date'] = date('Y-m-d H:i:s');
                                $transaction = DeliveryBoyTransaction::create($transactionData);

                                $order->transaction_id = $transaction->id ?? 0;

                                $deliveryBoy->cash_received = floatval($deliveryBoy->cash_received) + floatval($order->final_total);
                                $deliveryBoy->save();
                                
                                \Log::info('COD cash added to delivery boy cash_received (Admin panel)', [
                                    'order_id' => $order->id,
                                    'delivery_boy_id' => $deliveryBoy->id,
                                    'cash_collected' => $order->final_total
                                ]);
                            } else {
                                // Payment was made via QR code, do NOT add to cash_received
                                \Log::info('COD order payment was via QR code, NOT adding to cash_received (Admin panel)', [
                                    'order_id' => $order->id,
                                    'delivery_boy_id' => $deliveryBoy->id,
                                    'qr_code_payment_exists' => $qrCodePaymentExists,
                                    'razorpay_transaction_exists' => $razorpayTransactionExists
                                ]);
                            }
                        }
                    }
                    // Delivery Boy cash collection add and cash_received update with update balance of delivery boy end

                    $order->delivery_boy_id = $request->delivery_boy_id;
                }

                $order->active_status = $request->status_id;

                // Sync delivery_status and order_picked_at so delivery-steps API reflects admin status change
                if ($request->status_id == OrderStatusList::$delivered) {
                    $order->delivery_status = 'delivered';
                } elseif ($request->status_id == OrderStatusList::$reached) {
                    $order->delivery_status = 'reached_customer';
                } elseif ($request->status_id == OrderStatusList::$shipped || $request->status_id == OrderStatusList::$outForDelivery) {
                    $order->delivery_status = 'picked_up';
                    if (!$order->order_picked_at) {
                        $order->order_picked_at = now();
                    }
                } elseif ($request->status_id == OrderStatusList::$processed) {
                    $order->delivery_status = 'assigned';
                }

                $order->save();

                $excludedStatuses = [OrderStatusList::$cancelled, OrderStatusList::$returned];

                // Update the order items
                $query = OrderItem::where("order_id", $request->order_id)
                    ->whereNotIn("active_status", $excludedStatuses)
                    ->update(['active_status' => $request->status_id]);

                $orderStatus = array();
                $orderStatus["order_id"] = $request->order_id; 
                $orderStatus['order_item_id'] = 0;
                $orderStatus["status"] = $request->status_id;
                $orderStatus["created_by"] = auth()->user()->id;
                $orderStatus["user_type"] = auth()->user()->role_id;
                CommonHelper::setOrderStatus($orderStatus);
                
                // Process seller wallet transaction when order is delivered
                if($request->status_id == OrderStatusList::$delivered) {
                    $this->processSellerWalletTransactions($request->order_id);
                }

                // When order is cancelled: reverse seller wallet for any items already credited
                if($request->status_id == OrderStatusList::$cancelled) {
                    $this->reverseSellerWalletOnOrderCancel($request->order_id);
                }
            }else{
                $status = OrderStatusList::find($request->status_id);
                return CommonHelper::responseError("Status is already ".$status->status);
            }
            \Illuminate\Support\Facades\DB::commit();
        } catch (\Exception $e) {
            Log::info("Error : ".$e->getMessage());
            \Illuminate\Support\Facades\DB::rollBack();
            throw $e;
            return CommonHelper::responseError("Something Went Wrong!");
        }

        $order = Order::with('items')->where("id",$request->order_id)->first();

        if(!empty($order)){
            if($request->status_id == OrderStatusList::$cancelled){
                CommonHelper::broadcastOrderCancelledToSocket($order);
            }
            //CommonHelper::sendMailOrderStatus($order);
            log::info("order",[$order]);

            try {
                dispatch(function () use ($order, $request) {
                    CommonHelper::sendNotificationOrderStatus($order);
                    $admins = Admin::get();
                  
                    foreach ($admins as $admin) {
                        $admin->notify(new OrderNotification($order->id,(string)$request->status_id));
                    }
                })->afterResponse();
            } catch (\Exception $e) {
        
            }

            try {
                //self::sendMailOrderStatus($order);
                dispatch(new SendEmailJob($order))->afterResponse();
            }catch ( \Exception $e){
                Log::error("Update order status by delivery boy Send mail error :",[$e->getMessage()] );
            }
            //Order Status SMS
            try {
                CommonHelper::sendSmsOrderStatus($order, $order->active_status);
            }catch ( \Exception $e){
                Log::error("Update order status by delivery boy Send SMS error :",[$e->getMessage()] );
            }
        }
       

        return CommonHelper::responseSuccess("Order Updated Successfully!");
    }
    
    /**
     * Process seller wallet transactions for order items when order is delivered
     */
    private function processSellerWalletTransactions($order_id)
    {
        try {
            // Check if order was rejected by seller - if rejected, don't add earnings
            $order = Order::find($order_id);
            if (!$order || $order->seller_order_status == 2) {
                Log::info("Skipping seller wallet transaction - Order rejected by seller", [
                    'order_id' => $order_id,
                    'seller_order_status' => $order ? $order->seller_order_status : 'order_not_found'
                ]);
                return;
            }
            
            $orderItems = OrderItem::with(['productVariant.product', 'seller'])
                ->where('order_id', $order_id)
                ->where('active_status', OrderStatusList::$delivered)
                ->where('is_credited', 0)
                ->get();
            
            if ($orderItems->isEmpty()) {
                return;
            }
            
            $productIds = $orderItems->pluck('productVariant.product_id')->filter()->unique();
            $productInfo = Product::whereIn('id', $productIds)
                ->select('id', 'return_status', 'return_days', 'seller_id', 'category_id')
                ->get()
                ->keyBy('id');
            
            foreach ($orderItems as $item) {
                try {
                    if (is_object($item->productVariant) && isset($item->productVariant->product_id)) {
                        $productId = $item->productVariant->product_id;
                        $product_info = $productInfo->get($productId);
                        
                        // Check if seller wallet transaction already exists
                        $existsInSellerWalletTransaction = SellerWalletTransaction::where('order_item_id', $item->id)->exists();
                        
                        if (!$existsInSellerWalletTransaction) {
                            // Calculate commission
                            $commission = isset($item->seller->commission) ? $item->seller->commission : 0;
                            
                            // Calculate seller amount (after deducting commission)
                            $seller_amount_after_commission = $item->sub_total - ($item->sub_total * $commission / 100);
                            
                            // Deduct 0.01% TDS from seller amount
                            $tds_percentage = 0.01;
                            $tds_amount = ($seller_amount_after_commission * $tds_percentage) / 100;
                            $seller_amount = $seller_amount_after_commission - $tds_amount;
                            $seller_id = $item->seller_id;
                            
                            // Update seller wallet balance
                            $getSellerWalletBalance = CommonHelper::getSellerWalletBalance($seller_id);
                            $new_balance = $getSellerWalletBalance + $seller_amount;
                            
                            CommonHelper::updateSellerWalletBalance($new_balance, $seller_id);
                            CommonHelper::addSellerWalletTransaction($item->order_id, $item->id, $seller_id, 'credit', $seller_amount, 'Order Item Commission (TDS 0.01% deducted)');
                            
                            // Mark order item as credited
                            OrderItem::where('id', $item->id)->update(['is_credited' => 1]);
                            
                            Log::info('Seller wallet credited for order item', [
                                'order_id' => $order_id,
                                'order_item_id' => $item->id,
                                'seller_id' => $seller_id,
                                'sub_total' => $item->sub_total,
                                'commission_percentage' => $commission,
                                'amount_after_commission' => $seller_amount_after_commission,
                                'tds_amount' => $tds_amount,
                                'final_amount' => $seller_amount
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error("Process seller transaction error for order item {$item->id}: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            Log::error("Process seller wallet transactions error for order {$order_id}: " . $e->getMessage());
        }
    }

    /**
     * When order is cancelled, deduct from seller wallet any amount that was credited for this order.
     * Only reverses for order items that have is_credited = 1 (seller was already paid).
     */
    private function reverseSellerWalletOnOrderCancel($order_id)
    {
        try {
            $order = Order::find($order_id);
            if (!$order) {
                return;
            }

            $orderItems = OrderItem::where('order_id', $order_id)
                ->where('is_credited', 1)
                ->get();

            if ($orderItems->isEmpty()) {
                return;
            }

            foreach ($orderItems as $item) {
                try {
                    $sellerWalletTransaction = SellerWalletTransaction::where('order_item_id', $item->id)
                        ->where('type', 'credit')
                        ->orderBy('id', 'desc')
                        ->first();

                    if (!$sellerWalletTransaction) {
                        continue;
                    }

                    $seller_id = $item->seller_id;
                    $amountToReverse = abs(floatval($sellerWalletTransaction->amount));

                    if ($amountToReverse <= 0) {
                        continue;
                    }

                    $currentSellerBalance = CommonHelper::getSellerWalletBalance($seller_id);
                    $newSellerBalance = $currentSellerBalance - $amountToReverse;
                    if ($newSellerBalance < 0) {
                        $newSellerBalance = 0;
                    }

                    CommonHelper::updateSellerWalletBalance($newSellerBalance, $seller_id);

                    $reversalTransaction = new SellerWalletTransaction();
                    $reversalTransaction->order_id = $order_id;
                    $reversalTransaction->order_item_id = null;
                    $reversalTransaction->seller_id = $seller_id;
                    $reversalTransaction->type = 'debit';
                    $reversalTransaction->amount = $amountToReverse;
                    $reversalTransaction->message = "Order Cancelled - Reversed earnings for Order #{$order->order_id}, Item #{$item->id}";
                    $reversalTransaction->status = 1;
                    $reversalTransaction->save();

                    OrderItem::where('id', $item->id)->update(['is_credited' => 0]);

                    Log::info('Seller wallet reversed on order cancel', [
                        'order_id' => $order_id,
                        'order_item_id' => $item->id,
                        'seller_id' => $seller_id,
                        'amount_reversed' => $amountToReverse,
                        'old_balance' => $currentSellerBalance,
                        'new_balance' => $newSellerBalance
                    ]);
                } catch (\Exception $e) {
                    Log::error("Failed to reverse seller wallet on cancel for order item {$item->id}: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            Log::error("reverseSellerWalletOnOrderCancel error for order {$order_id}: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Calculate delivery boy bonus amount based on distance
     * 
     * @param DeliveryBoy $deliveryBoy
     * @param Order $order
     * @param float|null $distanceKm Distance in kilometers (optional, will calculate if not provided)
     * @return array
     */
    private function calculateDeliveryBoyBonus($deliveryBoy, $order, $distanceKm = null)
    {
        $bonus_type = $deliveryBoy->bonus_type;
        
        $bonus_details = [
            'bonus_type' => $bonus_type,
        ];
        
        $bonus_amount = 0;
        
        // Calculate distance if not provided
        if ($distanceKm === null) {
            $distanceKm = $this->calculateDeliveryDistance($order);
        }
        
        $bonus_details['distance_km'] = round($distanceKm, 2);
        
        // Commission based calculation
        if($bonus_type == DeliveryBoy::$bonusCommission) {
            // Commission-based: 200 meter (0.2 km) to 2 km = ₹20, then ₹10 per km
            if ($distanceKm < 0.2) {
                // Less than 200 meters - no charge or minimum
                $bonus_amount = 0;
            } elseif ($distanceKm <= 2) {
                // 200 meters to 2 km = ₹20 fixed
                $bonus_amount = 20;
            } else {
                // Above 2 km: ₹20 for first 2 km + ₹10 per km for remaining distance
                $remainingKm = $distanceKm - 2;
                $bonus_amount = 20 + ($remainingKm * 10);
            }

            $bonus_details['bonus_type_name'] = DeliveryBoy::$commission;
            $bonus_details['calculation'] = 'Distance-based: ₹20 for 0.2-2km, then ₹10/km';
        } else {
            // Fixed/Salaried: 100 meter (0.1 km) to 4 km = ₹20, then ₹10 per km
            if ($distanceKm < 0.1) {
                // Less than 100 meters - no charge
                $bonus_amount = 0;
            } elseif ($distanceKm <= 4) {
                // 100 meters to 4 km = ₹20 fixed
                $bonus_amount = 20;
            } else {
                // Above 4 km: ₹20 for first 4 km + ₹10 per km for remaining distance
                $remainingKm = $distanceKm - 4;
                $bonus_amount = 20 + ($remainingKm * 10);
            }
            
            $bonus_details['bonus_type_name'] = DeliveryBoy::$fixed;
            $bonus_details['calculation'] = 'Distance-based: ₹20 for 0.1-4km, then ₹10/km';
        }
        
        $bonus_details['bonus_amount'] = round($bonus_amount, 2);
        
        return $bonus_details;
    }
    
    /**
     * Calculate delivery distance from seller to customer
     * 
     * @param Order $order
     * @return float Distance in kilometers
     */
    private function calculateDeliveryDistance($order)
    {
        try {
            // Use total_distance_covered if available (most accurate)
            if ($order->total_distance_covered !== null && $order->total_distance_covered > 0) {
                return floatval($order->total_distance_covered);
            }
            
            // Get seller location from first order item
            $firstItem = $order->items()->first();
            if (!$firstItem) {
                return 0;
            }
            
            $seller = $firstItem->seller;
            if (!$seller || !$seller->latitude || !$seller->longitude) {
                return 0;
            }
            
            // Get customer location from order
            $customerLat = floatval($order->latitude);
            $customerLon = floatval($order->longitude);
            
            if (!$customerLat || !$customerLon) {
                return 0;
            }
            
            // Calculate distance using LocationService
            $distanceResult = LocationService::calculateDistance(
                floatval($seller->latitude),
                floatval($seller->longitude),
                $customerLat,
                $customerLon
            );
            
            $distance = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
            
            return floatval($distance ?? 0);
            
        } catch (\Exception $e) {
            Log::error('Calculate delivery distance error: ' . $e->getMessage());
            return 0;
        }
    }

    public function assignDeliveryBoy(Request $request){
        $validator = Validator::make($request->all(),[
            'order_id' => 'required',
            'delivery_boy_id' => 'required',
        ], [
            'order_id.required' => 'The Order id field is required.',
            'delivery_boy_id.required' => 'The delivery boy field is required.',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $deliveryBoy = DeliveryBoy::find($request->delivery_boy_id);
        if(empty($deliveryBoy)) {
            return CommonHelper::responseSuccess("Delivery Boy Not Found!");
        }
        
        // Check if delivery boy has exceeded cash limit (2000 or more)
        if($deliveryBoy->exceedsCashLimit()) {
            $cashLimit = floatval(Setting::get_value('delivery_boy_cash_limit') ?? 2000);
            return CommonHelper::responseError("Cannot assign order. Delivery boy has reached the cash limit of ₹{$cashLimit}. Please collect cash from delivery boy before assigning new orders.");
        }
        
        $order = Order::find($request->order_id);

        if($order) {
            if($order->delivery_boy_id == $request->delivery_boy_id){
                return CommonHelper::responseError("This delivery boy already assign!");
            }
            if($order->active_status == OrderStatusList::$paymentPending){
                return CommonHelper::responseError("Payment is pending. Without payment order can not receive");
            }

            // Calculate delivery boy bonus based on distance
            $bonusDetails = $this->calculateDeliveryBoyBonus($deliveryBoy, $order);
            $bonus_amount = $bonusDetails['bonus_amount'];

            $order->delivery_boy_bonus_details = $bonusDetails;
            $order->delivery_boy_bonus_amount = $bonus_amount;

            $order->delivery_boy_id = $request->delivery_boy_id;
            $order->save();

            try {
                CommonHelper::sendMailOrderStatus($order, true);
                CommonHelper::sendNotificationOrderAssignDeliveryBoy($order);
            }catch ( \Exception $e){
                Log::error("Delivery boy assigned on order Send mail error :",[$e->getMessage()] );
            }

            return CommonHelper::responseSuccess("Delivery boy assigned Successfully for this order!");
        }else{
            return CommonHelper::responseError("Order Not found!");
        }

    }

    public function updateSellerOrderStatus(Request $request){
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer',
            'status' => 'required|integer|in:1,2',
            'reason' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

            try {
            $order = Order::find($request->order_id);
            if (!$order) {
                return CommonHelper::responseError("Order not found!");
            }

            $user = auth()->user();
            $seller = $user->seller;

            // Allow Admin/Super Admin to act on behalf: get seller from order's first item
            if (!$seller) {
                $roleName = $user->role && $user->role->name ? $user->role->name : '';
                if (in_array($roleName, ['Admin', 'Super Admin'])) {
                    $firstItem = $order->items()->first();
                    if ($firstItem && $firstItem->seller_id) {
                        $seller = Seller::find($firstItem->seller_id);
                    }
                }
            }

            if (!$seller) {
                return CommonHelper::responseError("Seller not found! Only seller or admin can update this status.");
            }

            $isAdminAction = !auth()->user()->seller;

            // Check if order is already accepted and trying to accept again
            if ($order->seller_order_status == 1 && $request->status == 1) {
                return CommonHelper::responseError("This order is already accepted!");
            }

            if($order->seller_order_status == 2 && $request->status == 1){
                return CommonHelper::responseError("This order is already rejected!");
            }
            // Check if order is already rejected and trying to reject again
            if ($order->seller_order_status == 1 && $request->status == 2) {
                return CommonHelper::responseError("This order is already accepted!");
            }

            if($order->seller_order_status == 2 && $request->status == 2){
                return CommonHelper::responseError("This order is already rejected!");
            }
            
            // Update the order with seller status
            $order->seller_order_status = $request->status;
            if ($request->status == 2 && $request->reason) {
                $order->seller_order_reject_reason = $request->reason;
            }
            
            // When seller accepts order, set active_status to 9 (Packing)
            if ($request->status == 1) {
                $order->active_status = OrderStatusList::$packing;
                
                // Update order items status to packing
                $order->items()->update(['active_status' => OrderStatusList::$packing]);
                
                // Log order status change
                $orderStatus = [
                    'order_id' => $order->id,
                    'order_item_id' => 0,
                    'status' => OrderStatusList::$packing,
                    'created_by' => auth()->user()->id,
                    'user_type' => auth()->user()->role_id,
                ];
                CommonHelper::setOrderStatus($orderStatus);
                
                // Send notification only when order is accepted
                try {
                    CommonHelper::sendNotificationOrderStatus($order);
                } catch (\Exception $e) {
                    Log::error("Error sending notification on order accept: " . $e->getMessage());
                }
                
                // Send order requests to nearby delivery boys only when accepted
                \App\Services\OrderNotificationService::sendOrderRequests($order);
            }
            
            $order->save();

            // Record in seller order action history (for admin panel and penalty)
            $action = $request->status == 1 ? SellerOrderActionHistory::ACTION_ACCEPT : SellerOrderActionHistory::ACTION_REJECT;
            SellerOrderActionHistory::create([
                'seller_id' => $seller->id,
                'order_id' => $order->id,
                'action' => $action,
                'order_amount' => (float) ($order->final_total ?? 0),
                'reason' => $request->status == 2 ? ($request->reason ?? null) : null,
            ]);

            // Penalty: if seller rejects 3 orders in a day (not yet penalized), deduct 5% of each of those 3 orders from wallet (only when seller does the reject, not admin)
            if ($request->status == 2 && !$isAdminAction) {
                $todayStart = Carbon::now()->startOfDay();
                $todayEnd = Carbon::now()->endOfDay();
                $todayRejectsNotPenalized = SellerOrderActionHistory::where('seller_id', $seller->id)
                    ->where('action', SellerOrderActionHistory::ACTION_REJECT)
                    ->whereBetween('created_at', [$todayStart, $todayEnd])
                    ->where('penalty_applied', false)
                    ->orderBy('id', 'desc')
                    ->get();

                if ($todayRejectsNotPenalized->count() >= 3) {
                    $threeRejects = $todayRejectsNotPenalized->take(3);
                    $totalPenalty = 0;
                    foreach ($threeRejects as $hist) {
                        $penalty = round($hist->order_amount * 0.05, 2);
                        $hist->update(['penalty_applied' => true, 'penalty_amount' => $penalty]);
                        $totalPenalty += $penalty;
                    }
                    $currentBalance = CommonHelper::getSellerWalletBalance($seller->id);
                    $newBalance = $currentBalance - $totalPenalty;
                    CommonHelper::updateSellerWalletBalance($newBalance, $seller->id);
                    $penaltyTxn = new SellerWalletTransaction();
                    $penaltyTxn->order_id = $threeRejects->first()->order_id;
                    $penaltyTxn->order_item_id = null;
                    $penaltyTxn->seller_id = $seller->id;
                    $penaltyTxn->type = 'debit';
                    $penaltyTxn->amount = $totalPenalty;
                    $penaltyTxn->message = 'Penalty: 5% deducted for rejecting 3 orders on ' . Carbon::now()->format('Y-m-d');
                    $penaltyTxn->status = 1;
                    $penaltyTxn->save();
                    Log::info('Seller penalty applied', ['seller_id' => $seller->id, 'amount' => $totalPenalty, 'orders' => $threeRejects->pluck('order_id')->toArray()]);
                }
            }

            $statusText = $request->status == 1 ? "accepted" : "rejected";
            return CommonHelper::responseSuccess("Order has been {$statusText} successfully!");

        } catch (\Exception $e) {
            Log::error("Error updating seller order status: " . $e->getMessage());
            return CommonHelper::responseError("Something went wrong!");
        }
    }

    /**
     * Get delivery boy live location for seller panel
     * This API returns delivery boy's current location for orders that are accepted but not yet picked up
     */
    public function getDeliveryBoyLiveLocation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer|exists:orders,id',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            // Check if the authenticated user is a seller
            $seller = auth()->user()->seller;
            if (!$seller) {
                return CommonHelper::responseError("Seller not found!");
            }

            // Get the order and verify it belongs to this seller
            $order = Order::with(['deliveryBoy', 'items.seller'])
                ->whereHas('items', function($query) use ($seller) {
                    $query->where('seller_id', $seller->id);
                })
                ->find($request->order_id);

            if (!$order) {
                return CommonHelper::responseError("Order not found or does not belong to you!");
            }

            // Check if delivery boy has accepted the order
            if (!$order->delivery_boy_id || $order->delivery_boy_id == 0) {
                return CommonHelper::responseError("Delivery boy has not accepted this order yet.");
            }

            // Check if order has already been picked up from seller
            if ($order->order_picked_at) {
                return CommonHelper::responseError("Delivery boy has already picked up the order from your location.");
            }

            // Allow location tracking from when delivery boy accepts order until pickup
            // Status can be: 3 (Delivery Boy Assigned) or 4 (Reached Seller) - both are before pickup
            $allowedStatuses = [
                OrderStatusList::$processed,  // 3 = Delivery Boy Assigned
                OrderStatusList::$shipped,    // 4 = Reached Seller (but not yet picked up)
            ];
            
            if (!in_array($order->active_status, $allowedStatuses)) {
                return CommonHelper::responseError("Delivery boy location is only available after order acceptance and until pickup.");
            }

            // Get delivery boy information
            $deliveryBoy = $order->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy information not found.");
            }

            // Check if delivery boy location is available
            if (!$deliveryBoy->latitude || !$deliveryBoy->longitude) {
                return CommonHelper::responseError("Delivery boy location is not available at the moment.");
            }

            // Get seller location from first order item's seller
            $sellerInfo = null;
            $distanceToSeller = null;
            $estimatedTimeToSeller = null;
            
            if ($order->items && $order->items->count() > 0) {
                $sellerInfo = $order->items->first()->seller;
                
                // Calculate distance from delivery boy to seller
                if ($sellerInfo && $sellerInfo->latitude && $sellerInfo->longitude) {
                    try {
                        $distanceResult = LocationService::calculateDistance(
                            $deliveryBoy->latitude,
                            $deliveryBoy->longitude,
                            $sellerInfo->latitude,
                            $sellerInfo->longitude
                        );
                        
                        $distanceToSeller = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                        $estimatedTimeToSeller = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                    } catch (\Exception $e) {
                        Log::error('Distance calculation error: ' . $e->getMessage());
                    }
                }
            }

            // Prepare response data
            // Handle last_location_update - it might be string or Carbon instance
            $lastLocationUpdate = null;
            if ($deliveryBoy->last_location_update) {
                if (is_string($deliveryBoy->last_location_update)) {
                    $lastLocationUpdate = Carbon::parse($deliveryBoy->last_location_update)->format('Y-m-d H:i:s');
                } elseif ($deliveryBoy->last_location_update instanceof \Carbon\Carbon || $deliveryBoy->last_location_update instanceof \DateTime) {
                    $lastLocationUpdate = $deliveryBoy->last_location_update->format('Y-m-d H:i:s');
                }
            }
            
            // Handle delivery_boy_assigned_at - it should be Carbon but check anyway
            $orderAssignedAt = null;
            if ($order->delivery_boy_assigned_at) {
                if (is_string($order->delivery_boy_assigned_at)) {
                    $orderAssignedAt = Carbon::parse($order->delivery_boy_assigned_at)->format('Y-m-d H:i:s');
                } elseif ($order->delivery_boy_assigned_at instanceof \Carbon\Carbon || $order->delivery_boy_assigned_at instanceof \DateTime) {
                    $orderAssignedAt = $order->delivery_boy_assigned_at->format('Y-m-d H:i:s');
                }
            }
            
            $responseData = [
                'order_id' => $order->id,
                'order_status' => $order->active_status,
                'delivery_status' => $order->delivery_status ?? 'assigned',
                'delivery_boy' => [
                    'id' => $deliveryBoy->id,
                    'name' => $deliveryBoy->name,
                    'mobile' => $deliveryBoy->mobile,
                    'latitude' => floatval($deliveryBoy->latitude),
                    'longitude' => floatval($deliveryBoy->longitude),
                    'last_location_update' => $lastLocationUpdate,
                ],
                'seller_location' => $sellerInfo ? [
                    'id' => $sellerInfo->id,
                    'name' => $sellerInfo->name,
                    'latitude' => floatval($sellerInfo->latitude),
                    'longitude' => floatval($sellerInfo->longitude),
                    'address' => $sellerInfo->formatted_address ?? $sellerInfo->address ?? '',
                ] : null,
                'distance_to_seller' => $distanceToSeller ? round($distanceToSeller, 2) : null,
                'distance_to_seller_km' => $distanceToSeller ? round($distanceToSeller, 2) : null,
                'estimated_time_to_seller' => $estimatedTimeToSeller,
                'order_assigned_at' => $orderAssignedAt,
                'is_picked_up' => $order->order_picked_at ? true : false,
            ];

            return CommonHelper::responseWithData($responseData);

        } catch (\Exception $e) {
            Log::error("Error getting delivery boy live location: " . $e->getMessage());
            return CommonHelper::responseError("Something went wrong while fetching delivery boy location!");
        }
    }

    /**
     * Track delivery boy live location for seller (GET endpoint for polling)
     * This API returns delivery boy's current location for orders that are accepted but not yet picked up
     * Use this endpoint for real-time tracking/polling
     */
    public function trackDeliveryBoyLocation(Request $request, $order_id)
    {
        try {
            // Check if the authenticated user is a seller
            $seller = auth()->user()->seller;
            if (!$seller) {
                return CommonHelper::responseError("Seller not found!");
            }

            // Get the order and verify it belongs to this seller
            $order = Order::with(['deliveryBoy', 'items.seller'])
                ->whereHas('items', function($query) use ($seller) {
                    $query->where('seller_id', $seller->id);
                })
                ->find($order_id);

            if (!$order) {
                return CommonHelper::responseError("Order not found or does not belong to you!");
            }

            // Check if delivery boy has accepted the order
            if (!$order->delivery_boy_id || $order->delivery_boy_id == 0) {
                return CommonHelper::responseError("Delivery boy has not accepted this order yet.");
            }

            // Check if order has already been picked up from seller
            if ($order->order_picked_at) {
                return CommonHelper::responseError("Delivery boy has already picked up the order from your location.");
            }

            // Allow location tracking from when delivery boy accepts order until pickup
            // Status can be: 3 (Delivery Boy Assigned) or 4 (Reached Seller) - both are before pickup
            $allowedStatuses = [
                OrderStatusList::$processed,  // 3 = Delivery Boy Assigned
                OrderStatusList::$shipped,    // 4 = Reached Seller (but not yet picked up)
            ];
            
            if (!in_array($order->active_status, $allowedStatuses)) {
                return CommonHelper::responseError("Delivery boy location is only available after order acceptance and until pickup.");
            }

            // Get delivery boy information
            $deliveryBoy = $order->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy information not found.");
            }

            // Check if delivery boy location is available
            if (!$deliveryBoy->latitude || !$deliveryBoy->longitude) {
                return CommonHelper::responseError("Delivery boy location is not available at the moment.");
            }

            // Get seller location from first order item's seller
            $sellerInfo = null;
            $distanceToSeller = null;
            $estimatedTimeToSeller = null;
            
            if ($order->items && $order->items->count() > 0) {
                $sellerInfo = $order->items->first()->seller;
                
                // Calculate distance from delivery boy to seller
                if ($sellerInfo && $sellerInfo->latitude && $sellerInfo->longitude) {
                    try {
                        $distanceResult = LocationService::calculateDistance(
                            $deliveryBoy->latitude,
                            $deliveryBoy->longitude,
                            $sellerInfo->latitude,
                            $sellerInfo->longitude
                        );
                        
                        $distanceToSeller = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                        $estimatedTimeToSeller = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                    } catch (\Exception $e) {
                        Log::error('Distance calculation error: ' . $e->getMessage());
                    }
                }
            }

            // Prepare response data
            // Handle last_location_update - it might be string or Carbon instance
            $lastLocationUpdate = null;
            if ($deliveryBoy->last_location_update) {
                if (is_string($deliveryBoy->last_location_update)) {
                    $lastLocationUpdate = Carbon::parse($deliveryBoy->last_location_update)->format('Y-m-d H:i:s');
                } elseif ($deliveryBoy->last_location_update instanceof \Carbon\Carbon || $deliveryBoy->last_location_update instanceof \DateTime) {
                    $lastLocationUpdate = $deliveryBoy->last_location_update->format('Y-m-d H:i:s');
                }
            }
            
            // Handle delivery_boy_assigned_at - it should be Carbon but check anyway
            $orderAssignedAt = null;
            if ($order->delivery_boy_assigned_at) {
                if (is_string($order->delivery_boy_assigned_at)) {
                    $orderAssignedAt = Carbon::parse($order->delivery_boy_assigned_at)->format('Y-m-d H:i:s');
                } elseif ($order->delivery_boy_assigned_at instanceof \Carbon\Carbon || $order->delivery_boy_assigned_at instanceof \DateTime) {
                    $orderAssignedAt = $order->delivery_boy_assigned_at->format('Y-m-d H:i:s');
                }
            }
            
            $responseData = [
                'order_id' => $order->id,
                'order_status' => $order->active_status,
                'delivery_status' => $order->delivery_status ?? 'assigned',
                'delivery_boy' => [
                    'id' => $deliveryBoy->id,
                    'name' => $deliveryBoy->name,
                    'mobile' => $deliveryBoy->mobile,
                    'latitude' => floatval($deliveryBoy->latitude),
                    'longitude' => floatval($deliveryBoy->longitude),
                    'last_location_update' => $lastLocationUpdate,
                ],
                'seller_location' => $sellerInfo ? [
                    'id' => $sellerInfo->id,
                    'name' => $sellerInfo->name,
                    'latitude' => floatval($sellerInfo->latitude),
                    'longitude' => floatval($sellerInfo->longitude),
                    'address' => $sellerInfo->formatted_address ?? $sellerInfo->address ?? '',
                ] : null,
                'distance_to_seller' => $distanceToSeller ? round($distanceToSeller, 2) : null,
                'distance_to_seller_km' => $distanceToSeller ? round($distanceToSeller, 2) : null,
                'estimated_time_to_seller' => $estimatedTimeToSeller,
                'order_assigned_at' => $orderAssignedAt,
                'is_picked_up' => $order->order_picked_at ? true : false,
            ];

            return CommonHelper::responseWithData($responseData);

        } catch (\Exception $e) {
            Log::error("Error tracking delivery boy location: " . $e->getMessage());
            return CommonHelper::responseError("Something went wrong while tracking delivery boy location!");
        }
    }

    public function updateItemsStatus(Request $request){
        $validator = Validator::make($request->all(),[
            'ids' => 'required',
            'status_id' => 'required',
        ], [
            'ids.required' => 'The Item id field is required.',
            'status_id.required' => 'The status field is required.',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $ids = explode(",",$request->ids);
        foreach ($ids as $key => $id){
            $orderItem = OrderItem::find($id);
            $orderItem->active_status = $request->status_id;
            $orderItem->save();

            $orderStatus = array();
            $orderStatus["order_id"] = $orderItem->order_id;
            $orderStatus["order_item_id"] = $id;
            $orderStatus["status"] = $request->status_id;
            $orderStatus["created_by"] = auth()->user()->id;
            $orderStatus["user_type"] = auth()->user()->role_id;
            CommonHelper::setOrderStatus($orderStatus);
        }
        return CommonHelper::responseSuccess("Order Updated Successfully!");
    }

    /**
     * Get delivery steps for an order
     * Returns current step, next step, and data according to next step
     */
    public function getDeliverySteps(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer|exists:orders,id',
        ], [
            'order_id.required' => 'The Order id field is required.',
            'order_id.exists' => 'Order not found.',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            $order = Order::with([
                'items.productVariant.product',
                'items.seller',
                'user',
                'deliveryBoy'
            ])->find($request->order_id);

            if (!$order) {
                return CommonHelper::responseError("Order not found!");
            }

            $order->refresh();

            // Determine current step and next step based on order status
            $currentStep = $this->determineCurrentStep($order);
            $nextStep = $this->determineNextStep($currentStep);

            // Get basic order and delivery details (always included)
            $basicOrderDetails = $this->getBasicOrderDetails($order);
            $basicDeliveryDetails = $this->getBasicDeliveryDetails($order);

            // Get customer and seller info (always included in every step)
            $customerInfo = $this->getCustomerInfo($order);
            $sellerInfo = $this->getSellerInfo($order);

            // Get step-specific data based on next step
            $stepData = $this->getStepData($order, $nextStep);

            $response = [
                'current_step' => $currentStep,
                'next_step' => $nextStep,
                'order' => $basicOrderDetails,
                'delivery' => $basicDeliveryDetails,
                'customer' => $customerInfo,
                'seller' => $sellerInfo,
                'step_data' => $stepData,
                '_step_debug' => [
                    'active_status' => $order->getRawOriginal('active_status') ?? $order->active_status,
                    'delivery_status' => $order->getRawOriginal('delivery_status') ?? $order->delivery_status,
                    'is_reached_customer' => $this->isOrderReachedCustomer($order),
                ],
            ];

            return CommonHelper::responseWithData($response);

        } catch (\Exception $e) {
            Log::error("Error getting delivery steps: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'order_id' => $request->order_id ?? null
            ]);
            return CommonHelper::responseError("Something went wrong while fetching delivery steps! Error: " . $e->getMessage());
        }
    }

    /**
     * Check if order is in "reached customer" state (delivery boy at customer location).
     * Handles different delivery_status values and active_status by ID or status name.
     */
    private function isOrderReachedCustomer($order)
    {
        $activeStatus = $order->getRawOriginal('active_status') ?? $order->active_status;
        $deliveryStatus = $order->getRawOriginal('delivery_status') ?? $order->delivery_status;

        $ds = $deliveryStatus ? trim((string) $deliveryStatus) : '';
        $dsLower = strtolower($ds);
        if ($ds === 'reached_customer' || $dsLower === 'reached_customer') {
            return true;
        }
        if ($ds !== '' && str_contains($dsLower, 'reached') && str_contains($dsLower, 'customer')) {
            return true;
        }
        if ((int) $activeStatus === (int) OrderStatusList::$reached) {
            return true;
        }
        $statusRow = OrderStatusList::find($activeStatus);
        if ($statusRow && stripos((string) ($statusRow->status ?? ''), 'reached') !== false) {
            return true;
        }
        $reachedStatusIds = OrderStatusList::whereRaw('LOWER(status) LIKE ?', ['%reached%'])->pluck('id')->toArray();
        if (in_array((int) $activeStatus, $reachedStatusIds, true)) {
            return true;
        }
        return false;
    }

    /**
     * Determine current step based on order status
     */
    private function determineCurrentStep($order)
    {
        try {
            $activeStatus = (int) ($order->getRawOriginal('active_status') ?? $order->active_status);
            $deliveryStatus = (string) ($order->getRawOriginal('delivery_status') ?? $order->delivery_status ?? '');

            if ($deliveryStatus === 'delivered' || $activeStatus === (int) OrderStatusList::$delivered) {
                return 'complete';
            }

            if ($this->isOrderReachedCustomer($order)) {
                try {
                    $customerRating = CustomerRating::where('order_id', $order->id)->first();
                    if ($customerRating) {
                        return 'customer_rating';
                    }
                    $defectImages = $order->getRawOriginal('defect_images') ?? $order->defect_images ?? null;
                    $defectNotes = $order->getRawOriginal('defect_notes') ?? $order->defect_notes ?? null;
                    $hasDefect = ($defectImages !== null && $defectImages !== '' && $defectImages !== '[]')
                        || ($defectNotes !== null && $defectNotes !== '');
                    if ($hasDefect) {
                        return 'customer_rating';
                    }
                } catch (\Throwable $e) {
                    Log::warning('determineCurrentStep reached_customer sub-check: ' . $e->getMessage());
                }
                return 'product_verification';
            }

            // Check if order is picked up (from delivery boy app or admin panel status: Shipped / Out for delivery)
            if ($order->active_status == OrderStatusList::$shipped || $order->active_status == OrderStatusList::$outForDelivery) {
                $firstItem = $order->items ? $order->items->first() : null;
                if ($firstItem && $firstItem->seller_id && $order->delivery_boy_id) {
                    $sellerRating = SellerRating::where('seller_id', $firstItem->seller_id)
                        ->where('delivery_boy_id', $order->delivery_boy_id)
                        ->where('order_id', $order->id)
                        ->first();
                    if ($sellerRating) {
                        return 'seller_rating';
                    }
                }
                return 'pickup';
            }
            if ($order->delivery_status == 'picked_up' || $order->order_picked_at) {
                // Get first item's seller to check for rating
                $firstItem = $order->items ? $order->items->first() : null;
                if ($firstItem && $firstItem->seller_id && $order->delivery_boy_id) {
                    $sellerRating = SellerRating::where('seller_id', $firstItem->seller_id)
                        ->where('delivery_boy_id', $order->delivery_boy_id)
                        ->where('order_id', $order->id)
                        ->first();
                    
                    if ($sellerRating) {
                        // Seller rating done, so we're at seller_rating step
                        return 'seller_rating';
                    }
                }
                // Order picked up but seller rating not done yet, so we're at pickup step
                return 'pickup';
            }

            // Check if delivery boy reached seller/store
            if ($order->delivery_status == 'reached_seller') {
                return 'reached_store';
            }

            // Check if seller accepted order
            // If seller accepted, we're at "accepted" step
            // But only if we haven't progressed further (no pickup, no reached customer, etc.)
            if ($order->seller_order_status == 1 && 
                $order->delivery_status != 'picked_up' && 
                !$this->isOrderReachedCustomer($order) &&
                $order->delivery_status != 'reached_seller' &&
                !$order->order_picked_at) {
                return 'accepted';
            }

            return 'pending';
        } catch (\Exception $e) {
            Log::error('Error in determineCurrentStep: ' . $e->getMessage());
            return 'pending'; // Default to pending on error
        }
    }

    /**
     * Determine next step based on current step
     */
    private function determineNextStep($currentStep)
    {
        $stepFlow = [
            'pending' => 'accepted',
            'accepted' => 'reached_store',
            'reached_store' => 'pickup',
            'pickup' => 'seller_rating',
            'seller_rating' => 'reached_customer',
            'reached_customer' => 'product_verification',
            'product_verification' => 'customer_rating',
            'customer_rating' => 'complete',
            'complete' => null
        ];

        return $stepFlow[$currentStep] ?? null;
    }

    /**
     * Get basic order details (always included in response)
     */
    private function getBasicOrderDetails($order)
    {
        return [
            'id' => $order->id,
            'order_id' => $order->orders_id ?? $order->id,
            'total' => floatval($order->total),
            'delivery_charge' => floatval($order->delivery_charge),
            'final_total' => floatval($order->final_total),
            'payment_method' => $order->payment_method,
            'active_status' => $order->active_status,
            'delivery_time' => $order->delivery_time,
            'created_at' => $order->created_at ? $order->created_at->format('Y-m-d H:i:s') : null,
        ];
    }

    /**
     * Get basic delivery details (always included in response)
     */
    private function getBasicDeliveryDetails($order)
    {
        $deliveryBoy = $order->deliveryBoy;
        
        return [
            'delivery_boy_id' => $order->delivery_boy_id,
            'delivery_boy_name' => $deliveryBoy ? $deliveryBoy->name : null,
            'delivery_boy_mobile' => $deliveryBoy ? $deliveryBoy->mobile : null,
            'delivery_status' => $order->delivery_status,
            'delivery_boy_assigned_at' => $order->delivery_boy_assigned_at ? $order->delivery_boy_assigned_at->format('Y-m-d H:i:s') : null,
            'order_picked_at' => $order->order_picked_at ? $order->order_picked_at->format('Y-m-d H:i:s') : null,
            'delivery_completed_at' => $order->delivery_completed_at ? $order->delivery_completed_at->format('Y-m-d H:i:s') : null,
            'total_distance_covered' => $order->total_distance_covered ? floatval($order->total_distance_covered) : null,
            'delivery_duration_minutes' => $order->delivery_duration_minutes,
        ];
    }

    /**
     * Get customer info (always included in response)
     */
    private function getCustomerInfo($order)
    {
        try {
            $user = $order->user;
            
            // Get customer address
            $address = null;
            if ($order->address_id) {
                $userAddress = UserAddress::find($order->address_id);
                if ($userAddress) {
                    $address = [
                        'id' => $userAddress->id,
                        'address' => $userAddress->address ?? $order->address,
                        'latitude' => $userAddress->latitude ? floatval($userAddress->latitude) : ($order->latitude ? floatval($order->latitude) : null),
                        'longitude' => $userAddress->longitude ? floatval($userAddress->longitude) : ($order->longitude ? floatval($order->longitude) : null),
                    ];
                }
            } else {
                $address = [
                    'address' => $order->address,
                    'latitude' => $order->latitude ? floatval($order->latitude) : null,
                    'longitude' => $order->longitude ? floatval($order->longitude) : null,
                ];
            }

            return [
                'id' => $user ? $user->id : null,
                'name' => $user ? $user->name : null,
                'mobile' => $user ? ($user->mobile ?? $order->mobile) : $order->mobile,
                'email' => $user ? $user->email : null,
                'address' => $address,
            ];
        } catch (\Exception $e) {
            Log::error('Error in getCustomerInfo: ' . $e->getMessage());
            return [
                'mobile' => $order->mobile ?? null,
                'address' => [
                    'address' => $order->address ?? null,
                    'latitude' => $order->latitude ? floatval($order->latitude) : null,
                    'longitude' => $order->longitude ? floatval($order->longitude) : null,
                ],
            ];
        }
    }

    /**
     * Get seller info (always included in response)
     */
    private function getSellerInfo($order)
    {
        try {
            $firstItem = $order->items ? $order->items->first() : null;
            $seller = $firstItem ? $firstItem->seller : null;

            if (!$seller) {
                return null;
            }

            return [
                'id' => $seller->id,
                'name' => $seller->name,
                'store_name' => $seller->store_name,
                'logo' => $seller->logo_url ?? null,
                'address' => $seller->formatted_address ?? $seller->street ?? '',
                'latitude' => $seller->latitude ? floatval($seller->latitude) : null,
                'longitude' => $seller->longitude ? floatval($seller->longitude) : null,
                'mobile' => $seller->mobile,
                'email' => $seller->email ?? null,
                'average_rating' => $seller->average_rating ? floatval($seller->average_rating) : 0,
                'total_ratings' => intval($seller->total_ratings ?? 0),
            ];
        } catch (\Exception $e) {
            Log::error('Error in getSellerInfo: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get step-specific data based on next step
     */
    private function getStepData($order, $nextStep)
    {
        if (!$nextStep) {
            return null;
        }

        switch ($nextStep) {
            case 'reached_store':
                return $this->getReachedStoreData($order);
            
            case 'pickup':
                return $this->getPickupData($order);
            
            case 'seller_rating':
                return $this->getSellerRatingData($order);
            
            case 'reached_customer':
                return $this->getReachedCustomerData($order);
            
            case 'product_verification':
                return $this->getProductVerificationData($order);
            
            case 'customer_rating':
                return $this->getCustomerRatingData($order);
            
            case 'complete':
                return $this->getCompleteData($order);
            
            default:
                return null;
        }
    }

    /**
     * Get data for reached_store step
     */
    private function getReachedStoreData($order)
    {
        $firstItem = $order->items ? $order->items->first() : null;
        if (!$firstItem || !$firstItem->seller) {
            return null;
        }

        $seller = $firstItem->seller;
        $deliveryBoy = $order->deliveryBoy;

        // Calculate distance and time from delivery boy to seller
        $distance = null;
        $time = null;

        if ($deliveryBoy && $deliveryBoy->latitude && $deliveryBoy->longitude && 
            $seller->latitude && $seller->longitude) {
            try {
                $distanceResult = LocationService::calculateDistance(
                    floatval($deliveryBoy->latitude),
                    floatval($deliveryBoy->longitude),
                    floatval($seller->latitude),
                    floatval($seller->longitude)
                );
                
                $distance = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                $time = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
            } catch (\Exception $e) {
                Log::error('Distance calculation error: ' . $e->getMessage());
            }
        }

        return [
            'store' => [
                'id' => $seller->id,
                'name' => $seller->name,
                'store_name' => $seller->store_name,
                'logo' => $seller->logo_url ?? null,
                'address' => $seller->formatted_address ?? $seller->street ?? '',
                'latitude' => $seller->latitude ? floatval($seller->latitude) : null,
                'longitude' => $seller->longitude ? floatval($seller->longitude) : null,
                'mobile' => $seller->mobile,
            ],
            'distance_km' => $distance ? round($distance, 2) : null,
            'estimated_time' => $time,
            'order_id' => $order->id,
        ];
    }

    /**
     * Get data for pickup step
     */
    private function getPickupData($order)
    {
        try {
            $firstItem = $order->items ? $order->items->first() : null;
            $seller = $firstItem ? $firstItem->seller : null;

            // Get product details
            $productDetails = [];
            if ($order->items) {
                foreach ($order->items as $item) {
                    $product = $item->productVariant ? $item->productVariant->product : null;
                    $productDetails[] = [
                        'id' => $item->id,
                        'product_name' => $product ? $product->name : 'N/A',
                        'variant_name' => $item->productVariant ? $item->productVariant->measurement : null,
                        'quantity' => intval($item->quantity),
                        'price' => floatval($item->price),
                        'sub_total' => floatval($item->sub_total),
                        'image' => $item->image_url ?? null,
                    ];
                }
            }

            return [
                'otp' => $order->seller_pickup_otp ?? null,
                'products' => $productDetails,
                'order_id' => $order->id,
                'seller' => $seller ? [
                    'id' => $seller->id,
                    'name' => $seller->name,
                    'store_name' => $seller->store_name,
                    'mobile' => $seller->mobile,
                ] : null,
            ];
        } catch (\Exception $e) {
            Log::error('Error in getPickupData: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get data for seller_rating step
     */
    private function getSellerRatingData($order)
    {
        try {
            $firstItem = $order->items ? $order->items->first() : null;
            $seller = $firstItem ? $firstItem->seller : null;

            return [
                'seller' => $seller ? [
                    'id' => $seller->id,
                    'name' => $seller->name,
                    'store_name' => $seller->store_name,
                    'logo' => $seller->logo_url ?? null,
                    'mobile' => $seller->mobile,
                    'average_rating' => $seller->average_rating ? floatval($seller->average_rating) : 0,
                    'total_ratings' => intval($seller->total_ratings ?? 0),
                ] : null,
                'order_id' => $order->id,
            ];
        } catch (\Exception $e) {
            Log::error('Error in getSellerRatingData: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get data for reached_customer step
     */
    private function getReachedCustomerData($order)
    {
        try {
            $user = $order->user;
            $deliveryBoy = $order->deliveryBoy;

            // Get customer address
            $address = null;
            if ($order->address_id) {
                $userAddress = UserAddress::find($order->address_id);
                if ($userAddress) {
                    $address = [
                        'id' => $userAddress->id,
                        'address' => $userAddress->address ?? $order->address,
                        'latitude' => $userAddress->latitude ? floatval($userAddress->latitude) : ($order->latitude ? floatval($order->latitude) : null),
                        'longitude' => $userAddress->longitude ? floatval($userAddress->longitude) : ($order->longitude ? floatval($order->longitude) : null),
                    ];
                }
            } else {
                $address = [
                    'address' => $order->address,
                    'latitude' => $order->latitude ? floatval($order->latitude) : null,
                    'longitude' => $order->longitude ? floatval($order->longitude) : null,
                ];
            }

            // Calculate distance and time from delivery boy to customer
            $distance = null;
            $time = null;

            if ($deliveryBoy && $deliveryBoy->latitude && $deliveryBoy->longitude && 
                $address && isset($address['latitude']) && $address['latitude'] && isset($address['longitude']) && $address['longitude']) {
                try {
                    $distanceResult = LocationService::calculateDistance(
                        floatval($deliveryBoy->latitude),
                        floatval($deliveryBoy->longitude),
                        floatval($address['latitude']),
                        floatval($address['longitude'])
                    );
                    
                    $distance = is_array($distanceResult) ? $distanceResult['distance'] : $distanceResult;
                    $time = is_array($distanceResult) ? ($distanceResult['duration_text'] ?? null) : null;
                } catch (\Exception $e) {
                    Log::error('Distance calculation error: ' . $e->getMessage());
                }
            }

            return [
                'customer' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'mobile' => $user->mobile ?? $order->mobile,
                    'email' => $user->email,
                ] : [
                    'mobile' => $order->mobile,
                ],
                'address' => $address,
                'distance_km' => $distance ? round($distance, 2) : null,
                'estimated_time' => $time,
                'order_id' => $order->id,
            ];
        } catch (\Exception $e) {
            Log::error('Error in getReachedCustomerData: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get data for product_verification step
     */
    private function getProductVerificationData($order)
    {
        // Get product details for verification
        $productDetails = [];
        foreach ($order->items as $item) {
            $product = $item->productVariant ? $item->productVariant->product : null;
            $productDetails[] = [
                'id' => $item->id,
                'product_name' => $product ? $product->name : 'N/A',
                'variant_name' => $item->productVariant ? $item->productVariant->measurement : null,
                'quantity' => intval($item->quantity),
                'price' => floatval($item->price),
                'sub_total' => floatval($item->sub_total),
                'image' => $item->image_url ?? null,
            ];
        }

        return [
            'products' => $productDetails,
            'order_id' => $order->id,
            'defect_images' => $order->defect_images ?? null,
            'defect_notes' => $order->defect_notes ?? null,
        ];
    }

    /**
     * Get data for customer_rating step
     */
    private function getCustomerRatingData($order)
    {
        try {
            $user = $order->user;

            // Get product details
            $productDetails = [];
            if ($order->items) {
                foreach ($order->items as $item) {
                    $product = $item->productVariant ? $item->productVariant->product : null;
                    $productDetails[] = [
                        'id' => $item->id,
                        'product_name' => $product ? $product->name : 'N/A',
                        'variant_name' => $item->productVariant ? $item->productVariant->measurement : null,
                        'quantity' => intval($item->quantity),
                        'price' => floatval($item->price),
                        'sub_total' => floatval($item->sub_total),
                        'image' => $item->image_url ?? null,
                    ];
                }
            }

            return [
                'customer' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'mobile' => $user->mobile ?? $order->mobile,
                    'email' => $user->email,
                ] : [
                    'mobile' => $order->mobile,
                ],
                'order' => [
                    'id' => $order->id,
                    'order_id' => $order->orders_id ?? $order->id,
                    'total' => floatval($order->total),
                    'final_total' => floatval($order->final_total),
                    'payment_method' => $order->payment_method,
                ],
                'products' => $productDetails,
            ];
        } catch (\Exception $e) {
            Log::error('Error in getCustomerRatingData: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get data for complete step
     */
    private function getCompleteData($order)
    {
        return [
            'order_id' => $order->id,
            'status' => 'completed',
            'completed_at' => $order->delivery_completed_at ? $order->delivery_completed_at->format('Y-m-d H:i:s') : null,
        ];
    }

}

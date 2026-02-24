<?php

namespace App\Http\Controllers\API\Customer;

use App\Helpers\CommonHelper;
use App\Helpers\ProductHelper;
use App\Helpers\Paypal;
use App\Helpers\PaypalClient;
use App\Helpers\Paystack;
use App\Helpers\Paytm;
use App\Helpers\TransactionHelper;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AppUsage;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\OrderStatusList;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\WalletTransaction;
use App\Models\Unit;
use App\Models\User;
use App\Models\LiveTracking;
use App\Models\PromoCode;
use App\Models\ReturnRequest;
use App\Models\PanelNotification;
use App\Notifications\OrderNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Response;
use Illuminate\Validation\Rule;
use App\Jobs\SendEmailJob;

class OrderApiController extends Controller
{
    public function placeOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'delivery_time' => 'required',
            'payment_method' => 'required',
            'address_id' => 'required',
            'quantity' => 'required'
        ], [
            'required' => 'The :attribute field is required.',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $user = auth()->user();
        if (!isset($user->status) || $user->status == 0) {
            return CommonHelper::responseError(__('not_allowed_to_place_order_as_your_account_is_de_activated'));
        }

        /* getting user address data */
        $address_id = $request->address_id;
        $user_address = CommonHelper::getUserAddress($request->address_id);
        if (!empty($user_address)) {
            $address = $user_address->address . ' ' . $user_address->landmark . ' ' . $user_address->area . ' ' . $user_address->city . ' ' . $user_address->state . ' ' . $user_address->country . '-' . $user_address->pincode . ' ' . $user_address->name . ' ' . $user_address->mobile . '/' . $user_address->alternate_mobile;
            $mobile = $user_address->mobile;
            $latitude = $user_address->latitude;
            $longitude = $user_address->longitude;
            $pincode_id = $user_address->pincode_id;
            $area_id = $user_address->area_id ?? 0;
        } else {
            return CommonHelper::responseError(__('something_is_missing_in_your_address'));
        }

        $user_id = auth()->user()->id;
        $order_note = (isset($request->order_note) && !empty($request->order_note)) ? $request->order_note : "";
        $items = $request->product_variant_id;

        // Get payment method first to determine if wallet is being used
        $payment_method = $request->payment_method;

        // For wallet payment, we don't use wallet_used or wallet_balance from request
        // Backend will calculate everything. wallet_used is only for COD with partial wallet
        $wallet_used = 'false';
        if ($payment_method != Transaction::$paymentTypeWallet && $payment_method != 'Wallet' && $payment_method != 'WALLET') {
            // Only get wallet_used from request for non-wallet payment methods (COD with partial wallet)
            $wallet_used = (isset($request->wallet_used) && !empty($request->wallet_used) && ($request->wallet_used == 'true' || $request->wallet_used == '1')) ? 'true' : 'false';
        }

        // Calculate delivery charge and handling fee in backend like cart checkout
        $delivery_charge = 0;
        $handling_fee = 0;

        // Calculate totals in backend instead of taking from frontend
        $total = 0;
        $final_total = 0;

        // Initialize promo code variables - will be validated after total calculation
        $promo_code = "";
        $promo_discount = 0;
        $promo_code_id = 0;

        $delivery_time = (isset($request->delivery_time)) ? $request->delivery_time : "";

        // For wallet payment, we calculate final_total in backend, so we don't need wallet_balance from request
        // wallet_balance from request is only used for partial wallet usage with COD
        // IMPORTANT: Never trust wallet_balance or final_total from frontend for wallet payment
        $wallet_balance = 0;
        if ($payment_method != Transaction::$paymentTypeWallet && $payment_method != 'Wallet' && $payment_method != 'WALLET') {
            // Only get wallet_balance from request for non-wallet payment methods (for partial wallet usage with COD)
            $wallet_balance = (isset($request->wallet_balance) && is_numeric($request->wallet_balance)) ? $request->wallet_balance : 0;
        }
        $formatted_wallet_balance = number_format($wallet_balance, 2);

        // Get and validate tip_amount (optional, max 1000)
        $tip_amount = 0;
        if (isset($request->tip_amount) && $request->tip_amount != "" && is_numeric($request->tip_amount)) {
            $tip_amount = floatval($request->tip_amount);
            if ($tip_amount < 0) {
                return CommonHelper::responseError("Tip amount cannot be negative.");
            }
            if ($tip_amount > 1000) {
                return CommonHelper::responseError("Tip amount cannot exceed 1000 rupees.");
            }
            // Round to 2 decimal places
            $tip_amount = round($tip_amount, 2);
        }

        $active_status = $payment_method == Transaction::$paymentTypeCod ? OrderStatusList::$received : OrderStatusList::$paymentPending;
        if ($payment_method == Transaction::$paymentTypeWallet || $payment_method == 'Wallet' || $payment_method == 'WALLET') {
            $active_status = OrderStatusList::$received;
        }
        $order_from = (isset($request->order_from) && !empty($request->order_from)) ? $request->order_from : 0;

        $status[] = array($active_status, date("d-m-Y h:i:sa"));

        $quantity = $request->quantity;

        $quantity_arr = explode(",", $quantity);
        $item_arr = explode(",", $items);


        foreach ($item_arr as $key => $item) {
            $variant = ProductVariant::where("id", $item)->first();
            if (empty($variant)) {
                return CommonHelper::responseError(__('found_one_or_more_items_in_order_is_not_available_for_order'));
            }
        }

        $item_details = CommonHelper::getProductByVariantId($item_arr);

        // Load category_id for each item by getting product details
        foreach ($item_details as $key => $item) {
            if (isset($item->product_id)) {
                $product = Product::select('category_id')->where('id', $item->product_id)->first();
                $item_details[$key]->category_id = $product->category_id ?? null;
            } else {
                $item_details[$key]->category_id = null;
            }
        }

        // Calculate total in backend like cart checkout
        $total = 0;
        foreach ($item_details as $key => $item) {
            $quantity = $quantity_arr[$key];
            $price = floatval($item->price);
            $discounted_price = (empty($item->discounted_price) || $item->discounted_price == "") ? 0 : floatval($item->discounted_price);
            // Apply price hike for customer-facing views
            if ($discounted_price > 0) {
                $categoryId = $item->category_id ?? null;
                $hikedPrice = CommonHelper::applyPriceHike($discounted_price, $price, $categoryId);
                $finalPrice = $hikedPrice;
            } else {
                $finalPrice = $price;
            }

            // Item total: price only, no tax
            $item_total = $finalPrice * $quantity;
            $total += $item_total;
        }

        // Calculate delivery charge and all other charges using centralized method
        // Get delivery charge based on total amount and location
        $seller_ids = array_values(array_unique(array_column($item_details->toArray(), "seller_id")));
        $delivery_charge_data = \App\Helpers\DeliveryChargeHelper::calculateDeliveryCharges($latitude, $longitude, $seller_ids, $total);

        $delivery_charge = $delivery_charge_data['status'] == 1 ? $delivery_charge_data['data']['total_charge'] : 0;

        // Check if all products are grocery and total >= 499, then make delivery free
        // Prepare items with quantity for grocery check
        $itemsForGroceryCheck = [];
        foreach ($item_details as $key => $item) {
            $itemClone = clone $item;
            $itemClone->qty = $quantity_arr[$key];
            $itemsForGroceryCheck[] = $itemClone;
        }

        // Use central helper function to check grocery products and calculate total
        if (CommonHelper::isGroceryFreeDelivery($itemsForGroceryCheck)) {
            $delivery_charge = 0;
            // Update delivery charge data
            $delivery_charge_data['data']['total_charge'] = 0;
            if (isset($delivery_charge_data['data']['base_charge'])) {
                $delivery_charge_data['data']['base_charge'] = 0;
            }
            if (isset($delivery_charge_data['data']['charges']) && is_array($delivery_charge_data['data']['charges'])) {
                foreach ($delivery_charge_data['data']['charges'] as &$charge) {
                    if (isset($charge['amount'])) {
                        $charge['amount'] = 0;
                    }
                }
            }
        }

        // 15-day free delivery: if user applied a free-delivery promo earlier and it's still valid
        // if (Schema::hasColumn('users', 'free_delivery_until')) {
        //     $userForFreeDelivery = User::find($user_id);
        //     if ($userForFreeDelivery && $userForFreeDelivery->free_delivery_until && Carbon::parse($userForFreeDelivery->free_delivery_until)->isFuture()) {
        //         $delivery_charge = 0;
        //         $delivery_charge_data['data']['total_charge'] = 0;
        //         if (isset($delivery_charge_data['data']['base_charge'])) {
        //             $delivery_charge_data['data']['base_charge'] = 0;
        //         }
        //         if (isset($delivery_charge_data['data']['charges']) && is_array($delivery_charge_data['data']['charges'])) {
        //             foreach ($delivery_charge_data['data']['charges'] as &$charge) {
        //                 if (isset($charge['amount'])) {
        //                     $charge['amount'] = 0;
        //                 }
        //             }
        //         }
        //     }
        // }

        // Validate promo code using backend calculated total (NOT from frontend request)
        // IMPORTANT: Promo code validation happens after backend total calculation, before final_total calculation
        if (isset($request->promocode_id) && $request->promocode_id && $request->promocode_id != "") {
            $code = PromoCode::find($request->promocode_id);


            if (empty($code)) {
                return CommonHelper::responseError("Promo code not found!");
            }

            // Use backend calculated total for promo code validation (NOT from request)
            $promo = CommonHelper::validatePromoCode($user_id, $code->promo_code, $total);

            if ($promo['is_applicable'] == 0) {
                return CommonHelper::responseError($promo['message']);
            }

            if (isset($promo['promo_code_id']) && $request->promocode_id == $promo['promo_code_id']) {
                $promo_discount = $promo['discount'];
                $promo_code = $promo['promo_code'] . "(" . $promo['discount'] . ")";
                $promo_code_id = $promo['promo_code_id'];

                // Check if promo code allows free delivery on any price
                if (isset($promo['allow_free_delivery']) && $promo['allow_free_delivery'] == 1) {
                    $delivery_charge = 0;
                    // Update delivery charge data
                    $delivery_charge_data['data']['total_charge'] = 0;
                    if (isset($delivery_charge_data['data']['base_charge'])) {
                        $delivery_charge_data['data']['base_charge'] = 0;
                    }
                    if (isset($delivery_charge_data['data']['charges']) && is_array($delivery_charge_data['data']['charges'])) {
                        foreach ($delivery_charge_data['data']['charges'] as &$charge) {
                            if (isset($charge['amount'])) {
                                $charge['amount'] = 0;
                            }
                        }
                    }
                }
            }
        }

        // Use centralized calculation method for consistency with cart (includes handling fee + GST + small cart charge)
        // Pass promo_discount to calculateFinalTotal so it's properly applied
        $calculatedTotals = CommonHelper::calculateFinalTotal($total, $delivery_charge, $promo_discount);

        $handling_fee = $calculatedTotals['total_handling_fee']; // This includes handling fee + 18% GST
        $small_cart_charge = $calculatedTotals['small_cart_charge'];

        // Calculate final total using centralized method (promo discount already applied in calculateFinalTotal)
        $final_total = $calculatedTotals['final_total'];

        // Add tip_amount to final_total
        $final_total = $final_total + $tip_amount;

        /* check for negative wallet balance - add to final_total if wallet balance is negative */
        $user_wallet_balance_check = auth()->user()->balance;
        $negative_balance_adjustment = 0;
        if ($user_wallet_balance_check < 0) {
            // If wallet balance is negative, add that amount to final_total
            // e.g., if balance is -20, add +20 to final_total
            $negative_balance_adjustment = abs($user_wallet_balance_check);
            $final_total = $final_total + $negative_balance_adjustment;

            \Log::info("Negative wallet balance adjustment added to order", [
                'user_id' => auth()->user()->id,
                'negative_balance' => $user_wallet_balance_check,
                'adjustment_amount' => $negative_balance_adjustment,
                'final_total_before' => $final_total - $negative_balance_adjustment,
                'final_total_after' => $final_total
            ]);
        }

        // Validate calculated values
        if ($delivery_charge < 0) {
            return CommonHelper::responseError("Delivery charge cannot be negative");
        }
        if ($handling_fee < 0) {
            return CommonHelper::responseError("Handling fee cannot be negative");
        }

        /* check for wallet balance - AFTER promo code validation so final_total includes promo discount */
        $user_wallet_balance = auth()->user()->balance;

        // If payment method is Wallet, check if wallet has sufficient balance for full order (calculated in backend)
        if ($payment_method == Transaction::$paymentTypeWallet || $payment_method == 'Wallet' || $payment_method == 'WALLET') {
            // For wallet payment, use backend calculated final_total (with promo discount if applicable)
            if ($user_wallet_balance < $final_total) {
                return CommonHelper::responseError(__('insufficient_wallet_balance'));
            }
        } elseif ($wallet_used == 'true') {
            // For other payment methods with partial wallet usage (COD with wallet)
            if ($user_wallet_balance < $wallet_balance) {
                return CommonHelper::responseError(__('insufficient_wallet_balance'));
            }
        }

        /* check for minimum order amount - AFTER promo code validation so final_total includes promo discount */
        $min_order_amount = Setting::get_value("min_order_amount");
        if ($payment_method == Transaction::$paymentTypeWallet || $payment_method == 'Wallet' || $payment_method == 'WALLET') {
            // For wallet payment, check minimum order amount directly using backend calculated final_total (with promo discount)
            if ($final_total < $min_order_amount) {
                return CommonHelper::responseError("Minimum order amount is " . $min_order_amount . ".");
            }
        } elseif ($wallet_used == 'true') {
            $user_wallet_balance = auth()->user()->balance;
            if ($user_wallet_balance + $final_total < $min_order_amount) {
                return CommonHelper::responseError("Minimum order amount is " . $min_order_amount . ".");
            }
        } else {
            if ($final_total < $min_order_amount) {
                return CommonHelper::responseError("Minimum order amount is " . $min_order_amount . ".");
            }
        }

        // Optional: Validate that frontend total is not too far off from backend calculation
        // This helps catch any major discrepancies while allowing for minor rounding differences
        // NOTE: These are only for logging, NOT used in actual calculations
        $frontend_total = floatval($request->total ?? 0);
        $frontend_final_total = floatval($request->final_total ?? 0);

        if ($frontend_total > 0 && abs($frontend_total - $total) > 1) {
            \Log::warning("Frontend total ({$frontend_total}) differs significantly from backend calculation ({$total})");
        }
        if ($frontend_final_total > 0 && abs($frontend_final_total - $final_total) > 1) {
            \Log::warning("Frontend final total ({$frontend_final_total}) differs significantly from backend calculation ({$final_total})");
        }


        // Group items by seller
        $seller_groups = [];
        foreach ($item_details as $key => $item) {
            $seller_id = $item->seller_id ?? 0;
            if (!isset($seller_groups[$seller_id])) {
                $seller_groups[$seller_id] = [];
            }
            $seller_groups[$seller_id][] = [
                'item' => $item,
                'quantity' => $quantity_arr[$key],
                'key' => $key
            ];
        }

        // Validate that all sellers are within 4 km radius from the selected address
        // Use same Haversine formula as product listing for consistency
        $max_delivery_radius = env('PRODUCT_RADIUS', 4);
        $seller_ids = array_keys($seller_groups);
        foreach ($seller_ids as $seller_id) {
            $seller = \App\Models\Seller::select('id', 'latitude', 'longitude', 'store_name')
                ->where('id', $seller_id)
                ->first();

            if ($seller && $seller->latitude && $seller->longitude) {
                // Calculate distance using same Haversine formula as product listing (straight-line distance)
                // This ensures consistency: if product shows, order should be allowed
                $distance = $this->calculateHaversineDistance(
                    floatval($latitude),
                    floatval($longitude),
                    floatval($seller->latitude),
                    floatval($seller->longitude)
                );

                if ($distance > $max_delivery_radius) {
                    return CommonHelper::responseError(
                        "Selected address is out of delivery range. " .
                            ($seller->store_name ? "Seller '{$seller->store_name}'" : "One of the sellers") .
                            " is " . number_format($distance, 2) . " km away. " .
                            "We only deliver within " . $max_delivery_radius . " km radius."
                    );
                }
            }
        }

        // Generate OTP based on settings
        $generate_otp = Setting::get_value("generate_otp");
        $require_otp_high_value = Setting::get_value("require_otp_for_high_value_orders");
        $high_value_order_amount = Setting::get_value("high_value_order_amount") ?: 10000;

        $shouldGenerateOtp = false;

        // Generate OTP if setting is enabled
        if ($generate_otp == 1) {
            $shouldGenerateOtp = true;
        }

        // Generate OTP if order amount is above threshold and setting is enabled
        if ($require_otp_high_value == 1 && $final_total >= $high_value_order_amount) {
            $shouldGenerateOtp = true;
        }

        if ($shouldGenerateOtp) {
            $otp_number = mt_rand(100000, 999999);
        } else {
            $otp_number = 0;
        }

        $walletvalue = ($wallet_used) ? $wallet_balance : 0;
        $order_status = json_encode($status);

        /* check whether points are in delivarable area or not */
        $seller_ids = array_values(array_unique(array_column($item_details->toArray(), "seller_id")));
        if (!CommonHelper::isDeliverableOrder($address_id, $latitude, $longitude, $seller_ids[0]) && !isDemoMode()) {
            return CommonHelper::responseError(__('sorry_we_are_not_delivering_on_selected_address'));
        }

        DB::beginTransaction();
        try {
            $created_orders = [];
            $wallet_used_per_order = 0;
            $total_wallet_to_deduct = 0;

            // Calculate wallet amount per order if wallet is used
            if ($payment_method == Transaction::$paymentTypeWallet || $payment_method == 'Wallet' || $payment_method == 'WALLET') {
                // For wallet payment, we'll deduct the total of all seller orders (calculated in backend)
                // We'll calculate this after all orders are created using total_seller_final_total
                $total_wallet_to_deduct = 0; // Will be set to total_seller_final_total after loop
            } elseif ($wallet_used == 'true' && count($seller_groups) > 1) {
                $wallet_used_per_order = $wallet_balance / count($seller_groups);
                $total_wallet_to_deduct = $wallet_balance;
            } else {
                $wallet_used_per_order = $wallet_balance;
                $total_wallet_to_deduct = $wallet_balance;
            }

            // Track total of all seller orders for wallet payment
            $total_seller_final_total = 0;
            $seller_index = 0;
            $seller_count = count($seller_groups);
            $total_distributed_promo_discount = 0; // Track total promo discount distributed

            foreach ($seller_groups as $seller_id => $seller_items) {
                // Calculate totals for this seller's items
                $seller_total = 0;
                $seller_tax_amt = 0;
                $seller_tax_per = 0;
                $seller_items_for_tax = collect();
                $seller_quantities = [];

                foreach ($seller_items as $seller_item) {
                    $item = $seller_item['item'];
                    $quantity = $seller_item['quantity'];

                    $price = floatval($item->price);
                    $discounted_price = (empty($item->discounted_price) || $item->discounted_price == "") ? 0 : floatval($item->discounted_price);
                    $categoryId = $item->category_id ?? null;
                    $finalPrice = ($discounted_price > 0)
                        ? CommonHelper::applyPriceHike($discounted_price, $price, $categoryId)
                        : $price;

                    $sub_total = $finalPrice * $quantity;
                    $seller_total += $sub_total;

                    $seller_items_for_tax->push($item);
                    $seller_quantities[] = $quantity;
                }

                $seller_tax_amt = 0;
                $seller_tax_per = 0;

                // Calculate proportional promo discount for this seller
                // For single seller, apply full discount. For multiple sellers, distribute proportionally
                $seller_promo_discount = 0;
                if ($promo_discount > 0) {
                    if ($seller_count == 1) {
                        // Single seller - apply full promo discount
                        $seller_promo_discount = $promo_discount;
                    } else {
                        // Multi-seller - distribute promo discount proportionally based on seller_total / total
                        // Calculate proportion: this seller's total / total of all sellers
                        if ($seller_index == $seller_count - 1) {
                            // Last seller - give remaining discount to account for rounding
                            $seller_promo_discount = round($promo_discount - $total_distributed_promo_discount, 2);
                        } else {
                            $seller_promo_discount = round(($seller_total / $total) * $promo_discount, 2);
                            $total_distributed_promo_discount += $seller_promo_discount;
                        }
                    }
                }

                // Use centralized calculation method for this seller's order (include promo discount)
                $seller_calculated_totals = CommonHelper::calculateFinalTotal($seller_total, $delivery_charge, $seller_promo_discount);

                $seller_delivery_charge = $delivery_charge;
                $seller_handling_fee = $seller_calculated_totals['total_handling_fee']; // Includes handling fee + GST
                $seller_small_cart_charge = $seller_calculated_totals['small_cart_charge'];

                // Calculate final total for this seller using centralized method (promo discount already applied)
                $seller_final_total = $seller_calculated_totals['final_total'];

                // Calculate proportional tip for this seller's order
                // For multi-seller orders, distribute tip proportionally
                $seller_tip_amount = 0;
                if ($tip_amount > 0) {
                    if ($seller_count == 1) {
                        // Single seller - add full tip
                        $seller_tip_amount = $tip_amount;
                    } else {
                        // Multi-seller - distribute tip proportionally based on order amount
                        // Calculate proportion: this seller's total / total of all sellers (without tip)
                        // We'll calculate the exact proportion after we have all totals
                        // For now, we'll add tip to first order only for simplicity
                        if ($seller_index == 0) {
                            $seller_tip_amount = $tip_amount;
                        }
                    }
                }

                // Add tip to seller's final total
                $seller_final_total_with_tip = $seller_final_total + $seller_tip_amount;
                $total_seller_final_total += $seller_final_total_with_tip;

                // If this is the first seller order and negative balance adjustment exists, add it to total_seller_final_total
                // (Negative balance adjustment should be added only once, to the first order's total)
                if ($seller_index == 0 && isset($negative_balance_adjustment) && $negative_balance_adjustment > 0) {
                    $total_seller_final_total += $negative_balance_adjustment;
                }

                // Check minimum order amount for this seller (before tip)
                if ($seller_final_total < $min_order_amount) {
                    DB::rollBack();
                    return CommonHelper::responseError("Minimum order amount is " . $min_order_amount . " for seller's products.");
                }

                /* insert data into order table */
                $orders_id = CommonHelper::generateOrderId();

                // Calculate wallet balance for this order
                $order_wallet_balance = 0;
                if ($payment_method == Transaction::$paymentTypeWallet) {
                    // For wallet payment, store the seller's final_total (with tip) as wallet_balance
                    $order_wallet_balance = $seller_final_total_with_tip;
                } else {
                    $order_wallet_balance = $wallet_used_per_order;
                }

                $order = new Order();
                $order->user_id = $user_id;
                $order->delivery_boy_id = 0;
                $order->transaction_id = 0;
                $order->orders_id = $orders_id;
                $order->otp = $otp_number;
                $order->mobile = $mobile;
                $order->order_note = $order_note;
                $order->total = $seller_total;
                $order->delivery_charge = $seller_delivery_charge;
                $order->handling_fee = $seller_handling_fee;
                $order->small_cart_charge = $seller_small_cart_charge;
                $order->tax_amount = $seller_tax_amt;
                $order->tax_percentage = $seller_tax_per;
                $order->wallet_balance = $order_wallet_balance;
                $order->promo_code_id = $promo_code_id;
                $order->promo_code = $promo_code;
                $order->promo_discount = $seller_promo_discount; // Use seller-specific promo discount
                $order->tip_amount = $seller_tip_amount;
                $order->final_total = $seller_final_total_with_tip;
                $order->payment_method = $payment_method;
                $order->address = $address;
                $order->latitude = $latitude;
                $order->longitude = $longitude;
                $order->delivery_time = $delivery_time;
                $order->status = $order_status;
                $order->active_status = $active_status;
                $order->order_from = $order_from;
                $order->pincode_id = $pincode_id;
                $order->area_id = $area_id;
                $order->address_id = $address_id;
                $order->save();

                $order_id = $order->id;
                if ($order_id == "") {
                    DB::rollBack();
                    return CommonHelper::responseError(__('order_can_not_place_due_to_some_reason_try_again_after_some_time'));
                }

                $created_orders[] = $order_id;

                /* process each product in order from variants of products */
                foreach ($seller_items as $seller_item) {
                    $item = $seller_item['item'];
                    $quantity = $seller_item['quantity'];

                    $product_id = $item->product_id;
                    $product_name = $item->name;
                    $measurement = $item->measurement;
                    $variant_name = $measurement . ' ' . $item->stock_unit_name;
                    $product_variant_id = $item->id;
                    $stock_unit_id = $item->stock_unit_id;
                    $price = floatval($item->price);
                    $discounted_price = (empty($item->discounted_price) || $item->discounted_price == "") ? 0 : floatval($item->discounted_price);
                    $categoryId = $item->category_id ?? null;
                    $finalPrice = ($discounted_price > 0)
                        ? CommonHelper::applyPriceHike($discounted_price, $price, $categoryId)
                        : $price;
                    $is_unlimited_stock = $item->is_unlimited_stock;
                    $type = $item->product_type;

                    $total_stock = $item->stock;
                    $tax_title = $item->tax_title ?? '';
                    $seller_id = (!empty($item->seller_id)) ? $item->seller_id : "";
                    $tax_percentage = 0;
                    $sub_total = $finalPrice * $quantity;

                    $neworder_id = $order_id;
                    $tax_amount = 0;
                    $order_sub_total = $sub_total;
                    $order_item_status = json_encode($status);

                    $order_item = new OrderItem();
                    $order_item->user_id = $user_id;
                    $order_item->order_id = $neworder_id;

                    $order_item->orders_id = $orders_id;

                    $order_item->product_name = $product_name;
                    $order_item->variant_name = $variant_name;
                    $order_item->product_variant_id = $product_variant_id;
                    $order_item->quantity = $quantity;

                    $order_item->price = $price;
                    $order_item->discounted_price = $discounted_price;

                    $order_item->tax_amount = $tax_amount;
                    $order_item->tax_percentage = $tax_percentage;
                    $order_item->handling_fee = $seller_handling_fee;
                    $order_item->small_cart_charge = $seller_small_cart_charge;
                    $order_item->sub_total = $order_sub_total;
                    $order_item->status = $order_item_status;
                    $order_item->active_status = $active_status;
                    $order_item->seller_id = $seller_id;
                    $order_item->save();

                    /* here $is_unlimited_stock  0 = Limited and 1 = Unlimited */
                    if ($is_unlimited_stock != 1) {
                        if ($type == 'packet') {
                            $stock = $total_stock - $quantity;

                            $product_variant = ProductVariant::where("id", $product_variant_id)->first();
                            $product_variant->stock = $stock;
                            $product_variant->save();

                            if ($product_variant->stock <= 0) {
                                $product_variant->status = 0; // here status 0 => "Sold Out" & 1 => "Available"
                                $product_variant->save();
                            }
                        } elseif ($type == 'loose') {
                            $stock = $total_stock - $quantity;

                            $product_variant = ProductVariant::where("id", $product_variant_id)->first();
                            $product_variant->stock = $stock;
                            $product_variant->save();

                            if ($product_variant->stock <= 0) {
                                $product_variant->status = 0; // here status 0 => "Sold Out" & 1 => "Available"
                                $product_variant->save();
                            }
                        }
                    }
                }

                // Increment seller index for tip distribution
                $seller_index++;
            }

            // Deduct wallet balance for Wallet payment or when wallet is used with COD
            // Refresh wallet balance from database to ensure we have the latest value
            $current_wallet_balance = User::where('id', $user_id)->value('balance') ?? 0;

            if ($payment_method == Transaction::$paymentTypeWallet || $payment_method == 'Wallet' || $payment_method == 'WALLET') {
                /* Deduct order amount from wallet for Wallet payment - using backend calculated totals */
                // Use total_seller_final_total (includes tip and negative balance adjustment) for multi-seller orders, or final_total for single seller
                // This ensures we deduct the exact amount calculated in backend, not from frontend request
                // Both already have promo discount, tip, and negative balance adjustment applied

                $wallet_amount_to_deduct = ($seller_count > 1) ? $total_seller_final_total : $final_total;

                // Calculate negative balance adjustment if exists
                $negative_balance_amount = 0;
                if ($current_wallet_balance < 0) {
                    $negative_balance_amount = abs($current_wallet_balance);
                }

                // Logic: If wallet has negative balance (e.g., -20), and order is 100:
                // - final_total already includes negative balance adjustment: 100 + 20 = 120 (user pays 120)
                // - The payment covers: 20 (negative balance) + 100 (order)
                // - Wallet deduction: We only deduct the actual order amount (100), not the adjustment (20)
                //   because the adjustment amount is already covered by the payment
                // - New balance: current_balance - order_amount = -20 - 100 = -120... wait, that's still wrong

                // Correct logic:
                // If balance is -20, final_total = 120 (includes 20 for negative + 100 for order)
                // User pays 120, which covers: 20 (brings wallet to 0) + 100 (for order, brings wallet to -100)
                // So: new_balance = current_balance + negative_balance - order_amount
                //     new_balance = -20 + 20 - 100 = -100

                // Simplified: new_balance = current_balance - (final_total - negative_balance)
                //             new_balance = -20 - (120 - 20) = -20 - 100 = -120 (wrong)

                // Better: Since user paid to cover negative balance, we need to:
                // 1. Bring balance to 0 (effectively: balance + negative_balance)
                // 2. Then deduct order amount
                // new_balance = current_balance + negative_balance - (wallet_amount_to_deduct - negative_balance)
                // new_balance = -20 + 20 - (120 - 20) = 0 - 100 = -100 ✓

                if ($negative_balance_amount > 0) {
                    // Calculate actual order amount (excluding negative balance adjustment)
                    $actual_order_amount = $wallet_amount_to_deduct - $negative_balance_amount;

                    // New balance: cover negative balance first, then deduct order amount
                    // Formula: current_balance + negative_balance - order_amount
                    $new_balance = $current_wallet_balance + $negative_balance_amount - $actual_order_amount;
                } else {
                    // No negative balance, normal deduction
                    $new_balance = $current_wallet_balance - $wallet_amount_to_deduct;
                }

                // Ensure balance doesn't go below -30
                $min_balance = -30;
                if ($new_balance < $min_balance) {
                    DB::rollBack();
                    return CommonHelper::responseError(__('insufficient_wallet_balance') . ' Wallet balance cannot go below -30.');
                }

                // Check if balance is sufficient (for non-negative balance case)
                if ($current_wallet_balance >= 0 && $current_wallet_balance < $wallet_amount_to_deduct) {
                    DB::rollBack();
                    return CommonHelper::responseError(__('insufficient_wallet_balance'));
                }

                CommonHelper::updateUserWalletBalance($new_balance, $user_id);
                $transaction_amount = ($negative_balance_amount > 0) ? ($wallet_amount_to_deduct - $negative_balance_amount) : $wallet_amount_to_deduct;
                CommonHelper::addWalletTransaction($created_orders[0], 0, $user_id, 'debit', $transaction_amount, 'Used against Order Placement - Wallet Payment' . ($negative_balance_amount > 0 ? ' (negative balance adjusted)' : ''));

                Log::info("Wallet payment deduction - Backend calculated with promo discount", [
                    'user_id' => $user_id,
                    'wallet_amount_to_deduct' => $wallet_amount_to_deduct,
                    'total_seller_final_total' => $total_seller_final_total,
                    'promo_discount' => $promo_discount,
                    'final_total' => $final_total,
                    'old_balance' => $current_wallet_balance,
                    'new_balance' => $new_balance,
                    'payment_method' => $payment_method
                ]);
            } elseif ($wallet_used == 'true' && $payment_method == Transaction::$paymentTypeCod) {
                /* Deduct partial wallet balance when wallet is used with COD */
                if ($current_wallet_balance < $wallet_balance) {
                    DB::rollBack();
                    return CommonHelper::responseError(__('insufficient_wallet_balance'));
                }

                $new_balance = $current_wallet_balance - $wallet_balance;
                CommonHelper::updateUserWalletBalance($new_balance, $user_id);
                CommonHelper::addWalletTransaction($created_orders[0], 0, $user_id, 'debit', $wallet_balance, 'Used against Order Placement');
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
            return CommonHelper::responseError(__('could_not_place_order_try_again'));
        }

        // If order was placed with a free-delivery promo, set user's free_delivery_until = now + 15 days (only on order place, not on validate)
        if (Schema::hasColumn('users', 'free_delivery_until') && $promo_code_id > 0) {
            $promoUsed = PromoCode::find($promo_code_id);
            if ($promoUsed && (isset($promoUsed->allow_free_delivery) && ($promoUsed->allow_free_delivery == 1 || $promoUsed->allow_free_delivery === '1'))) {
                User::where('id', $user_id)->update(['free_delivery_until' => now()->addDays(15)]);
            }
        }

        // Send notifications and emails only for confirmed payment methods (COD and Wallet)
        // For online payments, notifications will be sent when payment is confirmed
        $isPaymentConfirmed = ($payment_method == Transaction::$paymentTypeCod) ||
            ($payment_method == Transaction::$paymentTypeWallet || $payment_method == 'Wallet' || $payment_method == 'WALLET');

        if ($isPaymentConfirmed) {
            // Send notifications for all created orders (only for COD and Wallet)
            foreach ($created_orders as $order_id) {
                $order = Order::find($order_id);
                if (!empty($order)) {
                    $this->sendOrderNotificationsAndEmails($order);
                }
            }
        }

        if ($payment_method == Transaction::$paymentTypeCod) {
            // Set order status for all created orders
            foreach ($created_orders as $order_id) {
                $order_status = array();
                $order_status['order_id'] = $order_id;
                $order_status['order_item_id'] = 0;
                $order_status['status'] = OrderStatusList::$received;
                $order_status['created_by'] = $user_id;
                $order_status['user_type'] = OrderStatus::$userTypeUser;
                CommonHelper::setOrderStatus($order_status);
            }

            return CommonHelper::responseWithData(['order_ids' => $created_orders]);
        } else {
            // For online payments, we need to handle multiple orders differently
            // Create a combined order for payment processing
            if (count($created_orders) > 1) {
                // Create a parent order that combines all seller orders
                $parent_order_id = CommonHelper::generateOrderId();

                // Store the original final_total in the first order for payment processing
                foreach ($created_orders as $child_order_id) {
                    $order = Order::find($child_order_id);
                    if ($order) {
                        $order->parent_order_id = $parent_order_id;
                        // Store original final_total in the first order for payment reference
                        if ($child_order_id == $created_orders[0]) {
                            $order->original_final_total = $final_total;
                        }
                        $order->save();
                    }
                }

                // Return parent order ID for payment processing
                // Use total_seller_final_total (includes tip) for multi-seller orders
                return CommonHelper::responseWithData([
                    'order_ids' => $created_orders,
                    'parent_order_id' => $parent_order_id,
                    'order_id' => $created_orders[0],
                    'payment_order_id' => $created_orders[0], // Use first order for payment
                    'total_amount' => $total_seller_final_total, // Use total_seller_final_total which includes tip
                    'is_multi_seller' => true
                ]);
            } else {
                // Single seller order - return as before
                return CommonHelper::responseWithData([
                    'order_ids' => $created_orders,
                    'order_id' => $created_orders[0],
                    'payment_order_id' => $created_orders[0],
                    'total_amount' => $final_total,
                    'is_multi_seller' => false
                ]);
            }
        }
    }

    /**
     * Send order notifications and emails
     * This method is called only when order payment is confirmed
     */
    private function sendOrderNotificationsAndEmails($order)
    {
        if (empty($order)) {
            return;
        }

        try {
            dispatch(function () use ($order) {
                CommonHelper::sendNotificationOrderStatus($order);
                // Socket.IO: admin panel sound + popup (works even if Firebase is disabled)
                CommonHelper::broadcastNewOrderToSocket($order);
                // Send notification to SUPER ADMIN only (role_id = 1)
                $superAdmins = Admin::where('role_id', 1)->get();
                foreach ($superAdmins as $admin) {
                    $admin->notify(new OrderNotification($order->id, 'new_order'));
                }

                // Send notification to ASSOCIATED SELLERS (whose products are in this order)
                $order->load('items.seller'); // Load order items with seller relationship
                $sellerIds = $order->items->pluck('seller_id')->unique()->filter();

                if ($sellerIds->isNotEmpty()) {
                    $sellers = \App\Models\Seller::with('admin') // Load admin relationship
                        ->whereIn('id', $sellerIds)
                        ->where('status', \App\Models\Seller::$statusActive) // Only active sellers
                        ->whereNotNull('admin_id') // Only sellers with admin account
                        ->get();

                    foreach ($sellers as $seller) {
                        // Notify the ADMIN associated with this seller (not the seller directly)
                        if ($seller->admin) {
                            $seller->admin->notify(new OrderNotification($order->id, 'new_order'));
                        }
                    }
                }
            })->afterResponse();
        } catch (\Exception $e) {
            Log::error("Send order notification error: " . $e->getMessage());
        }

        try {
            dispatch(new SendEmailJob($order))->afterResponse();
        } catch (\Exception $e) {
            Log::error("Send order email error: " . $e->getMessage());
        }

        // Place Order Send SMS
        try {
            CommonHelper::sendSmsOrderStatus($order, $order->active_status);
        } catch (\Exception $e) {
            Log::error("Send order SMS error: " . $e->getMessage());
        }
    }

    public function deletePaymentPendingOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required'
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $order = Order::find($request->order_id);
        $user = auth()->user();
        $user_wallet_balance = $user->balance;

        if (empty($order)) {
            return CommonHelper::responseError("Order Not found!");
        }

        if ($order->active_status != OrderStatusList::$paymentPending) {
            $statusName = OrderStatusList::where('id', $order->active_status)->value('status');
            return CommonHelper::responseError("Now you order status is " . $statusName);
        }

        DB::beginTransaction();
        try {

            // if ($order->wallet_balance  > 0) {

            //     /* deduct the balance & set the wallet transaction */
            //     $new_balance =  $user_wallet_balance + $order->wallet_balance;
            //     CommonHelper::updateUserWalletBalance($new_balance, $user->id);
            //     CommonHelper::addWalletTransaction($request->order_id, 0, $user->id, 'credit', $order->wallet_balance, 'Used against Order - Delete Payment Pending Order');
            // }


            // Retrieve the order items before deletion
            $orderItems = OrderItem::where('order_id', $request->order_id)->get();

            // Delete the order items
            OrderItem::where('order_id', $request->order_id)->delete();

            // Loop through each order item and update the stock of the corresponding product variant
            foreach ($orderItems as $item) {
                $productVariant = ProductVariant::find($item->product_variant_id);

                if ($productVariant) {
                    // Assuming you are adding the quantity back to stock
                    $productVariant->stock += $item->quantity;  // Adjust the stock as needed
                    $productVariant->save();
                }
            }

            // Delete notifications related to this order
            // Notifications are stored in panel_notifications table with order_id in data JSON column
            // Delete notifications for both super admins and seller admins that were created on order placement
            try {
                // Use JSON_EXTRACT for reliable MySQL JSON query
                // This handles both integer and string order_id values
                $deletedCount = PanelNotification::whereRaw(
                    'JSON_EXTRACT(data, "$.order_id") = ? OR JSON_EXTRACT(data, "$.order_id") = ?',
                    [(int)$request->order_id, (string)$request->order_id]
                )->delete();

                Log::info("Deleted notifications for order", [
                    'order_id' => $request->order_id,
                    'deleted_count' => $deletedCount
                ]);
            } catch (\Exception $e) {
                Log::warning("Error deleting notifications for order", [
                    'order_id' => $request->order_id,
                    'error' => $e->getMessage()
                ]);
                // Continue with order deletion even if notification deletion fails
            }

            $order->delete();


            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::info("Error : " . $e->getMessage());
            throw $e;
            return CommonHelper::responseError("Something Went Wrong!");
        }
        return CommonHelper::responseSuccess("Order deleted successfully");
    }

    public function orderTest(Request $request)
    {
        $result = CommonHelper::findGoogleMapDistanceLocal(23.24114205388701, 69.66720847135304, 23.235700208395272, 69.7287490771754);
        return CommonHelper::responseWithData($result);
    }

    public function initiateTransaction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_method' => 'required',
            'type' => 'required',
            'order_id' => 'required_if:type,order',
            'wallet_amount' => 'required_if:type,wallet',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        // Initialize variables
        $is_multi_seller = false;
        $total_amount = 0;
        $payment_order_id = 0;

        if ($request->type == 'order') {
            // Check if this is a multi-seller order
            $order = Order::with('user')->where('id', $request->order_id)->first();
            if (!$order) {
                return CommonHelper::responseError("Order not found!");
            }

            // If this order has a parent_order_id, it's part of a multi-seller order
            if ($order->parent_order_id) {
                // For multi-seller orders, use the original_final_total stored in the first order
                $first_order = Order::where('parent_order_id', $order->parent_order_id)->first();
                $total_amount = $first_order->original_final_total ?? $order->final_total;

                // Use the parent order ID for payment processing
                $payment_order_id = $order->parent_order_id;
                $is_multi_seller = true;
            } else {
                $total_amount = $order->final_total;
                $payment_order_id = $request->order_id;
                $is_multi_seller = false;
            }
        } elseif ($request->type == 'wallet') {
            // For wallet recharge, use wallet amount
            $total_amount = $request->wallet_amount;
            $payment_order_id = 'wallet_recharge-' . auth()->user()->id;
            $is_multi_seller = false;
        }

        $out['payment_method'] = $request->payment_method;
        $transaction_id = "";

        if ($request->payment_method == "Razorpay") {

            if ($request->type == 'wallet') {
                // For wallet recharge
                $transaction_id = TransactionHelper::createOrderonRazorpay($request->type, $payment_order_id, (int)($request->wallet_amount ?? 0), (int)$total_amount);
            } elseif ($is_multi_seller) {
                // For multi-seller orders, use total amount and parent order ID
                $transaction_id = TransactionHelper::createOrderonRazorpay($request->type, $payment_order_id, (int)($request->wallet_amount ?? 0), (int)$total_amount);
            } else {
                $transaction_id = TransactionHelper::createOrderonRazorpay($request->type, $request->order_id ?? 0, (int)($request->wallet_amount ?? 0));
            }

            if ($transaction_id == "") {
                return CommonHelper::responseError("Error while communicating with razorpay server");
            }
        } else if ($request->payment_method == "Paypal") {
            $user_id = auth()->user()->id;
            if ($request->type == 'order') {
                if ($is_multi_seller) {
                    $order_id = $payment_order_id;
                    $order_amount = $total_amount;
                } else {
                    $order_id = $request->order_id;
                    $order = Order::where('id', $order_id)->first();
                    $order_amount = $order->final_total;
                }

                if (!empty($order_id)) {
                    if ($request->request_from == 'website') {
                        $out['paypal_redirect_url'] = url('customer/paypal_payment_url?user_id=' . $user_id . '&order_id=' . $order_id . '&type=order&request_from=website&amount=' . $order_amount);
                    } else {
                        $out['paypal_redirect_url'] = url('customer/paypal_payment_url?user_id=' . $user_id . '&order_id=' . $order_id . '&type=order&amount=' . $order_amount);
                    }
                }
            } elseif ($request->type == 'wallet') {
                if ($request->request_from == 'website') {
                    $out['paypal_redirect_url'] = url('customer/paypal_payment_url?user_id=' . $user_id . '&wallet_amount=' . $request->wallet_amount . '&type=wallet&request_from=website');
                } else {
                    $out['paypal_redirect_url'] = url('customer/paypal_payment_url?user_id=' . $user_id . '&wallet_amount=' . $request->wallet_amount . '&type=wallet');
                }
            }
        } else if ($request->payment_method == "Stripe") {
            \Log::error("payment_method = " . $request->payment_method);

            if ($request->type == 'order') {
                if ($is_multi_seller) {
                    $response = TransactionHelper::createOrderOnStripe($total_amount);
                } else {
                    $order_id = $request->order_id;
                    $order = Order::where('id', $order_id)->first();
                    if (!empty($order)) {
                        $response = TransactionHelper::createOrderOnStripe($order->final_total);
                    }
                }
            } elseif ($request->type == 'wallet') {
                $response = TransactionHelper::createOrderOnStripe($request->wallet_amount);
            }

            if ($response == "") {
                return CommonHelper::responseError("Error while communicating with Stripe server");
            }
            $out = $response->toArray();
        } else if ($request->payment_method == "Midtrans") {
            if ($is_multi_seller) {
                $midtrans_redirect_url = TransactionHelper::createOrderonMidtrans($request->type, $payment_order_id, $request->wallet_amount ?? 0, $total_amount);
            } else {
                $midtrans_redirect_url = TransactionHelper::createOrderonMidtrans($request->type, $request->order_id ?? 0, $request->wallet_amount ?? 0);
            }

            if ($midtrans_redirect_url == "") {
                return CommonHelper::responseError("Error while communicating with Midtrans server");
            }
            return CommonHelper::responseWithData($midtrans_redirect_url);
        } else if ($request->payment_method == "Phonepe") {
            if ($is_multi_seller) {
                $phonepay_redirect_url = TransactionHelper::createOrderonPhonepe($request->type, $payment_order_id, $request->wallet_amount ?? 0, $total_amount);
            } else {
                $phonepay_redirect_url = TransactionHelper::createOrderonPhonepe($request->type, $request->order_id ?? 0, $request->wallet_amount ?? 0);
            }

            if ($phonepay_redirect_url == "") {
                return CommonHelper::responseError("Error while communicating with Phonepe server");
            }
            return CommonHelper::responseWithData($phonepay_redirect_url);
        } else if ($request->payment_method == "Cashfree") {
            if ($is_multi_seller) {
                $cashfree_redirect_url = TransactionHelper::createOrderonCashfree($request->type, $payment_order_id, $request->wallet_amount ?? 0, $total_amount);
            } else {
                $cashfree_redirect_url = TransactionHelper::createOrderonCashfree($request->type, $request->order_id ?? 0, $request->wallet_amount ?? 0);
            }

            if ($cashfree_redirect_url == "") {
                return CommonHelper::responseError("Error while communicating with Cashfree server");
            }
            return CommonHelper::responseWithData($cashfree_redirect_url);
        } else if ($request->payment_method == "Paytabs") {
            if ($is_multi_seller) {
                $paytabs_redirect_url = TransactionHelper::createOrderonPaytabs($request->type, $payment_order_id, $request->wallet_amount ?? 0, $total_amount);
            } else {
                $paytabs_redirect_url = TransactionHelper::createOrderonPaytabs($request->type, $request->order_id ?? 0, $request->wallet_amount ?? 0);
            }

            if ($paytabs_redirect_url == "") {
                return CommonHelper::responseError("Error while communicating with Paytabs server");
            }
            return CommonHelper::responseWithData($paytabs_redirect_url);
        } else {
            return CommonHelper::responseError("Invalid payment methods.");
        }

        if ($request->type == 'order') {
            // Update payment method for all related orders
            if ($is_multi_seller) {
                $related_orders = Order::where('parent_order_id', $payment_order_id)->get();
                foreach ($related_orders as $related_order) {
                    $related_order->payment_method = $request->payment_method;
                    $related_order->save();
                }
            } else {
                $order = Order::find($request->order_id);
                $order->payment_method = $request->payment_method;
                $order->save();
            }
        }

        if ($transaction_id != "") {
            $out['transaction_id'] = $transaction_id;
        }

        // Add multi-seller info to response
        if ($is_multi_seller) {
            $out['is_multi_seller'] = true;
            $out['total_amount'] = $total_amount;
            $out['parent_order_id'] = $payment_order_id;
        }

        return CommonHelper::responseWithData($out);
    }

    /*Paypal Start*/
    public function paypalPaymentUrl(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required',
            'type' => 'required',
            'order_id' => 'required_if:type,order',
            'wallet_amount' => 'required_if:type,wallet',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $app_name = Setting::get_value('app_name');
        $user = User::where('id', $request->user_id)->first();
        if ($request->type == 'order') {
            $order = Order::where('id', $request->order_id)->first();

            // Check if this is a multi-seller order
            if ($order && $order->parent_order_id) {
                // Get all related orders for this parent
                $related_orders = Order::where('parent_order_id', $order->parent_order_id)->get();
                $order_amount = $related_orders->sum('final_total');
                $order_id = $order->parent_order_id;
            } else {
                $order_amount = $order->final_total;
                $order_id = $order->id;
            }
        } elseif ($request->type == 'wallet') {
            $order_amount = $request->wallet_amount;
            $order_id = 'wallet_recharge-' . $user->id;
        }

        if ($order_amount) {

            header("Content-Type: html");

            $data['user'] = $user;
            //$data['order'] = $order;
            $data['payment_type'] = "paypal";
            // Set variables for paypal form
            $websiteUrl = Setting::where('variable', 'website_url')->value('value');
            $websiteUrl = trim($websiteUrl, '/');
            $returnURL = $request->request_from == 'website' ? url($websiteUrl . '/web-payment-status?amount=' . $order_amount . '&status=pending&type=wallet') : url('customer/paypal_redirect/pending');
            if ($request->type == 'order') {
                if ($request->request_from == 'website') {
                    $returnURL = url($websiteUrl . '/web-payment-status?amount=' . $order_amount . '&status=pending&type=order&order_id=' . $order_id);
                } else {
                    $returnURL = url('customer/paypal_redirect/pending');
                }
            } elseif ($request->type == 'wallet') {
                if ($request->request_from == 'website') {
                    $returnURL = url($websiteUrl . '/web-payment-status?amount=' . $order_amount . '&status=pending&type=wallet');
                } else {
                    $returnURL = url('customer/paypal_redirect/pending');
                }
            }
            //$returnURL = url('customer/paypal_redirect/pending') ;
            $cancelURL = url('customer/paypal_redirect/fail');
            $pendingURL = url('customer/paypal_redirect/pending');
            $notifyURL = url('customer/ipn');
            $txn_id = time() . "-" . rand();
            // Get current user ID from the session
            $userID = $data['user']['id'];
            //$order_id = $order_id;
            $payeremail = $data['user']['email'];
            // $userID = $data['user']->id;

            $paypal = new Paypal();
            // Add fields to paypal form
            $paypal->add_field('return', $returnURL);
            $paypal->add_field('pending', $pendingURL);
            $paypal->add_field('cancel_return', $cancelURL);
            $paypal->add_field('notify_url', $notifyURL);
            $paypal->add_field('item_name', $app_name);
            $paypal->add_field('custom', $userID . '|' . $payeremail);
            $paypal->add_field('item_number', $order_id);
            $paypal->add_field('amount', $order_amount);

            // Render paypal form
            $paypal->paypal_auto_form();
        }
    }

    public function paypalRedirect(Request $request)
    {
        $paypalInfo = $request->all();
        $website_url = config('app.website_url');

        Log::info("paypalRedirect : ", [$paypalInfo]);
        $order_status = Transaction::$statusFailed;
        if (!empty($paypalInfo) && isset($paypalInfo['payment_status']) && strtolower($paypalInfo['payment_status']) == "completed") {
            $response['error'] = false;
            $response['message'] = "Payment Completed Successfully";
            $response['data'] = $paypalInfo;
            $order_status = Transaction::$statusSuccess;
            // return CommonHelper::responseSuccessWithData($response['message'],$paypalInfo);
        } elseif (!empty($paypalInfo) && isset($paypalInfo['payment_status']) && strtolower($paypalInfo['payment_status']) == "authorized") {
            $response['error'] = false;
            $response['message'] = "Your payment is has been Authorized successfully. We will capture your transaction within 30 minutes, once we process your order. After successful capture coins wil be credited automatically.";
            $response['data'] = $paypalInfo;
            $order_status = Transaction::$statusSuccess;
            // return CommonHelper::responseSuccessWithData($response['message'],$paypalInfo);
        } elseif (!empty($paypalInfo) && isset($paypalInfo['payment_status']) && strtolower($paypalInfo['payment_status']) == "pending") {
            $response['error'] = false;
            $response['message'] = "Your payment is pending and is under process. We will notify you once the status is updated.";
            $response['data'] = $paypalInfo;
            // return CommonHelper::responseSuccessWithData($response['message'],$paypalInfo);
        } else {
            $response['error'] = true;
            $response['message'] = "Payment Cancelled / Declined ";
            $response['data'] = (isset($paypalInfo)) ? $paypalInfo : "";
            // return CommonHelper::responseError("Payment Cancelled / Declined");
        }

        echo "<html>
        <body>
        Redirecting...!
        </body>
        <script>
            //const parentOrigin = window.opener.location.origin;
            const parentOrigin = '" . $website_url . "';
            console.log('Parent origin:', parentOrigin);
            console.log('started')
            window.addEventListener('load', function(){
            console.log('loaded')
            window.opener.postMessage('" . $order_status . "',parentOrigin);
            window.close();
            });
        </script>
        </html>";
    }

    public function ipn(Request $request)
    {
        // Paypal posts the transaction data
        $paypalInfo = $request->all();
        Log::info("Paypal IPN : ", [$paypalInfo]);

        if (!empty($paypalInfo)) {
            // Validate and get the ipn response
            $paypal = new Paypal();
            $ipnCheck = $paypal->validate_ipn($paypalInfo);
            // Check whether the transaction is valid
            if ($ipnCheck) {

                $userData = explode('|', $paypalInfo['custom']);

                //for react app
                if (is_null($paypalInfo["item_number"]) && isset($userData[2])) {
                    $paypalInfo["item_number"] = $userData[2];
                }

                $order_id = $paypalInfo["item_number"];
                /* if its not numeric then it is for the wallet recharge */
                if (
                    $paypalInfo["payment_status"] == 'Completed' &&
                    !is_numeric($order_id) && strpos($order_id, "wallet_recharge") !== false
                ) {
                    $temp = explode("-", $order_id); /* Order ID format for wallet recharge >> wallet_recharge-{user_id}  */
                    if (isset($temp[1]) && is_numeric($temp[1]) && !empty($temp[1] && $temp[1] != '')) {
                        $user_id = $temp[1];
                    } else {
                        $user_id = 0;
                    }
                    $amount = $paypalInfo["mc_gross"];
                    /* IPN for user wallet recharge */

                    $data['payment_type'] = "Paypal";
                    $data['user_id'] = $user_id;
                    $data['order_id'] = $order_id;
                    $data['type'] = "credit";
                    $data['txn_id'] = $paypalInfo["txn_id"];
                    $data['payu_txn_id'] = "";
                    $data['amount'] = $amount;
                    $data['status'] = Transaction::$statusSuccess;
                    $data['message'] = "Wallet successfully recharged.";
                    $data['transaction_date'] = date('Y-m-d H:i:s');
                    $wallet_transaction = WalletTransaction::create($data);

                    if ($data['status'] == WalletTransaction::$statusSuccess) {
                        $newBalance = CommonHelper::addUserWalletBalance($amount, $user_id);
                        $data['user_balance'] = $newBalance;
                        return CommonHelper::responseSuccessWithData("Amount Added in Wallet Successfully", $data);
                    } else {
                        return CommonHelper::responseError("Transaction Failed, Please try again!");
                    }
                } else {
                    /* IPN for normal Order  */
                    // Insert the transaction data in the database
                    $userData = explode('|', $paypalInfo['custom']);


                    $data['transaction_type'] = 'Transaction';
                    $data['user_id'] = $userData[0];
                    //$data['payer_email']  = $userData[1];
                    $data['order_id'] = $paypalInfo["item_number"];
                    $data['type'] = 'paypal';
                    $data['txn_id'] = $paypalInfo["txn_id"];
                    $data['payu_txn_id'] = "";
                    $data['amount'] = $paypalInfo["mc_gross"];
                    //$data['currency_code'] = $paypalInfo["mc_currency"];
                    $data['status'] = Transaction::$statusSuccess;
                    $data['message'] = 'Payment Verified';
                    $data['transaction_date'] = date('Y-m-d H:i:s');

                    $order = Order::where('id', $data['order_id'])->first();
                    if ($paypalInfo["payment_status"] == 'Completed') {
                        $transaction = Transaction::create($data);

                        // Check if this is a multi-seller order
                        if ($order && $order->parent_order_id) {
                            // Update all related orders for multi-seller order
                            $related_orders = Order::where('parent_order_id', $order->parent_order_id)->get();
                            foreach ($related_orders as $related_order) {
                                $related_order->active_status = OrderStatusList::$received;
                                $related_order->transaction_id = $transaction->id ?? 0;
                                $related_order->save();

                                CommonHelper::addSellerWiseOrder($related_order->id);

                                // Send notifications and emails when payment is confirmed
                                $this->sendOrderNotificationsAndEmails($related_order);
                            }
                        } else {
                            // Single seller order
                            $order->active_status = OrderStatusList::$received;
                            $order->transaction_id = $transaction->id ?? 0;
                            $order->save();

                            CommonHelper::addSellerWiseOrder($order->id);

                            // Send notifications and emails when payment is confirmed
                            $this->sendOrderNotificationsAndEmails($order);
                        }
                    } else if (
                        $paypalInfo["payment_status"] == 'Expired' || $paypalInfo["payment_status"] == 'Failed'
                        || $paypalInfo["payment_status"] == 'Refunded' || $paypalInfo["payment_status"] == 'Reversed'
                    ) {
                        /* if transaction wasn't completed successfully then cancel the order and transaction */
                        $data['transaction_type'] = 'Transaction';
                        $data['user_id'] = $userData[0];
                        //$data['payer_email']  = $userData[1];
                        $data['order_id'] = $paypalInfo["item_number"];
                        $data['type'] = 'paypal';
                        $data['txn_id'] = $paypalInfo["txn_id"];
                        $data['payu_txn_id'] = "";
                        $data['amount'] = $paypalInfo["mc_gross"];
                        $data['currency_code'] = $paypalInfo["mc_currency"];
                        $data['status'] = $paypalInfo["payment_status"];
                        $data['message'] = 'Payment could not be completed due to one or more reasons!';
                        $data['transaction_date'] = date('Y-m-d H:i:s');
                        //$this->transaction_model->add_transaction($data);

                        /*update_details(['active_status' => 'cancelled'], ['id' => $data['order_id']], 'orders');
                        $status = json_encode(array(array('cancelled', date("d-m-Y h:i:sa"))));
                        update_details(['status' => $status], ['id' => $data['order_id']], 'orders', false);*/

                        $transaction = Transaction::create($data);

                        // Check if this is a multi-seller order
                        if ($order && $order->parent_order_id) {
                            // Update all related orders for multi-seller order
                            $related_orders = Order::where('parent_order_id', $order->parent_order_id)->get();
                            foreach ($related_orders as $related_order) {
                                $related_order->active_status = OrderStatusList::$cancelled;
                                $related_order->transaction_id = $transaction->id ?? 0;
                                $related_order->save();

                                CommonHelper::addSellerWiseOrder($related_order->id);
                            }
                        } else {
                            // Single seller order
                            $order->active_status = OrderStatusList::$cancelled;
                            $order->transaction_id = $transaction->id ?? 0;
                            $order->save();

                            CommonHelper::addSellerWiseOrder($order->id);
                        }
                    }
                }
            }
        }
    }
    /*Paypal End*/

    public function addTransaction(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'order_id' => 'required_if:type,order',
            'wallet_amount' => 'required_if:type,wallet',
            'device_type' => 'required',
            'app_version' => 'required',
            'payment_method' => 'required',
            'transaction_id' => 'required'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        $user = auth()->user();
        if ($request->type == 'order') {
            $order = Order::withTrashed()->where('id', $request->order_id)->first();
            if (!$order) {
                return CommonHelper::responseError("Invalid Order Id");
            }

            // if ($order->active_status == OrderStatusList::$received) {
            //     return CommonHelper::responseError("Your order has been already placed");
            // }
        }

        // Save Device details
        if ($request->device_type) {
            $app_usage = array();
            $app_usage['order_id'] = $order->id ?? 'wallet';
            $app_usage['device_type'] = $request->device_type;
            $app_usage['app_version'] = $request->app_version;
            AppUsage::create($app_usage);
        }

        $status = Transaction::$statusFailed;

        $txn_id = $request->transaction_id;

        if (
            isset($request->payment_method) && in_array(
                $request->payment_method,
                array(
                    Transaction::$paymentTypeRazorpay,
                    Transaction::$paymentTypePaystack,
                    Transaction::$paymentTypeStripe,
                    Transaction::$paymentTypePaytm,
                    Transaction::$paymentTypeMidtrans
                )
            )
        ) {


            if ($request->payment_method == Transaction::$paymentTypeRazorpay) {
                $signatureIsVaid = TransactionHelper::verifyRazorpaySignature(
                    $request->razorpay_order_id,
                    $request->razorpay_payment_id,
                    $request->razorpay_signature
                );

                if (!$signatureIsVaid) {
                    $status = Transaction::$statusSuccess;
                }
            } else if ($request->payment_method == Transaction::$paymentTypePaystack) {

                $paystack = new Paystack();
                $payment = $paystack->verify_transaction($txn_id);

                Log::info("payment Paystack :  ", [$payment]);

                if (!empty($payment)) {
                    $payment = json_decode($payment, true);
                    if (isset($payment['data']['status']) && $payment['data']['status'] == 'success') {
                        $status = Transaction::$statusSuccess;
                    }
                }
            } else if ($request->payment_method == Transaction::$paymentTypeStripe) {

                try {

                    $stripe_secret_key = Setting::get_value('stripe_secret_key');
                    $stripe = new \Stripe\StripeClient(
                        $stripe_secret_key
                    );

                    $paymentIntent = $stripe->paymentIntents->retrieve(
                        $txn_id,
                        []
                    );
                    // "status" => "succeeded"
                    // if ($paymentIntent->status === "succeeded") {
                    $status = Transaction::$statusSuccess;
                    //}

                } catch (\Exception $e) {
                    Log::error("Stripe Error : ", [$e]);
                    return CommonHelper::responseError($e->getMessage());
                }
            } else if ($request->payment_method == Transaction::$paymentTypePaytm) {

                //$payment = Paytm::transaction_status($txn_id);
                $payment = Paytm::transaction_status($order->id);

                if (!empty($payment)) {
                    $payment = json_decode($payment, true);

                    if (isset($payment['body']['resultInfo']['resultCode']) && ($payment['body']['resultInfo']['resultCode'] == '01' && $payment['body']['resultInfo']['resultStatus'] == 'TXN_SUCCESS')) {
                        $status = Transaction::$statusSuccess;
                    } elseif (isset($payment['body']['resultInfo']['resultCode']) && ($payment['body']['resultInfo']['resultStatus'] == 'TXN_FAILURE')) {
                        $status = Transaction::$statusFailed;
                    } else if (isset($payment['body']['resultInfo']['resultCode']) && ($payment['body']['resultInfo']['resultStatus'] == 'PENDING')) {
                        //PENDING
                    } else {
                        $status = Transaction::$statusFailed;
                    }
                } else {
                    $status = Transaction::$statusFailed;
                }
            } else if ($request->payment_method == Transaction::$paymentTypePaypal) {

                $transaction_id = $request->transaction_id;

                $paypalClient = new PaypalClient();
                $server_output = $paypalClient->getPayment($transaction_id);
                $result = json_decode($server_output, 1);

                \Log::info('-------------Paypal start---------------');
                \Log::info('paypal result : ', [$result]);

                $status = Transaction::$statusFailed;

                if (isset($result['state']) && $result['state'] == 'approved') {
                    $status = Transaction::$statusSuccess;
                    $gateway_amount = $result['transactions'][0]['amount']['total'];
                }
            }
            if ($request->type == 'order') {
                // Check if this is a multi-seller order
                $is_multi_seller = false;
                $related_orders = [];

                if ($order->parent_order_id) {
                    // This is part of a multi-seller order
                    $is_multi_seller = true;
                    $related_orders = Order::where('parent_order_id', $order->parent_order_id)->get();
                }

                $transactionData = array();
                $transactionData['user_id'] = $order->user_id;
                $transactionData['order_id'] = $order->id;
                $transactionData['type'] = $request->payment_method; // Razorpay / Paystack / Paypal
                $transactionData['txn_id'] = $txn_id;
                $transactionData['payu_txn_id'] = "";
                $transactionData['amount'] = $order->final_total;
                $transactionData['status'] = $status;
                $transactionData['message'] = "";
                $transactionData['transaction_date'] = date('Y-m-d H:i:s');

                $transaction = Transaction::create($transactionData);

                if ($status == Transaction::$statusSuccess) {
                    if ($is_multi_seller) {
                        // Update all related orders for multi-seller order
                        foreach ($related_orders as $related_order) {
                            $related_order->active_status = OrderStatusList::$received;
                            $related_order->transaction_id = $transaction->id ?? 0;
                            $related_order->save();

                            CommonHelper::addSellerWiseOrder($related_order->id);

                            // Send notifications and emails when payment is confirmed
                            $this->sendOrderNotificationsAndEmails($related_order);
                        }

                        return CommonHelper::responseSuccess("All Orders Placed Successfully");
                    } else {
                        // Single seller order
                        $order->active_status = OrderStatusList::$received;
                        $order->transaction_id = $transaction->id ?? 0;
                        $order->save();

                        CommonHelper::addSellerWiseOrder($order->id);

                        // Send notifications and emails when payment is confirmed
                        $this->sendOrderNotificationsAndEmails($order);

                        return CommonHelper::responseSuccess("Order Placed Successfully");
                    }
                } else {
                    // Payment failed - delete order and restore stock for online payment methods
                    if ($is_multi_seller) {
                        // Delete all related orders for multi-seller order
                        foreach ($related_orders as $related_order) {
                            $this->deleteOrderAndRestoreStock($related_order->id);
                        }
                    } else {
                        // Delete single seller order
                        $this->deleteOrderAndRestoreStock($order->id);
                    }

                    return CommonHelper::responseError("Transaction Failed, Please try again!");
                }
            } elseif ($request->type == 'wallet') {

                $walletTransactionData = array();
                $walletTransactionData['user_id'] =  $user->id;
                $walletTransactionData['order_id'] = '';
                $walletTransactionData['type'] = 'credit';
                $walletTransactionData['payment_type'] = $request->payment_method; // Razorpay / Paystack / Paypal
                $walletTransactionData['txn_id'] = $txn_id;
                $walletTransactionData['amount'] = $request->wallet_amount;
                $walletTransactionData['status'] = $status;
                $walletTransactionData['message'] = "Wallet successfully recharged.";
                $walletTransactionData['transaction_date'] = date('Y-m-d H:i:s');
                $wallet_transaction = WalletTransaction::create($walletTransactionData);
                if ($status == WalletTransaction::$statusSuccess) {

                    //Mark credit amount in user balance
                    $balance = $user->balance;
                    $newBalance = $balance + $request->wallet_amount;

                    $user = User::where('id', $user->id)->update(['balance' => $newBalance]);
                    $data = array();
                    $data['user_balance'] = $newBalance;
                    return CommonHelper::responseSuccessWithData("Amount Added in Wallet Successfully", $data);
                } else {
                    return CommonHelper::responseError("Transaction Failed, Please try again!");
                }
            }
        }
    }

    public function updateOrderStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_item_id' => 'required',
            'status' => 'required'
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $order_item_id = $request->order_item_id;
        $order_item = OrderItem::select("*")->where("id", $order_item_id)->first();


        if (empty($order_item)) {
            return CommonHelper::responseError('Order Item Not found.');
        }

        if (isset($request->order_id)) {
            $id = $request->order_id;
        } else {
            $id = $order_item->order_id;
        }
        $order = Order::select("*")->where("id", $id)->first();
        if (empty($order)) {
            return CommonHelper::responseError('Order Not found.');
        }

        $user = User::select("*")->where('id', $order->user_id)->first();
        if (empty($user)) {
            return CommonHelper::responseError('User Not found.');
        }

        $postStatus = $request->status;
        $status = OrderStatusList::where('id', $postStatus)->first();
        if (empty($status)) {
            return CommonHelper::responseError('Status Not found.');
        }
        $selectedStatus = $status->status;
        if ($order_item->active_status == $postStatus) {
            return CommonHelper::responseError("This Order Item is already " . $selectedStatus . "!");
        }


        /* Cannot return order unless it is delivered */
        if (CommonHelper::isOrderItemReturned($order_item->active_status, $postStatus)) {
            return CommonHelper::responseError(__('cannot_return_order_unless_it_is_delivered'));
        }

        /* Could not update order status once cancelled or returned! */
        if (CommonHelper::isOrderItemCancelled($order_item_id)) {
            return CommonHelper::responseError(__('could_not_update_order_status_cancelled_or_returned'));
        }

        if (!empty($postStatus)) {

            /*if($postStatus == OrderStatusList::$received){
                $order->active_status = OrderStatusList::$received;
                $order->save();
            }*/

            if ($postStatus == OrderStatusList::$delivered) {

                if ($order->payment_method == Transaction::$paymentTypeCod) {

                    // Save Device details
                    if ($request->device_type) {
                        $app_usage = array();
                        $app_usage['order_id'] = $order->id;
                        $app_usage['device_type'] = $request->device_type;
                        $app_usage['app_version'] = $request->app_version;
                        AppUsage::create($app_usage);
                    }

                    $transactionData = array();
                    $transactionData['user_id'] = $order->user_id;
                    $transactionData['order_id'] = $order->id;
                    $transactionData['type'] = "COD";
                    $transactionData['txn_id'] = round(microtime(true) * 1000);
                    $transactionData['payu_txn_id'] = "";
                    $transactionData['amount'] = $order->total;
                    $transactionData['status'] = Transaction::$statusSuccess;
                    $transactionData['message'] = "";
                    $transactionData['transaction_date'] = date('Y-m-d H:i:s');
                    $transaction = Transaction::create($transactionData);
                    $order->transaction_id = $transaction->id ?? 0;
                }

                $order->active_status = OrderStatusList::$delivered;
                $order->save();

                $order_item->active_status = OrderStatusList::$delivered;
                $order_item->save();

                CommonHelper::sendOrderItemStatusMailNotification($order_item, 'order_item_status_update');
                return CommonHelper::responseSuccess("Order Status Updated Successfully");
                /*Send Notification*/
            } else if ($postStatus == OrderStatusList::$cancelled) {
                DB::beginTransaction();
                try {

                    $itemNum = OrderItem::where("order_id", $order->id)->count();
                    $lastItemNum = 0;
                    if ($itemNum > 1) {
                        $lastItemNum = OrderItem::where("order_id", $order->id)->where('status', '!=', OrderStatusList::$cancelled)->count();
                    }

                    if ($itemNum == 1 || $lastItemNum == 1) {
                        $order_status = array();
                        $order_status['order_id'] = $order->id;
                        $order_status['order_item_id'] = $order_item->id;
                        $order_status['status'] = $postStatus;
                        $order_status['created_by'] = auth()->user()->id;
                        $order_status['user_type'] = OrderStatus::$userTypeUser;
                        CommonHelper::setOrderStatus($order_status);
                        $order->active_status = OrderStatusList::$cancelled;
                        $order->save();
                    }
                    $user = User::find($order->user_id);
                    $currentBalance = $user->balance;
                    if ($order->payment_method !== Transaction::$paymentTypeCod) {


                        $new_balance = $currentBalance + $order_item->sub_total;
                        //User::where('id', $order->user_id)->update(['balance' => $newBalance] );
                        if ($itemNum == 1 || $lastItemNum == 1) {
                            $new_balance = $currentBalance + $order->final_total;
                            CommonHelper::updateUserWalletBalance($new_balance, $order->user_id);
                            if ($order->wallet_balance == 0) {
                                CommonHelper::updateUserWalletBalance($new_balance, $order->user_id);
                                CommonHelper::addWalletTransaction($order->id,  $order_item->id, $order->user_id, 'credit', $order->final_total, 'Order Item Cancelled');
                            } else {
                                $new_balance = $currentBalance + $order->wallet_balance + $order->final_total;
                                CommonHelper::updateUserWalletBalance($new_balance, $order->user_id);
                                CommonHelper::addWalletTransaction($order->id,  $order_item->id, $order->user_id, 'credit', $order->wallet_balance + $order->final_total, 'Order Item Cancelled');
                            }
                        } else {
                            $new_balance = $currentBalance + $order_item->sub_total;
                            CommonHelper::updateUserWalletBalance($new_balance, $order->user_id);
                            CommonHelper::addWalletTransaction($order->id,  $order_item->id, $order->user_id, 'credit', $order_item->sub_total, 'Order Item Cancelled');
                        }
                    }
                    if ($order->payment_method == Transaction::$paymentTypeCod) {
                        if ($itemNum == 1 || $lastItemNum == 1) {

                            //$new_balance = $currentBalance + $order->final_total;
                            //CommonHelper::updateUserWalletBalance($new_balance, $order->user_id);
                            if ($order->wallet_balance == 0) {
                                $order->total = floatval($order->total) - floatval($order_item->sub_total);
                                $order->final_total = floatval($order->final_total) - floatval($order_item->sub_total);
                                $order->save();
                            } else {

                                $new_balance = $currentBalance + $order->wallet_balance;
                                CommonHelper::updateUserWalletBalance($new_balance, $order->user_id);
                                CommonHelper::addWalletTransaction($order->id,  $order_item->id, $order->user_id, 'credit', $order->wallet_balance, 'Order Item Cancelled');
                                $order->wallet_balance = 0;
                                $order->save();
                            }
                        } else {

                            if ($order->wallet_balance == 0) {
                                $order->total = floatval($order->total) - floatval($order_item->sub_total);
                                $order->final_total = floatval($order->final_total) - floatval($order_item->sub_total);
                                $order->save();
                            } else {

                                $new_balance = $currentBalance + $order_item->sub_total;
                                CommonHelper::updateUserWalletBalance($new_balance, $order->user_id);
                                CommonHelper::addWalletTransaction($order->id,  $order_item->id, $order->user_id, 'credit', $order_item->sub_total, 'Order Item Cancelled');
                            }
                        }
                    }
                    $order_item->active_status = $postStatus;
                    $order_item->save();
                    // Find the product variant by id
                    $product_variant_id = $order_item->product_variant_id;
                    $product_variant = ProductVariant::where('id', $product_variant_id)->first();

                    if ($product_variant) {
                        // Update the stock value
                        $new_stock_value = $product_variant->stock + $order_item->quantity;
                        $product_variant->stock = $new_stock_value; // Set the new stock value
                        $product_variant->save(); // Save the changes to the database
                    }
                    if (isset($order->promo_code) && $order->promo_code != null && isset($order->promo_discount) && $order->promo_discount != null) {
                        $promo_code = explode("(", $order->promo_code);
                        $minimum_order_amount = PromoCode::where('promo_code', $promo_code[0])->first()->minimum_order_amount;
                        if (isset($minimum_order_amount) && $minimum_order_amount != null && $order->total < $minimum_order_amount) {
                            $order_id = $order->id;
                            CommonHelper::updateOrderPromoCode($order_id, $order->promo_discount);
                        }
                    }

                    DB::commit();
                } catch (\Exception $e) {
                    DB::rollBack();
                    // throw $e;
                    return CommonHelper::responseError(__('something_went_wrong'));
                }
                CommonHelper::sendOrderItemStatusMailNotification($order_item, 'order_item_status_update');
                //Order Item cancelled Send SMS
                try {
                    CommonHelper::sendSmsOrderStatus($order_item, OrderStatusList::$cancelled); // case 7
                } catch (\Exception $e) {
                    Log::error("Place order SMS error :", [$e->getMessage()]);
                }
                return CommonHelper::responseSuccessWithData("Order " . OrderStatusList::$orderCancelled . " Successfully", $order);
            } elseif ($postStatus == OrderStatusList::$returned) {
                $validator = Validator::make($request->all(), [
                    'order_item_id' => [
                        'required',
                        Rule::unique('return_requests')->ignore($request->order_item_id),
                    ],
                ], [
                    'order_item_id.unique' => 'Return request has been sent already.',
                ]);
                if ($validator->fails()) {
                    return CommonHelper::responseError($validator->errors()->first());
                }
                $returnRequest = new ReturnRequest();
                $returnRequest->user_id = $order_item->user_id;
                $returnRequest->product_variant_id = $order_item->product_variant_id;
                $returnRequest->order_id = $request->order_id;
                $returnRequest->order_item_id = $request->order_item_id;
                $returnRequest->reason = $request->reason;
                $returnRequest->status = 1;    //request is pending
                $returnRequest->delivery_boy_id = 0;    //request is pending, so no delivery boy assigned
                $returnRequest->remarks = $request->remarks ?? '';
                $returnRequest->save();
                CommonHelper::sendOrderItemStatusMailNotification($order_item, 'return_request_sent');
                CommonHelper::sendSellerReturnRequestNotification($order_item);
                CommonHelper::sendSmsOrderStatus($order_item, 8);  // case 8

                //User::where('id', $order_item->user_id)->update(['balance' => $order_item->sub_total]);
                return CommonHelper::responseSuccess("Order Return Request Sent Successfully");
            } else {

                /*$order->active_status = $postStatus;
                  $order->save();*/
                $order_item->active_status = $postStatus;

                $order_item->save();
                CommonHelper::sendOrderItemStatusMailNotification($order_item, 'order_item_status_update');


                return CommonHelper::responseSuccess("Order Status Updated Successfully");
            }
        }
    }

    public function getOrders(Request $request)
    {
        /*
         // this is use on post method.
         $limit = $request->get('limit',12);
        $offset = $request->get('offset',0);*/

        $limit = ($request->limit) ?? 12;
        $offset = ($request->offset) ?? 0;
        $page = $request->get('page', 0);

        $order_id = $request->order_id;
        $user_id = auth()->user()->id;


        //$where = !empty($order_id) ? " o.id = " . $order_id : "";
        //$sql = "select count(o.id) as total from orders o where user_id=" . $user_id . $where;

        $sql = Order::select(DB::raw("count(id) as total"))
            ->where("user_id", $user_id);
        if (!empty($order_id)) {
            $sql = $sql->where("id", $order_id);
        }

        if (isset($request->order_status_id) && $request->order_status_id != 0 && $request->order_status_id != "") {
            $sql = $sql->where("active_status", "=", $request->order_status_id);
        }

        if (isset($request->type)) {
            $activeTypeStatus = [OrderStatusList::$paymentPending, OrderStatusList::$received, OrderStatusList::$processed, OrderStatusList::$packing, OrderStatusList::$outForDelivery, OrderStatusList::$shipped, OrderStatusList::$reached];
            $previousTypeStatus = [OrderStatusList::$delivered, OrderStatusList::$cancelled, OrderStatusList::$returned];
            if ($request->type == Order::$activeType) {
                $sql = $sql->whereIn('orders.active_status', $activeTypeStatus);
            } else {
                $sql = $sql->whereIn('orders.active_status', $previousTypeStatus);
            }
        }

        $total = $sql->first();

        /*$sql = "select o.*,obt.message as bank_transfer_message,obt.status as bank_transfer_status,
                (select name from users u where u.id=o.user_id) as user_name
            from orders o
                LEFT JOIN order_bank_transfers obt ON obt.order_id=o.id
            where user_id=" . $user_id . $where . " ORDER BY date_added DESC LIMIT $offset,$limit";*/

        $sql = Order::select(
            "orders.*",
            'orders.address as order_address',
            'orders.mobile as order_mobile',
            'orders.id as order_id',
            "obt.message as bank_transfer_message",
            "obt.status as bank_transfer_status",
            "dboys.name as delivery_boy_name",
            "dboys.mobile as delivery_boy_mobile",

            DB::raw('(select name from users as u where u.id = orders.user_id) as user_name'),
            'address.address',
            'address.landmark',
            'address.area',
            'address.city',
            'address.state',
            'address.pincode',
            'address.country'
        )->from("orders")
            ->leftJoin("order_bank_transfers as obt", "obt.order_id", "=", "orders.id")
            ->leftJoin('user_addresses as address', 'orders.address_id', '=', 'address.id')
            ->leftJoin('delivery_boys as dboys', 'orders.delivery_boy_id', '=', 'dboys.id')
            ->where("orders.user_id", "=", $user_id);
        if (!empty($order_id)) {
            $sql = $sql->where("orders.id", "=", $order_id);
        }

        if (isset($request->order_status_id) && $request->order_status_id != 0 && $request->order_status_id != "") {
            $sql = $sql->where("orders.active_status", "=", $request->order_status_id);
        }

        if (isset($request->type)) {
            $activeTypeStatus = [OrderStatusList::$paymentPending, OrderStatusList::$received, OrderStatusList::$processed, OrderStatusList::$packing, OrderStatusList::$outForDelivery, OrderStatusList::$shipped, OrderStatusList::$reached];
            $previousTypeStatus = [OrderStatusList::$delivered, OrderStatusList::$cancelled, OrderStatusList::$returned];
            if ($request->type == Order::$activeType) {
                $sql = $sql->whereIn('orders.active_status', $activeTypeStatus);
            } else {
                $sql = $sql->whereIn('orders.active_status', $previousTypeStatus);
            }
        }
        $res = $sql->orderBy("orders.id", "DESC")->skip($offset)->take($limit)->get();

        $res = $res->makeHidden(['image', 'updated_at', 'deleted_at', 'current_status']);

        //$res = $sql->orderBy("orders.id","DESC")->offset($offset)->limit($limit)->get(); // when num of row is 0 then give error.
        //$res = $sql->orderBy("orders.id","DESC")->paginate(12);

        $i = 0;
        foreach ($res as $key => $row) {
            $res[$key]->address = $row->address . " " . $row->landmark . " " . $row->area . " " . $row->city . " " . $row->state . "-" . $row->pincode . " " . $row->country;

            // echo "meri ek tang nakli hain me hoki ka bohot bada khiladi hun";
            $final_sub_total = 0;
            $sub_total = 0;

            $row->promo_code = explode('(', $row->promo_code)[0];

            if ($row->discount > 0) {

                $discounted_amount = $row->total * $row->discount / 100;
                $final_total = $row->total - $discounted_amount;
                $discount_in_rupees = $row->total - $final_total;
            } else {
                $discount_in_rupees = 0;
            }

            $res[$i]['discount_rupees'] = $discount_in_rupees;
            $final_total = $res[$i]['final_total'];
            $res[$i]['final_total'] = $final_total;

            $res[$i]['date'] = Carbon::parse($row->created_at)->format('Y-m-d H:i:s');
            $res[$i]['created_at'] = Carbon::parse($row->created_at)->format('Y-m-d H:i:s');


            $res[$i]['bank_transfer_message'] = !empty($res[$i]['bank_transfer_message']) ? $res[$i]['bank_transfer_message'] : "";
            $res[$i]['bank_transfer_status'] = !empty($res[$i]['bank_transfer_status']) ? $res[$i]['bank_transfer_status'] : 0;

            $orderStatus = orderStatus::where('order_id', $row['id'])->get();
            $data = array();
            foreach ($orderStatus as $status) {
                $subData = array();
                //dd($status);
                array_push($subData, $status->status, Carbon::parse($status->created_at));
                array_push($data, $subData);
            }
            $res[$i]['status'] = json_encode($data);



            $items = OrderItem::with('images')->select(
                'oi.*',
                'v.id as variant_id',
                'p.id as product_id',
                'p.name',
                'p.slug',
                'p.image',
                'p.manufacturer',
                'p.made_in',
                'p.return_status',
                'p.return_days',
                'p.cancelable_status',
                'p.till_status',
                'v.measurement',
                DB::raw('(select short_code from units as u where u.id = v.stock_unit_id) as unit'),
                'co.name as country_made_in',
                's.name as seller_name',
                's.formatted_address as seller_address',
                's.place_name as seller_place_name',
                's.latitude as seller_latitude',
                's.longitude as seller_longitude',
                DB::raw('(SELECT status FROM return_requests WHERE order_item_id = oi.id) as return_requested'),
                DB::raw('(SELECT reason FROM return_requests WHERE order_item_id = oi.id) as return_reason')
            )
                ->from('order_items as oi')
                ->leftJoin('product_variants as v', 'oi.product_variant_id', '=', 'v.id')
                ->leftJoin('products as p', 'v.product_id', '=', 'p.id')
                ->leftJoin('sellers as s', 'oi.seller_id', '=', 's.id')
                ->leftJoin("countries as co", "p.made_in", "=", "co.id")
                ->where('oi.order_id', '=', $row['id'])
                ->orderBy('oi.id', 'ASC')
                ->get();


            foreach ($items as $subkey => $item) {

                $taxed = ProductHelper::getTaxableAmount($item->product_variant_id);

                $items[$subkey]->made_in = $item->country_made_in ?? "";
                $items[$subkey]->created_at = Carbon::parse($item->created_at)->format('Y-m-d H:i:s');
                $items[$subkey]->price = CommonHelper::doubleNumber($taxed->taxable_amount ?? $item->price);
                $cancelableStatusList = array(OrderStatusList::$received, OrderStatusList::$processed, OrderStatusList::$shipped, OrderStatusList::$outForDelivery);

                /*if( intval($item->active_status) <= intval($item->till_status) && in_array($item->active_status, $cancelableStatusList)){}*/
                if (($item->cancelable_status == 1) && intval($row->active_status) <= intval($item->till_status) && in_array($row->active_status, $cancelableStatusList)) {
                    $items[$subkey]->cancelable_status = 1;
                } else {
                    $items[$subkey]->cancelable_status = 0;
                }

                $created_at = date_create(date('Y-m-d', strtotime($row->created_at)));
                $current_data = date_create(date('Y-m-d'));
                $order_days = abs(date_diff($created_at, $current_data)->format('%R%a'));

                if (($item->return_status == 1) && intval($order_days) <= intval($item->return_days) && intval($row->active_status) == OrderStatusList::$delivered) {
                    $items[$subkey]->return_status = 1;
                } else {
                    $items[$subkey]->return_status = 0;
                }
                $items[$subkey]->item_rating = CommonHelper::productRatingOfUser($item->product_id, $item->user_id);
            }
            $items = $items->makeHidden(['image', 'images', 'updated_at', 'deleted_at', 'status', 'current_status', 'country_made_in']);

            $res[$i]['items'] = $items;
            $res[$i]['status'] = json_decode($res[$i]['status']);
            $res[$i]['final_total'] = strval($row['final_total']);
            $res[$i]['total'] = strval($row['total']);
            $i++;
        }
        //$orders = $order = array();
        if (!empty($res) && $total->total !== 0) {
            /*$orders = $res->toArray();
             $orders =  array_map('array_filter',$orders);
            $orders = array_filter($orders);*/
            return CommonHelper::responseWithData($res, $total->total);
        } else {
            return CommonHelper::responseError(__('no_orders_found'));
        }
    }

    public function generateOrderInvoice(Request $request)
    {
        $data = CommonHelper::getOrderDetails($request->order_id);

        if (!$data["order"]) {
            return CommonHelper::responseError("Order Not found!");
        }
        $invoice = CommonHelper::generateOrderInvoice($data);
        return CommonHelper::responseWithData($invoice);
    }

    public function downloadOrderInvoice(Request $request)
    {
        return CommonHelper::downloadOrderInvoice($request->order_id);
    }


    public function getOrders_new(Request $request)
    {

        $limit = ($request->limit) ?? 12;
        $offset = ($request->offset) ?? 0;
        $order_id = $request->order_id;
        $user_id = auth()->user()->id;

        //$where = !empty($order_id) ? " o.id = " . $order_id : "";
        //$sql = "select count(o.id) as total from orders o where user_id=" . $user_id . $where;

        $sql = Order::select(DB::raw("count(oi.id) as total"))->leftJoin('order_items as oi', 'oi.order_id', '=', 'orders.id')
            ->where("orders.user_id", $user_id);
        if (!empty($order_id)) {
            $sql = $sql->where("oi.id", $order_id);
        }
        if (isset($request->order_status_id) && $request->order_status_id != 0 && $request->order_status_id != "") {
            $sql = $sql->where("oi.active_status", "=", $request->order_status_id);
        }

        $total = $sql->first();


        $sql = Order::select(
            "orders.*",
            "orders.id as order_id",
            "obt.message as bank_transfer_message",
            "obt.status as bank_transfer_status",
            DB::raw('(select name from users as u where u.id = orders.user_id) as user_name'),
            'address.address',
            'address.landmark',
            'address.area',
            'address.city',
            'address.state',
            'address.pincode',
            'address.country',

            'oi.*',
            'v.id as variant_id',
            'p.name',
            'p.image',
            'p.manufacturer',
            'p.made_in',
            'p.return_status',
            'p.return_days',
            'p.cancelable_status',
            'p.till_status',
            'v.measurement',
            DB::raw('(select short_code from units as u where u.id = v.stock_unit_id) as unit'),
            'os.status as current_status',
            'os.id as order_status_id',
            'co.name as country_made_in',
            's.name as seller_name'
        )->from("orders as orders")

            ->leftJoin('order_items as oi', 'oi.order_id', '=', 'orders.id')

            ->leftJoin('product_variants as v', 'oi.product_variant_id', '=', 'v.id')
            ->leftJoin('products as p', 'v.product_id', '=', 'p.id')
            ->leftJoin('sellers as s', 'oi.seller_id', '=', 's.id')
            ->leftJoin("countries as co", "p.made_in", "=", "co.id")
            ->leftJoin('order_status_lists as os', 'oi.active_status', '=', 'os.id')

            ->leftJoin("order_bank_transfers as obt", "obt.order_id", "=", "orders.id")
            ->leftJoin('user_addresses as address', 'orders.address_id', '=', 'address.id')

            ->where("orders.user_id", "=", $user_id);
        if (!empty($order_id)) {
            $sql = $sql->where("orders.id", "=", $order_id);
        }

        if (isset($request->order_status_id) && $request->order_status_id != 0 && $request->order_status_id != "") {
            $sql = $sql->where("oi.active_status", "=", $request->order_status_id);
        }

        $res = $sql->orderBy("orders.id", "DESC")->skip($offset)->take($limit)->get();
        $res = $res->makeHidden(['image', 'images', 'updated_at', 'deleted_at', 'current_status', 'status', 'country_made_in', 'order_status_id']);

        $i = 0;
        foreach ($res as $key => $row) {
            $res[$key]->active_status = $row->current_status ?? "";
            $res[$key]->address = $row->address . " " . $row->landmark . " " . $row->area . " " . $row->city . " " . $row->state . "-" . $row->pincode . " " . $row->country;
            $res[$key]->active_status = $row->current_status ?? "";
            $res[$key]->made_in = $row->country_made_in ?? "";
            $res[$key]->created_at = Carbon::createFromFormat('Y-m-d', date('Y-m-d', strtotime($row->created_at)))->format('Y-m-d');

            if ($row->order_status_id == $row->till_status) {
                $res[$key]->cancelable_status = 1;
            } else {
                $res[$key]->cancelable_status = 0;
            }

            $created_at = date_create(date('Y-m-d', strtotime($row->created_at)));
            $current_data = date_create(date('Y-m-d'));
            $order_days = abs(date_diff($created_at, $current_data)->format('%R%a'));
            if ($order_days <= $row->return_days) {
                $res[$key]->return_status = 1;
            } else {
                $res[$key]->return_status = 0;
            }

            if ($row->discount > 0) {
                $discounted_amount = $row->total * $row->discount / 100;
                $final_total = $row->total - $discounted_amount;
                $discount_in_rupees = $row->total - $final_total;
            } else {
                $discount_in_rupees = 0;
            }
            $res[$i]['discount_rupees'] = $discount_in_rupees;
            $final_total = ceil($res[$i]['final_total']);
            $res[$i]['final_total'] = $final_total;
            $res[$i]['created_at'] = date('Y-m-d', strtotime($res[$i]['created_at']));
            $res[$i]['bank_transfer_message'] = !empty($res[$i]['bank_transfer_message']) ? $res[$i]['bank_transfer_message'] : "";
            $res[$i]['bank_transfer_status'] = !empty($res[$i]['bank_transfer_status']) ? $res[$i]['bank_transfer_status'] : "0";
            $res[$i]['image_url'] = CommonHelper::getImage($res[$i]['image']);
            $res[$i]['status'] = json_decode($res[$i]['status']);
            $res[$i]['final_total'] = strval($row['final_total']);
            $res[$i]['total'] = strval($row['total']);
            $i++;
        }

        if (!empty($res) && $total->total !== 0) {
            return CommonHelper::responseWithData($res, $total->total);
        } else {
            return CommonHelper::responseError(__('no_orders_found'));
        }
    }

    /*Paytm*/
    public function generatePaytmChecksum(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'order_id' => 'required_if:type,order',
            'amount' => 'required_if:type,order',
            'wallet_amount' => 'required_if:type,wallet',
            'website' => 'required',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $credentials = Paytm::get_credentials();
        $paytm_merchant_id = Setting::get_value('paytm_merchant_id');
        $paytm_params["MID"] = $paytm_merchant_id;

        $paytm_params["ORDER_ID"] = ($request->type === 'order') ? $request->order_id :  'wallet_recharge-' . auth()->user()->id;
        $paytm_params["TXN_AMOUNT"] = ($request->type === 'order') ? $request->amount : $request->wallet_amount;
        $paytm_params["CUST_ID"] = auth()->user()->id;

        $paytm_params["WEBSITE"] = $request->get('website', 'DEFAULT');
        $paytm_params["CALLBACK_URL"] = $credentials['url'] . "theia/paytmCallback?ORDER_ID=" . $paytm_params["ORDER_ID"];

        /**
         * Generate checksum by parameters we have
         * Find your Merchant Key in your Paytm Dashboard at https://dashboard.paytm.com/next/apikeys
         */
        $paytm_checksum = Paytm::generateSignature($paytm_params, $paytm_merchant_id);

        Log::info("paytm_checksum : ", [$paytm_checksum]);
        $response = array();
        if (!empty($paytm_checksum)) {
            $response['order id'] = $paytm_params["ORDER_ID"];
            $response['data'] = $paytm_params;
            $response['signature'] = $paytm_checksum;
            return CommonHelper::responseSuccessWithData('Checksum created successfully', $response);
        } else {
            return CommonHelper::responseError('Data not found!');
        }
    }

    public function generatePaytmTxnToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required',
            'order_id' => 'required_if:type,order',
            'amount' => 'required_if:type,order',
            'wallet_amount' => 'required_if:type,wallet',
        ]);
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $credentials = Paytm::get_credentials();
        $order_id = ($request->type === 'order') ? $request->order_id :  'wallet_recharge-' . auth()->user()->id;
        $amount = ($request->type === 'order') ? $request->amount : $request->wallet_amount;
        $user_id = auth()->user()->id;
        $paytmParams = array();

        $paytmParams["body"] = array(
            "requestType" => "Payment",
            "mid" => $credentials['paytm_merchant_id'],
            "websiteName" => "WEBSTAGING",
            "orderId" => $order_id,
            "callbackUrl" => $credentials['url'] . "theia/paytmCallback?ORDER_ID=" . $order_id,
            "txnAmount" => array(
                "value" => $amount,
                "currency" => "INR",
            ),
            "userInfo" => array(
                "custId" => $user_id,
            ),
        );



        /*
         * Generate checksum by parameters we have in body
         * Find your Merchant Key in your Paytm Dashboard at https://dashboard.paytm.com/next/apikeys
         */
        $checksum = Paytm::generateSignature(json_encode($paytmParams["body"], JSON_UNESCAPED_SLASHES), $credentials['paytm_merchant_key']);



        $paytmParams["head"] = array(
            "signature" => $checksum
        );

        $post_data = json_encode($paytmParams, JSON_UNESCAPED_SLASHES);

        // dd($post_data);

        /* for Staging */
        $url = $credentials['url'] . "/theia/api/v1/initiateTransaction?mid=" . $credentials['paytm_merchant_id'] . "&orderId=" . $order_id;

        /* for Production */
        // $url = "https://securegw.paytm.in/theia/api/v1/initiateTransaction?mid=YOUR_MID_HERE&orderId=ORDERID_98765";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        curl_setopt($ch, CURLOPT_HTTPHEADER, array("Content-Type: application/json"));
        $paytm_response = curl_exec($ch);

        if (curl_errno($ch)) {
            $error_msg = curl_error($ch);
        }
        curl_close($ch);
        if (isset($error_msg)) {
            Log::info("curl error message : ", [$error_msg]);
        }

        Log::info("paytm_response : ", [$paytm_response]);

        $response = array();
        if (!empty($paytm_response)) {
            $paytm_response = json_decode($paytm_response, true);
            if (isset($paytm_response['body']['resultInfo']['resultMsg']) && ($paytm_response['body']['resultInfo']['resultMsg'] == "Success" || $paytm_response['body']['resultInfo']['resultMsg'] == "Success Idempotent")) {
                $response['txn_token'] = $paytm_response['body']['txnToken'];
                $response['paytm_response'] = $paytm_response;

                return CommonHelper::responseSuccessWithData('Transaction token generated successfully', $response);
            } else {
                $response['message'] = $paytm_response['body']['resultInfo']['resultMsg'];
                $response['txn_token'] = "";
                $response['paytm_response'] = $paytm_response;

                return CommonHelper::responseError($paytm_response['body']['resultInfo']['resultMsg']);
            }
        } else {
            $response['error'] = true;
            $response['message'] = "Could not generate transaction token. Try again!";
            $response['txn_token'] = "";
            $response['paytm_response'] = $paytm_response;
            return CommonHelper::responseError("Could not generate transaction token. Try again!");
        }
    }
    /*Midtrans*/
    public function midtransCallback(Request $request)
    {
        $notification = $request->all();

        // Log the notification for debugging
        \Log::info("Midtrans Callback: " . print_r($notification, true));


        if ($notification['status_code'] == 200) {
            // Process the notification data here
            // Example: Update your database based on the notification

            // Return a response to Midtrans indicating successful processing
            //return response()->json(['status' => 'OK']);

            //transaction
            $order_id = $notification['order_id'];
            $explode = explode('-', $order_id);
            if ($explode[0] == 'order') {
                $transactionData = array();
                $transactionData['user_id'] = $explode[2];
                $transactionData['order_id'] = $explode[1];
                $transactionData['type'] = 'Midtrans';
                $transactionData['txn_id'] = $notification['transaction_id'];
                $transactionData['payu_txn_id'] = "";
                $transactionData['amount'] = $notification['gross_amount'] / 1000;
                $transactionData['status'] = $notification['transaction_status'];
                $transactionData['message'] = $notification['status_message'];
                $transactionData['transaction_date'] = $notification['transaction_time'];
                // dd($transactionData);
                $transaction = Transaction::create($transactionData);
                $order = Order::withTrashed()->where('id', $explode[1])->first();
                if (!$order) {
                    return CommonHelper::responseError("Invalid Order Id");
                }

                //Mark payment received
                $order->active_status = OrderStatusList::$received;
                $order->transaction_id = $transaction->id ?? 0;
                $order->save();

                CommonHelper::addSellerWiseOrder($order->id);

                // Send notifications and emails when payment is confirmed
                $this->sendOrderNotificationsAndEmails($order);

                return CommonHelper::responseSuccess("Order Placed Successfully");
            } elseif ($explode[0] == 'wallet') {
                \Log::info("Midtrans Callbackwall: " . print_r($notification, true));

                $walletTransactionData = array();
                $walletTransactionData['user_id'] =  $explode[2];
                $walletTransactionData['order_id'] = '';
                $walletTransactionData['type'] = 'credit';
                $walletTransactionData['payment_type'] = 'Midtrans';
                $walletTransactionData['txn_id'] = $notification['transaction_id'];
                $walletTransactionData['amount'] = $notification['gross_amount'] / 1000;
                $walletTransactionData['status'] = $notification['transaction_status'];
                $walletTransactionData['message'] = "Wallet successfully recharged.";
                $walletTransactionData['transaction_date'] = $notification['transaction_time'];
                $wallet_transaction = WalletTransaction::create($walletTransactionData);

                $user = User::where('id', $explode[2])->first();
                //Mark credit amount in user balance
                $balance = $user->balance;
                $newBalance = $balance + $walletTransactionData['amount'];

                $user = User::where('id', $user->id)->update(['balance' => $newBalance]);
                $data = array();
                $data['user_balance'] = $newBalance;
                return CommonHelper::responseSuccessWithData("Amount Added in Wallet Successfully", $data);
            }
        }
    }
    public function getLiveTrackingDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|numeric|exists:orders,id',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        // Retrieve the order ID from the request
        $orderId = $request->input('order_id');

        // Fetch the live tracking details based on the order ID
        $trackingData = LiveTracking::where('order_id', $orderId)
            ->orderBy('id', 'desc')
            ->first();

        // Check if the tracking data exists
        if ($trackingData) {
            return CommonHelper::responseSuccessWithData("Live Tracking Detail fetched successfully.", $trackingData);
        } else {
            return CommonHelper::responseError("Live Tracking Not available.");
        }
    }

    /**
     * Check if a product can be returned
     * Customer ko return krne ka option tabhi dikhega jab order kiya hua product ka id me return_status 1 ho
     */
    public function checkReturnEligibility(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_item_id' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user = auth('api-customers')->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }

        $user_id = $user->id;
        $order_item_id = $request->order_item_id;

        // Get order item
        $order_item = OrderItem::where('id', $order_item_id)
            ->where('user_id', $user_id)
            ->first();

        if (empty($order_item)) {
            return CommonHelper::responseError("Order item not found or you don't have permission to access it.");
        }

        // Check if order is delivered
        // active_status is stored as integer in order_items table
        $is_delivered = ($order_item->active_status == OrderStatusList::$delivered);

        if (!$is_delivered) {
            return CommonHelper::responseSuccessWithData("Product return eligibility checked.", [
                'can_return' => false,
                'message' => 'Product must be delivered before it can be returned.'
            ]);
        }

        // Get product_variant_id from order_item
        $product_variant_id = $order_item->product_variant_id;

        // Get product_id from product_variants table
        $product_variant = ProductVariant::where('id', $product_variant_id)->first();

        if (empty($product_variant)) {
            return CommonHelper::responseError("Product variant not found.");
        }

        $product_id = $product_variant->product_id;

        // Check return_status in Product table
        $product = Product::where('id', $product_id)->first();

        if (empty($product)) {
            return CommonHelper::responseError("Product not found.");
        }

        // Get order to check order creation/delivery date
        $order = Order::where('id', $order_item->order_id)->first();
        if (empty($order)) {
            return CommonHelper::responseError("Order not found.");
        }

        // Check if return_status is 1 in Product table
        $return_status_check = ($product->return_status == 1);

        if (!$return_status_check) {
            return CommonHelper::responseSuccessWithData("Product return eligibility checked.", [
                'can_return' => false,
                'return_status' => $product->return_status,
                'return_days' => $product->return_days ?? 0,
                'order_days' => 0,
                'remaining_days' => 0,
                'message' => 'This product is not eligible for return.',
                'reason' => 'return_not_allowed'
            ]);
        }

        // Get return_days from product table
        $return_days = $product->return_days ?? 0;

        // Calculate days since order (use delivery_completed_at if available, otherwise use order created_at)
        $reference_date = null;
        if (!empty($order_item->delivery_completed_at)) {
            $reference_date = date_create(date('Y-m-d', strtotime($order_item->delivery_completed_at)));
        } elseif (!empty($order->delivery_completed_at)) {
            $reference_date = date_create(date('Y-m-d', strtotime($order->delivery_completed_at)));
        } else {
            // Fallback to order creation date (similar to getOrders logic)
            $reference_date = date_create(date('Y-m-d', strtotime($order->created_at)));
        }

        $current_date = date_create(date('Y-m-d'));
        $order_days = abs(date_diff($reference_date, $current_date)->format('%R%a'));

        // Check if within return_days period
        $can_return = (intval($order_days) <= intval($return_days));
        $remaining_days = max(0, intval($return_days) - intval($order_days));

        // Prepare response message
        if ($can_return) {
            $message = "Product is eligible for return. You have {$remaining_days} day(s) remaining to return.";
            $reason = 'eligible';
        } else {
            $message = "Return period has expired. Return was allowed within {$return_days} day(s) of delivery.";
            $reason = 'period_expired';
        }

        // Get user's stored refund details for pre-populating the form
        $bank_details = null;
        if ($user->refund_bank_details) {
            $bank_details = json_decode($user->refund_bank_details, true);
        }

        $response_data = [
            'can_return' => $can_return,
            'return_status' => $product->return_status,
            'return_days' => $return_days,
            'order_days' => $order_days,
            'remaining_days' => $remaining_days,
            'message' => $message,
            'reason' => $reason,
            'stored_refund_details' => [
                'bank_details' => $bank_details,
                'upi_id' => $user->refund_upi_id ?? null,
            ]
        ];

        return CommonHelper::responseSuccessWithData("Product return eligibility checked.", $response_data);
    }

    /**
     * Submit a return request for a product
     * Customer must upload live video of product, provide reason, then submit
     */
    public function submitReturnRequest(Request $request)
    {
        // Custom validation for video - support both file upload and base64 string
        $videoRules = 'required';
        $videoMessages = [
            'video.required' => 'Please upload a video of the product.',
        ];

        // If video is uploaded as file, validate as file
        if ($request->hasFile('video')) {
            $videoRules .= '|file|mimes:mp4,avi,mov,wmv,flv,webm,3gp|max:51200'; // Max 50MB (51200 KB)
            $videoMessages['video.file'] = 'Video must be a file.';
            $videoMessages['video.mimes'] = 'Video must be a valid video file (mp4, avi, mov, wmv, flv, webm, 3gp).';
            $videoMessages['video.max'] = 'Video size must not exceed 50MB.';
        } else {
            // If not a file, validate as string (for base64 compatibility)
            $videoRules .= '|string';
        }

        $validator = Validator::make($request->all(), [
            'order_item_id' => 'required|integer',
            'reason' => 'required|string|max:500',
            'video' => $videoRules,
            'refund_method' => 'required|in:same_as_payment,bank_transfer,upi',
            'bank_details' => 'nullable|string', // Optional - can use stored bank details from user account
            'upi_id' => 'nullable|string|max:100|regex:/^[a-zA-Z0-9._-]+@[a-zA-Z0-9]+$/', // Optional - can use stored UPI ID from user account
        ], [
            'refund_method.required' => 'Please select a refund method.',
            'refund_method.in' => 'Invalid refund method selected.',
            'upi_id.regex' => 'Invalid UPI ID format. Format: example@paytm',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $user = auth('api-customers')->user();
        $user_id = $user->id;
        $order_item_id = $request->order_item_id;
        $reason = $request->reason;

        // Get order item
        $order_item = OrderItem::where('id', $order_item_id)
            ->where('user_id', $user_id)
            ->first();

        if (empty($order_item)) {
            return CommonHelper::responseError("Order item not found or you don't have permission to access it.");
        }

        // Check if order is delivered
        // active_status is stored as integer in order_items table
        $is_delivered = ($order_item->active_status == OrderStatusList::$delivered);

        if (!$is_delivered) {
            return CommonHelper::responseError("Product must be delivered before it can be returned.");
        }

        // Check if return request already exists
        $existing_return = ReturnRequest::where('order_item_id', $order_item_id)->first();
        if ($existing_return) {
            return CommonHelper::responseError("Return request already exists for this order item.");
        }

        // Get product_variant_id from order_item
        $product_variant_id = $order_item->product_variant_id;

        // Get product_id from product_variants table
        $product_variant = ProductVariant::where('id', $product_variant_id)->first();

        if (empty($product_variant)) {
            return CommonHelper::responseError("Product variant not found.");
        }

        $product_id = $product_variant->product_id;

        // Check return_status in Product table
        $product = Product::where('id', $product_id)->first();

        if (empty($product)) {
            return CommonHelper::responseError("Product not found.");
        }

        // Check if return_status is 1
        if ($product->return_status != 1) {
            return CommonHelper::responseError("This product is not eligible for return.");
        }

        // Get order details
        $order = Order::where('id', $order_item->order_id)->first();
        if (empty($order)) {
            return CommonHelper::responseError("Order not found.");
        }

        // Validate refund method based on payment method
        $payment_method = $order->payment_method ?? null;
        // Same as payment is available for all payment methods EXCEPT COD
        $sameAsPaymentAvailable = (strtolower($payment_method) !== 'cod');

        // Validate "same_as_payment" option availability
        if ($request->refund_method == 'same_as_payment' && !$sameAsPaymentAvailable) {
            return CommonHelper::responseError("Same as payment method is not available for COD orders. Please select Bank Transfer or UPI.");
        }

        // Validate bank_transfer - use stored bank details if not provided
        if ($request->refund_method == 'bank_transfer') {
            $bankDetails = null;

            // First, try to get from request
            if (!empty($request->bank_details)) {
                $bankDetails = json_decode($request->bank_details, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return CommonHelper::responseError("Invalid bank details format. Please provide valid JSON.");
                }
            } else {
                // If not in request, try to get from user's stored bank details
                if (!empty($user->refund_bank_details)) {
                    $bankDetails = json_decode($user->refund_bank_details, true);
                }
            }

            // If still no bank details, return error
            if (empty($bankDetails)) {
                return CommonHelper::responseError("Bank details are required for bank transfer. Please provide bank details or save them in your account.");
            }

            // Validate required fields
            $requiredFields = ['account_holder_name', 'account_number', 'ifsc_code', 'bank_name'];
            foreach ($requiredFields as $field) {
                if (empty($bankDetails[$field])) {
                    return CommonHelper::responseError(ucfirst(str_replace('_', ' ', $field)) . ' is required in bank details.');
                }
            }
        }

        // Validate UPI - use stored UPI ID if not provided
        if ($request->refund_method == 'upi') {
            $upi_id = null;

            // First, try to get from request
            if (!empty($request->upi_id)) {
                $upi_id = $request->upi_id;
            } else {
                // If not in request, try to get from user's stored UPI ID
                if (!empty($user->refund_upi_id)) {
                    $upi_id = $user->refund_upi_id;
                }
            }

            // If still no UPI ID, return error
            if (empty($upi_id)) {
                return CommonHelper::responseError("UPI ID is required for UPI refund. Please provide UPI ID or save it in your account.");
            }
        }

        // Check if within return_days (use delivery_completed_at if available, otherwise use order created_at)
        $return_days = $product->return_days ?? 0;

        $reference_date = null;
        if (!empty($order_item->delivery_completed_at)) {
            $reference_date = date_create(date('Y-m-d', strtotime($order_item->delivery_completed_at)));
        } elseif (!empty($order->delivery_completed_at)) {
            $reference_date = date_create(date('Y-m-d', strtotime($order->delivery_completed_at)));
        } else {
            // Fallback to order creation date (similar to getOrders logic)
            $reference_date = date_create(date('Y-m-d', strtotime($order->created_at)));
        }

        $current_date = date_create(date('Y-m-d'));
        $order_days = abs(date_diff($reference_date, $current_date)->format('%R%a'));

        if (intval($order_days) > intval($return_days)) {
            $remaining_days = max(0, intval($return_days) - intval($order_days));
            return CommonHelper::responseError("Return period has expired. Return was allowed within {$return_days} day(s) of delivery. {$order_days} days have passed.");
        }

        // Get delivery boy ID if available
        $delivery_boy_id = $order_item->delivery_boy_id ?? 0;

        // Handle video upload - support both file upload and base64 string (using Storage folder)
        $uploadedVideo = null;
        $storagePath = 'return_product/' . $order_item_id;

        $videoSize = 0;

        // Check if video is uploaded as file
        if ($request->hasFile('video')) {
            $videoFile = $request->file('video');
            $videoSize = $videoFile->getSize();
            $maxSize = 50 * 1024 * 1024; // 50MB in bytes

            if ($videoSize > $maxSize) {
                return CommonHelper::responseError("Video size exceeds maximum limit of 50MB");
            }

            // Get original extension
            $videoType = $videoFile->getClientOriginalExtension();
            if (empty($videoType)) {
                $videoType = $videoFile->guessExtension() ?? 'mp4';
            }

            $filename = 'return_video_' . time() . '_' . rand(1111, 99999) . '.' . $videoType;
            $fullPath = $storagePath . '/' . $filename;

            // Store in storage/app/public/return_product/{order_item_id}/
            if (Storage::disk('public')->putFileAs($storagePath, $videoFile, $filename)) {
                $uploadedVideo = Storage::url($fullPath);
            } else {
                return CommonHelper::responseError("Failed to upload video");
            }
        }
        // Fallback: Handle base64 encoded video (for backward compatibility)
        elseif ($request->has('video') && is_string($request->video)) {
            $base64Video = $request->video;

            // Remove base64 header if present
            if (preg_match('/^data:video\/(\w+);base64,/', $base64Video, $type)) {
                $base64Video = substr($base64Video, strpos($base64Video, ',') + 1);
                $videoType = strtolower($type[1]);
            } else {
                $videoType = 'mp4'; // Default video format
            }

            $videoData = base64_decode($base64Video);

            if ($videoData === false) {
                return CommonHelper::responseError("Invalid video data");
            }

            // Check video size (max 50MB)
            $videoSize = strlen($videoData);
            $maxSize = 50 * 1024 * 1024; // 50MB in bytes

            if ($videoSize > $maxSize) {
                return CommonHelper::responseError("Video size exceeds maximum limit of 50MB");
            }

            $filename = 'return_video_' . time() . '_' . rand(1111, 99999) . '.' . $videoType;
            $fullPath = $storagePath . '/' . $filename;

            // Store in storage/app/public/return_product/{order_item_id}/
            if (Storage::disk('public')->put($fullPath, $videoData)) {
                $uploadedVideo = Storage::url($fullPath);
            } else {
                return CommonHelper::responseError("Failed to upload video");
            }
        } else {
            return CommonHelper::responseError("Please upload a video of the product.");
        }

        // Prepare refund details - use stored details if not provided in request
        $refund_method = $request->refund_method;
        $bank_details = null;
        $upi_id = null;

        if ($refund_method == 'bank_transfer') {
            // Get bank details from request or user's stored details
            if (!empty($request->bank_details)) {
                $bank_details = $request->bank_details; // Store as JSON string
            } elseif (!empty($user->refund_bank_details)) {
                $bank_details = $user->refund_bank_details; // Use stored bank details
            }
        } elseif ($refund_method == 'upi') {
            // Get UPI ID from request or user's stored UPI ID
            if (!empty($request->upi_id)) {
                $upi_id = $request->upi_id;
            } elseif (!empty($user->refund_upi_id)) {
                $upi_id = $user->refund_upi_id; // Use stored UPI ID
            }
        }

        // Create return request with initial status 'processing'
        $return_request = ReturnRequest::create([
            'user_id' => $user_id,
            'product_variant_id' => $product_variant_id,
            'order_id' => $order_item->order_id,
            'order_item_id' => $order_item_id,
            'reason' => $reason,
            'video_path' => $fullPath, // Store relative path (same as uploadDefectVideos pattern)
            'status' => 0, // Legacy status: 0 = pending
            'request_status' => ReturnRequest::STATUS_PROCESSING, // Initial workflow status
            'delivery_boy_id' => $delivery_boy_id,
            'remarks' => null,
            'refund_method' => $refund_method,
            'bank_details' => $bank_details,
            'upi_id' => $upi_id
        ]);

        // Update order item status to returned
        $status = json_decode($order_item->status, true);
        if (!is_array($status)) {
            $status = [];
        }
        $status[] = [OrderStatusList::$returned, Carbon::now()];
        $order_item->status = json_encode($status);
        $order_item->active_status = OrderStatusList::$returned;
        $order_item->save();

        // Add order status history
        $order_status = new OrderStatus();
        $order_status->order_id = $order_item->order_id;
        $order_status->order_item_id = $order_item_id;
        $order_status->status = OrderStatusList::$returned;
        $order_status->created_by = $user_id; // Customer ID who requested return
        $order_status->user_type = OrderStatus::$userTypeUser; // 2 = User (Customer)
        $order_status->created_at = Carbon::now()->format('Y-m-d H:i:s');
        $order_status->save();

        // Notify seller about the return request
        CommonHelper::sendSellerReturnRequestNotification($order_item);

        return CommonHelper::responseSuccessWithData("Return request submitted successfully.", [
            'return_request_id' => $return_request->id,
            'order_item_id' => $order_item_id,
            'request_status' => $return_request->request_status,
            'video_url' => $uploadedVideo, // Full URL to uploaded video
            'video_size' => round($videoSize / (1024 * 1024), 2) . ' MB'
        ]);
    }

    /**
     * Delete order and restore stock when payment fails for online payment methods
     */
    private function deleteOrderAndRestoreStock($order_id)
    {
        try {
            DB::beginTransaction();

            $order = Order::find($order_id);
            if (!$order) {
                DB::rollBack();
                return;
            }

            // Restore wallet balance if wallet was used
            if ($order->wallet_balance > 0) {
                $user = User::find($order->user_id);
                if ($user) {
                    $new_balance = $user->balance + $order->wallet_balance;
                    CommonHelper::updateUserWalletBalance($new_balance, $order->user_id);
                    CommonHelper::addWalletTransaction($order_id, 0, $order->user_id, 'credit', $order->wallet_balance, 'Refunded - Payment Failed');
                }
            }

            // Retrieve the order items before deletion
            $orderItems = OrderItem::where('order_id', $order_id)->get();

            // Restore stock for each order item
            foreach ($orderItems as $item) {
                $productVariant = ProductVariant::find($item->product_variant_id);

                if ($productVariant) {
                    // Restore stock
                    $productVariant->stock += $item->quantity;

                    // If stock was 0 and now restored, set status back to available
                    if ($productVariant->stock > 0 && $productVariant->status == 0) {
                        $productVariant->status = 1; // 1 = Available
                    }

                    $productVariant->save();
                }
            }

            // Delete order items
            OrderItem::where('order_id', $order_id)->delete();

            // Delete the order
            $order->delete();

            DB::commit();

            Log::info("Order deleted due to payment failure", [
                'order_id' => $order_id,
                'user_id' => $order->user_id,
                'wallet_restored' => $order->wallet_balance
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error deleting order and restoring stock: " . $e->getMessage(), [
                'order_id' => $order_id,
                'error' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Calculate distance between two points using Haversine formula (straight-line distance)
     * This matches the SQL formula used in product listing for consistency
     * Returns distance in kilometers
     * 
     * Formula: ROUND(6371 * acos(cos(radians(lat1)) * cos(radians(lat2)) * 
     *         cos(radians(lng2) - radians(lng1)) + sin(radians(lat1)) * sin(radians(lat2))), 2)
     */
    private function calculateHaversineDistance($lat1, $lng1, $lat2, $lng2)
    {
        // Convert degrees to radians
        $lat1_rad = deg2rad($lat1);
        $lat2_rad = deg2rad($lat2);
        $lng1_rad = deg2rad($lng1);
        $lng2_rad = deg2rad($lng2);

        // Earth's radius in kilometers
        $earthRadius = 6371;

        // Haversine formula (same as SQL version in ProductApiController)
        $distance = $earthRadius * acos(
            cos($lat1_rad) * cos($lat2_rad) * cos($lng2_rad - $lng1_rad) +
                sin($lat1_rad) * sin($lat2_rad)
        );

        // Round to 2 decimal places (same as SQL ROUND(..., 2))
        return round($distance, 2);
    }
}

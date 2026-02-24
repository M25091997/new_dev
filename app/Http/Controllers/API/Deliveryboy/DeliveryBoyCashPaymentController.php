<?php

namespace App\Http\Controllers\API\Deliveryboy;

use App\Helpers\CommonHelper;
use App\Helpers\TransactionHelper;
use App\Http\Controllers\Controller;
use App\Models\DeliveryBoy;
use App\Models\DeliveryBoyTransaction;
use App\Models\Order;
use App\Models\OrderStatusList;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Razorpay\Api\Api;
use Carbon\Carbon;

/**
 * @OA\Tag(
 *     name="Cash Payment Management",
 *     description="APIs for delivery boy cash payment using Razorpay"
 * )
 */
class DeliveryBoyCashPaymentController extends Controller
{
    /**
     * Get delivery boy cash in hand and payment info
     * 
     * @OA\Post(
     *     path="/deliveryboy/payment/cash-info",
     *     tags={"Cash Payment Management"},
     *     summary="Get Cash In Hand Info",
     *     description="Get delivery boy's cash in hand amount and payment limit information",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Cash information retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Cash information retrieved successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="cash_in_hand", type="number", example=2500.00),
     *                 @OA\Property(property="cash_limit", type="number", example=2000.00),
     *                 @OA\Property(property="exceeds_limit", type="boolean", example=true),
     *                 @OA\Property(property="can_work", type="boolean", example=false),
     *                 @OA\Property(property="amount_to_pay", type="number", example=2500.00),
     *                 @OA\Property(property="message", type="string", example="Your cash in hand exceeds the limit. Please pay to continue working.")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function getCashInfo(Request $request)
    {
        try {
            $deliveryBoy = auth()->user()->deliveryBoy;
            
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found!");
            }

            // Get cash in hand directly from delivery boy's cash_received field
            $cashInHand = floatval($deliveryBoy->cash_received);
            
            $cashLimit = floatval(Setting::get_value('delivery_boy_cash_limit') ?? 2000);
            
            $exceedsLimit = $cashInHand >= $cashLimit;
            $canWork = !$exceedsLimit;
            
            $message = $exceedsLimit 
                ? "Your cash in hand (₹{$cashInHand}) exceeds the limit of ₹{$cashLimit}. Please pay to continue working."
                : "You can continue working. Current cash in hand: ₹{$cashInHand}";

            $data = [
                'cash_in_hand' => round($cashInHand, 2),
                'cash_limit' => $cashLimit,
                'exceeds_limit' => $exceedsLimit,
                'can_work' => $canWork,
                'amount_to_pay' => $exceedsLimit ? round($cashInHand, 2) : 0,
                'message' => $message,
                'razorpay_enabled' => !empty(Setting::get_value('razorpay_key'))
            ];

            return CommonHelper::responseWithData($data);

        } catch (\Exception $e) {
            Log::error('Get cash info error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            return CommonHelper::responseError("Something went wrong!");
        }
    }

    /**
     * Create Razorpay order for cash payment
     * 
     * @OA\Post(
     *     path="/deliveryboy/payment/create-order",
     *     tags={"Cash Payment Management"},
     *     summary="Create Razorpay Payment Order",
     *     description="Create a Razorpay order for delivery boy to pay their complete cash in hand amount. Amount is automatically calculated from cash_received.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Razorpay order created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Payment order created successfully"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="order_id", type="string", example="order_MNqwertyuiop123"),
     *                 @OA\Property(property="amount", type="number", example=2500.00),
     *                 @OA\Property(property="currency", type="string", example="INR"),
     *                 @OA\Property(property="razorpay_key", type="string", example="rzp_test_xxxxx")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation error or payment not required"
     *     )
     * )
     */
    public function createPaymentOrder(Request $request)
    {
        try {
            $deliveryBoy = auth()->user()->deliveryBoy;
            
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found!");
            }

            // Amount is automatically taken from cash_received (server-side calculation for security)
            $amount = floatval($deliveryBoy->cash_received);

            // Validate amount
            if ($amount <= 0) {
                return CommonHelper::responseError("No cash in hand to pay. Current balance: ₹0");
            }

            // Create Razorpay order
            $razorpayKey = Setting::get_value("razorpay_key");
            $razorpaySecret = Setting::get_value("razorpay_secret_key");

            if (empty($razorpayKey) || empty($razorpaySecret)) {
                return CommonHelper::responseError("Payment gateway not configured!");
            }

            $api = new Api($razorpayKey, $razorpaySecret);
            $currency = Setting::get_value('currency_code') ?? 'INR';

            $orderData = [
                'amount' => $amount * 100, // Amount in paise
                'currency' => $currency,
                'receipt' => 'delivery_boy_cash_' . $deliveryBoy->id . '_' . time(),
                'notes' => [
                    'delivery_boy_id' => $deliveryBoy->id,
                    'delivery_boy_name' => $deliveryBoy->name,
                    'cash_in_hand' => $amount,
                    'type' => 'cash_payment'
                ]
            ];

            $razorpayOrder = $api->order->create($orderData);

            $data = [
                'order_id' => $razorpayOrder->id,
                'amount' => $amount,
                'amount_in_paise' => $amount * 100,
                'currency' => $currency,
                'razorpay_key' => $razorpayKey,
                'delivery_boy_name' => $deliveryBoy->name,
                'delivery_boy_mobile' => $deliveryBoy->mobile,
                'description' => "Cash Payment - ₹{$amount}"
            ];

            Log::info('Razorpay order created for delivery boy cash payment', [
                'delivery_boy_id' => $deliveryBoy->id,
                'order_id' => $razorpayOrder->id,
                'amount' => $amount
            ]);

            return CommonHelper::responseWithData($data);

        } catch (\Exception $e) {
            Log::error('Create payment order error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return CommonHelper::responseError("Failed to create payment order: " . $e->getMessage());
        }
    }

    /**
     * Verify and process Razorpay payment
     * 
     * @OA\Post(
     *     path="/deliveryboy/payment/verify",
     *     tags={"Cash Payment Management"},
     *     summary="Verify Razorpay Payment",
     *     description="Verify Razorpay payment signature and update delivery boy cash in hand. Amount is verified from Razorpay order details.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"razorpay_order_id", "razorpay_payment_id", "razorpay_signature"},
     *             @OA\Property(property="razorpay_order_id", type="string", example="order_MNqwertyuiop123"),
     *             @OA\Property(property="razorpay_payment_id", type="string", example="pay_MNqwertyuiop123"),
     *             @OA\Property(property="razorpay_signature", type="string", example="1234567890abcdef")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment verified and processed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Payment successful! Your cash in hand has been updated."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="payment_id", type="string"),
     *                 @OA\Property(property="amount_paid", type="number"),
     *                 @OA\Property(property="previous_cash", type="number"),
     *                 @OA\Property(property="current_cash", type="number"),
     *                 @OA\Property(property="transaction_id", type="integer")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Payment verification failed"
     *     )
     * )
     */
    public function verifyPayment(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'razorpay_order_id' => 'required|string',
                'razorpay_payment_id' => 'required|string',
                'razorpay_signature' => 'required|string'
            ]);

            if ($validator->fails()) {
                return CommonHelper::responseError($validator->errors()->first());
            }

            $deliveryBoy = auth()->user()->deliveryBoy;
            
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found!");
            }

            // Verify Razorpay signature
            $isValidSignature = TransactionHelper::verifyRazorpaySignature(
                $request->razorpay_order_id,
                $request->razorpay_payment_id,
                $request->razorpay_signature
            );

            if (!$isValidSignature) {
                Log::error('Invalid Razorpay signature', [
                    'delivery_boy_id' => $deliveryBoy->id,
                    'order_id' => $request->razorpay_order_id,
                    'payment_id' => $request->razorpay_payment_id
                ]);
                return CommonHelper::responseError("Payment verification failed! Invalid signature.");
            }

            // Fetch payment details from Razorpay to verify amount (server-side verification)
            $razorpayKey = Setting::get_value("razorpay_key");
            $razorpaySecret = Setting::get_value("razorpay_secret_key");
            
            $api = new Api($razorpayKey, $razorpaySecret);
            $razorpayOrder = $api->order->fetch($request->razorpay_order_id);
            
            // Amount from Razorpay is in paise, convert to rupees
            $amount = floatval($razorpayOrder->amount) / 100;
            $previousCash = floatval($deliveryBoy->cash_received);
            
            // Verify that amount matches the delivery boy's cash_received at time of order creation
            $orderDeliveryBoyId = $razorpayOrder->notes['delivery_boy_id'] ?? null;
            if ($orderDeliveryBoyId != $deliveryBoy->id) {
                return CommonHelper::responseError("Payment order does not belong to this delivery boy!");
            }

            // Start database transaction
            DB::beginTransaction();
            try {
                // Create transaction record
                $transaction = new DeliveryBoyTransaction();
                $transaction->user_id = 0;
                $transaction->order_id = 0;
                $transaction->delivery_boy_id = $deliveryBoy->id;
                $transaction->type = 'delivery_boy_cash_payment';
                $transaction->amount = $amount;
                $transaction->status = "success";
                $transaction->message = "Cash payment via Razorpay. Payment ID: " . $request->razorpay_payment_id;
                $transaction->transaction_date = Carbon::now();
                $transaction->save();

                // Update delivery boy cash_received
                $deliveryBoy->cash_received = max(0, $previousCash - $amount);
                $deliveryBoy->save();

                DB::commit();

                Log::info('Delivery boy cash payment processed successfully', [
                    'delivery_boy_id' => $deliveryBoy->id,
                    'transaction_id' => $transaction->id,
                    'amount' => $amount,
                    'previous_cash' => $previousCash,
                    'current_cash' => $deliveryBoy->cash_received,
                    'razorpay_payment_id' => $request->razorpay_payment_id
                ]);

                $data = [
                    'payment_id' => $request->razorpay_payment_id,
                    'order_id' => $request->razorpay_order_id,
                    'amount_paid' => $amount,
                    'previous_cash' => $previousCash,
                    'current_cash' => $deliveryBoy->cash_received,
                    'transaction_id' => $transaction->id,
                    'transaction_date' => $transaction->transaction_date->format('d/m/Y H:i:s'),
                    'can_work_now' => $deliveryBoy->cash_received < floatval(Setting::get_value('delivery_boy_cash_limit') ?? 2000)
                ];

               return CommonHelper::responseSuccessWithData("Payment successful! Your cash in hand has been updated.", $data);

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Database error in verify payment: ' . $e->getMessage());
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('Verify payment error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return CommonHelper::responseError("Payment verification failed: " . $e->getMessage());
        }
    }

    /**
     * Get payment history for delivery boy
     * 
     * @OA\Post(
     *     path="/deliveryboy/payment/history",
     *     tags={"Cash Payment Management"},
     *     summary="Get Payment History",
     *     description="Get delivery boy's cash payment history",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="limit", type="integer", description="Number of records to fetch", example=20),
     *             @OA\Property(property="offset", type="integer", description="Offset for pagination", example=0)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Payment history retrieved successfully"
     *     )
     * )
     */
    public function getPaymentHistory(Request $request)
    {
        try {
            $deliveryBoy = auth()->user()->deliveryBoy;
            
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy profile not found!");
            }

            $limit = $request->input('limit', 20);
            $offset = $request->input('offset', 0);

            $transactions = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->where('type', 'delivery_boy_cash_payment')
                ->orderBy('created_at', 'desc')
                ->skip($offset)
                ->take($limit)
                ->get();

            $totalCount = DeliveryBoyTransaction::where('delivery_boy_id', $deliveryBoy->id)
                ->where('type', 'delivery_boy_cash_payment')
                ->count();

            $transformedTransactions = $transactions->map(function($transaction) {
                return [
                    'id' => $transaction->id,
                    'amount' => floatval($transaction->amount),
                    'status' => $transaction->status,
                    'message' => $transaction->message,
                    'date' => $transaction->transaction_date ? Carbon::parse($transaction->transaction_date)->format('d/m/Y H:i:s') : null,
                    'created_at' => $transaction->created_at->format('d/m/Y H:i:s')
                ];
            });

            $data = [
                'transactions' => $transformedTransactions,
                'total_count' => $totalCount,
                'current_page' => floor($offset / $limit) + 1,
                'per_page' => $limit,
                'has_more' => ($offset + $limit) < $totalCount
            ];

            return CommonHelper::responseWithData($data);

        } catch (\Exception $e) {
            Log::error('Get payment history error: ' . $e->getMessage());
            return CommonHelper::responseError("Something went wrong!");
        }
    }
}


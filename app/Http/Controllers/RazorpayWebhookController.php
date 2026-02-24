<?php

namespace App\Http\Controllers;

use App\Helpers\CommonHelper;
use App\Helpers\TransactionHelper;
use App\Models\Order;
use App\Models\QRCodePayment;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class RazorpayWebhookController extends Controller
{
    /**
     * Handle Razorpay webhook for QR code payments
     * 
     * Razorpay sends webhook when payment is made via QR code
     * Event types: payment.captured, payment.authorized, payment.failed
     */
    public function qrCodePaymentWebhook(Request $request)
    {
        try {
            $payload = $request->all();
            
            Log::info('Razorpay QR Code Webhook received', [
                'payload' => $payload
            ]);

            // Verify webhook signature (optional but recommended)
            $razorpaySecret = \App\Models\Setting::get_value("razorpay_secret_key");
            if ($razorpaySecret && isset($payload['event'])) {
                // Verify signature if provided
                $webhookSecret = \App\Models\Setting::get_value("razorpay_webhook_secret");
                if ($webhookSecret) {
                    // Signature verification logic here if needed
                }
            }

            // Handle different event types
            $event = $payload['event'] ?? null;
            
            Log::info('Razorpay webhook event type', [
                'event' => $event,
                'payload_structure' => array_keys($payload)
            ]);
            
            // Razorpay webhook structure varies by event type
            // For qr_code.credited event, structure is different
            $paymentData = null;
            $qrCodeData = null;
            
            if ($event === 'qr_code.credited') {
                // QR code credited event structure
                $qrCodeData = $payload['payload']['qr_code']['entity'] ?? $payload['payload']['qr_code'] ?? null;
                $paymentData = $payload['payload']['payment']['entity'] ?? $payload['payload']['payment'] ?? null;
                
                Log::info('QR code credited event detected', [
                    'qr_code_data' => $qrCodeData ? array_keys($qrCodeData) : null,
                    'payment_data' => $paymentData ? array_keys($paymentData) : null
                ]);
            } else {
                // Standard payment events (payment.captured, payment.authorized, etc.)
                $paymentData = $payload['payload']['payment']['entity'] ?? $payload['payload']['payment'] ?? null;
            }

            if (!$paymentData && !$qrCodeData) {
                Log::warning('Razorpay webhook: No payment or QR code data found', [
                    'event' => $event,
                    'payload' => $payload
                ]);
                return response()->json(['status' => 'error', 'message' => 'No payment or QR code data'], 400);
            }

            // Extract payment and QR code information
            $paymentId = $paymentData['id'] ?? null;
            $paymentStatus = $paymentData['status'] ?? null;
            $paymentAmount = isset($paymentData['amount']) ? floatval($paymentData['amount'] / 100) : null;
            
            // Get QR code ID from multiple sources
            $qrId = null;
            
            // Method 1: From QR code data (qr_code.credited event)
            if ($qrCodeData) {
                $qrId = $qrCodeData['id'] ?? null;
                Log::info('QR ID from QR code data', ['qr_id' => $qrId]);
            }
            
            // Method 2: From payment notes
            if (!$qrId && $paymentData) {
                $qrId = $paymentData['notes']['qr_id'] ?? 
                        $paymentData['notes']['qr_code_id'] ?? 
                        $paymentData['qr_code_id'] ?? null;
            }
            
            // Method 3: From QR code entity in payment (if available)
            if (!$qrId && isset($paymentData['qr_code_id'])) {
                $qrId = $paymentData['qr_code_id'];
            }

            // If QR ID not in payment, try to find from QR code payments table
            // by matching payment amount and recent timestamp
            if (!$qrId && $paymentAmount) {
                $qrPayment = QRCodePayment::where('amount', $paymentAmount)
                    ->where('status', QRCodePayment::$statusPending)
                    ->whereNull('payment_id')
                    ->where('created_at', '>=', now()->subHours(2)) // Within last 2 hours
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                if ($qrPayment) {
                    $qrId = $qrPayment->qr_id;
                    Log::info('Found QR code by amount matching', [
                        'payment_id' => $paymentId,
                        'qr_id' => $qrId,
                        'amount' => $paymentAmount
                    ]);
                }
            }

            if (!$qrId) {
                Log::warning('Razorpay webhook: QR ID not found in payment data', [
                    'payment_id' => $paymentId,
                    'payment_data' => $paymentData
                ]);
                // Still process payment but without QR code link
            }

            // Handle qr_code.credited event specifically
            if ($event === 'qr_code.credited') {
                // QR code credited means payment was successful
                DB::beginTransaction();
                try {
                    if ($qrId && $paymentId) {
                        // Update QR code payment record
                        $qrPayment = QRCodePayment::where('qr_id', $qrId)->first();
                        
                        if ($qrPayment) {
                            $qrPayment->payment_id = $paymentId;
                            $qrPayment->status = QRCodePayment::$statusPaid;
                            $qrPayment->payment_status = 'captured'; // QR credited means captured
                            $qrPayment->payment_data = json_encode($paymentData ?: []);
                            $qrPayment->payment_received_at = now();
                            
                            // Update QR closed time from QR code data
                            if ($qrCodeData && isset($qrCodeData['closed_at'])) {
                                $qrPayment->qr_closed_at = is_numeric($qrCodeData['closed_at']) 
                                    ? date('Y-m-d H:i:s', $qrCodeData['closed_at']) 
                                    : $qrCodeData['closed_at'];
                            }
                            
                            $qrPayment->save();
                            
                            Log::info('QR code payment updated from qr_code.credited event', [
                                'qr_id' => $qrId,
                                'payment_id' => $paymentId,
                                'order_id' => $qrPayment->order_id
                            ]);
                            
                            // Create Transaction record if order exists
                            if ($qrPayment->order_id) {
                                $order = Order::find($qrPayment->order_id);
                                if ($order) {
                                    $transactionData = [
                                        'user_id' => $order->user_id,
                                        'order_id' => $order->id,
                                        'type' => Transaction::$paymentTypeRazorpay,
                                        'txn_id' => $paymentId,
                                        'payu_txn_id' => $qrId,
                                        'amount' => $paymentAmount ?: $qrPayment->amount,
                                        'status' => Transaction::$statusSuccess,
                                        'message' => 'COD order payment via Razorpay QR Code (Webhook: qr_code.credited)',
                                        'transaction_date' => now()
                                    ];
                                    
                                    $transaction = Transaction::create($transactionData);
                                    
                                    if (!$order->transaction_id) {
                                        $order->transaction_id = $transaction->id;
                                        $order->save();
                                    }
                                }
                            }
                        } else {
                            Log::warning('QR code payment record not found for qr_code.credited event', [
                                'qr_id' => $qrId,
                                'payment_id' => $paymentId
                            ]);
                        }
                    }
                    
                    DB::commit();
                    
                    return response()->json([
                        'status' => 'success',
                        'message' => 'QR code payment processed successfully',
                        'payment_id' => $paymentId,
                        'qr_id' => $qrId
                    ], 200);
                    
                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error('Error processing qr_code.credited webhook', [
                        'payment_id' => $paymentId,
                        'qr_id' => $qrId,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Error processing webhook: ' . $e->getMessage()
                    ], 500);
                }
            }
            
            // Process payment based on status (for other event types)
            if ($paymentData && in_array($paymentStatus, ['captured', 'authorized'])) {
                // Payment successful
                DB::beginTransaction();
                try {
                    if ($qrId) {
                        // Update QR code payment record
                        $qrPayment = QRCodePayment::where('qr_id', $qrId)->first();
                        
                        if ($qrPayment) {
                            $qrPayment->payment_id = $paymentId;
                            $qrPayment->status = QRCodePayment::$statusPaid;
                            $qrPayment->payment_status = $paymentStatus;
                            $qrPayment->payment_data = $paymentData;
                            $qrPayment->payment_received_at = now();
                            
                            // Update QR closed time if available
                            if (isset($paymentData['created_at'])) {
                                $qrPayment->qr_closed_at = date('Y-m-d H:i:s', $paymentData['created_at']);
                            }
                            
                            $qrPayment->save();
                            
                            Log::info('QR code payment updated in database', [
                                'qr_id' => $qrId,
                                'payment_id' => $paymentId,
                                'order_id' => $qrPayment->order_id,
                                'status' => $paymentStatus
                            ]);
                        } else {
                            Log::warning('QR code payment record not found', [
                                'qr_id' => $qrId,
                                'payment_id' => $paymentId
                            ]);
                        }
                    }

                    // Create Transaction record if order exists
                    if ($qrPayment && $qrPayment->order_id) {
                        $order = Order::find($qrPayment->order_id);
                        if ($order) {
                            $transactionData = [
                                'user_id' => $order->user_id,
                                'order_id' => $order->id,
                                'type' => Transaction::$paymentTypeRazorpay,
                                'txn_id' => $paymentId,
                                'payu_txn_id' => $qrId, // Store QR ID in payu_txn_id
                                'amount' => $paymentAmount,
                                'status' => Transaction::$statusSuccess,
                                'message' => 'COD order payment via Razorpay QR Code (Webhook)',
                                'transaction_date' => now()
                            ];
                            
                            $transaction = Transaction::create($transactionData);
                            
                            if (!$order->transaction_id) {
                                $order->transaction_id = $transaction->id;
                                $order->save();
                            }
                            
                            Log::info('Transaction record created from webhook', [
                                'order_id' => $order->id,
                                'payment_id' => $paymentId,
                                'transaction_id' => $transaction->id
                            ]);
                        }
                    }

                    DB::commit();
                    
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Payment processed successfully',
                        'payment_id' => $paymentId,
                        'qr_id' => $qrId
                    ], 200);

                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error('Error processing Razorpay webhook', [
                        'payment_id' => $paymentId,
                        'qr_id' => $qrId,
                        'error' => $e->getMessage(),
                        'trace' => $e->getTraceAsString()
                    ]);
                    
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Error processing webhook: ' . $e->getMessage()
                    ], 500);
                }
            } elseif ($paymentStatus === 'failed') {
                // Payment failed
                if ($qrId) {
                    $qrPayment = QRCodePayment::where('qr_id', $qrId)->first();
                    if ($qrPayment) {
                        $qrPayment->payment_id = $paymentId;
                        $qrPayment->status = QRCodePayment::$statusFailed;
                        $qrPayment->payment_status = $paymentStatus;
                        $qrPayment->payment_data = $paymentData;
                        $qrPayment->save();
                    }
                }
                
                Log::info('Payment failed via webhook', [
                    'payment_id' => $paymentId,
                    'qr_id' => $qrId
                ]);
                
                return response()->json([
                    'status' => 'success',
                    'message' => 'Payment failure recorded'
                ], 200);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Webhook received'
            ], 200);

        } catch (\Exception $e) {
            Log::error('Razorpay webhook error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'payload' => $request->all()
            ]);
            
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}


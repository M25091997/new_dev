<?php

namespace App\Http\Controllers;

use App\Helpers\CommonHelper;
use App\Models\Order;
use App\Models\OrderModification;
use App\Models\OrderModificationItem;
use App\Models\OrderItem;
use App\Models\Admin;
use App\Models\User;
use App\Models\Transaction;
use App\Models\SellerWalletTransaction;
use App\Notifications\OrderNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use App\Models\Seller;
use App\Models\SellerOrderActionHistory;

class OrderModificationController extends Controller
{
    /**
     * List order modification requests submitted by the authenticated seller.
     */
    public function getModifications(Request $request)
    {
        $seller = optional(auth('api')->user())->seller;

        if (!$seller) {
            return CommonHelper::responseError('Seller profile not found.');
        }

        $limit = (int) $request->input('limit', 10);
        $offset = (int) $request->input('offset', 0);
        $status = $request->input('status');
        if (is_string($status)) {
            $status = trim($status, " \t\n\r\0\x0B\"'");
        }

        $query = OrderModification::where('seller_id', $seller->id)
            ->with([
                'order:id,orders_id,total,final_total,payment_method',
                'items.orderItem:id,order_id,product_name,variant_name,quantity,price,sub_total,product_variant_id',
                'items.orderItem.productVariant' => function($query) {
                    $query->select('id', 'product_id');
                },
                'items.orderItem.productVariant.product' => function($query) {
                    $query->select('id', 'image');
                },
            ])
            ->orderByDesc('created_at');

        if ($status) {
            $query->where('status', $status);
        }

        $total = $query->count();
        $records = $query->skip($offset)->take($limit)->get();

        // Add product image from products table to each orderItem
        foreach ($records as $modification) {
            if ($modification->items) {
                foreach ($modification->items as $item) {
                    if ($item->orderItem && $item->orderItem->productVariant && $item->orderItem->productVariant->product) {
                        $product = $item->orderItem->productVariant->product;
                        // Add product image and image_url to orderItem for easy access
                        $item->orderItem->product_image = $product->image;
                        $item->orderItem->product_image_url = $product->image_url ?? ($product->image ? asset('storage/' . $product->image) : null);
                    }
                }
            }
        }

        return CommonHelper::responseWithData($records, $total);
    }
    
    /**
     * Show a specific order modification request.
     */
    public function getModification(int $id)
    {
        $seller = optional(auth('api')->user())->seller;

        if (!$seller) {
            return CommonHelper::responseError('Seller profile not found.');
        }

        $modification = OrderModification::where('id', $id)
            ->where('seller_id', $seller->id)
            ->with([
                'order:id,orders_id,total,final_total,payment_method',
                'order.user:id,name,email,mobile',
                'items.orderItem' => function($query) {
                    $query->select('id', 'order_id', 'product_name', 'variant_name', 'quantity', 'price', 'sub_total', 'product_variant_id')
                        ->with([
                            'productVariant' => function($q) {
                                $q->select('id', 'product_id');
                            },
                            'productVariant.product' => function($q) {
                                $q->select('id', 'image');
                            }
                        ]);
                },
            ])
            ->first();

        if (!$modification) {
            return CommonHelper::responseError('Order modification not found or does not belong to this seller.');
        }

        // Format response for better clarity
        $formattedData = [
            'id' => $modification->id,
            'order_id' => $modification->order_id,
            'seller_id' => $modification->seller_id,
            'status' => $modification->status,
            'submitted_by' => $modification->submitted_by,
            'summary' => $modification->summary,
            'seller_note' => $modification->seller_note,
            'financial_details' => [
                'original_items_total' => $modification->original_items_total,
                'adjusted_items_total' => $modification->adjusted_items_total,
                'original_delivery_charge' => $modification->original_delivery_charge,
                'adjusted_delivery_charge' => $modification->adjusted_delivery_charge,
                'adjustment_amount' => $modification->adjustment_amount,
                'currency' => $modification->currency,
            ],
            'timestamps' => [
                'submitted_at' => $modification->submitted_at,
                'reviewed_at' => $modification->reviewed_at,
                'customer_acknowledged_at' => $modification->customer_acknowledged_at,
                'created_at' => $modification->created_at,
                'updated_at' => $modification->updated_at,
            ],
            'order' => $modification->order ? [
                'id' => $modification->order->id,
                'orders_id' => $modification->order->orders_id,
                'total' => $modification->order->total,
                'final_total' => $modification->order->final_total,
                'payment_method' => $modification->order->payment_method,
                'customer' => $modification->order->user ? [
                    'id' => $modification->order->user->id,
                    'name' => $modification->order->user->name,
                    'email' => $modification->order->user->email,
                    'mobile' => $modification->order->user->mobile,
                ] : null,
            ] : null,
            'items' => [],
        ];

        // Format items with product image
        if ($modification->items) {
            foreach ($modification->items as $item) {
                $productImage = null;
                $productImageUrl = null;
                
                // Get product image from product_snapshot first (most reliable)
                if ($item->product_snapshot && isset($item->product_snapshot['image_url'])) {
                    $productImage = $item->product_snapshot['image'] ?? null;
                    $productImageUrl = $item->product_snapshot['image_url'] ?? null;
                }
                // Fallback: Try to get from orderItem relationship
                elseif ($item->orderItem && $item->orderItem->productVariant && $item->orderItem->productVariant->product) {
                    $product = $item->orderItem->productVariant->product;
                    $productImage = $product->image;
                    $productImageUrl = $product->image_url ?? ($product->image ? asset('storage/' . $product->image) : null);
                }
                // Fallback: Use product_variant_id directly
                elseif ($item->product_variant_id) {
                    $productVariant = \App\Models\ProductVariant::with('product:id,image')
                        ->where('id', $item->product_variant_id)
                        ->first();
                    if ($productVariant && $productVariant->product) {
                        $productImage = $productVariant->product->image;
                        $productImageUrl = $productVariant->product->image_url ?? ($productVariant->product->image ? asset('storage/' . $productVariant->product->image) : null);
                    }
                }

                $formattedItem = [
                    'id' => $item->id,
                    'order_item_id' => $item->order_item_id,
                    'action' => $item->action,
                    'reason' => $item->reason,
                    'status' => $item->status,
                    'quantity_changes' => [
                        'previous_quantity' => $item->previous_quantity,
                        'new_quantity' => $item->new_quantity,
                    ],
                    'price_changes' => [
                        'previous_subtotal' => $item->previous_subtotal,
                        'new_subtotal' => $item->new_subtotal,
                    ],
                    'product' => [
                        'name' => $item->product_snapshot['product_name'] ?? null,
                        'variant_name' => $item->product_snapshot['variant_name'] ?? null,
                        'price' => $item->product_snapshot['price'] ?? null,
                        'tax' => $item->product_snapshot['tax'] ?? null,
                        'image' => $productImage,
                        'image_url' => $productImageUrl,
                    ],
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];

                $formattedData['items'][] = $formattedItem;
            }
        }

        return CommonHelper::responseSuccessWithData('Order modification details retrieved successfully.', $formattedData);
    }
    /**
     * Seller submits a modification proposal for the specified order.
     */
   public function store(Request $request)
    {
        $seller = optional(auth('api')->user())->seller;

        if (!$seller) {
            return CommonHelper::responseError('Seller profile not found.');
        }

        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'summary' => ['nullable', 'string', 'max:255'],
            'seller_note' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.order_item_id' => ['required', 'integer'],
            'items.*.action' => ['required', Rule::in(['remove', 'mark_unavailable', 'quantity_update', 'replace'])],
            'items.*.reason' => ['nullable', 'string', 'max:500'],
            'items.*.new_quantity' => ['nullable', 'numeric', 'min:0'],
        ]);

        $order = Order::with([
            'items' => function ($query) use ($seller) {
                $query->where('seller_id', $seller->id)
                    ->with([
                        'productVariant' => function($q) {
                            $q->select('id', 'product_id');
                        },
                        'productVariant.product' => function($q) {
                            $q->select('id', 'image');
                        }
                    ]);
            }
        ])->find($validated['order_id']);

        if (!$order) {
            return CommonHelper::responseError('Order not found or no items assigned to this seller.');
        }

        $sellerItems = collect($order->items);

        if ($sellerItems->isEmpty()) {
            return CommonHelper::responseError('Order not found or no items assigned to this seller.');
        }

        $sellerItems = $sellerItems->keyBy('id');

        try {
            DB::beginTransaction();

            // Load user for wallet operations
            $order->load('user');
            $user = $order->user;
            if (!$user) {
                DB::rollBack();
                return CommonHelper::responseError('Order user not found.');
            }

            $modification = OrderModification::create([
                'order_id' => $order->id,
                'seller_id' => $seller->id,
                'status' => 'applied',
                'submitted_by' => 'seller',
                'summary' => $validated['summary'] ?? null,
                'seller_note' => $validated['seller_note'] ?? null,
                'submitted_at' => now(),
                'reviewed_at' => now(),
                'original_items_total' => $sellerItems->sum(function ($item) {
                    return (float) ($item->sub_total ?? ($item->price * $item->quantity));
                }),
                'adjusted_items_total' => 0,
                'original_delivery_charge' => (float) ($order->delivery_charge ?? 0),
                'adjusted_delivery_charge' => (float) ($order->delivery_charge ?? 0),
                'adjustment_amount' => 0,
                'currency' => $order->currency ?? 'INR',
                'metadata' => null,
            ]);

            $adjustedItemsTotal = 0;
            $itemsPayload = [];
            $totalWalletAdjustment = 0; // Total amount to adjust in wallet

            foreach ($validated['items'] as $itemPayload) {
                $orderItem = $sellerItems->get($itemPayload['order_item_id']);

                if (!$orderItem) {
                    DB::rollBack();
                    return CommonHelper::responseError("Order item {$itemPayload['order_item_id']} does not belong to the seller.");
                }

                $previousQuantity = (float) $orderItem->quantity;
                $previousSubtotal = (float) ($orderItem->sub_total ?? ($orderItem->price * $previousQuantity));
                
                // Get product image from products table through productVariant
                $productImage = null;
                $productImageUrl = null;
                if ($orderItem->productVariant && $orderItem->productVariant->product) {
                    $product = $orderItem->productVariant->product;
                    $productImage = $product->image;
                    $productImageUrl = $product->image_url ?? ($product->image ? asset('storage/' . $product->image) : null);
                }
                
                $productSnapshot = [
                    'product_name' => $orderItem->product_name ?? '',
                    'variant_name' => $orderItem->variant_name ?? '',
                    'price' => (float) $orderItem->price,
                    'tax' => (float) ($orderItem->tax_amount ?? 0),
                    'image' => $productImage,
                    'image_url' => $productImageUrl,
                ];

                $action = $itemPayload['action'];
                $newQuantity = $itemPayload['new_quantity'] ?? $previousQuantity;
                $newQuantity = max(0, (float) $newQuantity);
                $newSubtotal = $previousSubtotal;

                switch ($action) {
                    case 'remove':
                    case 'mark_unavailable':
                        $newQuantity = 0;
                        $newSubtotal = 0;
                        break;
                    case 'quantity_update':
                        $newSubtotal = (float) $orderItem->price * $newQuantity;
                        break;
                    case 'replace':
                        $newQuantity = 0;
                        $newSubtotal = 0;
                        break;
                }

                $adjustedItemsTotal += $newSubtotal;

                // Calculate wallet adjustment for remove, unavailable, or quantity_update actions
                if (in_array($action, ['remove', 'mark_unavailable', 'quantity_update'])) {
                    $amountDifference = $previousSubtotal - $newSubtotal;
                    $totalWalletAdjustment += $amountDifference;
                }

                $itemsPayload[] = [
                    'order_modification_id' => $modification->id,
                    'order_item_id' => $orderItem->id,
                    'action' => $action,
                    'previous_quantity' => $previousQuantity,
                    'new_quantity' => $newQuantity,
                    'previous_subtotal' => $previousSubtotal,
                    'new_subtotal' => $newSubtotal,
                    'product_snapshot' => $productSnapshot,
                    'reason' => $itemPayload['reason'] ?? null,
                    'status' => 'applied',
                    'metadata' => null,
                ];
            }

            $modification->items()->createMany($itemsPayload);

            $modification->adjusted_items_total = $adjustedItemsTotal;
            $modification->adjustment_amount = $adjustedItemsTotal + $modification->adjusted_delivery_charge - ($modification->original_items_total + $modification->original_delivery_charge);
            $modification->save();

            // Record in seller order action history (for admin panel)
            SellerOrderActionHistory::create([
                'seller_id' => $seller->id,
                'order_id' => $order->id,
                'action' => SellerOrderActionHistory::ACTION_MODIFIED,
                'order_amount' => (float) ($order->final_total ?? 0),
                'reason' => $modification->summary ?? $modification->seller_note,
            ]);

            // Apply modifications to order items immediately
            foreach ($modification->items as $modItem) {
                $orderItem = OrderItem::find($modItem->order_item_id);
                
                if (!$orderItem) {
                    continue;
                }

                switch ($modItem->action) {
                    case 'remove':
                    case 'mark_unavailable':
                        // Mark item as cancelled
                        $orderItem->active_status = 7; // Cancelled
                        $orderItem->quantity = 0;
                        $orderItem->sub_total = 0;
                        break;
                    
                    case 'quantity_update':
                        // Update quantity and subtotal
                        if ($modItem->new_quantity > 0) {
                            $orderItem->quantity = $modItem->new_quantity;
                            $orderItem->sub_total = $modItem->new_subtotal;
                        } else {
                            $orderItem->active_status = 7; // Cancelled
                            $orderItem->quantity = 0;
                            $orderItem->sub_total = 0;
                        }
                        break;
                    
                    case 'replace':
                        // For replace, mark as cancelled (replacement can be handled separately if needed)
                        $orderItem->active_status = 7; // Cancelled
                        $orderItem->quantity = 0;
                        $orderItem->sub_total = 0;
                        break;
                }
                
                $orderItem->save();
                
                // Reverse seller wallet transaction if item is cancelled or quantity reduced and seller was already credited
                // Only reverse if the item was previously credited to seller
                if (($modItem->action == 'remove' || $modItem->action == 'mark_unavailable' || 
                     ($modItem->action == 'quantity_update' && $modItem->new_quantity == 0))) {
                    
                    // Check if seller wallet transaction exists for this order item
                    $sellerWalletTransaction = SellerWalletTransaction::where('order_item_id', $orderItem->id)
                        ->where('type', 'credit')
                        ->orderBy('created_at', 'desc')
                        ->first();
                    
                    if ($sellerWalletTransaction) {
                        try {
                            $seller_id = $orderItem->seller_id;
                            $amountToReverse = abs($sellerWalletTransaction->amount);
                            
                            // Get current seller wallet balance
                            $currentSellerBalance = CommonHelper::getSellerWalletBalance($seller_id);
                            $newSellerBalance = $currentSellerBalance - $amountToReverse;
                            
                            // Update seller wallet balance (debit)
                            CommonHelper::updateSellerWalletBalance($newSellerBalance, $seller_id);
                            
                            // Add debit transaction to reverse the credit
                            // Note: We can't use CommonHelper::addSellerWalletTransaction for reversal because of unique constraint on order_item_id
                            // So we create the transaction directly with null order_item_id
                            $reversalTransaction = new SellerWalletTransaction();
                            $reversalTransaction->order_id = $order->id;
                            $reversalTransaction->order_item_id = null; // Set null to avoid unique constraint violation
                            $reversalTransaction->seller_id = $seller_id;
                            $reversalTransaction->type = 'debit';
                            $reversalTransaction->amount = $amountToReverse;
                            $reversalTransaction->message = "Order modification - Reversed earnings for cancelled/modified item (Order #{$order->orders_id}, Item #{$orderItem->id})";
                            $reversalTransaction->status = 1;
                            $reversalTransaction->save();
                            
                            Log::info("Seller wallet reversed for modified order item", [
                                'order_id' => $order->id,
                                'order_item_id' => $orderItem->id,
                                'seller_id' => $seller_id,
                                'amount_reversed' => $amountToReverse,
                                'old_balance' => $currentSellerBalance,
                                'new_balance' => $newSellerBalance
                            ]);
                        } catch (\Exception $e) {
                            Log::error("Failed to reverse seller wallet for order item {$orderItem->id}: " . $e->getMessage());
                            // Continue even if reversal fails - don't fail the entire modification
                        }
                    }
                } elseif ($modItem->action == 'quantity_update' && $modItem->new_quantity > 0 && $modItem->new_quantity < $modItem->previous_quantity) {
                    // Quantity reduced (but not zero) - reverse partial amount
                    $quantityReduced = $modItem->previous_quantity - $modItem->new_quantity;
                    $amountReduced = $modItem->previous_subtotal - $modItem->new_subtotal;
                    
                    // Check if seller wallet transaction exists
                    $sellerWalletTransaction = SellerWalletTransaction::where('order_item_id', $orderItem->id)
                        ->where('type', 'credit')
                        ->orderBy('created_at', 'desc')
                        ->first();
                    
                    if ($sellerWalletTransaction && $amountReduced > 0) {
                        try {
                            $seller_id = $orderItem->seller_id;
                            
                            // Calculate proportion of amount to reverse based on quantity reduction
                            $proportionToReverse = $amountReduced / $modItem->previous_subtotal;
                            $originalSellerEarning = $sellerWalletTransaction->amount;
                            $amountToReverse = $originalSellerEarning * $proportionToReverse;
                            
                            // Get current seller wallet balance
                            $currentSellerBalance = CommonHelper::getSellerWalletBalance($seller_id);
                            $newSellerBalance = $currentSellerBalance - $amountToReverse;
                            
                            // Update seller wallet balance (debit)
                            CommonHelper::updateSellerWalletBalance($newSellerBalance, $seller_id);
                            
                            // Add debit transaction to reverse partial credit
                            // Note: We can't use CommonHelper::addSellerWalletTransaction for reversal because of unique constraint on order_item_id
                            // So we create the transaction directly with null order_item_id
                            $reversalTransaction = new SellerWalletTransaction();
                            $reversalTransaction->order_id = $order->id;
                            $reversalTransaction->order_item_id = null; // Set null to avoid unique constraint violation
                            $reversalTransaction->seller_id = $seller_id;
                            $reversalTransaction->type = 'debit';
                            $reversalTransaction->amount = $amountToReverse;
                            $reversalTransaction->message = "Order modification - Reversed partial earnings for quantity reduction (Order #{$order->orders_id}, Item #{$orderItem->id})";
                            $reversalTransaction->status = 1;
                            $reversalTransaction->save();
                            
                            Log::info("Seller wallet partially reversed for quantity reduction", [
                                'order_id' => $order->id,
                                'order_item_id' => $orderItem->id,
                                'seller_id' => $seller_id,
                                'quantity_reduced' => $quantityReduced,
                                'amount_reduced' => $amountReduced,
                                'amount_reversed' => $amountToReverse,
                                'old_balance' => $currentSellerBalance,
                                'new_balance' => $newSellerBalance
                            ]);
                        } catch (\Exception $e) {
                            Log::error("Failed to reverse seller wallet for quantity reduction on item {$orderItem->id}: " . $e->getMessage());
                            // Continue even if reversal fails
                        }
                    }
                }
            }

            // Adjust wallet balance (only for remove, unavailable, quantity_update)
            // Skip wallet adjustment for COD orders - wallet adjustment only for non-COD orders
            $paymentMethod = $order->payment_method ?? '';
            $isCodOrder = ($paymentMethod == Transaction::$paymentTypeCod || strtolower($paymentMethod) == 'cod');
            
            if ($totalWalletAdjustment != 0 && !$isCodOrder) {
                $currentBalance = (float) ($user->balance ?? 0);
                $newBalance = $currentBalance + $totalWalletAdjustment; // Positive adjustment = credit, Negative = debit
                
                Log::info("Wallet adjustment for order modification", [
                    'order_id' => $order->id,
                    'payment_method' => $paymentMethod,
                    'is_cod' => $isCodOrder,
                    'total_adjustment' => $totalWalletAdjustment,
                    'current_balance' => $currentBalance
                ]);

                // Ensure wallet balance doesn't go below -30
                $minBalance = -30;
                if ($newBalance < $minBalance) {
                    // If adjustment would go below -30, cap it at -30
                    $actualAdjustment = $minBalance - $currentBalance;
                    $newBalance = $minBalance;
                    
                    // Store the excess amount that couldn't be adjusted in metadata
                    $excessAmount = abs($totalWalletAdjustment - $actualAdjustment);
                    $modification->metadata = array_merge($modification->metadata ?? [], [
                        'wallet_adjustment' => $actualAdjustment,
                        'excess_amount' => $excessAmount,
                        'min_balance_limit_reached' => true
                    ]);
                    
                    Log::info("Wallet adjustment capped at -30 limit", [
                        'user_id' => $user->id,
                        'total_adjustment' => $totalWalletAdjustment,
                        'actual_adjustment' => $actualAdjustment,
                        'excess_amount' => $excessAmount
                    ]);
                } else {
                    $actualAdjustment = $totalWalletAdjustment;
                    $modification->metadata = array_merge($modification->metadata ?? [], [
                        'wallet_adjustment' => $actualAdjustment
                    ]);
                }

                // Update user wallet balance
                CommonHelper::updateUserWalletBalance($newBalance, $user->id);

                // Add wallet transaction record
                $transactionType = $actualAdjustment > 0 ? 'credit' : 'debit';
                $message = "Order modification - Amount " . ($actualAdjustment > 0 ? 'credited' : 'debited') . " for Order #{$order->orders_id}";
                CommonHelper::addWalletTransaction($order->id, 0, $user->id, $transactionType, abs($actualAdjustment), $message);
            } elseif ($totalWalletAdjustment != 0 && $isCodOrder) {
                // For COD orders, wallet adjustment is skipped
                Log::info("Wallet adjustment skipped for COD order modification", [
                    'order_id' => $order->id,
                    'payment_method' => $paymentMethod,
                    'total_adjustment' => $totalWalletAdjustment
                ]);
                
                // Store in metadata that adjustment was skipped due to COD
                $modification->metadata = array_merge($modification->metadata ?? [], [
                    'wallet_adjustment_skipped' => true,
                    'wallet_adjustment_amount' => $totalWalletAdjustment,
                    'reason' => 'COD order - wallet adjustment not applicable'
                ]);
                $modification->save();
            }

            // Recalculate order totals
            $order->load('items');
            $newTotal = $order->items()
                ->where('active_status', '!=', 7) // Exclude cancelled items
                ->sum('sub_total');
            
            $order->total = $newTotal;
            $order->final_total = $newTotal + $order->delivery_charge - ($order->discount ?? 0) - ($order->promo_discount ?? 0) - ($order->wallet_balance ?? 0);
            $order->save();

            DB::commit();

            // Send notification to SUPER ADMIN (role_id = 1)
            try {
                $superAdmins = Admin::where('role_id', 1)->get();
                foreach ($superAdmins as $admin) {
                    $admin->notify(new OrderNotification($order->id, 'order_modification'));
                }
            } catch (\Exception $e) {
                Log::error("Failed to send admin notification for order modification: " . $e->getMessage());
                // Don't fail the request if notification fails
            }

            $response = $modification->load('items');

            return CommonHelper::responseSuccessWithData('Order modification applied successfully.', $response);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Order modification error: " . $e->getMessage());
            return CommonHelper::responseError('Failed to submit order modification: ' . $e->getMessage());
        }
    }
}


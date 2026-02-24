<?php

namespace App\Http\Controllers\API\Customer;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderModification;
use App\Models\OrderModificationItem;
use App\Models\OrderItem;
use App\Models\Seller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OrderModificationApiController extends Controller
{
    /**
     * Return all modification requests for the authenticated customer's order.
     */
    public function show(Request $request, int $orderId)
    {
        $user = auth()->user();

        if (!$user) {
            return CommonHelper::responseError('Customer not authenticated.');
        }

        $order = Order::where('id', $orderId)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            return CommonHelper::responseError('Order not found for this customer.');
        }

        $modifications = OrderModification::where('order_id', $order->id)
            ->with([
                'items.orderItem' => function ($query) {
                    $query->select('id', 'order_id', 'product_name', 'variant_name', 'quantity', 'price', 'sub_total');
                },
            ])
            ->orderByDesc('created_at')
            ->get();

        if ($modifications->isEmpty()) {
            return CommonHelper::responseSuccessWithData('No modifications found for this order.', [
                'order' => [
                    'id' => $order->id,
                    'order_reference' => $order->orders_id,
                    'status' => $order->status,
                    'active_status' => $order->active_status,
                    'final_total' => (float) ($order->final_total ?? 0),
                    'delivery_charge' => (float) ($order->delivery_charge ?? 0),
                ],
                'modifications' => [],
            ]);
        }

        $sellerMap = Seller::whereIn('id', $modifications->pluck('seller_id')->filter()->unique()->toArray())
            ->get()
            ->keyBy('id');

        $formattedModifications = $modifications->map(function (OrderModification $modification) use ($sellerMap) {
            $seller = $modification->seller_id ? $sellerMap->get($modification->seller_id) : null;

            return [
                'id' => $modification->id,
                'order_id' => $modification->order_id,
                'seller' => $seller ? [
                    'id' => $seller->id,
                    'name' => $seller->name,
                    'store_name' => $seller->store_name ?? $seller->name,
                    'logo' => $seller->logo_url ?? $seller->logo,
                ] : null,
                'status' => $modification->status,
                'submitted_by' => $modification->submitted_by,
                'summary' => $modification->summary,
                'seller_note' => $modification->seller_note,
                'submitted_at' => optional($modification->submitted_at)->toIso8601String(),
                'reviewed_at' => optional($modification->reviewed_at)->toIso8601String(),
                'customer_acknowledged_at' => optional($modification->customer_acknowledged_at)->toIso8601String(),
                'totals' => [
                    'original_items_total' => round((float) $modification->original_items_total, 2),
                    'adjusted_items_total' => round((float) $modification->adjusted_items_total, 2),
                    'original_delivery_charge' => round((float) $modification->original_delivery_charge, 2),
                    'adjusted_delivery_charge' => round((float) $modification->adjusted_delivery_charge, 2),
                    'adjustment_amount' => round((float) $modification->adjustment_amount, 2),
                    'currency' => $modification->currency ?? 'INR',
                ],
                'items' => $modification->items->map(function ($item) {
                    $orderItem = $item->orderItem;
                    $snapshot = $item->product_snapshot ?? [];

                    return [
                        'id' => $item->id,
                        'order_item_id' => $item->order_item_id,
                        'action' => $item->action,
                        'status' => $item->status,
                        'reason' => $item->reason,
                        'previous_quantity' => (float) $item->previous_quantity,
                        'new_quantity' => (float) $item->new_quantity,
                        'previous_subtotal' => round((float) $item->previous_subtotal, 2),
                        'new_subtotal' => round((float) $item->new_subtotal, 2),
                        'product' => [
                            'name' => $orderItem->product_name ?? $snapshot['product_name'] ?? null,
                            'variant_name' => $orderItem->variant_name ?? $snapshot['variant_name'] ?? null,
                            'price' => isset($snapshot['price']) ? round((float) $snapshot['price'], 2) : (float) ($orderItem->price ?? 0),
                            'quantity' => (float) ($orderItem->quantity ?? $snapshot['quantity'] ?? 0),
                            'image' => $orderItem->image_url ?? null,
                            'sku' => $snapshot['sku'] ?? null,
                        ],
                        'metadata' => $item->metadata ?? [],
                        'snapshot' => $snapshot,
                    ];
                })->values(),
                'metadata' => $modification->metadata ?? [],
            ];
        })->values();

        return CommonHelper::responseSuccessWithData('Order modifications retrieved successfully.', [
            'order' => [
                'id' => $order->id,
                'order_reference' => $order->orders_id,
                'status' => $order->status,
                'active_status' => $order->active_status,
                'final_total' => round((float) ($order->final_total ?? 0), 2),
                'delivery_charge' => round((float) ($order->delivery_charge ?? 0), 2),
                'created_at' => optional($order->created_at)->toIso8601String(),
            ],
            'modifications' => $formattedModifications,
        ]);
    }
}



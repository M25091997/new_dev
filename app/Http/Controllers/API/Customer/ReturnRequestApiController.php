<?php

namespace App\Http\Controllers\API\Customer;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\ReturnRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReturnRequestApiController extends Controller
{
    /**
     * Get return request status for customer
     * Customer can see their return request status and details
     */
    public function getReturnRequestStatus(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'return_request_id' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        // Get authenticated user
        $user = auth('api-customers')->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }
        
        $user_id = $user->id;
        $return_request_id = $request->return_request_id;

        $return_request = ReturnRequest::with([
            'order',
            'orderItem',
            'productVariant.product',
            'verifiedBySeller',
            'scheduledByAdmin',
            'pickedUpByDeliveryBoy'
        ])
            ->where('id', $return_request_id)
            ->where('user_id', $user_id)
            ->first();

        if (empty($return_request)) {
            return CommonHelper::responseError("Return request not found or you don't have permission to access it.");
        }

        // Get product images
        $product_id = $return_request->productVariant->product->id ?? null;
        $variant_id = $return_request->product_variant_id ?? null;
        $product = $return_request->productVariant->product ?? null;
        $variantImages = [];
        $productImage = null;
        $allImages = [];
        
        if ($product_id) {
            $variantImages = CommonHelper::getImages($product_id, $variant_id);
            $productImages = CommonHelper::getImages($product_id, 0);
            $allImages = !empty($variantImages) ? $variantImages : $productImages;
            $productImage = !empty($allImages) && isset($allImages[0]) ? $allImages[0] : null;
            
            // Fallback to product's main image if no images found in ProductImages table
            if (empty($productImage) && $product && $product->image) {
                $productImage = $product->image_url ?? asset('storage/' . $product->image);
                if (empty($allImages)) {
                    $allImages = [$productImage];
                }
            }
        }

        // Prepare response data
        $data = [
            'id' => $return_request->id,
            'order_id' => $return_request->order_id,
            'order_item_id' => $return_request->order_item_id,
            'request_status' => $return_request->request_status,
            'reason' => $return_request->reason,
            'video_url' => $return_request->video_url,
            'status_message' => $this->getStatusMessage($return_request->request_status),
            'product' => [
                'id' => $product_id,
                'name' => $return_request->orderItem->product_name ?? '',
                'variant_name' => $return_request->orderItem->variant_name ?? '',
                'image' => $productImage,
                'images' => $allImages ?? [],
                'quantity' => $return_request->orderItem->quantity ?? 0,
                'price' => $return_request->orderItem->price ?? 0,
                'discounted_price' => $return_request->orderItem->discounted_price ?? 0,
                'sub_total' => $return_request->orderItem->sub_total ?? 0,
            ],
            'order' => [
                'id' => $return_request->order->id ?? null,
                'orders_id' => $return_request->order->orders_id ?? '',
                'total' => $return_request->order->total ?? 0,
                'delivery_charge' => $return_request->order->delivery_charge ?? 0,
                'discount' => $return_request->order->discount ?? 0,
                'promo_discount' => $return_request->order->promo_discount ?? 0,
                'wallet_balance' => $return_request->order->wallet_balance ?? 0,
                'final_total' => $return_request->order->final_total ?? 0,
                'payment_method' => $return_request->order->payment_method ?? '',
            ],
            'timeline' => [
                'submitted_at' => $return_request->created_at ? $return_request->created_at->format('Y-m-d H:i:s') : null,
                'seller_verified_at' => $return_request->seller_verified_at ? $return_request->seller_verified_at->format('Y-m-d H:i:s') : null,
                'scheduled_pickup_date' => $return_request->scheduled_pickup_date ? $return_request->scheduled_pickup_date->format('Y-m-d H:i:s') : null,
                'scheduled_at' => $return_request->scheduled_at ? $return_request->scheduled_at->format('Y-m-d H:i:s') : null,
                'actual_pickup_date' => $return_request->actual_pickup_date ? $return_request->actual_pickup_date->format('Y-m-d H:i:s') : null,
                'completed_at' => $return_request->completed_at ? $return_request->completed_at->format('Y-m-d H:i:s') : null,
            ]
        ];

        // Add seller rejection reason if rejected
        if ($return_request->request_status === ReturnRequest::STATUS_REJECTED) {
            $data['seller_rejection_reason'] = $return_request->seller_rejection_reason;
        }

        // Add scheduled pickup time if scheduled
        if (in_array($return_request->request_status, [ReturnRequest::STATUS_SCHEDULED, ReturnRequest::STATUS_PICKUP_SCHEDULED])) {
            $data['scheduled_pickup_date'] = $return_request->scheduled_pickup_date ? $return_request->scheduled_pickup_date->format('Y-m-d H:i:s') : null;
            $data['scheduled_pickup_date_formatted'] = $return_request->scheduled_pickup_date ? $return_request->scheduled_pickup_date->format('d M Y, h:i A') : null;
        }

        return CommonHelper::responseSuccessWithData("Return request status retrieved successfully.", $data);
    }

    /**
     * Get all return requests for customer
     */
    public function getMyReturnRequests(Request $request)
    {
        // Get authenticated user
        $user = auth('api-customers')->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }
        
        $user_id = $user->id;
        $limit = $request->input('limit', 10);
        $offset = $request->input('offset', 0);
        $status = $request->input('status'); // Optional filter by status
        $order_id = $request->input('order_id'); // Optional filter by order_id

        // Build query
        $query = ReturnRequest::with([
            'order',
            'orderItem',
            'productVariant.product',
            'verifiedBySeller',
            'scheduledByAdmin',
            'pickedUpByDeliveryBoy'
        ])
            ->where('user_id', $user_id);

        // Filter by status if provided
        if ($status) {
            $query->where('request_status', $status);
        }

        // Filter by order_id if provided
        if ($order_id) {
            $query->where('order_id', $order_id);
        }

        // Get total count before pagination
        $total = $query->count();

        // Apply pagination and ordering
        $return_requests = $query->orderBy('created_at', 'DESC')
            ->skip($offset)
            ->take($limit)
            ->get();

        $data = [];
        foreach ($return_requests as $rr) {
            // Get product images
            $product_id = $rr->productVariant->product->id ?? null;
            $variant_id = $rr->product_variant_id ?? null;
            $product = $rr->productVariant->product ?? null;
            $variantImages = [];
            $productImage = null;
            $allImages = [];
            
            if ($product_id) {
                $variantImages = CommonHelper::getImages($product_id, $variant_id);
                $productImages = CommonHelper::getImages($product_id, 0);
                $allImages = !empty($variantImages) ? $variantImages : $productImages;
                $productImage = !empty($allImages) && isset($allImages[0]) ? $allImages[0] : null;
                
                // Fallback to product's main image if no images found in ProductImages table
                if (empty($productImage) && $product && $product->image) {
                    $productImage = $product->image_url ?? asset('storage/' . $product->image);
                    if (empty($allImages)) {
                        $allImages = [$productImage];
                    }
                }
            }

            $item = [
                'id' => $rr->id,
                'order_id' => $rr->order_id,
                'order_item_id' => $rr->order_item_id,
                'request_status' => $rr->request_status,
                'status_message' => $this->getStatusMessage($rr->request_status),
                'reason' => $rr->reason,
                'video_url' => $rr->video_url,
                'product' => [
                    'id' => $product_id,
                    'name' => $rr->orderItem->product_name ?? '',
                    'variant_name' => $rr->orderItem->variant_name ?? '',
                    'image' => $productImage,
                    'images' => $allImages ?? [],
                    'quantity' => $rr->orderItem->quantity ?? 0,
                    'price' => $rr->orderItem->price ?? 0,
                    'discounted_price' => $rr->orderItem->discounted_price ?? 0,
                    'sub_total' => $rr->orderItem->sub_total ?? 0,
                ],
                'order' => [
                    'id' => $rr->order->id ?? null,
                    'orders_id' => $rr->order->orders_id ?? '',
                    'total' => $rr->order->total ?? 0,
                    'delivery_charge' => $rr->order->delivery_charge ?? 0,
                    'discount' => $rr->order->discount ?? 0,
                    'promo_discount' => $rr->order->promo_discount ?? 0,
                    'wallet_balance' => $rr->order->wallet_balance ?? 0,
                    'final_total' => $rr->order->final_total ?? 0,
                    'payment_method' => $rr->order->payment_method ?? '',
                ],
                'timeline' => [
                    'submitted_at' => $rr->created_at ? $rr->created_at->format('Y-m-d H:i:s') : null,
                    'seller_verified_at' => $rr->seller_verified_at ? $rr->seller_verified_at->format('Y-m-d H:i:s') : null,
                    'scheduled_pickup_date' => $rr->scheduled_pickup_date ? $rr->scheduled_pickup_date->format('Y-m-d H:i:s') : null,
                    'actual_pickup_date' => $rr->actual_pickup_date ? $rr->actual_pickup_date->format('Y-m-d H:i:s') : null,
                    'completed_at' => $rr->completed_at ? $rr->completed_at->format('Y-m-d H:i:s') : null,
                ],
            ];

            // Add seller rejection reason if rejected
            if ($rr->request_status === ReturnRequest::STATUS_REJECTED) {
                $item['seller_rejection_reason'] = $rr->seller_rejection_reason;
            }

            // Add scheduled pickup formatted date if scheduled
            if (in_array($rr->request_status, [ReturnRequest::STATUS_SCHEDULED, ReturnRequest::STATUS_PICKUP_SCHEDULED])) {
                $item['scheduled_pickup_date_formatted'] = $rr->scheduled_pickup_date ? $rr->scheduled_pickup_date->format('d M Y, h:i A') : null;
            }

            $data[] = $item;
        }

        return CommonHelper::responseSuccessWithData("Return requests retrieved successfully.", [
            'return_requests' => $data,
            'pagination' => [
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => ($offset + $limit) < $total
            ]
        ]);
    }

    /**
     * Get refund history for customer
     * Shows only completed return requests with refund details
     */
    public function getRefundHistory(Request $request)
    {
        // Get authenticated user
        $user = auth('api-customers')->user();
        if (!$user) {
            return CommonHelper::responseError("Unauthorized access.");
        }
        
        $user_id = $user->id;
        $limit = $request->input('limit', 10);
        $offset = $request->input('offset', 0);

        // Get only completed return requests (refund processed)
        $query = ReturnRequest::with([
            'order',
            'orderItem',
            'productVariant.product',
        ])
            ->where('user_id', $user_id)
            ->where('request_status', ReturnRequest::STATUS_COMPLETED)
            ->whereNotNull('completed_at');

        // Get total count before pagination
        $total = $query->count();

        // Apply pagination and ordering
        $return_requests = $query->orderBy('completed_at', 'DESC')
            ->skip($offset)
            ->take($limit)
            ->get();

        $data = [];
        foreach ($return_requests as $rr) {
            // Get product images
            $product_id = $rr->productVariant->product->id ?? null;
            $variant_id = $rr->product_variant_id ?? null;
            $product = $rr->productVariant->product ?? null;
            $variantImages = [];
            $productImage = null;
            $allImages = [];
            
            if ($product_id) {
                $variantImages = CommonHelper::getImages($product_id, $variant_id);
                $productImages = CommonHelper::getImages($product_id, 0);
                $allImages = !empty($variantImages) ? $variantImages : $productImages;
                $productImage = !empty($allImages) && isset($allImages[0]) ? $allImages[0] : null;
                
                // Fallback to product's main image if no images found in ProductImages table
                if (empty($productImage) && $product && $product->image) {
                    $productImage = $product->image_url ?? asset('storage/' . $product->image);
                    if (empty($allImages)) {
                        $allImages = [$productImage];
                    }
                }
            }

            // Parse bank details if exists
            $bankDetails = null;
            if ($rr->bank_details) {
                $bankDetails = is_string($rr->bank_details) ? json_decode($rr->bank_details, true) : $rr->bank_details;
            }

            $item = [
                'id' => $rr->id,
                'return_request_id' => $rr->id,
                'order_id' => $rr->order_id,
                'order_item_id' => $rr->order_item_id,
                'refund_amount' => floatval($rr->orderItem->sub_total ?? 0),
                'refund_method' => $rr->refund_method ?? null,
                'bank_details' => $bankDetails,
                'upi_id' => $rr->upi_id ?? null,
                'completed_at' => $rr->completed_at ? $rr->completed_at->format('Y-m-d H:i:s') : null,
                'completed_at_formatted' => $rr->completed_at ? $rr->completed_at->format('d M Y, h:i A') : null,
                'product' => [
                    'id' => $product_id,
                    'name' => $rr->orderItem->product_name ?? '',
                    'variant_name' => $rr->orderItem->variant_name ?? '',
                    'image' => $productImage,
                    'images' => $allImages ?? [],
                    'quantity' => $rr->orderItem->quantity ?? 0,
                    'price' => floatval($rr->orderItem->price ?? 0),
                    'discounted_price' => floatval($rr->orderItem->discounted_price ?? 0),
                    'sub_total' => floatval($rr->orderItem->sub_total ?? 0),
                ],
                'order' => [
                    'id' => $rr->order->id ?? null,
                    'orders_id' => $rr->order->orders_id ?? '',
                    'payment_method' => $rr->order->payment_method ?? '',
                ],
                'refund_status' => 'completed',
                'refund_status_message' => 'Refund processed successfully',
            ];

            $data[] = $item;
        }

        return CommonHelper::responseSuccessWithData("Refund history retrieved successfully.", [
            'refund_history' => $data,
            'pagination' => [
                'total' => $total,
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => ($offset + $limit) < $total
            ]
        ]);
    }

    /**
     * Get status message based on request status
     */
    private function getStatusMessage($status)
    {
        $messages = [
            ReturnRequest::STATUS_PROCESSING => 'Your return request is being processed.',
            ReturnRequest::STATUS_SELLER_VERIFICATION => 'Seller is verifying your return request.',
            ReturnRequest::STATUS_ACCEPTED => 'Return request accepted. Waiting for pickup scheduling.',
            ReturnRequest::STATUS_REJECTED => 'Return request rejected by seller.',
            ReturnRequest::STATUS_SCHEDULED => 'Pickup has been scheduled.',
            ReturnRequest::STATUS_PICKUP_SCHEDULED => 'Pickup time confirmed.',
            ReturnRequest::STATUS_PICKED_UP => 'Product has been picked up.',
            ReturnRequest::STATUS_COMPLETED => 'Return process completed.',
            ReturnRequest::STATUS_CANCELLED => 'Return request cancelled.',
        ];

        return $messages[$status] ?? 'Unknown status';
    }
}


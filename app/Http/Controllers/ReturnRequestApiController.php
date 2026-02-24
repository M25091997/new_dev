<?php

namespace App\Http\Controllers;

use App\Helpers\CommonHelper;
use App\Models\OrderItem;
use App\Models\ReturnRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReturnRequestApiController extends Controller
{
    /**
     * Get return requests for seller
     * Seller can see all return requests for their products
     */
     public function getReturnRequests(Request $request)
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
        $status = $request->input('status'); // Optional filter by status

        // Use whereHas to filter by seller_id through orderItem relationship
        $query = ReturnRequest::with([
            'user',
            'order',
            'orderItem',
            'productVariant.product'
        ])
        ->whereHas('orderItem', function($q) use ($seller_id) {
            $q->where('seller_id', $seller_id);
        });

        // Filter by status if provided
        if ($status) {
            $query->where('request_status', $status);
        }

        $return_requests = $query->orderBy('created_at', 'DESC')
            ->skip($offset)
            ->take($limit)
            ->get();

        $data = [];
        foreach ($return_requests as $rr) {
            $data[] = [
                'id' => $rr->id,
                'order_id' => $rr->order_id,
                'order_item_id' => $rr->order_item_id,
                'request_status' => $rr->request_status,
                'status_message' => $this->getStatusMessage($rr->request_status),
                'reason' => $rr->reason,
                'video_url' => $rr->video_url,
                'customer' => [
                    'id' => $rr->user->id ?? null,
                    'name' => $rr->user->name ?? '',
                    'mobile' => $rr->user->mobile ?? '',
                ],
                'product' => [
                    'name' => $rr->orderItem->product_name ?? '',
                    'variant_name' => $rr->orderItem->variant_name ?? '',
                    'quantity' => $rr->orderItem->quantity ?? 0,
                    'price' => $rr->orderItem->price ?? 0,
                ],
                'submitted_at' => $rr->created_at->format('Y-m-d H:i:s'),
                'seller_verified_at' => $rr->seller_verified_at ? $rr->seller_verified_at->format('Y-m-d H:i:s') : null,
                'seller_rejection_reason' => $rr->seller_rejection_reason,
            ];
        }

        return CommonHelper::responseSuccessWithData("Return requests retrieved successfully.", $data);
    }

    /**
     * Get return request details for seller
     */
    public function getReturnRequestDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'return_request_id' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $seller_id = auth('api')->user()->seller_id ?? auth('api')->user()->id;
        $return_request_id = $request->return_request_id;

        $return_request = ReturnRequest::with([
            'user',
            'order',
            'orderItem',
            'productVariant.product'
        ])
            ->where('id', $return_request_id)
            ->whereHas('orderItem', function($q) use ($seller_id) {
                $q->where('seller_id', $seller_id);
            })
            ->first();

        if (empty($return_request)) {
            return CommonHelper::responseError("Return request not found or you don't have permission to access it.");
        }

        $data = [
            'id' => $return_request->id,
            'order_id' => $return_request->order_id,
            'order_item_id' => $return_request->order_item_id,
            'request_status' => $return_request->request_status,
            'status_message' => $this->getStatusMessage($return_request->request_status),
            'reason' => $return_request->reason,
            'video_url' => $return_request->video_url,
            'customer' => [
                'id' => $return_request->user->id ?? null,
                'name' => $return_request->user->name ?? '',
                'mobile' => $return_request->user->mobile ?? '',
                'email' => $return_request->user->email ?? '',
            ],
            'product' => [
                'name' => $return_request->orderItem->product_name ?? '',
                'variant_name' => $return_request->orderItem->variant_name ?? '',
                'quantity' => $return_request->orderItem->quantity ?? 0,
                'price' => $return_request->orderItem->price ?? 0,
                'sub_total' => $return_request->orderItem->sub_total ?? 0,
            ],
            'order' => [
                'id' => $return_request->order->id ?? null,
                'order_id' => $return_request->order->orders_id ?? '',
                'final_total' => $return_request->order->final_total ?? 0,
            ],
            'submitted_at' => $return_request->created_at->format('Y-m-d H:i:s'),
            'seller_verified_at' => $return_request->seller_verified_at ? $return_request->seller_verified_at->format('Y-m-d H:i:s') : null,
            'seller_rejection_reason' => $return_request->seller_rejection_reason,
        ];

        return CommonHelper::responseSuccessWithData("Return request details retrieved successfully.", $data);
    }

    /**
     * Accept return request
     * Seller accepts the return request after verification
     */
    public function acceptReturnRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'return_request_id' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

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

        $return_request_id = $request->return_request_id;

        $return_request = ReturnRequest::where('id', $return_request_id)
            ->whereHas('orderItem', function($q) use ($seller_id) {
                $q->where('seller_id', $seller_id);
            })
            ->first();

        if (empty($return_request)) {
            return CommonHelper::responseError("Return request not found or you don't have permission to access it.");
        }

        // Check if request is in correct status
        if ($return_request->request_status !== ReturnRequest::STATUS_PROCESSING && 
            $return_request->request_status !== ReturnRequest::STATUS_SELLER_VERIFICATION) {
            return CommonHelper::responseError("Return request cannot be accepted in current status.");
        }

        // Update return request status
        $return_request->request_status = ReturnRequest::STATUS_ACCEPTED;
        $return_request->seller_verified_at = now();
        $return_request->verified_by_seller_id = $seller_id;
        $return_request->status = 1; // Legacy status: 1 = approved
        $return_request->save();

        return CommonHelper::responseSuccessWithData("Return request accepted successfully.", [
            'return_request_id' => $return_request->id,
            'request_status' => $return_request->request_status,
            'seller_verified_at' => $return_request->seller_verified_at->format('Y-m-d H:i:s')
        ]);
    }

    /**
     * Reject return request
     * Seller rejects the return request with reason
     */
     public function rejectReturnRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'return_request_id' => 'required|integer',
            'rejection_reason' => 'required|string|max:500'
        ], [
            'rejection_reason.required' => 'Please provide a reason for rejection.',
            'rejection_reason.max' => 'Rejection reason must not exceed 500 characters.'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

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

        $return_request_id = $request->return_request_id;
        $rejection_reason = $request->rejection_reason;

        $return_request = ReturnRequest::where('id', $return_request_id)
            ->whereHas('orderItem', function($q) use ($seller_id) {
                $q->where('seller_id', $seller_id);
            })
            ->first();

        if (empty($return_request)) {
            return CommonHelper::responseError("Return request not found or you don't have permission to access it.");
        }

        // Check if request is in correct status
        if ($return_request->request_status !== ReturnRequest::STATUS_PROCESSING && 
            $return_request->request_status !== ReturnRequest::STATUS_SELLER_VERIFICATION) {
            return CommonHelper::responseError("Return request cannot be rejected in current status.");
        }

        // Update return request status
        $return_request->request_status = ReturnRequest::STATUS_REJECTED;
        $return_request->seller_verified_at = now();
        $return_request->verified_by_seller_id = $seller_id;
        $return_request->seller_rejection_reason = $rejection_reason;
        $return_request->status = 2; // Legacy status: 2 = rejected
        $return_request->save();

        return CommonHelper::responseSuccessWithData("Return request rejected successfully.", [
            'return_request_id' => $return_request->id,
            'request_status' => $return_request->request_status,
            'seller_rejection_reason' => $return_request->seller_rejection_reason,
            'seller_verified_at' => $return_request->seller_verified_at->format('Y-m-d H:i:s')
        ]);
    }

    /**
     * Get status message based on request status
     */
    private function getStatusMessage($status)
    {
        $messages = [
            ReturnRequest::STATUS_PROCESSING => 'Processing',
            ReturnRequest::STATUS_SELLER_VERIFICATION => 'Seller Verification',
            ReturnRequest::STATUS_ACCEPTED => 'Accepted',
            ReturnRequest::STATUS_REJECTED => 'Rejected',
            ReturnRequest::STATUS_SCHEDULED => 'Scheduled',
            ReturnRequest::STATUS_PICKUP_SCHEDULED => 'Pickup Scheduled',
            ReturnRequest::STATUS_PICKED_UP => 'Picked Up',
            ReturnRequest::STATUS_COMPLETED => 'Completed',
            ReturnRequest::STATUS_CANCELLED => 'Cancelled',
        ];

        return $messages[$status] ?? 'Unknown';
    }
}


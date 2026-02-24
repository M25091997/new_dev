<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReturnRequestApiController extends Controller
{
    /**
     * Get all return requests for admin
     */
    public function getReturnRequests(Request $request)
    {
        $limit = $request->input('limit', 10);
        $offset = $request->input('offset', 0);
        $status = $request->input('status'); // Optional filter by status

        $query = ReturnRequest::with([
            'user',
            'order',
            'orderItem',
            'productVariant.product',
            'verifiedBySeller',
            'scheduledByAdmin',
            'pickedUpByDeliveryBoy'
        ]);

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
                ],
                'submitted_at' => $rr->created_at->format('Y-m-d H:i:s'),
                'scheduled_pickup_date' => $rr->scheduled_pickup_date ? $rr->scheduled_pickup_date->format('Y-m-d H:i:s') : null,
            ];
        }

        return CommonHelper::responseSuccessWithData("Return requests retrieved successfully.", $data);
    }

    /**
     * Schedule return pickup
     * Admin schedules the pickup time for accepted return requests
     */
    public function schedulePickup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'return_request_id' => 'required|integer',
            'scheduled_pickup_date' => 'required|date|after:now'
        ], [
            'scheduled_pickup_date.required' => 'Please provide scheduled pickup date and time.',
            'scheduled_pickup_date.after' => 'Scheduled pickup date must be in the future.'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $admin_id = auth()->user()->id;
        $return_request_id = $request->return_request_id;
        $scheduled_pickup_date = $request->scheduled_pickup_date;

        $return_request = ReturnRequest::where('id', $return_request_id)->first();

        if (empty($return_request)) {
            return CommonHelper::responseError("Return request not found.");
        }

        // Check if return request is accepted
        if ($return_request->request_status !== ReturnRequest::STATUS_ACCEPTED) {
            return CommonHelper::responseError("Pickup can only be scheduled for accepted return requests.");
        }

        // Update return request with scheduled pickup
        $return_request->request_status = ReturnRequest::STATUS_PICKUP_SCHEDULED;
        $return_request->scheduled_pickup_date = $scheduled_pickup_date;
        $return_request->scheduled_by_admin_id = $admin_id;
        $return_request->scheduled_at = now();
        $return_request->save();

        return CommonHelper::responseSuccessWithData("Pickup scheduled successfully.", [
            'return_request_id' => $return_request->id,
            'request_status' => $return_request->request_status,
            'scheduled_pickup_date' => $return_request->scheduled_pickup_date->format('Y-m-d H:i:s'),
            'scheduled_pickup_date_formatted' => $return_request->scheduled_pickup_date->format('d M Y, h:i A'),
            'scheduled_at' => $return_request->scheduled_at->format('Y-m-d H:i:s')
        ]);
    }

    /**
     * Get return request details for admin
     */
    public function getReturnRequestDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'return_request_id' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        $return_request_id = $request->return_request_id;

        $return_request = ReturnRequest::with([
            'user',
            'order',
            'orderItem',
            'productVariant.product',
            'verifiedBySeller',
            'scheduledByAdmin',
            'pickedUpByDeliveryBoy'
        ])
            ->where('id', $return_request_id)
            ->first();

        if (empty($return_request)) {
            return CommonHelper::responseError("Return request not found.");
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
            ],
            'seller' => [
                'id' => $return_request->verifiedBySeller->id ?? null,
                'name' => $return_request->verifiedBySeller->name ?? '',
            ],
            'timeline' => [
                'submitted_at' => $return_request->created_at->format('Y-m-d H:i:s'),
                'seller_verified_at' => $return_request->seller_verified_at ? $return_request->seller_verified_at->format('Y-m-d H:i:s') : null,
                'scheduled_pickup_date' => $return_request->scheduled_pickup_date ? $return_request->scheduled_pickup_date->format('Y-m-d H:i:s') : null,
                'scheduled_at' => $return_request->scheduled_at ? $return_request->scheduled_at->format('Y-m-d H:i:s') : null,
                'actual_pickup_date' => $return_request->actual_pickup_date ? $return_request->actual_pickup_date->format('Y-m-d H:i:s') : null,
                'completed_at' => $return_request->completed_at ? $return_request->completed_at->format('Y-m-d H:i:s') : null,
            ],
            'seller_rejection_reason' => $return_request->seller_rejection_reason,
            'pickup_notes' => $return_request->pickup_notes,
            'completion_notes' => $return_request->completion_notes,
        ];

        return CommonHelper::responseSuccessWithData("Return request details retrieved successfully.", $data);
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


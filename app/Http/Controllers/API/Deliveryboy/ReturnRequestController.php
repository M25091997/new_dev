<?php

namespace App\Http\Controllers\API\Deliveryboy;

use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use App\Models\DeliveryBoy;
use App\Models\Order;
use App\Models\OrderItem;
use App\Helpers\CommonHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ReturnRequestController extends Controller
{
    /**
     * Get all return requests assigned to the authenticated delivery boy
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMyReturnRequests(Request $request)
    {
        try {
            // Get authenticated delivery boy
            $user = auth('api')->user();
            if (!$user) {
                return CommonHelper::responseError("Unauthorized");
            }

            $deliveryBoy = $user->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy not found");
            }

            // Get status filter if provided
            $status = $request->input('status', null);
            $query = ReturnRequest::with([
                'user:id,name,mobile',
                'order:id,orders_id,active_status,created_at',
                'orderItem:id,order_id,product_name,variant_name,quantity,price,sub_total,product_variant_id',
                'productVariant.product:id,name,image'
            ])
            ->where('delivery_boy_id', $deliveryBoy->id)
            ->orderBy('created_at', 'DESC');

            // Filter by status if provided
            if ($status !== null) {
                $query->where('status', $status);
            }

            $returnRequests = $query->get();

            $data = [];
            foreach ($returnRequests as $rr) {
                $data[] = [
                    'id' => $rr->id,
                    'order_id' => $rr->order_id,
                    'order_item_id' => $rr->order_item_id,
                    'status' => $rr->status,
                    'status_text' => $this->getStatusText($rr->status),
                    'reason' => $rr->reason,
                    'remarks' => $rr->remarks,
                    'video_url' => $rr->video_url,
                    'scheduled_pickup_date' => $rr->scheduled_pickup_date ? $rr->scheduled_pickup_date->format('Y-m-d H:i:s') : null,
                    'actual_pickup_date' => $rr->actual_pickup_date ? $rr->actual_pickup_date->format('Y-m-d H:i:s') : null,
                    'created_at' => $rr->created_at ? $rr->created_at->format('Y-m-d H:i:s') : null,
                    'customer' => [
                        'id' => $rr->user->id ?? null,
                        'name' => $rr->user->name ?? '',
                        'mobile' => $rr->user->mobile ?? '',
                    ],
                    'order' => [
                        'id' => $rr->order->id ?? null,
                        'order_number' => $rr->order->orders_id ?? '',
                        'status' => $rr->order->active_status ?? null,
                    ],
                    'product' => [
                        'name' => $rr->orderItem->product_name ?? '',
                        'variant_name' => $rr->orderItem->variant_name ?? '',
                        'quantity' => $rr->orderItem->quantity ?? 0,
                        'price' => $rr->orderItem->price ?? 0,
                        'sub_total' => $rr->orderItem->sub_total ?? 0,
                    ],
                    'customer_address' => $this->getCustomerAddress($rr->order_id),
                ];
            }

            return CommonHelper::responseSuccessWithData("Return requests retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error('Get return requests error: ' . $e->getMessage());
            return CommonHelper::responseError("Something went wrong!");
        }
    }

    /**
     * Process return request (pickup product from customer)
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function processReturnRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'return_request_id' => 'required|integer|exists:return_requests,id',
            'action' => 'required|string|in:picked_up,completed,cancelled',
            'pickup_notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            DB::beginTransaction();

            // Get authenticated delivery boy
            $user = auth()->user();
            if (!$user) {
                return CommonHelper::responseError("Unauthorized");
            }

            $deliveryBoy = $user->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy not found");
            }

            // Get return request
            $returnRequest = ReturnRequest::find($request->return_request_id);
            if (!$returnRequest) {
                return CommonHelper::responseError("Return request not found");
            }

            // Verify delivery boy is assigned to this return request
            if ($returnRequest->delivery_boy_id != $deliveryBoy->id) {
                return CommonHelper::responseError("This return request is not assigned to you");
            }

            $action = $request->action;

            if ($action === 'picked_up') {
                // Mark as picked up
                $returnRequest->actual_pickup_date = now();
                $returnRequest->picked_up_by_delivery_boy_id = $deliveryBoy->id;
                $returnRequest->pickup_notes = $request->pickup_notes;
                $returnRequest->request_status = ReturnRequest::STATUS_PICKED_UP;
                $returnRequest->save();

                // Send notification to customer
                try {
                    $orderItem = OrderItem::find($returnRequest->order_item_id);
                    if ($orderItem) {
                        CommonHelper::sendNotificationOrderStatus($orderItem->order);
                    }
                } catch (\Exception $e) {
                    Log::error('Customer notification error: ' . $e->getMessage());
                }

                DB::commit();
                return CommonHelper::responseSuccess("Return product picked up successfully!");

            } elseif ($action === 'completed') {
                // Mark as completed (product delivered back to seller/warehouse)
                if (!$returnRequest->actual_pickup_date) {
                    return CommonHelper::responseError("Product must be picked up before marking as completed");
                }

                $returnRequest->completed_at = now();
                $returnRequest->request_status = ReturnRequest::STATUS_COMPLETED;
                $returnRequest->completion_notes = $request->pickup_notes; // Reuse field for completion notes
                $returnRequest->save();

                DB::commit();
                return CommonHelper::responseSuccess("Return request completed successfully!");

            } elseif ($action === 'cancelled') {
                // Cancel the return request
                $returnRequest->request_status = ReturnRequest::STATUS_CANCELLED;
                $returnRequest->completion_notes = $request->pickup_notes; // Store cancellation reason
                $returnRequest->save();

                DB::commit();
                return CommonHelper::responseSuccess("Return request cancelled successfully!");
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Process return request error: ' . $e->getMessage());
            return CommonHelper::responseError("Something went wrong!");
        }
    }

    /**
     * Get return request details
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getReturnRequestDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'return_request_id' => 'required|integer|exists:return_requests,id',
        ]);

        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }

        try {
            // Get authenticated delivery boy
            $user = auth('api')->user();
            if (!$user) {
                return CommonHelper::responseError("Unauthorized");
            }

            $deliveryBoy = $user->deliveryBoy;
            if (!$deliveryBoy) {
                return CommonHelper::responseError("Delivery boy not found");
            }

            $returnRequest = ReturnRequest::with([
                'user:id,name,mobile,email',
                'order:id,orders_id,active_status,created_at,address,latitude,longitude',
                'orderItem:id,order_id,product_name,variant_name,quantity,price,sub_total,product_variant_id',
                'productVariant.product:id,name,image'
            ])
            ->where('id', $request->return_request_id)
            ->where('delivery_boy_id', $deliveryBoy->id)
            ->first();

            if (!$returnRequest) {
                return CommonHelper::responseError("Return request not found or not assigned to you");
            }

            $data = [
                'id' => $returnRequest->id,
                'order_id' => $returnRequest->order_id,
                'order_item_id' => $returnRequest->order_item_id,
                'status' => $returnRequest->status,
                'status_text' => $this->getStatusText($returnRequest->status),
                'request_status' => $returnRequest->request_status,
                'reason' => $returnRequest->reason,
                'remarks' => $returnRequest->remarks,
                'video_url' => $returnRequest->video_url,
                'scheduled_pickup_date' => $returnRequest->scheduled_pickup_date ? $returnRequest->scheduled_pickup_date->format('Y-m-d H:i:s') : null,
                'actual_pickup_date' => $returnRequest->actual_pickup_date ? $returnRequest->actual_pickup_date->format('Y-m-d H:i:s') : null,
                'pickup_notes' => $returnRequest->pickup_notes,
                'created_at' => $returnRequest->created_at ? $returnRequest->created_at->format('Y-m-d H:i:s') : null,
                'customer' => [
                    'id' => $returnRequest->user->id ?? null,
                    'name' => $returnRequest->user->name ?? '',
                    'mobile' => $returnRequest->user->mobile ?? '',
                    'email' => $returnRequest->user->email ?? '',
                ],
                'order' => [
                    'id' => $returnRequest->order->id ?? null,
                    'order_number' => $returnRequest->order->orders_id ?? '',
                    'status' => $returnRequest->order->active_status ?? null,
                ],
                'product' => [
                    'name' => $returnRequest->orderItem->product_name ?? '',
                    'variant_name' => $returnRequest->orderItem->variant_name ?? '',
                    'quantity' => $returnRequest->orderItem->quantity ?? 0,
                    'price' => $returnRequest->orderItem->price ?? 0,
                    'sub_total' => $returnRequest->orderItem->sub_total ?? 0,
                ],
                'customer_address' => $this->getCustomerAddress($returnRequest->order_id),
            ];

            return CommonHelper::responseSuccessWithData("Return request details retrieved successfully", $data);

        } catch (\Exception $e) {
            Log::error('Get return request details error: ' . $e->getMessage());
            return CommonHelper::responseError("Something went wrong!");
        }
    }

    /**
     * Get status text from status code
     * 
     * @param int $status
     * @return string
     */
    private function getStatusText($status)
    {
        $statusMap = [
            1 => 'Pending',
            2 => 'Approved',
            3 => 'Rejected',
        ];

        return $statusMap[$status] ?? 'Unknown';
    }

    /**
     * Get customer address from order
     * 
     * @param int $orderId
     * @return array
     */
    private function getCustomerAddress($orderId)
    {
        try {
            $order = Order::find($orderId);
            if ($order) {
                return [
                    'address' => $order->address ?? '',
                    'latitude' => $order->latitude ?? null,
                    'longitude' => $order->longitude ?? null,
                ];
            }
        } catch (\Exception $e) {
            Log::error('Get customer address error: ' . $e->getMessage());
        }

        return [
            'address' => '',
            'latitude' => null,
            'longitude' => null,
        ];
    }
}


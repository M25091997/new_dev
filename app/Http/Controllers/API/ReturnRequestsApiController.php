<?php

namespace App\Http\Controllers\API;

use App\Helpers\CommonHelper;
use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use App\Models\ReturnStatusList;
use App\Models\User;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusList;
use App\Models\ProductVariant;
use App\Models\DeliveryBoy;
use App\Models\UserToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ReturnRequestsApiController extends Controller
{
    public function index(){
        $ReturnRequests = ReturnRequest::with([
            'user',
            'order',
            'orderItem',
            'productVariant.product',
            'pickedUpByDeliveryBoy'
        ])
            ->orderBy('return_requests.id','DESC')
            ->get();

        $data = [];
        foreach ($ReturnRequests as $rr) {
            // Get delivery boy info if assigned
            $deliveryBoy = null;
            if ($rr->delivery_boy_id) {
                $deliveryBoyModel = DeliveryBoy::find($rr->delivery_boy_id);
                if ($deliveryBoyModel) {
                    $deliveryBoy = [
                        'id' => $deliveryBoyModel->id,
                        'name' => $deliveryBoyModel->name ?? '',
                        'mobile' => $deliveryBoyModel->mobile ?? '',
                    ];
                }
            }
            
            $data[] = [
                'id' => $rr->id,
                'order_id' => $rr->order_id,
                'order_item_id' => $rr->order_item_id,
                'request_status' => $rr->request_status,
                'status_message' => $this->getStatusMessage($rr->request_status),
                'reason' => $rr->reason,
                'video_url' => $rr->video_url,
                'delivery_boy_id' => $rr->delivery_boy_id ?? null,
                'delivery_boy' => $deliveryBoy,
                'actual_pickup_date' => $rr->actual_pickup_date ? $rr->actual_pickup_date->format('Y-m-d H:i:s') : null,
                'refund_method' => $rr->refund_method ?? null,
                'bank_details' => $rr->bank_details ? json_decode($rr->bank_details, true) : null,
                'upi_id' => $rr->upi_id ?? null,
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
                'submitted_at' => $rr->created_at ? $rr->created_at->format('Y-m-d H:i:s') : null,
                'scheduled_pickup_date' => $rr->scheduled_pickup_date ? $rr->scheduled_pickup_date->format('Y-m-d H:i:s') : null,
                // Legacy fields for backward compatibility
                'status' => $rr->status,
                'name' => $rr->user->name ?? '',
                'user_id' => $rr->user_id,
                'product_name' => $rr->orderItem->product_name ?? '',
                'quantity' => $rr->orderItem->quantity ?? 0,
                'price' => $rr->orderItem->price ?? 0,
                'discounted_price' => $rr->orderItem->discounted_price ?? 0,
                'sub_total' => $rr->orderItem->sub_total ?? 0,
                'created_at' => $rr->created_at ? $rr->created_at->format('Y-m-d H:i:s') : null,
            ];
        }
        
        return CommonHelper::responseWithData($data);
    }

    private function getStatusMessage($status)
    {
        $statusMap = [
            'processing' => 'Processing',
            'seller_verification' => 'Seller Verification',
            'accepted' => 'Accepted',
            'rejected' => 'Rejected',
            'scheduled' => 'Scheduled',
            'pickup_scheduled' => 'Pickup Scheduled',
            'picked_up' => 'Picked Up',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        ];

        return $statusMap[$status] ?? 'Unknown';
    }

    public function update(Request $request){
        $validator = Validator::make($request->all(), [
            'status' => 'required',
            'delivery_boy_id' => 'required_if:status,2',
        ]);
        
        $customMessages = [
            'required_if' => 'Please Assign Delivery Boy when Return Request is Approved.',
        ];
        
        $validator->setCustomMessages($customMessages);
        
        if ($validator->fails()) {
            return CommonHelper::responseError($validator->errors()->first());
        }
        if(isset($request->id)){
            $returnRequest = ReturnRequest::find($request->id);
            $returnRequest->remarks = $request->remark;
            $returnRequest->status = $request->status;
            $returnRequest->delivery_boy_id = $request->delivery_boy_id ?? 0;
            $orderItem = OrderItem::find($returnRequest->order_item_id);
            
            // Send notification to delivery boy when assigned
            if ($request->status == ReturnStatusList::$rApproved && !empty($request->delivery_boy_id)) {
                try {
                    $deliveryBoy = DeliveryBoy::find($request->delivery_boy_id);
                    if ($deliveryBoy) {
                        // Get FCM tokens for delivery boy
                        $userTokens = UserToken::where('user_id', $deliveryBoy->id)
                            ->where('type', 'delivery_boy')
                            ->get()
                            ->pluck('fcm_token', 'platform')
                            ->toArray();

                        if (!empty($userTokens)) {
                            $title = "New Return Request Assigned";
                            $message = "You have been assigned a return pickup request. Order #" . $orderItem->order_id . ". Product: " . ($orderItem->product_name ?? 'N/A');
                            
                            $notificationData = [
                                'return_request_id' => $returnRequest->id,
                                'order_id' => $orderItem->order_id,
                                'order_item_id' => $returnRequest->order_item_id,
                                'product_name' => $orderItem->product_name ?? '',
                                'type' => 'return_request_assigned'
                            ];

                            // Store notification with slug and data
                            CommonHelper::createDeliveryBoyNotification(
                                $deliveryBoy->id,
                                $title,
                                $message,
                                'return_request_assigned',
                                $notificationData,
                                $orderItem->order_id,
                                $returnRequest->order_item_id
                            );

                            CommonHelper::sendNotification($userTokens, $title, $message, 'return_request_assigned', $notificationData);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Return request delivery boy notification error: ' . $e->getMessage());
                }
            }
            
            $order = Order::select("*")->where("id", $orderItem->order_id)->first();
            $user = User::find($returnRequest->user_id);
            $currentBalance = $user->balance;
            $new_balance = $currentBalance + $orderItem->sub_total;
            if($request->status == ReturnStatusList :: $rApproved){
                $itemNum = OrderItem::where("order_id", $order->id)->count();
                    $lastItemNum = 0;
                    if ($itemNum > 1) {
                        $lastItemNum = OrderItem::where("order_id", $order->id)->where('status', '!=', OrderStatusList::$cancelled)->count();
                    }
                 if ($itemNum == 1 || $lastItemNum == 1) {
                if($order->wallet_balance == 0){
                     $new_balance = $currentBalance + $orderItem->sub_total;
                    CommonHelper::updateUserWalletBalance($new_balance, $returnRequest->user_id);
                    CommonHelper::addWalletTransaction($orderItem->order_id, $orderItem->id, $returnRequest->user_id, 'credit', $orderItem->sub_total, 'Order Item Returned');
                    //User::where('id', $returnRequest->user_id)->update(['balance' => $orderItem->sub_total]);
                }
                else{
                    $new_balance = $currentBalance + $order->wallet_balance + $order->final_total;
                    CommonHelper::updateUserWalletBalance($new_balance, $returnRequest->user_id);
                    CommonHelper::addWalletTransaction($orderItem->order_id, $orderItem->id, $returnRequest->user_id, 'credit', $order->wallet_balance + $order->final_total, 'Order Item Returned');
                    //User::where('id', $returnRequest->user_id)->update(['balance' => $orderItem->sub_total]);
                }
                $order->active_status = OrderStatusList::$returned;
                        $order->save();
                 }
                 else{
                     
                      if($order->wallet_balance == 0){
                           $new_balance = $currentBalance + $orderItem->sub_total;
                    CommonHelper::updateUserWalletBalance($new_balance, $returnRequest->user_id);
                    CommonHelper::addWalletTransaction($orderItem->order_id, $orderItem->id, $returnRequest->user_id, 'credit', $orderItem->sub_total, 'Order Item Returned');
                    //User::where('id', $returnRequest->user_id)->update(['balance' => $orderItem->sub_total]);
                }
                else{
                    $new_balance = $currentBalance + $orderItem->sub_total;
                    CommonHelper::updateUserWalletBalance($new_balance, $returnRequest->user_id);
                    CommonHelper::addWalletTransaction($orderItem->order_id, $orderItem->id, $returnRequest->user_id, 'credit', $orderItem->sub_total, 'Order Item Returned');
                    //User::where('id', $returnRequest->user_id)->update(['balance' => $orderItem->sub_total]);
                }
                 }
                    // set return status in order item 
                 if ($orderItem) {
                    $orderItem->active_status = OrderStatusList :: $returned;
                    $orderItem->save();
                }
                 // Find the product variant by id
                 $product_variant_id = $orderItem->product_variant_id;
                 $product_variant = ProductVariant::where('id', $product_variant_id)->first();
     
                 if ($product_variant) {
                     // Update the stock value
                     $new_stock_value = $product_variant->stock +  $orderItem->quantity;
                     $product_variant->stock = $new_stock_value; // Set the new stock value
                     $product_variant->save(); // Save the changes to the database
                 }
                 CommonHelper::sendSmsOrderStatus($orderItem, 9);
            }elseif($request->status == ReturnStatusList :: $rRejected){
                CommonHelper::sendSmsOrderStatus($returnRequest, 10);
            }
            $returnRequest->save();
            
            CommonHelper::sendOrderItemStatusMailNotification($orderItem,'order_item_status_update');

            if($order->wallet_balance == 0){
                        
                    }else{
                      // $order->total = floatval($order->total) - floatval($order_item->sub_total);
                        $order->wallet_balance = floatval($order->wallet_balance) - floatval($order->wallet_balance);
                        $order->save(); 
                    }
                    
        }
        return CommonHelper::responseSuccess("Return Request Status Updated Successfully!");
    }
    public function delete(Request $request){
        if(isset($request->id)){
            $returnRequest = ReturnRequest::find($request->id);
            if($returnRequest){
                $returnRequest->delete();
                return CommonHelper::responseSuccess("Return Request Deleted Successfully!");
            }else{
                return CommonHelper::responseSuccess("Return Request Already Deleted!");
            }
        }
    }
}

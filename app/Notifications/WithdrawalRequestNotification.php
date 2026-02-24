<?php

namespace App\Notifications;

use App\Helpers\CommonHelper;
use App\Models\AdminToken;
use App\Models\WithdrawalRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class WithdrawalRequestNotification extends Notification
{
    use Queueable;
    public $withdrawal_request_id;
    public $type;
    
    /**
     * Create a new notification instance.
     *
     * @return void
     */
    public function __construct($withdrawal_request_id, $type = 'new_withdrawal_request')
    {
        $this->withdrawal_request_id = $withdrawal_request_id;
        $this->type = $type;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        return ['database']; 
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        $withdrawalRequest = WithdrawalRequest::find($this->withdrawal_request_id);
        
        if($withdrawalRequest) {
            $typeName = '';
            $name = '';
            
            // Get raw type value from database
            $rawType = $withdrawalRequest->getOriginal('type');
            
            // Get the name based on type
            if($rawType == WithdrawalRequest::$typeUser) {
                $typeName = 'User';
                $user = \App\Models\User::find($withdrawalRequest->type_id);
                $name = $user ? $user->name : 'Unknown User';
            } elseif($rawType == WithdrawalRequest::$typeSeller) {
                $typeName = 'Seller';
                $seller = \App\Models\Seller::find($withdrawalRequest->type_id);
                $name = $seller ? $seller->name : 'Unknown Seller';
            } elseif($rawType == WithdrawalRequest::$typeDeliveryBoy) {
                $typeName = 'Delivery Boy';
                $deliveryBoy = \App\Models\DeliveryBoy::find($withdrawalRequest->type_id);
                $name = $deliveryBoy ? $deliveryBoy->name : 'Unknown Delivery Boy';
            }
            
            $text = "New withdrawal request of ₹" . number_format($withdrawalRequest->amount, 2) . " from " . $name . " (" . $typeName . ")";
            $title = "New Withdrawal Request!";
            
            // Get admin FCM tokens and send push notification
            $adminTokens = AdminToken::where('user_id', $notifiable->id)->get()->pluck('fcm_token')->toArray();
            Log::info("Withdrawal notification adminTokens: ", [$adminTokens]);
            
            if(count($adminTokens) > 0) {
                CommonHelper::sendNotification($adminTokens, $title, $text, $this->type);
            }

            return [
                'type' => $this->type,
                'withdrawal_request_id' => $withdrawalRequest->id,
                'text' => $text,
                'amount' => $withdrawalRequest->amount,
                'request_type' => $rawType,
            ];
        }
        
        return [];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryBoy extends Model
{
    use HasFactory;
    protected $fillable = [
        'admin_id', 'city_id', 'name', 'mobile', 'alternate_phone', 'order_note', 'address', 'bonus', 'balance',
        'driving_license', 'national_identity_card', 'dob', 'bank_account_number', 'bank_name',
        'account_name', 'ifsc_code', 'other_payment_information', 'status', 'average_rating', 'total_ratings', 'is_available',
        'fcm_id', 'pincode_id', 'cash_received', 'remark', 'bonus_type', 'bonus_min_amount',
        'bonus_max_amount', 'bonus_percentage', 'father_name', 'gender', 'job_type',
        'vehicle_type', 'selfie', 'pan_card', 'vehicle_rc', 'vehicle_number', 'shift',
        'latitude', 'longitude', 'last_location_update',
        'aadhar_verified_details', 'pan_card_verified_details', 'dl_verified_details', 'rc_verified_details'
    ];
    protected $appends = ['pending_order_count', 'driving_license_url', 'national_identity_card_url', 'selfie_url', 'pan_card_url', 'vehicle_rc_url'];

    // 0 - "Register", 1 - "Active", 2 - "Not Approved", 3 - "Deactive"

    public static $bonusFixed = 0;
    public static $bonusCommission = 1;
    public static $commission = "Commission";
    public static $fixed = "Fixed/Salaried";


    public static $statusRegistered = 0;
    public static $statusActive = 1;
    public static $statusRejected = 2;
    public static $statusDeactivated = 3;
    public static $statusRemoved = 7;

    public static $Registered = "Registered";
    public static $Active = "Active";
    public static $Rejected = "Rejected";
    public static $Deactivated = "Deactivated";
    public static $Removed = "Removed";

    public function admin(){
        return $this->belongsTo(Admin::class,'admin_id','id');
    }

    public function getPendingOrderCountAttribute(){
        $ignoreStatus = array(
            OrderStatusList::$paymentPending,
            OrderStatusList::$delivered,
            OrderStatusList::$cancelled,
            OrderStatusList::$returned,
        );
        return Order::where('delivery_boy_id', $this->id)->whereNotIn('active_status', $ignoreStatus)->count();
    }

    public function city(){
        return $this->belongsTo(City::class,'city_id','id');
    }
    public function getDrivingLicenseUrlAttribute(){
        if($this->driving_license){
            $driving_licence_url = asset('storage/'.$this->driving_license);
            return $driving_licence_url;
        }
        return $this->driving_license;
    }

    public function getNationalIdentityCardUrlAttribute(){
        if($this->national_identity_card){
            $national_identity_card_url = asset('storage/'.$this->national_identity_card);
            return $national_identity_card_url;
        }
        return $this->national_identity_card;
    }

    public function getSelfieUrlAttribute(){
        if($this->selfie){
            $selfie_url = asset('storage/'.$this->selfie);
            return $selfie_url;
        }
        return $this->selfie;
    }

    public function getPanCardUrlAttribute(){
        if($this->pan_card){
            $pan_card_url = asset('storage/'.$this->pan_card);
            return $pan_card_url;
        }
        return $this->pan_card;
    }

    public function getVehicleRcUrlAttribute(){
        if($this->vehicle_rc){
            $vehicle_rc_url = asset('storage/'.$this->vehicle_rc);
            return $vehicle_rc_url;
        }
        return $this->vehicle_rc;
    }

    /**
     * Check if delivery boy cash in hand exceeds limit
     * 
     * @return bool
     */
    public function exceedsCashLimit()
    {
        $cashLimit = floatval(Setting::get_value('delivery_boy_cash_limit') ?? 2000);
        return floatval($this->cash_received) >= $cashLimit;
    }

    /**
     * Check if delivery boy can work (cash not exceeding limit)
     * 
     * @return bool
     */
    public function canWork()
    {
        return !$this->exceedsCashLimit();
    }

    /**
     * Get cash limit message
     * 
     * @return array
     */
    public function getCashLimitInfo()
    {
        $cashInHand = floatval($this->cash_received);
        $cashLimit = floatval(Setting::get_value('delivery_boy_cash_limit') ?? 2000);
        $exceedsLimit = $cashInHand >= $cashLimit;
        
        return [
            'cash_in_hand' => $cashInHand,
            'cash_limit' => $cashLimit,
            'exceeds_limit' => $exceedsLimit,
            'can_work' => !$exceedsLimit,
            'message' => $exceedsLimit 
                ? "Your cash in hand (₹{$cashInHand}) exceeds the limit of ₹{$cashLimit}. Please pay to continue working."
                : "You can continue working."
        ];
    }
}

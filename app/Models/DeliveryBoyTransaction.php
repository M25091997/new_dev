<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryBoyTransaction extends Model
{
    use HasFactory;
    public static $statusSuccess = "success";
    public static $statusFailed = "failed";

    public static $paymentTypeCod = "COD";
    public static $typeBonus = "bonus";
    

    protected $fillable = ['user_id','order_id','delivery_boy_id','type',
        'amount', 'status','message','transaction_date'];
}

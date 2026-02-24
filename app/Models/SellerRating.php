<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SellerRating extends Model
{
    use HasFactory;
    protected $hidden = ['created_at', 'deleted_at'];
    protected $fillable = [
        'seller_id',
        'delivery_boy_id',
        'order_id',
        'rate',
        'review',
        'status'
    ];

    public function seller()
    {
        return $this->belongsTo(Seller::class, 'seller_id')->select(['id', 'name', 'store_name', 'logo']);
    }

    public function deliveryBoy()
    {
        return $this->belongsTo(DeliveryBoy::class, 'delivery_boy_id')->select(['id', 'name', 'mobile']);
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id')->select(['id', 'orders_id']);
    }
}

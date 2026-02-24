<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryBoyRating extends Model
{
    use HasFactory;
    protected $hidden = ['created_at', 'deleted_at'];
    protected $fillable = [
        'delivery_boy_id',
        'user_id',
        'order_id',
        'rate',
        'review',
        'status'
    ];

    public function deliveryBoy()
    {
        return $this->belongsTo(DeliveryBoy::class, 'delivery_boy_id')->select(['id', 'name', 'mobile']);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id')->select(['id', 'name', 'profile']);
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id')->select(['id', 'orders_id']);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryBoyTrip extends Model
{
    use HasFactory;

    protected $fillable = [
        'delivery_boy_id',
        'order_id',
        'parent_order_reference',
        'trip_reference',
        'trip_type',
        'service_date',
        'total_earning',
        'order_pay',
        'surge_pay',
        'other_earning',
        'cash_collected',
        'distance_pickup_km',
        'distance_drop_km',
        'total_distance_km',
        'started_at',
        'picked_at',
        'delivered_at',
        'metadata',
        'status',
    ];

    protected $casts = [
        'service_date' => 'date',
        'total_earning' => 'float',
        'order_pay' => 'float',
        'surge_pay' => 'float',
        'other_earning' => 'float',
        'cash_collected' => 'float',
        'distance_pickup_km' => 'float',
        'distance_drop_km' => 'float',
        'total_distance_km' => 'float',
        'started_at' => 'datetime',
        'picked_at' => 'datetime',
        'delivered_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function deliveryBoy()
    {
        return $this->belongsTo(DeliveryBoy::class, 'delivery_boy_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

}



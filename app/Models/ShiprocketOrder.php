<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShiprocketOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'shiprocket_order_id',
        'shiprocket_shipment_id',
        'awb_code',
        'courier_name',
        'courier_id',
        'shipping_cost',
        'pickup_location',
        'status',
        'order_data',
        'tracking_data',
        'shiprocket_created_at',
        'shiprocket_updated_at'
    ];

    protected $casts = [
        'order_data' => 'array',
        'tracking_data' => 'array',
        'shipping_cost' => 'decimal:2',
        'shiprocket_created_at' => 'datetime',
        'shiprocket_updated_at' => 'datetime'
    ];

    /**
     * Get the order that owns the shiprocket order.
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Set order data as JSON
     */
    public function setOrderDataAttribute($value)
    {
        $this->attributes['order_data'] = is_array($value) ? json_encode($value) : $value;
    }

    /**
     * Get order data as array
     */
    public function getOrderDataAttribute($value)
    {
        return json_decode($value, true);
    }

    /**
     * Set tracking data as JSON
     */
    public function setTrackingDataAttribute($value)
    {
        $this->attributes['tracking_data'] = is_array($value) ? json_encode($value) : $value;
    }

    /**
     * Get tracking data as array
     */
    public function getTrackingDataAttribute($value)
    {
        return json_decode($value, true);
    }
}

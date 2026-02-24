<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Order extends Model
{
    use HasFactory, SoftDeletes;
    protected $hidden = [];
    //protected $appends = ['active_status_name'];

    protected $fillable = [
        'delivery_boy_assigned_at',
        'order_picked_at',
        'delivery_completed_at',
        'total_distance_covered',
        'delivery_duration_minutes',
        'active_status'
    ];

    protected $casts = [
        'delivery_boy_assigned_at' => 'datetime',
        'order_picked_at' => 'datetime',
        'delivery_completed_at' => 'datetime',
        'total_distance_covered' => 'decimal:2',
        'delivery_duration_minutes' => 'integer'
    ];

    public static $activeType = 1;
    public static $previousType = 0;


    public static $previousTypeStatus = 0;

    public static function boot()
    {
        parent::boot();
        static::deleting(function ($data) { // before delete() method call this
            $data->items()->delete();
        });
    }

    function getActiveStatusNameAttribute()
    {
        /*$status = $this->hasOne(OrderStatusList::class,'id','active_status');
        return $status->name;*/
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id');
    }

    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function deliveryBoy()
    {
        return $this->belongsTo(DeliveryBoy::class, 'delivery_boy_id', 'id');
    }

    public function orderStatus()
    {
        return $this->hasMany(OrderStatus::class, 'order_id', 'id');
    }

    /**
     * Get the shiprocket order associated with this order.
     */
    public function shiprocketOrder()
    {
        return $this->hasOne(ShiprocketOrder::class, 'order_id', 'id');
    }

    public function setDeliveryBoyBonusDetailsAttribute($value)
    {
        $this->attributes['delivery_boy_bonus_details'] = json_encode($value);
    }

    public function getDeliveryBoyBonusDetailsAttribute($value)
    {
        return json_decode($value, true);
    }

    /**
     * Get order_number attribute (alias for orders_id)
     */
    public function getOrderNumberAttribute()
    {
        return $this->orders_id;
    }

    /**
     * Calculate and update delivery duration in minutes
     */
    public function calculateDeliveryDuration()
    {
        if ($this->delivery_boy_assigned_at && $this->delivery_completed_at) {
            $duration = $this->delivery_boy_assigned_at->diffInMinutes($this->delivery_completed_at);
            $this->delivery_duration_minutes = $duration;
            return $duration;
        }
        return null;
    }

    /**
     * Update distance covered and calculate duration
     */
    public function updateDeliveryMetrics($distance = null)
    {
        if ($distance !== null) {
            $this->total_distance_covered = $distance;
        }
        $this->calculateDeliveryDuration();
        $this->save();
    }

}
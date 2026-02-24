<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
//use Illuminate\Database\Eloquent\SoftDeletes;

class OrderItem extends Model
{
    //use HasFactory,SoftDeletes;
    use HasFactory;
    protected $hidden = [];

    protected $appends = ['image_url'];

    protected $fillable = [
        'delivery_boy_assigned_at',
        'order_picked_at',
        'delivery_completed_at',
        'total_distance_covered',
        'delivery_duration_minutes'
    ];

    protected $casts = [
        'delivery_boy_assigned_at' => 'datetime',
        'order_picked_at' => 'datetime',
        'delivery_completed_at' => 'datetime',
        'total_distance_covered' => 'decimal:2',
        'delivery_duration_minutes' => 'integer'
    ];

    public function images(){
        return $this->hasMany(ProductImages::class,'product_variant_id','product_variant_id');
            /*->where('product_id',0);*/
    }

    public function getImageUrlAttribute(){
        /*if($this->image){
            $image_url = \Storage::url($this->image);
            return $image_url;
        }
        return $this->image;*/

        if($this->image){
            //$image_url = \Storage::url($this->image);
            $image_url = asset('storage/'.$this->image);
            return $image_url;
        }
        return $this->image;

    }

    public function seller()
    {
        return $this->belongsTo(Seller::class, 'seller_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
    public function user()
    {
        return $this->hasOne(User::class, 'id', 'user_id');
    }

    public function deliveryBoy()
    {
        return $this->belongsTo(DeliveryBoy::class, 'delivery_boy_id', 'id');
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

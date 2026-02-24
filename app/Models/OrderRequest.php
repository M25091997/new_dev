<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class OrderRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'delivery_boy_id',
        'status',
        'expires_at',
        'rejection_reason'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    // Relationships
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function deliveryBoy()
    {
        return $this->belongsTo(DeliveryBoy::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', Carbon::now());
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'pending')
                    ->where('expires_at', '>', Carbon::now());
    }

    // Methods
    public function isExpired()
    {
        return $this->expires_at < Carbon::now();
    }

    public function accept()
    {
        $this->status = 'accepted';
        $this->save();
    }

    public function reject($reason = null)
    {
        $this->status = 'rejected';
        $this->rejection_reason = $reason;
        $this->save();
    }

    public function expire()
    {
        $this->status = 'expired';
        $this->save();
    }
}

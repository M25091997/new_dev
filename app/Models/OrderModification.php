<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderModification extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'seller_id',
        'status',
        'submitted_by',
        'summary',
        'seller_note',
        'original_items_total',
        'adjusted_items_total',
        'original_delivery_charge',
        'adjusted_delivery_charge',
        'adjustment_amount',
        'currency',
        'submitted_at',
        'reviewed_at',
        'customer_acknowledged_at',
        'metadata',
    ];

    protected $casts = [
        'original_items_total' => 'float',
        'adjusted_items_total' => 'float',
        'original_delivery_charge' => 'float',
        'adjusted_delivery_charge' => 'float',
        'adjustment_amount' => 'float',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'customer_acknowledged_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function items()
    {
        return $this->hasMany(OrderModificationItem::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}


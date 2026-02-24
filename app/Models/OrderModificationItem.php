<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderModificationItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_modification_id',
        'order_item_id',
        'product_variant_id',
        'action',
        'previous_quantity',
        'new_quantity',
        'previous_subtotal',
        'new_subtotal',
        'product_snapshot',
        'reason',
        'status',
        'metadata',
    ];

    protected $casts = [
        'previous_quantity' => 'float',
        'new_quantity' => 'float',
        'previous_subtotal' => 'float',
        'new_subtotal' => 'float',
        'product_snapshot' => 'array',
        'metadata' => 'array',
    ];

    public function modification()
    {
        return $this->belongsTo(OrderModification::class, 'order_modification_id');
    }
    
    
    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }
}


<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerOrderActionHistory extends Model
{
    const ACTION_ACCEPT = 'accept';
    const ACTION_REJECT = 'reject';
    const ACTION_MODIFIED = 'modified';

    protected $table = 'seller_order_action_history';

    protected $fillable = [
        'seller_id',
        'order_id',
        'action',
        'order_amount',
        'reason',
        'penalty_applied',
        'penalty_amount',
    ];

    protected $casts = [
        'order_amount' => 'decimal:2',
        'penalty_amount' => 'decimal:2',
        'penalty_applied' => 'boolean',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'seller_id', 'id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }
}

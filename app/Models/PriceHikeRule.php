<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceHikeRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'min_price',
        'max_price',
        'hike_amount',
        'is_enabled',
        'apply_to_grocery',
        'sort_order'
    ];

    protected $casts = [
        'min_price' => 'decimal:2',
        'max_price' => 'decimal:2',
        'hike_amount' => 'decimal:2',
        'is_enabled' => 'integer',
        'apply_to_grocery' => 'integer',
        'sort_order' => 'integer'
    ];

    /**
     * Get active rules ordered by sort_order
     */
    public static function getActiveRules()
    {
        return self::where('is_enabled', 1)
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }
}

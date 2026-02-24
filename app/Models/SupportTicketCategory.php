<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupportTicketCategory extends Model
{
    use HasFactory;

    protected $table = 'support_ticket_categories';

    protected $fillable = [
        'name',
        'icon',
        'parent_id',
        'order',
        'status',
        'applicable_to'
    ];

    protected $casts = [
        'status' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Get parent category
     */
    public function parent()
    {
        return $this->belongsTo(SupportTicketCategory::class, 'parent_id');
    }

    /**
     * Get subcategories
     */
    public function subcategories()
    {
        return $this->hasMany(SupportTicketCategory::class, 'parent_id')->orderBy('order');
    }

    /**
     * Get tickets in this category
     */
    public function tickets()
    {
        return $this->hasMany(SellerSupportTicket::class, 'category_id');
    }

    /**
     * Scope for main categories only (no parent)
     */
    public function scopeMainCategories($query)
    {
        return $query->whereNull('parent_id')->orderBy('order');
    }

    /**
     * Scope for subcategories only
     */
    public function scopeSubcategories($query)
    {
        return $query->whereNotNull('parent_id')->orderBy('order');
    }

    /**
     * Scope for active categories
     */
    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    /**
     * Scope for seller categories
     */
    public function scopeForSeller($query)
    {
        return $query->where(function($q) {
            $q->where('applicable_to', 'seller')
              ->orWhere('applicable_to', 'both');
        });
    }

    /**
     * Scope for delivery boy categories
     */
    public function scopeForDeliveryBoy($query)
    {
        return $query->where(function($q) {
            $q->where('applicable_to', 'delivery_boy')
              ->orWhere('applicable_to', 'both');
        });
    }

    /**
     * Scope for specific applicable_to
     */
    public function scopeApplicableTo($query, $type)
    {
        if ($type === 'seller') {
            return $query->forSeller();
        } elseif ($type === 'delivery_boy') {
            return $query->forDeliveryBoy();
        }
        return $query;
    }
}


<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryBoySupportTicket extends Model
{
    use HasFactory;

    protected $table = 'delivery_boy_support_tickets';

    protected $fillable = [
        'delivery_boy_id',
        'category_id',
        'subject',
        'description',
        'phone_number',
        'status',
        'priority',
        'admin_response',
        'responded_by',
        'responded_at'
    ];

    protected $casts = [
        'responded_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the category of the ticket
     */
    public function category()
    {
        return $this->belongsTo(SupportTicketCategory::class, 'category_id');
    }

    /**
     * Get the delivery boy that owns the ticket
     */
    public function deliveryBoy()
    {
        return $this->belongsTo(DeliveryBoy::class, 'delivery_boy_id');
    }

    /**
     * Get the admin who responded to the ticket
     */
    public function respondedBy()
    {
        return $this->belongsTo(Admin::class, 'responded_by');
    }

    /**
     * Scope for open tickets
     */
    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    /**
     * Scope for resolved tickets
     */
    public function scopeResolved($query)
    {
        return $query->where('status', 'resolved');
    }

    /**
     * Scope for closed tickets
     */
    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }
}


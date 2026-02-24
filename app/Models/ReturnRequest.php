<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

// Related model imports for relationships
// Seller, Admin, DeliveryBoy, User, Order, OrderItem, ProductVariant models are used in relationships

class ReturnRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',                      // Customer ID who requested return
        'product_variant_id',           // Product variant ID from order item
        'order_id',                     // Order ID
        'order_item_id',                // Order item ID (unique)
        'reason',                       // Reason for return (required)
        'status',                       // Legacy status field (0 = pending, 1 = approved, 2 = rejected)
        'delivery_boy_id',              // Delivery boy ID (if available)
        'remarks',                      // Admin remarks (nullable)
        'video_path',                   // Path to uploaded video file showing product condition
        'request_status',               // Current status of return request workflow
        'seller_verified_at',           // Timestamp when seller verified the return request
        'verified_by_seller_id',        // Seller ID who verified the return request
        'seller_rejection_reason',      // Reason provided by seller if return request is rejected
        'scheduled_pickup_date',        // Date and time scheduled by admin for product pickup
        'scheduled_by_admin_id',        // Admin ID who scheduled the pickup
        'scheduled_at',                 // Timestamp when pickup was scheduled
        'actual_pickup_date',           // Actual date and time when product was picked up
        'picked_up_by_delivery_boy_id', // Delivery boy ID who picked up the product
        'pickup_notes',                 // Additional notes during pickup
        'completed_at',                 // Timestamp when return process was completed
        'completed_by_admin_id',       // Admin ID who marked return as completed
        'completion_notes',            // Notes at completion
        'metadata',                     // Additional metadata in JSON format for future extensions
        'refund_method',                // Refund method: same_as_payment, bank_transfer, upi
        'bank_details',                // Bank details (JSON): account_holder_name, account_number, ifsc_code, bank_name
        'upi_id'                        // UPI ID for refund
    ];

    protected $casts = [
        'seller_verified_at' => 'datetime',
        'scheduled_pickup_date' => 'datetime',
        'scheduled_at' => 'datetime',
        'actual_pickup_date' => 'datetime',
        'completed_at' => 'datetime',
        'metadata' => 'array'
    ];

    // Status constants for easy reference
    const STATUS_PROCESSING = 'processing';
    const STATUS_SELLER_VERIFICATION = 'seller_verification';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_REJECTED = 'rejected';
    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_PICKUP_SCHEDULED = 'pickup_scheduled';
    const STATUS_PICKED_UP = 'picked_up';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the customer who requested the return
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the order associated with this return request
     */
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * Get the order item associated with this return request
     */
    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    /**
     * Get the product variant
     */
    public function productVariant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    /**
     * Get the seller who verified the return
     */
    public function verifiedBySeller()
    {
        return $this->belongsTo(Seller::class, 'verified_by_seller_id');
    }

    /**
     * Get the admin who scheduled the pickup
     */
    public function scheduledByAdmin()
    {
        return $this->belongsTo(Admin::class, 'scheduled_by_admin_id');
    }

    /**
     * Get the delivery boy who picked up the product
     */
    public function pickedUpByDeliveryBoy()
    {
        return $this->belongsTo(DeliveryBoy::class, 'picked_up_by_delivery_boy_id');
    }

    /**
     * Get the admin who completed the return
     */
    public function completedByAdmin()
    {
        return $this->belongsTo(Admin::class, 'completed_by_admin_id');
    }

    /**
     * Get video URL attribute
     */
    public function getVideoUrlAttribute()
    {
        if ($this->video_path) {
            // Use asset() for consistency with how images are handled in the codebase
            return asset('storage/' . $this->video_path);
        }
        return null;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Delivery boy in-app notification. Push bhejne ke baad DB mein bhi store hota hai.
 *
 * data column (JSON) – type ke hisaab se structure:
 *
 * type: order_request
 *   order_id, order_request_id, order_amount, customer_name, delivery_address, expires_at, type
 *
 * type: assign_order
 *   order_id, type
 *
 * type: order_status
 *   order_id, status_name, active_status, type
 *
 * type: return_request_assigned
 *   return_request_id, order_id, order_item_id, product_name, type
 *
 * Naya type add karte waqt: CommonHelper::createDeliveryBoyNotification($deliveryBoyId, $title, $message, 'your_type', $yourDataArray, $orderId, $orderItemId);
 */
class DeliveryBoyNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'delivery_boy_id',
        'title',
        'message',
        'type',
        'data',
        'order_id',
        'order_item_id',
        'is_read',
        'read_at'
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    /** Notification types (type column values) */
    const TYPE_ORDER_REQUEST = 'order_request';
    const TYPE_ASSIGN_ORDER = 'assign_order';
    const TYPE_ORDER_STATUS = 'order_status';
    const TYPE_RETURN_REQUEST_ASSIGNED = 'return_request_assigned';
}

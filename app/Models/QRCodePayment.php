<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QRCodePayment extends Model
{
    use HasFactory;

    protected $table = 'qr_code_payments';

    protected $fillable = [
        'order_id',
        'qr_id',
        'payment_id',
        'amount',
        'status',
        'payment_status',
        'qr_data',
        'payment_data',
        'qr_created_at',
        'qr_closed_at',
        'payment_received_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'qr_data' => 'array',
        'payment_data' => 'array',
        'qr_created_at' => 'datetime',
        'qr_closed_at' => 'datetime',
        'payment_received_at' => 'datetime',
    ];

    // Status constants
    public static $statusPending = 'pending';
    public static $statusPaid = 'paid';
    public static $statusFailed = 'failed';
    public static $statusExpired = 'expired';

    // Payment status constants
    public static $paymentStatusCaptured = 'captured';
    public static $paymentStatusAuthorized = 'authorized';
    public static $paymentStatusFailed = 'failed';

    /**
     * Get the order that owns this QR code payment
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}


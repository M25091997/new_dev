<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class DeliveryBoyGigBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'gig_id',
        'delivery_boy_id',
        'booking_date',
        'status',
        'earned_amount',
        'bonus_amount',
        'notes',
        'booked_at',
        'confirmed_at',
        'completed_at',
        'cancelled_at'
    ];

    protected $casts = [
        'booking_date' => 'date',
        'earned_amount' => 'decimal:2',
        'bonus_amount' => 'decimal:2',
        'booked_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime'
    ];

    protected $appends = [
        'total_earned',
        'status_display',
        'duration'
    ];

    // Booking Status
    public static $statusBooked = 'booked';
    public static $statusConfirmed = 'confirmed';
    public static $statusCompleted = 'completed';
    public static $statusCancelled = 'cancelled';

    // Relationships
    public function gig()
    {
        return $this->belongsTo(DeliveryBoyGig::class, 'gig_id');
    }

    public function deliveryBoy()
    {
        return $this->belongsTo(DeliveryBoy::class, 'delivery_boy_id');
    }

    // Accessors
    public function getTotalEarnedAttribute()
    {
        return $this->earned_amount + $this->bonus_amount;
    }

    public function getStatusDisplayAttribute()
    {
        $statuses = [
            self::$statusBooked => 'Booked',
            self::$statusConfirmed => 'Confirmed',
            self::$statusCompleted => 'Completed',
            self::$statusCancelled => 'Cancelled'
        ];

        return $statuses[$this->status] ?? 'Unknown';
    }

    public function getDurationAttribute()
    {
        if ($this->booked_at && $this->completed_at) {
            return $this->booked_at->diffInHours($this->completed_at);
        }
        return null;
    }

    // Scopes
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByDeliveryBoy($query, $deliveryBoyId)
    {
        return $query->where('delivery_boy_id', $deliveryBoyId);
    }

    public function scopeByGig($query, $gigId)
    {
        return $query->where('gig_id', $gigId);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('booked_at', [$startDate, $endDate]);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::$statusCompleted);
    }

    // Methods
    public function confirm()
    {
        $this->update([
            'status' => self::$statusConfirmed,
            'confirmed_at' => Carbon::now()
        ]);
    }

    public function complete($earnedAmount = null, $bonusAmount = null)
    {
        $updateData = [
            'status' => self::$statusCompleted,
            'completed_at' => Carbon::now()
        ];

        if ($earnedAmount !== null) {
            $updateData['earned_amount'] = $earnedAmount;
        }

        if ($bonusAmount !== null) {
            $updateData['bonus_amount'] = $bonusAmount;
        }

        $this->update($updateData);
    }

    public function cancel()
    {
        $this->update([
            'status' => self::$statusCancelled,
            'cancelled_at' => Carbon::now()
        ]);
    }

    public function isActive()
    {
        return in_array($this->status, [self::$statusBooked, self::$statusConfirmed]);
    }

    public function isCompleted()
    {
        return $this->status === self::$statusCompleted;
    }

    public function isCancelled()
    {
        return $this->status === self::$statusCancelled;
    }

    // Static methods
    public static function getStatuses()
    {
        return [
            self::$statusBooked => 'Booked',
            self::$statusConfirmed => 'Confirmed',
            self::$statusCompleted => 'Completed',
            self::$statusCancelled => 'Cancelled'
        ];
    }
}
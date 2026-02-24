<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class DeliveryBoyGig extends Model
{
    use HasFactory;

    protected $fillable = [
        'city_id',
        'start_time',
        'end_time',
        'gig_type',
        'min_rate',
        'max_rate',
        'bonus_rate',
        'max_delivery_boys',
        'current_bookings',
        'status',
        'is_featured',
        'description',
        'requirements',
        'is_active'
    ];

    protected $casts = [
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'min_rate' => 'decimal:2',
        'max_rate' => 'decimal:2',
        'bonus_rate' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_active' => 'boolean'
    ];

    protected $appends = [
        'total_rate',
        'gig_duration',
        'is_available_for_booking',
        'booking_percentage',
        'rate_display'
    ];

    // Gig Types
    public static $gigTypeBreakfast = 'breakfast';
    public static $gigTypeLunch = 'lunch';
    public static $gigTypeDinner = 'dinner';
    public static $gigTypeLateNight = 'late_night';

    // Gig Status
    public static $statusActive = 'active';
    public static $statusInactive = 'inactive';
    public static $statusCompleted = 'completed';
    public static $statusCancelled = 'cancelled';

    // Relationships
    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function bookings()
    {
        return $this->hasMany(DeliveryBoyGigBooking::class, 'gig_id');
    }

    public function deliveryBoys()
    {
        return $this->belongsToMany(DeliveryBoy::class, 'delivery_boy_gig_bookings', 'gig_id', 'delivery_boy_id')
                    ->withPivot(['status', 'earned_amount', 'bonus_amount', 'notes', 'booked_at', 'confirmed_at', 'completed_at', 'cancelled_at'])
                    ->withTimestamps();
    }

    // Accessors
    public function getTotalRateAttribute()
    {
        return $this->max_rate + $this->bonus_rate;
    }

    public function getGigDurationAttribute()
    {
        $start = Carbon::parse($this->start_time);
        $end = Carbon::parse($this->end_time);
        return $start->diffInHours($end);
    }

    public function getIsAvailableForBookingAttribute()
    {
        return $this->status === self::$statusActive 
            && $this->is_active 
            && $this->current_bookings < $this->max_delivery_boys
            && $this->gig_date >= Carbon::today();
    }

    public function getBookingPercentageAttribute()
    {
        if ($this->max_delivery_boys == 0) return 0;
        return round(($this->current_bookings / $this->max_delivery_boys) * 100, 2);
    }

    public function getRateDisplayAttribute()
    {
        if ($this->min_rate == $this->max_rate) {
            return '₹' . $this->min_rate . ' per hour';
        }
        return '₹' . $this->min_rate . ' - ₹' . $this->max_rate . ' per hour';
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', self::$statusActive)
                    ->where('is_active', true);
    }

    public function scopeByDate($query, $date)
    {
        // Note: gig_date field removed, this scope is no longer applicable
        return $query;
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        // Note: gig_date field removed, this scope is no longer applicable
        return $query;
    }

    public function scopeByCity($query, $cityId)
    {
        return $query->where('city_id', $cityId);
    }

    public function scopeByGigType($query, $gigType)
    {
        return $query->where('gig_type', $gigType);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeAvailable($query)
    {
        return $query->whereRaw('current_bookings < max_delivery_boys');
    }

    // Methods
    public function canBeBooked()
    {
        return $this->is_available_for_booking;
    }

    public function incrementBookings()
    {
        if ($this->current_bookings < $this->max_delivery_boys) {
            $this->increment('current_bookings');
            return true;
        }
        return false;
    }

    public function decrementBookings()
    {
        if ($this->current_bookings > 0) {
            $this->decrement('current_bookings');
            return true;
        }
        return false;
    }

    // Static methods for gig management
    public static function getGigTypes()
    {
        return [
            self::$gigTypeBreakfast => 'Breakfast Gigs',
            self::$gigTypeLunch => 'Lunch Gigs',
            self::$gigTypeDinner => 'Dinner Gigs',
            self::$gigTypeLateNight => 'Late Night Gigs'
        ];
    }

    public static function getGigStatuses()
    {
        return [
            self::$statusActive => 'Active',
            self::$statusInactive => 'Inactive',
            self::$statusCompleted => 'Completed',
            self::$statusCancelled => 'Cancelled'
        ];
    }

    public static function getDefaultTimeRanges($gigType)
    {
        $defaultRanges = [
            self::$gigTypeBreakfast => ['start' => '06:00', 'end' => '11:00'],
            self::$gigTypeLunch => ['start' => '11:00', 'end' => '15:00'],
            self::$gigTypeDinner => ['start' => '19:00', 'end' => '00:00'],
            self::$gigTypeLateNight => ['start' => '00:00', 'end' => '06:00']
        ];

        return $defaultRanges[$gigType] ?? ['start' => '09:00', 'end' => '17:00'];
    }

    public static function getGigTypeIcon($gigType)
    {
        $icons = [
            self::$gigTypeBreakfast => 'fas fa-sun',
            self::$gigTypeLunch => 'fas fa-sun',
            self::$gigTypeDinner => 'fas fa-moon',
            self::$gigTypeLateNight => 'fas fa-moon'
        ];

        return $icons[$gigType] ?? 'fas fa-clock';
    }

    public static function getGigTypeColor($gigType)
    {
        $colors = [
            self::$gigTypeBreakfast => 'warning',
            self::$gigTypeLunch => 'success',
            self::$gigTypeDinner => 'info',
            self::$gigTypeLateNight => 'dark'
        ];

        return $colors[$gigType] ?? 'secondary';
    }
}
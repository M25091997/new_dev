<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryChargeConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'calculation_method',
        'base_charge',
        'per_km_charge',
        'range_wise_charges',
        'min_order_for_free_delivery',
        'peak_hour_charges',
        'weather_surge_charges',
        'express_delivery_charge',
        'is_active'
    ];

    protected $casts = [
        'range_wise_charges' => 'array',
        'peak_hour_charges' => 'array',
        'weather_surge_charges' => 'array',
        'base_charge' => 'decimal:2',
        'per_km_charge' => 'decimal:2',
        'min_order_for_free_delivery' => 'decimal:2',
        'express_delivery_charge' => 'decimal:2',
        'is_active' => 'boolean'
    ];

    /**
     * Get the default delivery charge configuration
     */
    public static function getDefaultConfig()
    {
        return self::where('is_active', true)->first() ?? self::createDefaultConfig();
    }

    /**
     * Create default delivery charge configuration
     */
    public static function createDefaultConfig()
    {
        return self::create([
            'name' => 'Default Blinkit Style',
            'description' => 'Default delivery charge configuration with Blinkit-style pricing',
            'calculation_method' => 'range_wise',
            'base_charge' => 20.00,
            'per_km_charge' => 5.00,
            'range_wise_charges' => [
                ['from_km' => 0, 'to_km' => 2, 'charge' => 20],
                ['from_km' => 2, 'to_km' => 5, 'charge' => 30],
                ['from_km' => 5, 'to_km' => 8, 'charge' => 40],
                ['from_km' => 8, 'to_km' => 10, 'charge' => 50],
                ['from_km' => 10, 'to_km' => 999, 'charge' => 60]
            ],
            'min_order_for_free_delivery' => 500.00,
            'peak_hour_charges' => [
                ['start_time' => '18:00', 'end_time' => '21:00', 'charge' => 10],
                ['start_time' => '22:00', 'end_time' => '06:00', 'charge' => 15]
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 10],
                ['condition' => 'stormy', 'charge' => 15]
            ],
            'express_delivery_charge' => 25.00,
            'is_active' => true
        ]);
    }

    /**
     * Get range-wise charge for given distance
     */
    public function getRangeWiseCharge($distance)
    {
        if (!$this->range_wise_charges) {
            return $this->base_charge;
        }

        foreach ($this->range_wise_charges as $range) {
            if ($distance >= $range['from_km'] && $distance <= $range['to_km']) {
                return $range['charge'];
            }
        }

        return $this->base_charge;
    }

    /**
     * Get peak hour charge for given time
     */
    public function getPeakHourCharge($time = null)
    {
        if (!$time) {
            $time = now()->format('H:i');
        }

        if (!$this->peak_hour_charges) {
            return 0;
        }

        foreach ($this->peak_hour_charges as $peak) {
            $start = $peak['start_time'];
            $end = $peak['end_time'];
            
            // Handle overnight ranges (e.g., 22:00 to 06:00)
            if ($start > $end) {
                if ($time >= $start || $time <= $end) {
                    return $peak['charge'];
                }
            } else {
                if ($time >= $start && $time <= $end) {
                    return $peak['charge'];
                }
            }
        }

        return 0;
    }

    /**
     * Get weather surge charge
     */
    public function getWeatherSurgeCharge($weatherCondition = null)
    {
        if (!$weatherCondition || !$this->weather_surge_charges) {
            return 0;
        }

        foreach ($this->weather_surge_charges as $surge) {
            if (strtolower($surge['condition']) === strtolower($weatherCondition)) {
                return $surge['charge'];
            }
        }

        return 0;
    }

    /**
     * Check if order qualifies for free delivery
     */
    public function isFreeDelivery($orderAmount)
    {
        return $orderAmount >= $this->min_order_for_free_delivery;
    }

    /**
     * Get remaining amount needed for free delivery
     */
    public function getRemainingForFreeDelivery($orderAmount)
    {
        $remaining = $this->min_order_for_free_delivery - $orderAmount;
        return max(0, $remaining);
    }
}

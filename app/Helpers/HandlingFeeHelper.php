<?php

namespace App\Helpers;

use App\Models\Setting;

class HandlingFeeHelper
{
    /**
     * Calculate handling fee based on order subtotal
     *
     * @param float $subtotal
     * @return array
     */
    public static function calculateHandlingFee($subtotal)
    {
        $amount = floatval($subtotal) ?: 0;
        $handlingFee = 0;
        
        // Get handling fee ranges from settings
        $handlingFeeRanges = Setting::where('variable', 'handling_fee_ranges')->value('value');
        if (!$handlingFeeRanges) {
                    // Default ranges matching the frontend formula
        $ranges = [
            ['min_amount' => 10, 'max_amount' => 3000, 'fee' => 7],
            ['min_amount' => 3000, 'max_amount' => 5000, 'fee' => 8],
            ['min_amount' => 5000, 'max_amount' => 10000, 'fee' => 9],
            ['min_amount' => 10000, 'max_amount' => 999999, 'fee' => 12]
        ];
        } else {
            $ranges = json_decode($handlingFeeRanges, true);
        }
        
        // Find the appropriate fee based on amount
        foreach ($ranges as $range) {
            if ($amount >= $range['min_amount'] && $amount < $range['max_amount']) {
                $handlingFee = $range['fee'];
                break;
            }
        }
        
        return [
            'baseFee' => $handlingFee,
            'total' => $handlingFee,
            'ranges' => $ranges
        ];
    }
    
    /**
     * Get handling fee settings
     *
     * @return array
     */
    public static function getHandlingFeeSettings()
    {
        $enabled = Setting::where('variable', 'handling_fee_enabled')->value('value') == '1';
        $ranges = Setting::where('variable', 'handling_fee_ranges')->value('value');
        
        if ($ranges) {
            $ranges = json_decode($ranges, true);
        } else {
            $ranges = [
                ['min_amount' => 10, 'max_amount' => 3000, 'fee' => 7],
                ['min_amount' => 3000, 'max_amount' => 5000, 'fee' => 8],
                ['min_amount' => 5000, 'max_amount' => 10000, 'fee' => 9],
                ['min_amount' => 10000, 'max_amount' => 999999, 'fee' => 12]
            ];
        }
        
        return [
            'enabled' => $enabled,
            'ranges' => $ranges
        ];
    }
} 
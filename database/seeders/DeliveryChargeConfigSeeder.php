<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DeliveryChargeConfig;

class DeliveryChargeConfigSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear existing data
        DeliveryChargeConfig::truncate();

        // 1. Default Blinkit Style Configuration
        DeliveryChargeConfig::create([
            'name' => 'Default Blinkit Style',
            'description' => 'Default delivery charge configuration with Blinkit-style pricing - range-wise charges with peak hours and weather surge',
            'calculation_method' => 'range_wise',
            'base_charge' => 20.00,
            'per_km_charge' => 5.00,
            'range_wise_charges' => [
                ['from_km' => 0, 'to_km' => 2, 'charge' => 20],
                ['from_km' => 2, 'to_km' => 5, 'charge' => 30],
                ['from_km' => 5, 'to_km' => 8, 'charge' => 40],
                ['from_km' => 8, 'to_km' => 10, 'charge' => 50],
                ['from_km' => 10, 'to_km' => 15, 'charge' => 60],
                ['from_km' => 15, 'to_km' => 999, 'charge' => 80]
            ],
            'min_order_for_free_delivery' => 500.00,
            'peak_hour_charges' => [
                ['start_time' => '18:00', 'end_time' => '21:00', 'charge' => 10],
                ['start_time' => '22:00', 'end_time' => '06:00', 'charge' => 15]
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 10],
                ['condition' => 'stormy', 'charge' => 15],
                ['condition' => 'flood', 'charge' => 25]
            ],
            'express_delivery_charge' => 25.00,
            'is_active' => true
        ]);

        // 2. Fixed Charge Configuration
        DeliveryChargeConfig::create([
            'name' => 'Fixed Charge Simple',
            'description' => 'Simple fixed delivery charge regardless of distance - good for small cities',
            'calculation_method' => 'fixed',
            'base_charge' => 30.00,
            'per_km_charge' => 0.00,
            'range_wise_charges' => [],
            'min_order_for_free_delivery' => 300.00,
            'peak_hour_charges' => [
                ['start_time' => '19:00', 'end_time' => '22:00', 'charge' => 5]
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 5]
            ],
            'express_delivery_charge' => 15.00,
            'is_active' => false
        ]);

        // 3. Per Kilometer Configuration
        DeliveryChargeConfig::create([
            'name' => 'Per Kilometer Pricing',
            'description' => 'Distance-based pricing with base charge plus per kilometer rate',
            'calculation_method' => 'per_km',
            'base_charge' => 15.00,
            'per_km_charge' => 8.00,
            'range_wise_charges' => [],
            'min_order_for_free_delivery' => 400.00,
            'peak_hour_charges' => [
                ['start_time' => '17:00', 'end_time' => '20:00', 'charge' => 8],
                ['start_time' => '21:00', 'end_time' => '05:00', 'charge' => 12]
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 8],
                ['condition' => 'stormy', 'charge' => 12]
            ],
            'express_delivery_charge' => 20.00,
            'is_active' => false
        ]);

        // 4. Premium Service Configuration
        DeliveryChargeConfig::create([
            'name' => 'Premium Service',
            'description' => 'Premium delivery service with higher charges and better service',
            'calculation_method' => 'range_wise',
            'base_charge' => 40.00,
            'per_km_charge' => 10.00,
            'range_wise_charges' => [
                ['from_km' => 0, 'to_km' => 3, 'charge' => 40],
                ['from_km' => 3, 'to_km' => 6, 'charge' => 60],
                ['from_km' => 6, 'to_km' => 10, 'charge' => 80],
                ['from_km' => 10, 'to_km' => 15, 'charge' => 100],
                ['from_km' => 15, 'to_km' => 999, 'charge' => 120]
            ],
            'min_order_for_free_delivery' => 800.00,
            'peak_hour_charges' => [
                ['start_time' => '18:00', 'end_time' => '22:00', 'charge' => 15],
                ['start_time' => '22:00', 'end_time' => '06:00', 'charge' => 20]
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 15],
                ['condition' => 'stormy', 'charge' => 25],
                ['condition' => 'flood', 'charge' => 35]
            ],
            'express_delivery_charge' => 35.00,
            'is_active' => false
        ]);

        // 5. Budget Friendly Configuration
        DeliveryChargeConfig::create([
            'name' => 'Budget Friendly',
            'description' => 'Affordable delivery charges for budget-conscious customers',
            'calculation_method' => 'range_wise',
            'base_charge' => 10.00,
            'per_km_charge' => 3.00,
            'range_wise_charges' => [
                ['from_km' => 0, 'to_km' => 3, 'charge' => 10],
                ['from_km' => 3, 'to_km' => 6, 'charge' => 15],
                ['from_km' => 6, 'to_km' => 10, 'charge' => 20],
                ['from_km' => 10, 'to_km' => 15, 'charge' => 25],
                ['from_km' => 15, 'to_km' => 999, 'charge' => 30]
            ],
            'min_order_for_free_delivery' => 200.00,
            'peak_hour_charges' => [
                ['start_time' => '19:00', 'end_time' => '21:00', 'charge' => 5]
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 5]
            ],
            'express_delivery_charge' => 15.00,
            'is_active' => false
        ]);

        // 6. Time-Based Configuration
        DeliveryChargeConfig::create([
            'name' => 'Time-Based Pricing',
            'description' => 'Delivery charges based on time of day and delivery speed',
            'calculation_method' => 'time_based',
            'base_charge' => 25.00,
            'per_km_charge' => 6.00,
            'range_wise_charges' => [],
            'min_order_for_free_delivery' => 600.00,
            'peak_hour_charges' => [
                ['start_time' => '07:00', 'end_time' => '09:00', 'charge' => 8],  // Morning rush
                ['start_time' => '12:00', 'end_time' => '14:00', 'charge' => 5],  // Lunch time
                ['start_time' => '17:00', 'end_time' => '19:00', 'charge' => 10], // Evening rush
                ['start_time' => '21:00', 'end_time' => '06:00', 'charge' => 15]  // Late night
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 8],
                ['condition' => 'stormy', 'charge' => 12],
                ['condition' => 'flood', 'charge' => 20]
            ],
            'express_delivery_charge' => 30.00,
            'is_active' => false
        ]);

        // 7. Metro City Configuration
        DeliveryChargeConfig::create([
            'name' => 'Metro City Premium',
            'description' => 'Premium delivery charges for metro cities with high traffic and demand',
            'calculation_method' => 'range_wise',
            'base_charge' => 35.00,
            'per_km_charge' => 12.00,
            'range_wise_charges' => [
                ['from_km' => 0, 'to_km' => 2, 'charge' => 35],
                ['from_km' => 2, 'to_km' => 4, 'charge' => 50],
                ['from_km' => 4, 'to_km' => 6, 'charge' => 65],
                ['from_km' => 6, 'to_km' => 8, 'charge' => 80],
                ['from_km' => 8, 'to_km' => 10, 'charge' => 95],
                ['from_km' => 10, 'to_km' => 999, 'charge' => 110]
            ],
            'min_order_for_free_delivery' => 1000.00,
            'peak_hour_charges' => [
                ['start_time' => '08:00', 'end_time' => '10:00', 'charge' => 12], // Morning rush
                ['start_time' => '17:00', 'end_time' => '20:00', 'charge' => 15], // Evening rush
                ['start_time' => '22:00', 'end_time' => '06:00', 'charge' => 20]  // Late night
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 12],
                ['condition' => 'stormy', 'charge' => 18],
                ['condition' => 'flood', 'charge' => 25]
            ],
            'express_delivery_charge' => 40.00,
            'is_active' => false
        ]);

        // 8. Rural Area Configuration
        DeliveryChargeConfig::create([
            'name' => 'Rural Area Basic',
            'description' => 'Basic delivery charges for rural areas with longer distances',
            'calculation_method' => 'per_km',
            'base_charge' => 20.00,
            'per_km_charge' => 15.00,
            'range_wise_charges' => [],
            'min_order_for_free_delivery' => 800.00,
            'peak_hour_charges' => [
                ['start_time' => '18:00', 'end_time' => '20:00', 'charge' => 10]
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 15],
                ['condition' => 'stormy', 'charge' => 25]
            ],
            'express_delivery_charge' => 50.00,
            'is_active' => false
        ]);

        // 9. Weekend Special Configuration
        DeliveryChargeConfig::create([
            'name' => 'Weekend Special',
            'description' => 'Special weekend delivery charges with different pricing structure',
            'calculation_method' => 'range_wise',
            'base_charge' => 30.00,
            'per_km_charge' => 7.00,
            'range_wise_charges' => [
                ['from_km' => 0, 'to_km' => 3, 'charge' => 30],
                ['from_km' => 3, 'to_km' => 6, 'charge' => 45],
                ['from_km' => 6, 'to_km' => 10, 'charge' => 60],
                ['from_km' => 10, 'to_km' => 999, 'charge' => 75]
            ],
            'min_order_for_free_delivery' => 600.00,
            'peak_hour_charges' => [
                ['start_time' => '10:00', 'end_time' => '14:00', 'charge' => 8],  // Weekend lunch
                ['start_time' => '16:00', 'end_time' => '20:00', 'charge' => 12], // Weekend evening
                ['start_time' => '21:00', 'end_time' => '06:00', 'charge' => 18]  // Weekend late night
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 10],
                ['condition' => 'stormy', 'charge' => 15]
            ],
            'express_delivery_charge' => 35.00,
            'is_active' => false
        ]);

        // 10. Emergency Delivery Configuration
        DeliveryChargeConfig::create([
            'name' => 'Emergency Delivery',
            'description' => 'Emergency delivery service with premium charges for urgent orders',
            'calculation_method' => 'fixed',
            'base_charge' => 100.00,
            'per_km_charge' => 20.00,
            'range_wise_charges' => [],
            'min_order_for_free_delivery' => 2000.00,
            'peak_hour_charges' => [
                ['start_time' => '00:00', 'end_time' => '23:59', 'charge' => 25] // Always peak for emergency
            ],
            'weather_surge_charges' => [
                ['condition' => 'rainy', 'charge' => 20],
                ['condition' => 'stormy', 'charge' => 30],
                ['condition' => 'flood', 'charge' => 50]
            ],
            'express_delivery_charge' => 75.00,
            'is_active' => false
        ]);

        $this->command->info('✅ DeliveryChargeConfig table seeded with 10 different configurations!');
        $this->command->info('📋 Available configurations:');
        $this->command->info('   1. Default Blinkit Style (Active)');
        $this->command->info('   2. Fixed Charge Simple');
        $this->command->info('   3. Per Kilometer Pricing');
        $this->command->info('   4. Premium Service');
        $this->command->info('   5. Budget Friendly');
        $this->command->info('   6. Time-Based Pricing');
        $this->command->info('   7. Metro City Premium');
        $this->command->info('   8. Rural Area Basic');
        $this->command->info('   9. Weekend Special');
        $this->command->info('   10. Emergency Delivery');
    }
}

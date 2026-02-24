<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DeliveryBoyGig;
use App\Models\City;
use Carbon\Carbon;

class DeliveryBoyGigsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // First, let's create Mumbai city if it doesn't exist
        $mumbai = City::firstOrCreate(
            ['name' => 'Mumbai'],
            [
                'name' => 'Mumbai', 
                'zone' => 'West',
                'state' => 'Maharashtra',
                'formatted_address' => 'Mumbai, Maharashtra, India',
                'latitude' => '19.0760',
                'longitude' => '72.8777',
                'min_amount_for_free_delivery' => '200',
                'delivery_charge_method' => 'fixed',
                'fixed_charge' => 20,
                'per_km_charge' => 5,
                'time_to_travel' => 30,
                'geolocation_type' => 'radius',
                'radius' => '10',
                'max_deliverable_distance' => 15
            ]
        );

        // Create gigs data based on the images
        $gigsData = [
            // Breakfast Gigs (6:00 AM - 12:00 PM)
            [
                'city_id' => $mumbai->id,
                'start_time' => '06:00',
                'end_time' => '07:00',
                'gig_type' => 'breakfast',
                'min_rate' => 90,
                'max_rate' => 120,
                'bonus_rate' => 5,
                'max_delivery_boys' => 5,
                'current_bookings' => 2,
                'is_featured' => true,
                'status' => 1,
                'description' => 'Morning delivery rush - High demand period',
                'requirements' => 'Valid license required'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '07:00',
                'end_time' => '08:00',
                'gig_type' => 'breakfast',
                'min_rate' => 50,
                'max_rate' => 70,
                'bonus_rate' => 5,
                'max_delivery_boys' => 8,
                'current_bookings' => 3,
                'is_featured' => false,
                'status' => 1,
                'description' => 'Peak breakfast hours',
                'requirements' => 'Experience preferred'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '08:00',
                'end_time' => '09:00',
                'gig_type' => 'breakfast',
                'min_rate' => 50,
                'max_rate' => 70,
                'bonus_rate' => 5,
                'max_delivery_boys' => 6,
                'current_bookings' => 1,
                'is_featured' => false,
                'status' => 1,
                'description' => 'Late breakfast deliveries',
                'requirements' => 'Reliable vehicle'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '09:00',
                'end_time' => '10:00',
                'gig_type' => 'breakfast',
                'min_rate' => 50,
                'max_rate' => 70,
                'bonus_rate' => 0,
                'max_delivery_boys' => 4,
                'current_bookings' => 0,
                'is_featured' => false,
                'status' => 1,
                'description' => 'Extended breakfast service',
                'requirements' => 'Good communication skills'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '10:00',
                'end_time' => '12:00',
                'gig_type' => 'breakfast',
                'min_rate' => 55,
                'max_rate' => 75,
                'bonus_rate' => 0,
                'max_delivery_boys' => 3,
                'current_bookings' => 1,
                'is_featured' => false,
                'status' => 1,
                'description' => 'Late morning deliveries',
                'requirements' => 'Flexible schedule'
            ],

            // Lunch Gigs (12:00 PM - 3:00 PM)
            [
                'city_id' => $mumbai->id,
                'start_time' => '12:00',
                'end_time' => '13:00',
                'gig_type' => 'lunch',
                'min_rate' => 75,
                'max_rate' => 100,
                'bonus_rate' => 0,
                'max_delivery_boys' => 5,
                'current_bookings' => 2,
                'is_featured' => true,
                'status' => 1,
                'description' => 'Peak lunch hour - High demand',
                'requirements' => 'Fast delivery skills'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '13:00',
                'end_time' => '15:00',
                'gig_type' => 'lunch',
                'min_rate' => 80,
                'max_rate' => 105,
                'bonus_rate' => 5,
                'max_delivery_boys' => 4,
                'current_bookings' => 3,
                'is_featured' => true,
                'status' => 1,
                'description' => 'Extended lunch service',
                'requirements' => 'Customer service focus'
            ],

            // Evening Gigs (3:00 PM - 7:00 PM)
            [
                'city_id' => $mumbai->id,
                'start_time' => '15:00',
                'end_time' => '17:00',
                'gig_type' => 'dinner',
                'min_rate' => 70,
                'max_rate' => 90,
                'bonus_rate' => 0,
                'max_delivery_boys' => 6,
                'current_bookings' => 1,
                'is_featured' => false,
                'status' => 1,
                'description' => 'Afternoon deliveries',
                'requirements' => 'Reliable transportation'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '17:00',
                'end_time' => '18:00',
                'gig_type' => 'dinner',
                'min_rate' => 65,
                'max_rate' => 85,
                'bonus_rate' => 0,
                'max_delivery_boys' => 5,
                'current_bookings' => 2,
                'is_featured' => false,
                'status' => 1,
                'description' => 'Evening rush hour',
                'requirements' => 'Traffic navigation skills'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '18:00',
                'end_time' => '19:00',
                'gig_type' => 'dinner',
                'min_rate' => 60,
                'max_rate' => 80,
                'bonus_rate' => 0,
                'max_delivery_boys' => 4,
                'current_bookings' => 1,
                'is_featured' => false,
                'status' => 1,
                'description' => 'Late evening deliveries',
                'requirements' => 'Safe driving practices'
            ],

            // Dinner Gigs (7:00 PM - 12:00 AM)
            [
                'city_id' => $mumbai->id,
                'start_time' => '19:00',
                'end_time' => '21:00',
                'gig_type' => 'dinner',
                'min_rate' => 80,
                'max_rate' => 105,
                'bonus_rate' => 5,
                'max_delivery_boys' => 6,
                'current_bookings' => 4,
                'is_featured' => true,
                'status' => 1,
                'description' => 'Peak dinner time - Premium rates',
                'requirements' => 'Excellent customer service'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '21:00',
                'end_time' => '22:00',
                'gig_type' => 'dinner',
                'min_rate' => 70,
                'max_rate' => 100,
                'bonus_rate' => 0,
                'max_delivery_boys' => 5,
                'current_bookings' => 2,
                'is_featured' => false,
                'status' => 1,
                'description' => 'Late dinner deliveries',
                'requirements' => 'Night driving experience'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '22:00',
                'end_time' => '23:00',
                'gig_type' => 'dinner',
                'min_rate' => 70,
                'max_rate' => 100,
                'bonus_rate' => 0,
                'max_delivery_boys' => 3,
                'current_bookings' => 1,
                'is_featured' => false,
                'status' => 1,
                'description' => 'Extended dinner service',
                'requirements' => 'Flexible availability'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '23:00',
                'end_time' => '00:00',
                'gig_type' => 'dinner',
                'min_rate' => 85,
                'max_rate' => 110,
                'bonus_rate' => 10,
                'max_delivery_boys' => 2,
                'current_bookings' => 1,
                'is_featured' => true,
                'status' => 1,
                'description' => 'Late night premium service',
                'requirements' => '24/7 availability'
            ],

            // Late Night Gigs (12:00 AM - 6:00 AM)
            [
                'city_id' => $mumbai->id,
                'start_time' => '00:00',
                'end_time' => '01:00',
                'gig_type' => 'late_night',
                'min_rate' => 85,
                'max_rate' => 120,
                'bonus_rate' => 25,
                'max_delivery_boys' => 3,
                'current_bookings' => 2,
                'is_featured' => true,
                'status' => 1,
                'description' => 'Midnight delivery service - High bonus',
                'requirements' => 'Night shift experience'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '01:00',
                'end_time' => '02:00',
                'gig_type' => 'late_night',
                'min_rate' => 85,
                'max_rate' => 120,
                'bonus_rate' => 25,
                'max_delivery_boys' => 2,
                'current_bookings' => 1,
                'is_featured' => false,
                'status' => 1,
                'description' => 'Early morning deliveries',
                'requirements' => 'Reliable night service'
            ],
            [
                'city_id' => $mumbai->id,
                'start_time' => '02:00',
                'end_time' => '03:00',
                'gig_type' => 'late_night',
                'min_rate' => 90,
                'max_rate' => 120,
                'bonus_rate' => 30,
                'max_delivery_boys' => 2,
                'current_bookings' => 1,
                'is_featured' => true,
                'status' => 1,
                'description' => 'Premium late night service - Maximum bonus',
                'requirements' => 'Emergency delivery skills'
            ]
        ];

        // Insert gigs into database
        foreach ($gigsData as $gigData) {
            DeliveryBoyGig::create($gigData);
        }

        $this->command->info('Successfully created ' . count($gigsData) . ' delivery boy gigs!');
    }
}
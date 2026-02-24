<?php

namespace Database\Seeders;

use App\Models\PriceHikeRule;
use Illuminate\Database\Seeder;

class PriceHikeRuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Clear existing rules (optional - comment out if you want to keep existing data)
        // PriceHikeRule::truncate();

        $rules = [
            [
                'min_price' => 0,
                'max_price' => 100,
                'hike_amount' => 5,
                'is_enabled' => 1,
                'apply_to_grocery' => 1, // Apply to grocery products
                'sort_order' => 1,
            ],
            [
                'min_price' => 101,
                'max_price' => 300,
                'hike_amount' => 10,
                'is_enabled' => 1,
                'apply_to_grocery' => 1,
                'sort_order' => 2,
            ],
            [
                'min_price' => 301,
                'max_price' => 600,
                'hike_amount' => 20,
                'is_enabled' => 1,
                'apply_to_grocery' => 1,
                'sort_order' => 3,
            ],
            [
                'min_price' => 601,
                'max_price' => 1000,
                'hike_amount' => 30,
                'is_enabled' => 1,
                'apply_to_grocery' => 1,
                'sort_order' => 4,
            ],
            [
                'min_price' => 1001,
                'max_price' => 2000,
                'hike_amount' => 50,
                'is_enabled' => 1,
                'apply_to_grocery' => 1,
                'sort_order' => 5,
            ],
            [
                'min_price' => 2001,
                'max_price' => 5000,
                'hike_amount' => 100,
                'is_enabled' => 1,
                'apply_to_grocery' => 1,
                'sort_order' => 6,
            ],
            [
                'min_price' => 5001,
                'max_price' => 10000,
                'hike_amount' => 200,
                'is_enabled' => 1,
                'apply_to_grocery' => 1,
                'sort_order' => 7,
            ],
            [
                'min_price' => 0,
                'max_price' => 200,
                'hike_amount' => 8,
                'is_enabled' => 1,
                'apply_to_grocery' => 0, // Apply to non-grocery products only
                'sort_order' => 1,
            ],
            [
                'min_price' => 201,
                'max_price' => 500,
                'hike_amount' => 15,
                'is_enabled' => 1,
                'apply_to_grocery' => 0,
                'sort_order' => 2,
            ],
            [
                'min_price' => 501,
                'max_price' => 1000,
                'hike_amount' => 25,
                'is_enabled' => 1,
                'apply_to_grocery' => 0,
                'sort_order' => 3,
            ],
            [
                'min_price' => 1001,
                'max_price' => 5000,
                'hike_amount' => 75,
                'is_enabled' => 1,
                'apply_to_grocery' => 0,
                'sort_order' => 4,
            ],
        ];

        foreach ($rules as $rule) {
            PriceHikeRule::create($rule);
        }

        $this->command->info('Price hike rules seeded successfully!');
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeliveryBoyCashLimitSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Check if setting already exists
        $exists = DB::table('settings')
            ->where('variable', 'delivery_boy_cash_limit')
            ->exists();

        if (!$exists) {
            DB::table('settings')->insert([
                'variable' => 'delivery_boy_cash_limit',
                'value' => '2000'
            ]);

            $this->command->info('Delivery boy cash limit setting created successfully with default value 2000.');
        } else {
            $this->command->info('Delivery boy cash limit setting already exists.');
        }
    }
}


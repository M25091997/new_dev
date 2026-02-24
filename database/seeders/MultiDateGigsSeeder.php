<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DeliveryBoyGig;
use App\Models\City;
use Carbon\Carbon;

class MultiDateGigsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Get Muzaffarpur city
        $muzaffarpur = City::where('name', 'Muzaffarpur')->first();
        
        if (!$muzaffarpur) {
            $this->command->error('Muzaffarpur city not found!');
            return;
        }

        // Get Mumbai gigs as template
        $mumbaiGigs = DeliveryBoyGig::where('city_id', 19)->get();
        
        if ($mumbaiGigs->isEmpty()) {
            $this->command->error('No Mumbai gigs found to copy!');
            return;
        }

        // Create gigs for next 7 days
        for ($i = 0; $i < 7; $i++) {
            $targetDate = Carbon::today()->addDays($i);
            
            foreach ($mumbaiGigs as $gig) {
                $newGig = $gig->replicate();
                $newGig->city_id = $muzaffarpur->id;
                $newGig->gig_date = $targetDate;
                $newGig->save();
            }
        }

        $this->command->info('Successfully created gigs for next 7 days for Muzaffarpur!');
    }
}

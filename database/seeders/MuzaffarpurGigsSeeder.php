<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DeliveryBoyGig;
use App\Models\City;
use Carbon\Carbon;

class MuzaffarpurGigsSeeder extends Seeder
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

        // Copy gigs to Muzaffarpur
        foreach ($mumbaiGigs as $gig) {
            $newGig = $gig->replicate();
            $newGig->city_id = $muzaffarpur->id;
            $newGig->save();
        }

        $this->command->info('Successfully created ' . $mumbaiGigs->count() . ' gigs for Muzaffarpur!');
    }
}

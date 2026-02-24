<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddHandlingFeeSettings extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add handling fee settings to settings table
        DB::table('settings')->insert([
            [
                'variable' => 'handling_fee_ranges',
                'value' => json_encode([
                    ['min_amount' => 10, 'max_amount' => 3000, 'fee' => 7],
                    ['min_amount' => 3000, 'max_amount' => 5000, 'fee' => 8],
                    ['min_amount' => 5000, 'max_amount' => 10000, 'fee' => 9],
                    ['min_amount' => 10000, 'max_amount' => 999999, 'fee' => 12]
                ]),
            ]
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('settings')->whereIn('variable', ['handling_fee_ranges'])->delete();
    }
} 
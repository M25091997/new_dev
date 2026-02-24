<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddSmallCartChargeSettings extends Migration
{
    /**
     * Run the migrations.
     * Small cart charge: applied when order subtotal is below threshold.
     *
     * @return void
     */
    public function up()
    {
        DB::table('settings')->insert([
            [
                'variable' => 'small_cart_charge_amount',
                'value' => '7',
            ],
            [
                'variable' => 'small_cart_charge_threshold',
                'value' => '99',
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::table('settings')->whereIn('variable', [
            'small_cart_charge_amount',
            'small_cart_charge_threshold',
        ])->delete();
    }
}

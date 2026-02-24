<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddOtpSettingsForHighValueOrders extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add OTP settings for high value orders
        DB::table('settings')->insert([
            [
                'variable' => 'require_otp_for_high_value_orders',
                'value' => '1',
            ],
            [
                'variable' => 'high_value_order_amount',
                'value' => '10000',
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
        DB::table('settings')->whereIn('variable', [
            'require_otp_for_high_value_orders',
            'high_value_order_amount'
        ])->delete();
    }
}


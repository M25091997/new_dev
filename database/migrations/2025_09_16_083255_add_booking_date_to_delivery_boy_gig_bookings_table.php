<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('delivery_boy_gig_bookings', function (Blueprint $table) {
            $table->date('booking_date')->after('delivery_boy_id')->comment('Date when the gig is scheduled to be performed');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('delivery_boy_gig_bookings', function (Blueprint $table) {
            $table->dropColumn('booking_date');
        });
    }
};
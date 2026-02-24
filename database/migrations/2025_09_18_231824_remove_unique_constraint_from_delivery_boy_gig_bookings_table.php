<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RemoveUniqueConstraintFromDeliveryBoyGigBookingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('delivery_boy_gig_bookings', function (Blueprint $table) {
            // Remove the unique constraint on gig_id and delivery_boy_id
            $table->dropUnique(['gig_id', 'delivery_boy_id']);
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
            // Add back the unique constraint on gig_id and delivery_boy_id
            $table->unique(['gig_id', 'delivery_boy_id']);
        });
    }
}

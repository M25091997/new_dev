<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDeliveryBoyTripsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('delivery_boy_trips', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('Primary key');
            $table->unsignedBigInteger('delivery_boy_id')->comment('Owner delivery boy ID');
            $table->unsignedBigInteger('order_id')->nullable()->comment('Primary order associated with this trip');
            $table->string('parent_order_reference', 50)->nullable()->comment('Parent order reference for multi order trips');
            $table->string('trip_reference', 50)->nullable()->comment('Human readable identifier shown in app');
            $table->string('trip_type', 30)->default('single')->comment('Trip classification like single, multi_order, dispute');
            $table->date('service_date')->comment('Calendar date used for grouping in history views');
            $table->decimal('total_earning', 10, 2)->default(0)->comment('Total payout credited for the trip');
            $table->decimal('order_pay', 10, 2)->default(0)->comment('Base order payout component');
            $table->decimal('surge_pay', 10, 2)->default(0)->comment('Additional surge or incentive payout');
            $table->decimal('other_earning', 10, 2)->default(0)->comment('Any other adjustments that affect earning totals');
            $table->decimal('cash_collected', 10, 2)->default(0)->comment('Cash amount collected from customer if COD');
            $table->decimal('distance_pickup_km', 8, 2)->nullable()->comment('Distance in KM travelled to reach pickup point');
            $table->decimal('distance_drop_km', 8, 2)->nullable()->comment('Distance in KM travelled from pickup to drop');
            $table->decimal('total_distance_km', 8, 2)->nullable()->comment('Total KM covered during trip');
            $table->timestamp('started_at')->nullable()->comment('Timestamp when delivery boy accepted the trip');
            $table->timestamp('picked_at')->nullable()->comment('Timestamp when the order was picked from seller');
            $table->timestamp('delivered_at')->nullable()->comment('Timestamp when the order was delivered/completed');
            $table->json('metadata')->nullable()->comment('Flexible payload storing pickup/drop or UI specific data');
            $table->string('status', 30)->default('completed')->comment('Trip lifecycle status');
            $table->timestamp('created_at')->nullable()->comment('Record creation timestamp');
            $table->timestamp('updated_at')->nullable()->comment('Record last update timestamp');

            $table->index(['delivery_boy_id', 'service_date'], 'delivery_boy_trips_service_date_idx');
            $table->index(['order_id'], 'delivery_boy_trips_order_idx');
            $table->index(['trip_type', 'status'], 'delivery_boy_trips_type_status_idx');
            $table->foreign('delivery_boy_id')->references('id')->on('delivery_boys')->onDelete('cascade');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('set null');
            $table->index(['parent_order_reference'], 'delivery_boy_trips_parent_ref_idx');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('delivery_boy_trips');
    }
}

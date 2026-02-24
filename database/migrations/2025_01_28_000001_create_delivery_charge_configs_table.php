<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDeliveryChargeConfigsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('delivery_charge_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('calculation_method', ['fixed', 'per_km', 'range_wise', 'time_based'])->default('range_wise');
            $table->decimal('base_charge', 10, 2)->default(0.00);
            $table->decimal('per_km_charge', 10, 2)->default(0.00);
            $table->json('range_wise_charges')->nullable();
            $table->decimal('min_order_for_free_delivery', 10, 2)->default(0.00);
            $table->json('peak_hour_charges')->nullable();
            $table->json('weather_surge_charges')->nullable();
            $table->decimal('express_delivery_charge', 10, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('delivery_charge_configs');
    }
}

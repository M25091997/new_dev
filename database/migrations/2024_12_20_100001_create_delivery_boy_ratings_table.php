<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDeliveryBoyRatingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('delivery_boy_ratings', function (Blueprint $table) {
            $table->id();
            $table->integer('delivery_boy_id');
            $table->integer('user_id');
            $table->integer('order_id')->nullable();
            $table->tinyInteger('rate');
            $table->text('review')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            // Make the combination of delivery_boy_id and user_id unique
            $table->unique(['delivery_boy_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('delivery_boy_ratings');
    }
}

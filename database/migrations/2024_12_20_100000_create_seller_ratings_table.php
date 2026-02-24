<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSellerRatingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('seller_ratings', function (Blueprint $table) {
            $table->id();
            $table->integer('seller_id');
            $table->integer('delivery_boy_id');
            $table->integer('order_id')->nullable();
            $table->tinyInteger('rate');
            $table->text('review')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            // Make the combination of seller_id and delivery_boy_id unique
            $table->unique(['seller_id', 'delivery_boy_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('seller_ratings');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCustomerRatingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('customer_ratings', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('delivery_boy_id');
            $table->integer('order_id');
            $table->tinyInteger('rate');
            $table->text('review')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();

            // Make the combination of delivery_boy_id, user_id, and order_id unique
            // So delivery boy can rate customer only once per order
            $table->unique(['delivery_boy_id', 'user_id', 'order_id']);
            
            // Add indexes for better query performance
            $table->index('user_id');
            $table->index('delivery_boy_id');
            $table->index('order_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('customer_ratings');
    }
}

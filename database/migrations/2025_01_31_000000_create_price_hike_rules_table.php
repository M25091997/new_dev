<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePriceHikeRulesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('price_hike_rules', function (Blueprint $table) {
            $table->id();
            $table->decimal('min_price', 10, 2)->comment('Minimum discounted_price for this rule');
            $table->decimal('max_price', 10, 2)->comment('Maximum discounted_price for this rule');
            $table->decimal('hike_amount', 10, 2)->comment('Amount to add to discounted_price');
            $table->tinyInteger('is_enabled')->default(1)->comment('1=Enabled, 0=Disabled');
            $table->tinyInteger('apply_to_grocery')->default(1)->comment('1=Apply to grocery products, 0=Exclude grocery products');
            $table->integer('sort_order')->default(0)->comment('Order for rule evaluation');
            $table->timestamps();

            // Add indexes for better query performance
            $table->index(['is_enabled', 'min_price', 'max_price']);
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('price_hike_rules');
    }
}

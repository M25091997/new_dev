<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSmallCartChargeToOrdersAndOrderItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->float('small_cart_charge')->default(0)->after('handling_fee');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->float('small_cart_charge')->default(0)->after('handling_fee');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('small_cart_charge');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('small_cart_charge');
        });
    }
}


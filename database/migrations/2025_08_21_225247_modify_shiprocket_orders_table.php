<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ModifyShiprocketOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('shiprocket_orders', function (Blueprint $table) {
            // Make shiprocket_order_id nullable and remove unique constraint
            $table->string('shiprocket_order_id')->nullable()->change();
            $table->dropUnique(['shiprocket_order_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('shiprocket_orders', function (Blueprint $table) {
            // Restore unique constraint and make not nullable
            $table->string('shiprocket_order_id')->nullable(false)->change();
            $table->unique('shiprocket_order_id');
        });
    }
}

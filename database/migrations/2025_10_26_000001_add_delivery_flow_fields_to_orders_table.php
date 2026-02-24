<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDeliveryFlowFieldsToOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('seller_pickup_otp', 6)->nullable()->after('otp');
            $table->string('delivery_status')->nullable()->after('active_status')->comment('assigned, reached_seller, picked_up, reached_customer, delivered');
            $table->json('defect_images')->nullable()->after('delivery_status');
            $table->text('defect_notes')->nullable()->after('defect_images');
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
            $table->dropColumn(['seller_pickup_otp', 'delivery_status', 'defect_images', 'defect_notes']);
        });
    }
}


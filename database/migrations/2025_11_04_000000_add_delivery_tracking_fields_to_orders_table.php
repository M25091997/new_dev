<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDeliveryTrackingFieldsToOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            // Timestamp when delivery boy was assigned to order
            $table->timestamp('delivery_boy_assigned_at')->nullable()->after('delivery_boy_id')
                ->comment('Time when delivery boy was assigned');
            
            // Timestamp when order was picked up from seller
            $table->timestamp('order_picked_at')->nullable()->after('delivery_boy_assigned_at')
                ->comment('Time when order was picked up from seller');
            
            // Timestamp when delivery was completed
            $table->timestamp('delivery_completed_at')->nullable()->after('order_picked_at')
                ->comment('Time when delivery was completed');
            
            // Total distance covered by delivery boy for this order (in km)
            $table->decimal('total_distance_covered', 8, 2)->nullable()->after('delivery_completed_at')
                ->comment('Total distance covered in kilometers');
            
            // Delivery duration in minutes (auto-calculated)
            $table->integer('delivery_duration_minutes')->nullable()->after('total_distance_covered')
                ->comment('Total delivery duration in minutes');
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
            $table->dropColumn([
                'delivery_boy_assigned_at',
                'order_picked_at',
                'delivery_completed_at',
                'total_distance_covered',
                'delivery_duration_minutes'
            ]);
        });
    }
}


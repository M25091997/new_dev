<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shiprocket_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id'); // Reference to orders table
            $table->string('shiprocket_order_id')->unique(); // Shiprocket's order ID
            $table->string('shiprocket_shipment_id')->nullable(); // Shiprocket's shipment ID
            $table->string('awb_code')->nullable(); // Airway Bill Number
            $table->string('courier_name')->nullable(); // Courier company name
            $table->string('courier_id')->nullable(); // Courier company ID
            $table->decimal('shipping_cost', 10, 2)->nullable(); // Shipping cost
            $table->string('pickup_location')->nullable(); // Pickup location
            $table->string('status')->default('pending'); // Order status in Shiprocket
            $table->text('order_data')->nullable(); // Complete JSON response from Shiprocket
            $table->text('tracking_data')->nullable(); // Tracking information
            $table->timestamp('shiprocket_created_at')->nullable(); // When created in Shiprocket
            $table->timestamp('shiprocket_updated_at')->nullable(); // When updated in Shiprocket
            $table->timestamps();

            // Foreign key constraint
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            
            // Indexes for better performance
            $table->index('shiprocket_order_id');
            $table->index('shiprocket_shipment_id');
            $table->index('awb_code');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shiprocket_orders');
    }
};

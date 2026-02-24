<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDeliveryBoyGigBookingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('delivery_boy_gig_bookings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('gig_id');
            $table->unsignedBigInteger('delivery_boy_id');
            $table->enum('status', ['booked', 'confirmed', 'completed', 'cancelled'])->default('booked');
            $table->decimal('earned_amount', 10, 2)->default(0.00);
            $table->decimal('bonus_amount', 10, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->timestamp('booked_at');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('gig_id')->references('id')->on('delivery_boy_gigs')->onDelete('cascade');
            $table->foreign('delivery_boy_id')->references('id')->on('delivery_boys')->onDelete('cascade');

            // Unique constraint to prevent duplicate bookings
            $table->unique(['gig_id', 'delivery_boy_id']);

            // Indexes for better performance
            $table->index(['gig_id', 'status']);
            $table->index(['delivery_boy_id', 'status']);
            $table->index(['status', 'booked_at']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('delivery_boy_gig_bookings');
    }
}
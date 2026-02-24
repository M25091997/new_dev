<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDeliveryBoyGigsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('delivery_boy_gigs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->date('gig_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('gig_type', ['breakfast', 'lunch', 'dinner', 'late_night'])->default('lunch');
            $table->decimal('min_rate', 10, 2)->default(0.00);
            $table->decimal('max_rate', 10, 2)->default(0.00);
            $table->decimal('bonus_rate', 10, 2)->default(0.00);
            $table->integer('max_delivery_boys')->default(10);
            $table->integer('current_bookings')->default(0);
            $table->enum('status', ['active', 'inactive', 'completed', 'cancelled'])->default('active');
            $table->boolean('is_featured')->default(false);
            $table->text('description')->nullable();
            $table->text('requirements')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Foreign key constraints
            $table->foreign('city_id')->references('id')->on('cities')->onDelete('set null');

            // Indexes for better performance
            $table->index(['city_id', 'gig_date']);
            $table->index(['gig_type', 'gig_date']);
            $table->index(['status', 'gig_date']);
            $table->index(['is_featured', 'gig_date']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('delivery_boy_gigs');
    }
}
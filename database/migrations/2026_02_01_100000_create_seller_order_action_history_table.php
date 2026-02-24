<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Records seller accept/reject/modified actions on orders for admin history and penalty (3 rejects/day = 5% deduction).
     */
    public function up(): void
    {
        Schema::create('seller_order_action_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('seller_id');
            $table->unsignedBigInteger('order_id');
            $table->string('action', 20)->comment('accept, reject, modified');
            $table->decimal('order_amount', 12, 2)->default(0)->comment('Order final_total at time of action');
            $table->text('reason')->nullable()->comment('Reject reason or modification summary');
            $table->boolean('penalty_applied')->default(0);
            $table->decimal('penalty_amount', 12, 2)->nullable()->comment('5% of order amount if part of 3-reject penalty');
            $table->timestamps();

            $table->index(['seller_id', 'created_at']);
            $table->index('action');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seller_order_action_history');
    }
};

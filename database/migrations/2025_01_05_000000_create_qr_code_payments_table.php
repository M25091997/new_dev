<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateQrCodePaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('qr_code_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('qr_id')->unique(); // Razorpay QR Code ID
            $table->string('payment_id')->nullable(); // Razorpay Payment ID (from webhook)
            $table->decimal('amount', 10, 2); // QR code amount
            $table->string('status')->default('pending'); // pending, paid, failed, expired
            $table->string('payment_status')->nullable(); // captured, authorized, failed, etc.
            $table->text('qr_data')->nullable(); // Store full QR code data as JSON
            $table->text('payment_data')->nullable(); // Store full payment data as JSON (from webhook)
            $table->timestamp('qr_created_at')->nullable();
            $table->timestamp('qr_closed_at')->nullable();
            $table->timestamp('payment_received_at')->nullable(); // When payment was received
            $table->timestamps();
            
            // Indexes
            $table->index('order_id');
            $table->index('qr_id');
            $table->index('payment_id');
            $table->index('status');
            $table->index('payment_status');
            
            // Foreign key constraint
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('qr_code_payments');
    }
}


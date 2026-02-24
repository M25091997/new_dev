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
        Schema::create('order_modifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->comment('Referenced order that is being modified');
            $table->unsignedBigInteger('seller_id')->comment('Seller responsible for proposing the modification');
            $table->string('status', 40)->default('pending_customer_review')->comment('Workflow status: pending_customer_review, accepted, rejected, cancelled');
            $table->string('submitted_by', 40)->default('seller')->comment('Who initiated the modification (seller, admin, automation)');
            $table->text('summary')->nullable()->comment('Short overview that can be shown to the customer');
            $table->text('seller_note')->nullable()->comment('Optional note entered by the seller explaining the change');
            $table->decimal('original_items_total', 15, 2)->default(0)->comment('Total amount for the seller\'s items before modification');
            $table->decimal('adjusted_items_total', 15, 2)->default(0)->comment('Proposed new total for the seller\'s items after modification');
            $table->decimal('original_delivery_charge', 15, 2)->default(0)->comment('Delivery charge considered before modification');
            $table->decimal('adjusted_delivery_charge', 15, 2)->default(0)->comment('Proposed delivery charge after modification');
            $table->decimal('adjustment_amount', 15, 2)->default(0)->comment('Net difference between adjusted and original totals (negative => refund to customer)');
            $table->string('currency', 8)->default('INR')->comment('Currency identifier for amounts in this record');
            $table->timestamp('submitted_at')->nullable()->comment('Timestamp when the modification was submitted');
            $table->timestamp('reviewed_at')->nullable()->comment('Timestamp when the modification was accepted/rejected');
            $table->timestamp('customer_acknowledged_at')->nullable()->comment('Timestamp when the customer viewed/acknowledged the change');
            $table->json('metadata')->nullable()->comment('Extensible JSON for storing future workflow data (e.g. admin approvals)');
            $table->timestamps();

            $table->index(['order_id', 'seller_id'], 'order_modifications_order_seller_index');
            $table->index('status', 'order_modifications_status_index');
        });

        Schema::create('order_modification_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_modification_id')->comment('Parent modification reference');
            $table->unsignedBigInteger('order_item_id')->comment('Original order item affected by this change');
            $table->string('action', 40)->comment('Action requested: remove, mark_unavailable, quantity_update, replace');
            $table->decimal('previous_quantity', 12, 3)->default(0)->comment('Quantity before modification');
            $table->decimal('new_quantity', 12, 3)->default(0)->comment('Proposed quantity after modification');
            $table->decimal('previous_subtotal', 15, 2)->default(0)->comment('Item subtotal before modification');
            $table->decimal('new_subtotal', 15, 2)->default(0)->comment('Item subtotal after modification');
            $table->json('product_snapshot')->nullable()->comment('Snapshot of product/variant info when modification was created');
            $table->text('reason')->nullable()->comment('Seller provided reason for the adjustment on this item');
            $table->string('status', 40)->default('pending_customer_review')->comment('Workflow state specific to this line item');
            $table->json('metadata')->nullable()->comment('Extensible JSON for future per-item attributes');
            $table->timestamps();

            $table->index('order_modification_id', 'order_modification_items_modification_index');
            $table->index('order_item_id', 'order_modification_items_order_item_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_modification_items');
        Schema::dropIfExists('order_modifications');
    }
};


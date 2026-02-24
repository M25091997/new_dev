<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds data (JSON) and order_id for notification-specific payload. Type already exists for notification type.
     */
    public function up(): void
    {
        Schema::table('delivery_boy_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_boy_notifications', 'data')) {
                $table->json('data')->nullable()->after('type')
                    ->comment('Notification-specific data (order_id, order_request_id, etc.)');
            }
            if (!Schema::hasColumn('delivery_boy_notifications', 'order_id')) {
                $table->unsignedBigInteger('order_id')->nullable()->after('order_item_id')
                    ->comment('Order ID when notification is order-related');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delivery_boy_notifications', function (Blueprint $table) {
            $columns = ['data', 'order_id'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('delivery_boy_notifications', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsReadToDeliveryBoyNotifications extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('delivery_boy_notifications', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_boy_notifications', 'is_read')) {
                $table->boolean('is_read')->default(0)->after('order_item_id')->comment('0: Unread, 1: Read');
            }
            if (!Schema::hasColumn('delivery_boy_notifications', 'read_at')) {
                $table->timestamp('read_at')->nullable()->after('is_read');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('delivery_boy_notifications', function (Blueprint $table) {
            $table->dropColumn(['is_read', 'read_at']);
        });
    }
}

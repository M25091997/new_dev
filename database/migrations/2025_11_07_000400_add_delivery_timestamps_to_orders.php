<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'delivery_boy_assigned_at')) {
                $table->timestamp('delivery_boy_assigned_at')->nullable()->after('delivery_boy_id');
            }

            if (!Schema::hasColumn('orders', 'order_picked_at')) {
                $table->timestamp('order_picked_at')->nullable()->after('delivery_boy_assigned_at');
            }

            if (!Schema::hasColumn('orders', 'delivery_completed_at')) {
                $table->timestamp('delivery_completed_at')->nullable()->after('order_picked_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $columns = [
                'delivery_boy_assigned_at',
                'order_picked_at',
                'delivery_completed_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};


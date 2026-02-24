<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Store opening days (JSON array e.g. ["mon","tue"]) and opening/closing time.
     */
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            if (!Schema::hasColumn('sellers', 'store_opening_days')) {
                $table->json('store_opening_days')->nullable()->after('store_description')
                    ->comment('Opening days: ["mon","tue","wed","thu","fri","sat","sun"]');
            }
            if (!Schema::hasColumn('sellers', 'store_opening_time')) {
                $table->time('store_opening_time')->nullable()->after('store_opening_days');
            }
            if (!Schema::hasColumn('sellers', 'store_closing_time')) {
                $table->time('store_closing_time')->nullable()->after('store_opening_time');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $cols = ['store_opening_days', 'store_opening_time', 'store_closing_time'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('sellers', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

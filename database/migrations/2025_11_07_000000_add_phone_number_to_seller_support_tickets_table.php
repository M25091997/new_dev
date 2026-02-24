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
        Schema::table('seller_support_tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('seller_support_tickets', 'phone_number')) {
                $table->string('phone_number', 20)->nullable()->after('description');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seller_support_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('seller_support_tickets', 'phone_number')) {
                $table->dropColumn('phone_number');
            }
        });
    }
};


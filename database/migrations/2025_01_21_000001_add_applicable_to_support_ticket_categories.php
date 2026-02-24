<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('support_ticket_categories', function (Blueprint $table) {
            $table->enum('applicable_to', ['seller', 'delivery_boy', 'both'])->default('both')->after('status');
            $table->index('applicable_to');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('support_ticket_categories', function (Blueprint $table) {
            $table->dropIndex(['applicable_to']);
            $table->dropColumn('applicable_to');
        });
    }
};


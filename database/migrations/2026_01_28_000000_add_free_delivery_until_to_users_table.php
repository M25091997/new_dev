<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFreeDeliveryUntilToUsersTable extends Migration
{
    /**
     * Run the migrations.
     * If user applies a promo code with allow_free_delivery=1, they get free delivery for next 15 days.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('free_delivery_until')->nullable()->after('balance')->comment('Free delivery valid until this date (set when user applies free delivery promo, +15 days)');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('free_delivery_until');
        });
    }
}

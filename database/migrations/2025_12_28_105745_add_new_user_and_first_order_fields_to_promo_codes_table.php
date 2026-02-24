<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNewUserAndFirstOrderFieldsToPromoCodesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->tinyInteger('new_user_only')->default(0)->comment('1-Only for new users (no previous orders), 0-For all users')->after('no_of_repeat_usage');
            $table->tinyInteger('first_order_only')->default(0)->comment('1-Only for first order, 0-For any order')->after('new_user_only');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('promo_codes', function (Blueprint $table) {
            $table->dropColumn(['new_user_only', 'first_order_only']);
        });
    }
}


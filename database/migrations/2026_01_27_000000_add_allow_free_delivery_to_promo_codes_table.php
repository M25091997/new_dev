<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAllowFreeDeliveryToPromoCodesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Check which column exists to determine where to place the new column
        $afterColumn = 'status'; // Default fallback
        
        if (Schema::hasColumn('promo_codes', 'first_order_only')) {
            $afterColumn = 'first_order_only';
        } elseif (Schema::hasColumn('promo_codes', 'new_user_only')) {
            $afterColumn = 'new_user_only';
        }
        
        Schema::table('promo_codes', function (Blueprint $table) use ($afterColumn) {
            $table->tinyInteger('allow_free_delivery')->default(0)->comment('1-Allow free delivery on any price, 0-Normal delivery charges')->after($afterColumn);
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
            $table->dropColumn('allow_free_delivery');
        });
    }
}

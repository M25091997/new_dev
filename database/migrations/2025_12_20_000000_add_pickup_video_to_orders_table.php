<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPickupVideoToOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            // Add pickup_video column if it doesn't exist
            if (!Schema::hasColumn('orders', 'pickup_video')) {
                $table->string('pickup_video')->nullable()->after('defect_video')->comment('URL to pickup verification video uploaded before picking up from seller');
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
        Schema::table('orders', function (Blueprint $table) {
            // Drop pickup_video column if exists
            if (Schema::hasColumn('orders', 'pickup_video')) {
                $table->dropColumn('pickup_video');
            }
        });
    }
}


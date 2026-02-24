<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class UpdateDefectImagesToDefectVideo extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            // Check if defect_images column exists and drop it
            if (Schema::hasColumn('orders', 'defect_images')) {
                $table->dropColumn('defect_images');
            }
            
            // Add defect_video column if it doesn't exist
            if (!Schema::hasColumn('orders', 'defect_video')) {
                $table->string('defect_video')->nullable()->after('delivery_status')->comment('URL to defect video');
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
            // Drop defect_video column if exists
            if (Schema::hasColumn('orders', 'defect_video')) {
                $table->dropColumn('defect_video');
            }
            
            // Add back defect_images column if it doesn't exist
            if (!Schema::hasColumn('orders', 'defect_images')) {
                $table->json('defect_images')->nullable()->after('delivery_status');
            }
        });
    }
}


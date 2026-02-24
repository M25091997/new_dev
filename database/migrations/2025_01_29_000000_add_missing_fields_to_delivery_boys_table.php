<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMissingFieldsToDeliveryBoysTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('delivery_boys', function (Blueprint $table) {
            $table->string('father_name')->nullable()->after('name');
            $table->string('gender')->nullable()->after('father_name');
            $table->string('job_type')->nullable()->after('gender');
            $table->string('vehicle_type')->nullable()->after('job_type');
            $table->text('selfie')->nullable()->after('vehicle_type');
            $table->text('pan_card')->nullable()->after('selfie');
            $table->text('vehicle_rc')->nullable()->after('pan_card');
            $table->string('shift')->nullable()->after('vehicle_rc');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('delivery_boys', function (Blueprint $table) {
            $table->dropColumn(['father_name', 'gender', 'job_type', 'vehicle_type', 'selfie', 'pan_card', 'vehicle_rc', 'shift']);
        });
    }
}

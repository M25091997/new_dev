<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVerificationDetailsToDeliveryBoysTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('delivery_boys', function (Blueprint $table) {
            $table->text('aadhar_verified_details')->nullable()->after('national_identity_card')->comment('Aadhar verification details in JSON format');
            $table->text('pan_card_verified_details')->nullable()->after('pan_card')->comment('PAN card verification details in JSON format');
            $table->text('dl_verified_details')->nullable()->after('driving_license')->comment('Driving license verification details in JSON format');
            $table->text('rc_verified_details')->nullable()->after('vehicle_rc')->comment('Vehicle RC verification details in JSON format');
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
            $table->dropColumn('aadhar_verified_details');
            $table->dropColumn('pan_card_verified_details');
            $table->dropColumn('dl_verified_details');
            $table->dropColumn('rc_verified_details');
        });
    }
}

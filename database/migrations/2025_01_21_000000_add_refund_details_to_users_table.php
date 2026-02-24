<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRefundDetailsToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('refund_bank_details')->nullable()->after('balance')->comment('JSON: account_holder_name, account_number, ifsc_code, bank_name');
            $table->string('refund_upi_id')->nullable()->after('refund_bank_details');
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
            $table->dropColumn(['refund_bank_details', 'refund_upi_id']);
        });
    }
}

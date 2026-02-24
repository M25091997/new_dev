<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRefundFieldsToReturnRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('return_requests', function (Blueprint $table) {
            $table->string('refund_method')->nullable()->after('remarks')->comment('same_as_payment, bank_transfer, upi');
            $table->text('bank_details')->nullable()->after('refund_method')->comment('JSON: account_holder_name, account_number, ifsc_code, bank_name');
            $table->string('upi_id')->nullable()->after('bank_details');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('return_requests', function (Blueprint $table) {
            $table->dropColumn(['refund_method', 'bank_details', 'upi_id']);
        });
    }
}


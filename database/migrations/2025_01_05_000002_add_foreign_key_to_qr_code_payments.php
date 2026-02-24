<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddForeignKeyToQrCodePayments extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Check if foreign key already exists
        $foreignKeyExists = DB::select(
            "SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'qr_code_payments' 
            AND CONSTRAINT_NAME = 'qr_code_payments_order_id_foreign'
            AND REFERENCED_TABLE_NAME IS NOT NULL"
        );
        
        if (empty($foreignKeyExists)) {
            Schema::table('qr_code_payments', function (Blueprint $table) {
                // Add foreign key constraint
                // This migration is only needed if the removal migration has already run
                $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('qr_code_payments', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
        });
    }
}


<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSelfLifeToProductsAndFlavourToVariants extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('self_life')->nullable()->after('delivery_charges');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('flavour')->nullable()->after('height');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('self_life');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('flavour');
        });
    }
}

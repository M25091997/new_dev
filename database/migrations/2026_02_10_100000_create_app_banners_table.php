<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAppBannersTable extends Migration
{
    /**
     * Run the migrations.
     * Banners for mobile apps: customer, delivery_boy, seller.
     * Slug is unique per type (same slug cannot repeat for same app type).
     *
     * @return void
     */
    public function up()
    {
        Schema::create('app_banners', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 191);
            $table->string('image');
            $table->enum('type', ['customer', 'delivery_boy', 'seller']);
            $table->string('title')->nullable();
            $table->string('link')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->tinyInteger('status')->default(1)->comment('1-active, 0-inactive');
            $table->timestamps();

            $table->unique(['slug', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('app_banners');
    }
}

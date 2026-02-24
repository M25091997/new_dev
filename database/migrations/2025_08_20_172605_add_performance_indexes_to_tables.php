<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add indexes to products table
        Schema::table('products', function (Blueprint $table) {
            $table->index(['status', 'is_approved']);
            $table->index(['seller_id', 'status', 'is_approved']);
            $table->index(['category_id', 'status', 'is_approved']);
            $table->index(['brand_id', 'status', 'is_approved']);
            $table->index(['made_in', 'status', 'is_approved']);
        });

        // Add indexes to sellers table
        Schema::table('sellers', function (Blueprint $table) {
            $table->index(['status', 'city_id']);
            $table->index(['latitude', 'longitude']);
        });

        // Add indexes to cities table
        Schema::table('cities', function (Blueprint $table) {
            $table->index(['status']);
            $table->index(['geolocation_type']);
        });

        // Add indexes to product_variants table
        Schema::table('product_variants', function (Blueprint $table) {
            $table->index(['product_id', 'status']);
            $table->index(['stock_unit_id']);
        });

        // Add indexes to categories table
        Schema::table('categories', function (Blueprint $table) {
            $table->index(['status', 'parent_id']);
        });

        // Add indexes to brands table
        Schema::table('brands', function (Blueprint $table) {
            $table->index(['status']);
        });

        // Add indexes to countries table
        Schema::table('countries', function (Blueprint $table) {
            $table->index(['status']);
        });

        // Add indexes to sections table
        Schema::table('sections', function (Blueprint $table) {
            $table->index(['row_order']);
        });

        // Add indexes to sliders table
        Schema::table('sliders', function (Blueprint $table) {
            $table->index(['status']);
        });

        // Add indexes to offers table
        Schema::table('offers', function (Blueprint $table) {
            $table->index(['status']);
        });

        // Add indexes to product_ratings table
        Schema::table('product_ratings', function (Blueprint $table) {
            $table->index(['product_id']);
        });

        // Add indexes to settings table
        Schema::table('settings', function (Blueprint $table) {
            $table->index(['variable']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove indexes from products table
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['status', 'is_approved']);
            $table->dropIndex(['seller_id', 'status', 'is_approved']);
            $table->dropIndex(['category_id', 'status', 'is_approved']);
            $table->dropIndex(['brand_id', 'status', 'is_approved']);
            $table->dropIndex(['made_in', 'status', 'is_approved']);
        });

        // Remove indexes from sellers table
        Schema::table('sellers', function (Blueprint $table) {
            $table->dropIndex(['status', 'city_id']);
            $table->dropIndex(['latitude', 'longitude']);
        });

        // Remove indexes from cities table
        Schema::table('cities', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['geolocation_type']);
        });

        // Remove indexes from product_variants table
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'status']);
            $table->dropIndex(['stock_unit_id']);
        });

        // Remove indexes from categories table
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['status', 'parent_id']);
        });

        // Remove indexes from brands table
        Schema::table('brands', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        // Remove indexes from countries table
        Schema::table('countries', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        // Remove indexes from sections table
        Schema::table('sections', function (Blueprint $table) {
            $table->dropIndex(['row_order']);
        });

        // Remove indexes from sliders table
        Schema::table('sliders', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        // Remove indexes from offers table
        Schema::table('offers', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        // Remove indexes from product_ratings table
        Schema::table('product_ratings', function (Blueprint $table) {
            $table->dropIndex(['product_id']);
        });

        // Remove indexes from settings table
        Schema::table('settings', function (Blueprint $table) {
            $table->dropIndex(['variable']);
        });
    }
};

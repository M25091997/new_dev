<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateComboProductsAddMissingFields extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Check if combo_product_items table exists and add missing fields
        if (Schema::hasTable('combo_product_items')) {
            Schema::table('combo_product_items', function (Blueprint $table) {
                // Check if column doesn't exist before adding
                if (!Schema::hasColumn('combo_product_items', 'seller_id')) {
                    $table->integer('seller_id')->nullable()->after('brand_id')->comment('Seller ID - must match product seller_id for validation');
                }
                
                if (!Schema::hasColumn('combo_product_items', 'check_stock')) {
                    $table->boolean('check_stock')->default(1)->after('is_free')->comment('1 = Check stock availability, 0 = Ignore stock');
                }
                
                if (!Schema::hasColumn('combo_product_items', 'allow_unlimited_stock')) {
                    $table->boolean('allow_unlimited_stock')->default(1)->after('check_stock')->comment('1 = Allow products with unlimited stock');
                }
                
                if (!Schema::hasColumn('combo_product_items', 'require_variant_active')) {
                    $table->boolean('require_variant_active')->default(1)->after('allow_unlimited_stock')->comment('1 = Variant must be active (status=1)');
                }
                
                if (!Schema::hasColumn('combo_product_items', 'min_price')) {
                    $table->decimal('min_price', 11, 2)->nullable()->after('require_variant_active')->comment('Minimum variant price');
                }
                
                if (!Schema::hasColumn('combo_product_items', 'max_price')) {
                    $table->decimal('max_price', 11, 2)->nullable()->after('min_price')->comment('Maximum variant price');
                }
                
                if (!Schema::hasColumn('combo_product_items', 'use_discounted_price')) {
                    $table->boolean('use_discounted_price')->default(1)->after('max_price')->comment('1 = Use discounted_price if available, 0 = Always use price');
                }
            });
            
            // Add indexes for new fields (using try-catch to avoid errors if index exists)
            try {
                Schema::table('combo_product_items', function (Blueprint $table) {
                    $table->index(['seller_id', 'is_active'], 'combo_product_items_seller_id_is_active_index');
                });
            } catch (\Exception $e) {
                // Index might already exist, continue
            }
            
            try {
                Schema::table('combo_product_items', function (Blueprint $table) {
                    $table->index(['category_id', 'is_active'], 'combo_product_items_category_id_is_active_index');
                });
            } catch (\Exception $e) {
                // Index might already exist, continue
            }
            
            try {
                Schema::table('combo_product_items', function (Blueprint $table) {
                    $table->index(['brand_id', 'is_active'], 'combo_product_items_brand_id_is_active_index');
                });
            } catch (\Exception $e) {
                // Index might already exist, continue
            }
        }

        // Create product_combo_mappings table if it doesn't exist
        if (!Schema::hasTable('product_combo_mappings')) {
            Schema::create('product_combo_mappings', function (Blueprint $table) {
                $table->id();
                $table->integer('combo_product_id')->comment('Reference to combo_products table');
                $table->integer('product_id')->nullable()->comment('Product ID from products table');
                $table->integer('product_variant_id')->nullable()->comment('Product variant ID from product_variants table');
                $table->integer('seller_id')->nullable()->comment('Seller ID for quick filtering');
                $table->integer('category_id')->nullable()->comment('Category ID for category-based combos');
                $table->integer('brand_id')->nullable()->comment('Brand ID for brand-based combos');
                
                // Mapping type
                $table->string('mapping_type', 50)->default('direct')->comment('direct, category, brand, variant, seller');
                $table->string('item_role', 50)->default('buy')->comment('buy, get, both - Role of this product in combo');
                
                // Quick access flags for product listing
                $table->boolean('is_active')->default(1)->comment('Is this mapping active');
                $table->boolean('show_in_listing')->default(1)->comment('Show combo badge in product listing');
                $table->string('badge_text')->nullable()->comment('Badge text to show in listing (e.g., "BOGO", "50% OFF")');
                $table->string('badge_color')->nullable()->comment('Badge color hex code');
                
                // Priority for display order
                $table->integer('display_priority')->default(0)->comment('Priority for display in listing');
                
                $table->timestamps();
                
                // Indexes optimized for product listing queries
                $table->index(['product_id', 'is_active', 'show_in_listing']);
                $table->index(['product_variant_id', 'is_active', 'show_in_listing']);
                $table->index(['seller_id', 'is_active']);
                $table->index(['category_id', 'is_active']);
                $table->index(['brand_id', 'is_active']);
                $table->index(['combo_product_id', 'mapping_type']);
                $table->index(['display_priority', 'is_active']);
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
        // Drop product_combo_mappings table if exists
        if (Schema::hasTable('product_combo_mappings')) {
            Schema::dropIfExists('product_combo_mappings');
        }
        
        // Remove added columns from combo_product_items (if needed)
        if (Schema::hasTable('combo_product_items')) {
            Schema::table('combo_product_items', function (Blueprint $table) {
                // Drop indexes first (using try-catch to avoid errors)
                try {
                    $table->dropIndex('combo_product_items_seller_id_is_active_index');
                } catch (\Exception $e) {}
                
                try {
                    $table->dropIndex('combo_product_items_category_id_is_active_index');
                } catch (\Exception $e) {}
                
                try {
                    $table->dropIndex('combo_product_items_brand_id_is_active_index');
                } catch (\Exception $e) {}
                
                // Drop columns
                if (Schema::hasColumn('combo_product_items', 'use_discounted_price')) {
                    $table->dropColumn('use_discounted_price');
                }
                
                if (Schema::hasColumn('combo_product_items', 'max_price')) {
                    $table->dropColumn('max_price');
                }
                
                if (Schema::hasColumn('combo_product_items', 'min_price')) {
                    $table->dropColumn('min_price');
                }
                
                if (Schema::hasColumn('combo_product_items', 'require_variant_active')) {
                    $table->dropColumn('require_variant_active');
                }
                
                if (Schema::hasColumn('combo_product_items', 'allow_unlimited_stock')) {
                    $table->dropColumn('allow_unlimited_stock');
                }
                
                if (Schema::hasColumn('combo_product_items', 'check_stock')) {
                    $table->dropColumn('check_stock');
                }
                
                if (Schema::hasColumn('combo_product_items', 'seller_id')) {
                    $table->dropColumn('seller_id');
                }
            });
        }
    }
}


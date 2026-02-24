<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddProductPerformanceIndexes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Check if we're using MySQL and handle TEXT/BLOB columns properly
        $connection = DB::connection();
        $isMySQL = $connection->getDriverName() === 'mysql';
        
        // Helper function to check if index exists
        $indexExists = function($tableName, $indexName) use ($connection) {
            try {
                $indexes = $connection->select("SHOW INDEX FROM {$tableName} WHERE Key_name = '{$indexName}'");
                return count($indexes) > 0;
            } catch (\Exception $e) {
                return false;
            }
        };
        
        // Add indexes to products table (only safe columns - no TEXT/BLOB)
        if (!$indexExists('products', 'idx_products_approved_status_category')) {
            Schema::table('products', function (Blueprint $table) {
                $table->index(['is_approved', 'status', 'category_id'], 'idx_products_approved_status_category');
            });
        }
        
        if (!$indexExists('products', 'idx_products_approved_status_seller')) {
            Schema::table('products', function (Blueprint $table) {
                $table->index(['is_approved', 'status', 'seller_id'], 'idx_products_approved_status_seller');
            });
        }
        
        if (!$indexExists('products', 'idx_products_approved_status_brand')) {
            Schema::table('products', function (Blueprint $table) {
                $table->index(['is_approved', 'status', 'brand_id'], 'idx_products_approved_status_brand');
            });
        }
        
        if (!$indexExists('products', 'idx_products_approved_status_made_in')) {
            Schema::table('products', function (Blueprint $table) {
                $table->index(['is_approved', 'status', 'made_in'], 'idx_products_approved_status_made_in');
            });
        }
        
        // SKIP slug and name indexes - they are TEXT columns and cause errors
        // These can be added manually later if needed using prefix indexes or by changing column types
        
        if (!$indexExists('products', 'idx_products_created_at')) {
            Schema::table('products', function (Blueprint $table) {
                $table->index(['created_at'], 'idx_products_created_at');
            });
        }
        
        if (!$indexExists('products', 'idx_products_row_order')) {
            Schema::table('products', function (Blueprint $table) {
                $table->index(['row_order'], 'idx_products_row_order');
            });
        }

        // Add indexes to product_variants table
        if (!$indexExists('product_variants', 'idx_variants_product_status')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->index(['product_id', 'status'], 'idx_variants_product_status');
            });
        }
        
        if (!$indexExists('product_variants', 'idx_variants_product_unit')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->index(['product_id', 'stock_unit_id'], 'idx_variants_product_unit');
            });
        }
        
        if (!$indexExists('product_variants', 'idx_variants_price')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->index(['price'], 'idx_variants_price');
            });
        }
        
        if (!$indexExists('product_variants', 'idx_variants_discounted_price')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->index(['discounted_price'], 'idx_variants_discounted_price');
            });
        }

        // Add indexes to sellers table (skip slug index - it's a TEXT column)
        if (!$indexExists('sellers', 'idx_sellers_status_id')) {
            Schema::table('sellers', function (Blueprint $table) {
                $table->index(['status', 'id'], 'idx_sellers_status_id');
            });
        }
        // SKIP sellers slug index - it's a TEXT column and causes errors

        // Add indexes to categories table
        if (!$indexExists('categories', 'idx_categories_status_id')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->index(['status', 'id'], 'idx_categories_status_id');
            });
        }
        
        if (!$indexExists('categories', 'idx_categories_parent')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->index(['parent_id'], 'idx_categories_parent');
            });
        }

        // Add indexes to product_tag table
        if (!$indexExists('product_tag', 'idx_product_tag_product')) {
            Schema::table('product_tag', function (Blueprint $table) {
                $table->index(['product_id'], 'idx_product_tag_product');
            });
        }
        
        if (!$indexExists('product_tag', 'idx_product_tag_tag')) {
            Schema::table('product_tag', function (Blueprint $table) {
                $table->index(['tag_id'], 'idx_product_tag_tag');
            });
        }

        // Add indexes to product_ratings table
        if (!$indexExists('product_ratings', 'idx_ratings_product')) {
            Schema::table('product_ratings', function (Blueprint $table) {
                $table->index(['product_id'], 'idx_ratings_product');
            });
        }
        
        if (!$indexExists('product_ratings', 'idx_ratings_user')) {
            Schema::table('product_ratings', function (Blueprint $table) {
                $table->index(['user_id'], 'idx_ratings_user');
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
        // Helper function to check if index exists before dropping
        $indexExists = function($tableName, $indexName) {
            try {
                $connection = DB::connection();
                $indexes = $connection->select("SHOW INDEX FROM {$tableName} WHERE Key_name = '{$indexName}'");
                return count($indexes) > 0;
            } catch (\Exception $e) {
                return false;
            }
        };
        
        // Drop indexes from products table
        if ($indexExists('products', 'idx_products_approved_status_category')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex('idx_products_approved_status_category');
            });
        }
        
        if ($indexExists('products', 'idx_products_approved_status_seller')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex('idx_products_approved_status_seller');
            });
        }
        
        if ($indexExists('products', 'idx_products_approved_status_brand')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex('idx_products_approved_status_brand');
            });
        }
        
        if ($indexExists('products', 'idx_products_approved_status_made_in')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex('idx_products_approved_status_made_in');
            });
        }
        
        // Note: slug and name indexes were not created, so no need to drop them
        
        if ($indexExists('products', 'idx_products_created_at')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex('idx_products_created_at');
            });
        }
        
        if ($indexExists('products', 'idx_products_row_order')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex('idx_products_row_order');
            });
        }

        // Drop indexes from product_variants table
        if ($indexExists('product_variants', 'idx_variants_product_status')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropIndex('idx_variants_product_status');
            });
        }
        
        if ($indexExists('product_variants', 'idx_variants_product_unit')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropIndex('idx_variants_product_unit');
            });
        }
        
        if ($indexExists('product_variants', 'idx_variants_price')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropIndex('idx_variants_price');
            });
        }
        
        if ($indexExists('product_variants', 'idx_variants_discounted_price')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropIndex('idx_variants_discounted_price');
            });
        }

        // Drop indexes from sellers table
        if ($indexExists('sellers', 'idx_sellers_status_id')) {
            Schema::table('sellers', function (Blueprint $table) {
                $table->dropIndex('idx_sellers_status_id');
            });
        }
        // Note: sellers slug index was not created, so no need to drop it

        // Drop indexes from categories table
        if ($indexExists('categories', 'idx_categories_status_id')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropIndex('idx_categories_status_id');
            });
        }
        
        if ($indexExists('categories', 'idx_categories_parent')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropIndex('idx_categories_parent');
            });
        }

        // Drop indexes from product_tag table
        if ($indexExists('product_tag', 'idx_product_tag_product')) {
            Schema::table('product_tag', function (Blueprint $table) {
                $table->dropIndex('idx_product_tag_product');
            });
        }
        
        if ($indexExists('product_tag', 'idx_product_tag_tag')) {
            Schema::table('product_tag', function (Blueprint $table) {
                $table->dropIndex('idx_product_tag_tag');
            });
        }

        // Drop indexes from product_ratings table
        if ($indexExists('product_ratings', 'idx_ratings_product')) {
            Schema::table('product_ratings', function (Blueprint $table) {
                $table->dropIndex('idx_ratings_product');
            });
        }
        
        if ($indexExists('product_ratings', 'idx_ratings_user')) {
            Schema::table('product_ratings', function (Blueprint $table) {
                $table->dropIndex('idx_ratings_user');
            });
        }
    }
}

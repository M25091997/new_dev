<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddTextColumnIndexes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Helper function to check if index exists
        $indexExists = function($tableName, $indexName) {
            try {
                $connection = DB::connection();
                $indexes = $connection->select("SHOW INDEX FROM {$tableName} WHERE Key_name = '{$indexName}'");
                return count($indexes) > 0;
            } catch (\Exception $e) {
                return false;
            }
        };
        
        // Check if we're using MySQL
        $connection = DB::connection();
        $isMySQL = $connection->getDriverName() === 'mysql';
        
        if ($isMySQL) {
            // For MySQL, we can use prefix indexes on TEXT columns
            if (!$indexExists('products', 'idx_products_slug')) {
                // Use prefix index for TEXT column
                DB::statement("ALTER TABLE products ADD INDEX idx_products_slug (slug(255))");
            }
            
            if (!$indexExists('products', 'idx_products_name')) {
                // Use prefix index for TEXT column
                DB::statement("ALTER TABLE products ADD INDEX idx_products_name (name(255))");
            }
            
            if (!$indexExists('sellers', 'idx_sellers_status_slug')) {
                // Use prefix index for TEXT column
                DB::statement("ALTER TABLE sellers ADD INDEX idx_sellers_status_slug (status, slug(255))");
            }
        } else {
            // For non-MySQL databases, try to create regular indexes
            if (!$indexExists('products', 'idx_products_slug')) {
                Schema::table('products', function (Blueprint $table) {
                    $table->index(['slug'], 'idx_products_slug');
                });
            }
            
            if (!$indexExists('products', 'idx_products_name')) {
                Schema::table('products', function (Blueprint $table) {
                    $table->index(['name'], 'idx_products_name');
                });
            }
            
            if (!$indexExists('sellers', 'idx_sellers_status_slug')) {
                Schema::table('sellers', function (Blueprint $table) {
                    $table->index(['status', 'slug'], 'idx_sellers_status_slug');
                });
            }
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
        if ($indexExists('products', 'idx_products_slug')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex('idx_products_slug');
            });
        }
        
        if ($indexExists('products', 'idx_products_name')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex('idx_products_name');
            });
        }
        
        // Drop indexes from sellers table
        if ($indexExists('sellers', 'idx_sellers_status_slug')) {
            Schema::table('sellers', function (Blueprint $table) {
                $table->dropIndex('idx_sellers_status_slug');
            });
        }
    }
}

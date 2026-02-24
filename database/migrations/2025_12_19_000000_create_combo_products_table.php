<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateComboProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Main combo products table
        Schema::create('combo_products', function (Blueprint $table) {
            $table->id();
            $table->integer('seller_id')->nullable()->comment('Seller who created this combo');
            
            // Creator identification (Admin vs Seller)
            $table->string('created_by_type', 20)->default('seller')->comment('admin, seller - Who created this combo');
            $table->integer('admin_id')->nullable()->comment('Admin ID if created by admin');
            $table->integer('created_by_id')->nullable()->comment('Generic creator ID (admin_id or seller_id)');
            $table->string('created_by_name')->nullable()->comment('Name of creator for reference');
            $table->string('created_by_email')->nullable()->comment('Email of creator for reference');
            
            // Admin-specific fields
            $table->boolean('is_admin_created')->default(0)->comment('1 = Created by admin, 0 = Created by seller');
            $table->boolean('is_global_combo')->default(0)->comment('1 = Global combo (admin created, applies to all sellers), 0 = Seller specific');
            $table->json('applicable_seller_ids')->nullable()->comment('Seller IDs where this combo applies (null = all sellers, empty array = none)');
            $table->json('excluded_seller_ids')->nullable()->comment('Seller IDs excluded from this combo');
            $table->boolean('requires_seller_approval')->default(0)->comment('1 = Seller needs to approve admin-created combo, 0 = Auto approved');
            $table->boolean('is_featured')->default(0)->comment('1 = Featured combo (admin can mark), 0 = Regular combo');
            $table->boolean('is_homepage_display')->default(0)->comment('1 = Show on homepage, 0 = Don\'t show');
            $table->integer('admin_priority')->default(0)->comment('Admin-set priority (higher = shown first)');
            
            // Combo basic info
            $table->string('title')->comment('Combo title/name for display');
            $table->string('slug')->unique()->comment('URL-friendly identifier');
            $table->text('description')->nullable()->comment('Combo description');
            $table->text('short_description')->nullable()->comment('Short description for quick view');
            
            // Combo type and structure
            $table->string('combo_type', 50)->default('tiered')->comment('tiered, bogo, percentage_discount, fixed_discount, buy_x_get_y, cart_based, category_based, brand_based, custom');
            $table->string('offer_type', 50)->default('product_based')->comment('product_based, cart_based, category_based, brand_based, mixed');
            
            // Validity period
            $table->dateTime('start_date')->nullable()->comment('Combo start date and time');
            $table->dateTime('end_date')->nullable()->comment('Combo end date and time');
            $table->json('valid_days')->nullable()->comment('Days of week [1,2,3,4,5,6,7] where 1=Monday, 7=Sunday');
            $table->time('valid_start_time')->nullable()->comment('Start time of day (HH:mm:ss)');
            $table->time('valid_end_time')->nullable()->comment('End time of day (HH:mm:ss)');
            
            // Status and approval
            $table->tinyInteger('status')->default(1)->comment('1 = Active, 0 = Inactive');
            $table->tinyInteger('is_approved')->default(0)->comment('0 = Pending, 1 = Approved, 2 = Rejected');
            $table->text('rejection_reason')->nullable()->comment('Reason for rejection if not approved');
            $table->integer('approved_by')->nullable()->comment('Admin ID who approved');
            $table->dateTime('approved_at')->nullable()->comment('Approval timestamp');
            
            // Priority and display
            $table->integer('priority')->default(0)->comment('Priority order for display (higher = shown first)');
            $table->string('image')->nullable()->comment('Combo offer image');
            $table->string('banner_image')->nullable()->comment('Banner image for promotion');
            $table->string('badge_text')->nullable()->comment('Badge text like "HOT", "NEW", "LIMITED"');
            $table->string('badge_color')->nullable()->comment('Badge color hex code');
            
            // Usage limits
            $table->integer('max_usage_per_user')->nullable()->comment('Maximum times a user can use this combo (null = unlimited)');
            $table->integer('max_usage_per_day_per_user')->nullable()->comment('Max usage per day per user');
            $table->integer('total_usage_limit')->nullable()->comment('Total usage limit across all users (null = unlimited)');
            $table->integer('current_usage_count')->default(0)->comment('Current usage count');
            $table->integer('daily_usage_limit')->nullable()->comment('Daily usage limit across all users');
            $table->integer('current_daily_usage_count')->default(0)->comment('Current daily usage count');
            $table->date('last_usage_reset_date')->nullable()->comment('Last date when daily usage was reset');
            
            // Cart value requirements
            $table->decimal('min_cart_value', 11, 2)->nullable()->comment('Minimum cart value required');
            $table->decimal('max_cart_value', 11, 2)->nullable()->comment('Maximum cart value allowed');
            $table->decimal('min_product_value', 11, 2)->nullable()->comment('Minimum value of qualifying products');
            
            // Additional settings
            $table->boolean('stack_with_other_offers')->default(0)->comment('1 = Can be combined with other offers, 0 = Cannot be combined');
            $table->boolean('stack_with_promo_codes')->default(0)->comment('1 = Can be combined with promo codes');
            $table->boolean('apply_to_discounted_items')->default(1)->comment('1 = Apply to already discounted items, 0 = Only full price items');
            $table->boolean('apply_to_sale_items')->default(1)->comment('1 = Apply to sale items');
            $table->string('discount_applicable_on', 50)->default('combo_items')->comment('combo_items, entire_cart, specific_items');
            
            // Customer targeting
            $table->json('customer_segments')->nullable()->comment('Target customer segments [new, returning, vip, etc]');
            $table->json('excluded_user_ids')->nullable()->comment('User IDs excluded from this offer');
            $table->json('included_user_ids')->nullable()->comment('User IDs specifically included');
            
            // Payment method restrictions
            $table->json('applicable_payment_methods')->nullable()->comment('Payment methods where combo applies [cod, online, wallet, etc]');
            
            // Analytics and tracking
            $table->integer('views_count')->default(0)->comment('Number of times combo was viewed');
            $table->integer('clicks_count')->default(0)->comment('Number of times combo was clicked');
            $table->integer('conversions_count')->default(0)->comment('Number of times combo was used');
            $table->decimal('total_discount_given', 11, 2)->default(0)->comment('Total discount amount given');
            $table->decimal('total_revenue_generated', 11, 2)->default(0)->comment('Total revenue from combo orders');
            
            // Metadata
            $table->json('metadata')->nullable()->comment('Additional flexible data storage');
            $table->text('terms_conditions')->nullable()->comment('Terms and conditions for the combo');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for better query performance
            $table->index(['seller_id', 'status', 'is_approved']);
            $table->index(['combo_type', 'status']);
            $table->index(['start_date', 'end_date']);
            $table->index(['priority', 'status']);
            $table->index('slug');
            
            // Indexes for admin-created combos identification
            $table->index(['is_admin_created', 'status']);
            $table->index(['created_by_type', 'created_by_id']);
            $table->index(['admin_id', 'status']);
            $table->index(['is_global_combo', 'status']);
            $table->index(['is_featured', 'status']);
            $table->index(['is_homepage_display', 'status']);
            $table->index(['admin_priority', 'status']);
        });

        // Combo product tiers table (for tiered offers like buy 2 get 50% off, buy 3 get 60% off)
        Schema::create('combo_product_tiers', function (Blueprint $table) {
            $table->id();
            $table->integer('combo_product_id')->comment('Reference to combo_products table');
            
            // Tier level
            $table->integer('tier_level')->default(1)->comment('Tier number (1, 2, 3, etc.)');
            $table->string('tier_name')->nullable()->comment('Tier name like "Buy 2", "Buy 3+"');
            
            // Buy requirements
            $table->integer('buy_quantity')->comment('Quantity to buy for this tier');
            $table->integer('buy_quantity_max')->nullable()->comment('Maximum quantity for this tier (null = unlimited)');
            $table->decimal('buy_value', 11, 2)->nullable()->comment('Minimum value to buy (alternative to quantity)');
            
            // Get benefits
            $table->integer('get_quantity')->default(1)->comment('Quantity to get');
            $table->string('discount_type', 50)->default('percentage')->comment('percentage, fixed_amount, free');
            $table->decimal('discount_value', 11, 2)->default(0)->comment('Discount percentage or fixed amount');
            $table->boolean('is_free')->default(0)->comment('1 = Free product, 0 = Discounted');
            $table->decimal('max_discount_amount', 11, 2)->nullable()->comment('Maximum discount cap');
            
            // Applicable to
            $table->string('applicable_to', 50)->default('same_product')->comment('same_product, different_product, category, brand, cart');
            $table->integer('applicable_product_id')->nullable()->comment('Product ID if applicable_to is different_product');
            $table->integer('applicable_category_id')->nullable()->comment('Category ID if applicable_to is category');
            $table->integer('applicable_brand_id')->nullable()->comment('Brand ID if applicable_to is brand');
            
            $table->integer('priority')->default(0)->comment('Priority within tiers');
            $table->boolean('is_active')->default(1)->comment('Is this tier active');
            
            $table->timestamps();
            
            $table->index(['combo_product_id', 'tier_level']);
            $table->index(['combo_product_id', 'is_active']);
        });

        // Combo product items table (for multiple products in combo)
        Schema::create('combo_product_items', function (Blueprint $table) {
            $table->id();
            $table->integer('combo_product_id')->comment('Reference to combo_products table');
            $table->integer('tier_id')->nullable()->comment('Reference to combo_product_tiers (null = applies to all tiers)');
            
            // Item type
            $table->string('item_type', 50)->default('buy')->comment('buy, get, both');
            $table->string('item_category', 50)->default('product')->comment('product, category, brand, variant');
            
            // Product/Variant reference (aligned with existing products/product_variants structure)
            $table->integer('product_id')->nullable()->comment('Product ID from products table');
            $table->integer('product_variant_id')->nullable()->comment('Product variant ID from product_variants table (null = all variants)');
            $table->integer('category_id')->nullable()->comment('Category ID if item_category is category');
            $table->integer('brand_id')->nullable()->comment('Brand ID if item_category is brand');
            
            // Seller reference (for seller-specific combos)
            $table->integer('seller_id')->nullable()->comment('Seller ID - must match product seller_id for validation');
            
            // Quantity and value requirements
            $table->integer('min_quantity')->default(1)->comment('Minimum quantity required');
            $table->integer('max_quantity')->nullable()->comment('Maximum quantity allowed');
            $table->decimal('min_value', 11, 2)->nullable()->comment('Minimum value required');
            
            // Discount for this item (if item_type is get)
            $table->string('discount_type', 50)->nullable()->comment('percentage, fixed_amount, free');
            $table->decimal('discount_value', 11, 2)->nullable()->comment('Discount value');
            $table->boolean('is_free')->default(0)->comment('Is this item free');
            
            // Variant selection (aligned with product_variants)
            $table->boolean('apply_to_all_variants')->default(1)->comment('Apply to all variants of the product');
            $table->json('allowed_variant_ids')->nullable()->comment('Specific variant IDs allowed (from product_variants table)');
            $table->json('excluded_variant_ids')->nullable()->comment('Variant IDs excluded (from product_variants table)');
            
            // Stock and availability checks
            $table->boolean('check_stock')->default(1)->comment('1 = Check stock availability, 0 = Ignore stock');
            $table->boolean('allow_unlimited_stock')->default(1)->comment('1 = Allow products with unlimited stock');
            $table->boolean('require_variant_active')->default(1)->comment('1 = Variant must be active (status=1)');
            
            // Price matching (for dynamic pricing)
            $table->decimal('min_price', 11, 2)->nullable()->comment('Minimum variant price');
            $table->decimal('max_price', 11, 2)->nullable()->comment('Maximum variant price');
            $table->boolean('use_discounted_price')->default(1)->comment('1 = Use discounted_price if available, 0 = Always use price');
            
            $table->integer('priority')->default(0)->comment('Priority order');
            $table->boolean('is_required')->default(0)->comment('Is this item required for combo');
            $table->boolean('is_active')->default(1)->comment('Is this item active');
            
            $table->timestamps();
            
            // Indexes aligned with existing product queries
            $table->index(['combo_product_id', 'item_type']);
            $table->index(['combo_product_id', 'tier_id']);
            $table->index(['product_id', 'is_active']);
            $table->index(['product_variant_id', 'is_active']);
            $table->index(['seller_id', 'is_active']);
            $table->index(['category_id', 'is_active']);
            $table->index(['brand_id', 'is_active']);
        });

        // Combo product conditions table (for complex conditional rules)
        Schema::create('combo_product_conditions', function (Blueprint $table) {
            $table->id();
            $table->integer('combo_product_id')->comment('Reference to combo_products table');
            $table->integer('tier_id')->nullable()->comment('Reference to combo_product_tiers (null = applies to all tiers)');
            
            // Condition type
            $table->string('condition_type', 50)->comment('cart_value, product_count, category_count, brand_count, user_type, order_count, etc.');
            $table->string('operator', 20)->default('>=')->comment('>=, <=, =, !=, >, <, in, not_in, between');
            $table->string('value_type', 50)->default('numeric')->comment('numeric, string, array, date');
            $table->text('value')->comment('Condition value (can be JSON for complex values)');
            
            // Logical operators
            $table->string('logical_operator', 10)->nullable()->comment('AND, OR (for grouping conditions)');
            $table->integer('group_id')->nullable()->comment('Group ID for grouping conditions');
            
            $table->boolean('is_active')->default(1)->comment('Is this condition active');
            $table->integer('priority')->default(0)->comment('Priority order');
            
            $table->timestamps();
            
            $table->index(['combo_product_id', 'condition_type']);
            $table->index(['combo_product_id', 'tier_id']);
        });

        // Combo product usage tracking table
        Schema::create('combo_product_usages', function (Blueprint $table) {
            $table->id();
            $table->integer('combo_product_id')->comment('Reference to combo_products table');
            $table->integer('tier_id')->nullable()->comment('Tier used');
            $table->integer('user_id')->nullable()->comment('User who used the combo');
            $table->integer('order_id')->nullable()->comment('Order ID where combo was applied');
            $table->integer('order_item_id')->nullable()->comment('Order item ID if applicable');
            
            // Usage details
            $table->decimal('discount_amount', 11, 2)->default(0)->comment('Discount amount given');
            $table->decimal('order_total', 11, 2)->nullable()->comment('Order total amount');
            $table->json('applied_items')->nullable()->comment('Items on which combo was applied');
            $table->json('combo_items')->nullable()->comment('Items received as combo');
            
            // Tracking
            $table->string('ip_address', 45)->nullable()->comment('IP address');
            $table->string('user_agent')->nullable()->comment('User agent');
            $table->dateTime('used_at')->comment('When combo was used');
            
            $table->timestamps();
            
            $table->index(['combo_product_id', 'user_id']);
            $table->index(['combo_product_id', 'used_at']);
            $table->index(['order_id']);
            $table->index(['user_id', 'used_at']);
        });

        // Combo product exclusions table (products/categories/brands excluded from combo)
        Schema::create('combo_product_exclusions', function (Blueprint $table) {
            $table->id();
            $table->integer('combo_product_id')->comment('Reference to combo_products table');
            
            $table->string('exclusion_type', 50)->comment('product, category, brand, variant, seller');
            $table->integer('exclusion_id')->comment('ID of excluded item');
            $table->string('exclusion_name')->nullable()->comment('Name for reference');
            
            $table->text('reason')->nullable()->comment('Reason for exclusion');
            $table->boolean('is_active')->default(1)->comment('Is exclusion active');
            
            $table->timestamps();
            
            $table->index(['combo_product_id', 'exclusion_type']);
        });

        // Product combo mapping table (for quick lookup of combos available for products/variants)
        // This table helps in product listing to quickly show which products have combos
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

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('product_combo_mappings');
        Schema::dropIfExists('combo_product_exclusions');
        Schema::dropIfExists('combo_product_usages');
        Schema::dropIfExists('combo_product_conditions');
        Schema::dropIfExists('combo_product_items');
        Schema::dropIfExists('combo_product_tiers');
        Schema::dropIfExists('combo_products');
    }
}


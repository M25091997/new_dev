<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnhanceReturnRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('return_requests', function (Blueprint $table) {
            // Check if columns don't exist before adding them
            if (!Schema::hasColumn('return_requests', 'video_path')) {
                // Video upload field - stores path to uploaded video file
                // Customer must upload live video of product before submitting return request
                $table->string('video_path')->nullable()->after('reason')->comment('Path to uploaded video file showing product condition');
            }
            
            if (!Schema::hasColumn('return_requests', 'request_status')) {
                // Status tracking fields
                // Status workflow: processing -> seller_verification -> accepted/rejected -> scheduled -> completed
                $table->enum('request_status', [
                    'processing',           // Initial status when customer submits request
                    'seller_verification',  // Seller is reviewing the return request
                    'accepted',            // Seller accepted the return request
                    'rejected',            // Seller rejected the return request
                    'scheduled',           // Admin scheduled pickup time
                    'pickup_scheduled',    // Pickup time confirmed
                    'picked_up',           // Product picked up by delivery boy
                    'completed',           // Return process completed
                    'cancelled'            // Return request cancelled
                ])->default('processing')->after('status')->comment('Current status of return request workflow');
            }
            
            if (!Schema::hasColumn('return_requests', 'seller_verified_at')) {
                // Seller verification fields
                $table->timestamp('seller_verified_at')->nullable()->after('request_status')->comment('Timestamp when seller verified the return request');
            }
            
            if (!Schema::hasColumn('return_requests', 'verified_by_seller_id')) {
                $table->integer('verified_by_seller_id')->nullable()->after('seller_verified_at')->comment('Seller ID who verified the return request');
            }
            
            if (!Schema::hasColumn('return_requests', 'seller_rejection_reason')) {
                $table->text('seller_rejection_reason')->nullable()->after('verified_by_seller_id')->comment('Reason provided by seller if return request is rejected');
            }
            
            if (!Schema::hasColumn('return_requests', 'scheduled_pickup_date')) {
                // Admin scheduling fields
                $table->timestamp('scheduled_pickup_date')->nullable()->after('seller_rejection_reason')->comment('Date and time scheduled by admin for product pickup');
            }
            
            if (!Schema::hasColumn('return_requests', 'scheduled_by_admin_id')) {
                $table->integer('scheduled_by_admin_id')->nullable()->after('scheduled_pickup_date')->comment('Admin ID who scheduled the pickup');
            }
            
            if (!Schema::hasColumn('return_requests', 'scheduled_at')) {
                $table->timestamp('scheduled_at')->nullable()->after('scheduled_by_admin_id')->comment('Timestamp when pickup was scheduled');
            }
            
            if (!Schema::hasColumn('return_requests', 'actual_pickup_date')) {
                // Pickup execution fields
                $table->timestamp('actual_pickup_date')->nullable()->after('scheduled_at')->comment('Actual date and time when product was picked up');
            }
            
            if (!Schema::hasColumn('return_requests', 'picked_up_by_delivery_boy_id')) {
                $table->integer('picked_up_by_delivery_boy_id')->nullable()->after('actual_pickup_date')->comment('Delivery boy ID who picked up the product');
            }
            
            if (!Schema::hasColumn('return_requests', 'pickup_notes')) {
                $table->text('pickup_notes')->nullable()->after('picked_up_by_delivery_boy_id')->comment('Additional notes during pickup');
            }
            
            if (!Schema::hasColumn('return_requests', 'completed_at')) {
                // Completion fields
                $table->timestamp('completed_at')->nullable()->after('pickup_notes')->comment('Timestamp when return process was completed');
            }
            
            if (!Schema::hasColumn('return_requests', 'completed_by_admin_id')) {
                $table->integer('completed_by_admin_id')->nullable()->after('completed_at')->comment('Admin ID who marked return as completed');
            }
            
            if (!Schema::hasColumn('return_requests', 'completion_notes')) {
                $table->text('completion_notes')->nullable()->after('completed_by_admin_id')->comment('Notes at completion');
            }
            
            if (!Schema::hasColumn('return_requests', 'metadata')) {
                // Additional metadata for future use
                $table->json('metadata')->nullable()->after('completion_notes')->comment('Additional metadata in JSON format for future extensions');
            }
        });
        
        // Add indexes separately to avoid conflicts
        // Check and add indexes only if they don't exist
        $connection = Schema::getConnection();
        $dbName = $connection->getDatabaseName();
        
        Schema::table('return_requests', function (Blueprint $table) use ($connection, $dbName) {
            // Check if index exists before adding
            $indexes = $connection->select("SHOW INDEXES FROM `return_requests` WHERE Key_name = 'return_requests_request_status_index'");
            if (empty($indexes)) {
                $table->index('request_status');
            }
            
            $indexes = $connection->select("SHOW INDEXES FROM `return_requests` WHERE Key_name = 'return_requests_user_id_index'");
            if (empty($indexes)) {
                $table->index('user_id');
            }
            
            $indexes = $connection->select("SHOW INDEXES FROM `return_requests` WHERE Key_name = 'return_requests_order_id_index'");
            if (empty($indexes)) {
                $table->index('order_id');
            }
            
            $indexes = $connection->select("SHOW INDEXES FROM `return_requests` WHERE Key_name = 'return_requests_verified_by_seller_id_index'");
            if (empty($indexes)) {
                $table->index('verified_by_seller_id');
            }
            
            $indexes = $connection->select("SHOW INDEXES FROM `return_requests` WHERE Key_name = 'return_requests_scheduled_pickup_date_index'");
            if (empty($indexes)) {
                $table->index('scheduled_pickup_date');
            }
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
            $table->dropColumn([
                'video_path',
                'request_status',
                'seller_verified_at',
                'verified_by_seller_id',
                'seller_rejection_reason',
                'scheduled_pickup_date',
                'scheduled_by_admin_id',
                'scheduled_at',
                'actual_pickup_date',
                'picked_up_by_delivery_boy_id',
                'pickup_notes',
                'completed_at',
                'completed_by_admin_id',
                'completion_notes',
                'metadata'
            ]);
            
            $table->dropIndex(['request_status']);
            $table->dropIndex(['user_id']);
            $table->dropIndex(['order_id']);
            $table->dropIndex(['verified_by_seller_id']);
            $table->dropIndex(['scheduled_pickup_date']);
        });
    }
}


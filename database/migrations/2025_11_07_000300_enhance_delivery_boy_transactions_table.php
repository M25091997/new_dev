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
        Schema::table('delivery_boy_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('delivery_boy_transactions', 'transaction_type')) {
                $table->string('transaction_type', 20)->default('credit')->after('type')
                    ->comment('credit/debit - identifies ledger direction (e.g., "credit" when wallet gains ₹250 bonus)');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'transaction_category')) {
                $table->string('transaction_category', 50)->nullable()->after('transaction_type')
                    ->comment('High-level category such as bonus, penalty, gst, payout; e.g., "bonus" for delivery incentive credit');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'reference_type')) {
                $table->string('reference_type', 50)->nullable()->after('transaction_category')
                    ->comment('Related entity type, e.g., "order", "withdrawal_request", "manual_adjustment"');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'reference_id')) {
                $table->unsignedBigInteger('reference_id')->nullable()->after('reference_type')
                    ->comment('ID of the related entity; for reference_type "order" this stores order ID, e.g., 4521');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'order_item_id')) {
                $table->unsignedBigInteger('order_item_id')->nullable()->after('order_id')
                    ->comment('Optional order item ID if transaction is tied to a specific item, e.g., for penalties or partial payouts');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'balance_before')) {
                $table->decimal('balance_before', 15, 2)->nullable()->after('amount')
                    ->comment('Wallet balance just before applying this transaction, e.g., 1025.00');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'balance_after')) {
                $table->decimal('balance_after', 15, 2)->nullable()->after('balance_before')
                    ->comment('Wallet balance immediately after this transaction, e.g., 1275.00');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'taxable_amount')) {
                $table->decimal('taxable_amount', 15, 2)->default(0)->after('balance_after')
                    ->comment('Base amount on which GST is calculated, e.g., 500.00 for a service fee debit');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'gst_percentage')) {
                $table->decimal('gst_percentage', 5, 2)->default(0)->after('taxable_amount')
                    ->comment('Total GST percentage applied, e.g., 18.00 for standard GST rate');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'gst_amount')) {
                $table->decimal('gst_amount', 15, 2)->default(0)->after('gst_percentage')
                    ->comment('Combined GST amount charged/paid, e.g., 90.00 for 18% of ₹500 taxable amount');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'cgst_percentage')) {
                $table->decimal('cgst_percentage', 5, 2)->default(0)->after('gst_amount')
                    ->comment('CGST portion percentage, typically half of GST (e.g., 9.00 when GST is 18%)');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'cgst_amount')) {
                $table->decimal('cgst_amount', 15, 2)->default(0)->after('cgst_percentage')
                    ->comment('CGST amount applied, e.g., 45.00 for 9% of ₹500 taxable amount');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'sgst_percentage')) {
                $table->decimal('sgst_percentage', 5, 2)->default(0)->after('cgst_amount')
                    ->comment('SGST portion percentage, e.g., 9.00 for intra-state transactions');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'sgst_amount')) {
                $table->decimal('sgst_amount', 15, 2)->default(0)->after('sgst_percentage')
                    ->comment('SGST amount, e.g., 45.00 for 9% of ₹500 taxable amount');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'igst_percentage')) {
                $table->decimal('igst_percentage', 5, 2)->default(0)->after('sgst_amount')
                    ->comment('IGST percentage used for inter-state charges, e.g., 18.00 when CGST/SGST are zero');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'igst_amount')) {
                $table->decimal('igst_amount', 15, 2)->default(0)->after('igst_percentage')
                    ->comment('IGST amount charged/paid, e.g., 90.00 when 18% IGST applies on ₹500 taxable amount');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'gst_number')) {
                $table->string('gst_number', 30)->nullable()->after('igst_amount')
                    ->comment('GSTIN used for the transaction when applicable, e.g., "29ABCDE1234F1Z5"');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'penalty_reason')) {
                $table->text('penalty_reason')->nullable()->after('message')
                    ->comment('Explanation for penalties, e.g., "Late delivery penalty for Order #4521"');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'penalty_reference')) {
                $table->string('penalty_reference', 100)->nullable()->after('penalty_reason')
                    ->comment('Reference ID for penalty action, e.g., "CMP-2025-8891" complaint ticket');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'penalty_points')) {
                $table->integer('penalty_points')->nullable()->after('penalty_reference')
                    ->comment('Performance points deducted for this penalty, e.g., 5 points');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'metadata')) {
                $table->json('metadata')->nullable()->after('penalty_points')
                    ->comment('Flexible JSON payload, e.g., {"assigned_by":"system","notes":"manual payout adjustment"}');
            }

            if (!Schema::hasColumn('delivery_boy_transactions', 'processed_at')) {
                $table->timestamp('processed_at')->nullable()->after('transaction_date')
                    ->comment('Timestamp when transaction was finally processed/settled');
            }

            $table->index(['delivery_boy_id', 'transaction_date'], 'delivery_boy_transactions_delivery_boy_date_index');
            $table->index('transaction_type', 'delivery_boy_transactions_transaction_type_index');
            $table->index('transaction_category', 'delivery_boy_transactions_transaction_category_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delivery_boy_transactions', function (Blueprint $table) {
            $columns = [
                'transaction_type',
                'transaction_category',
                'reference_type',
                'reference_id',
                'order_item_id',
                'balance_before',
                'balance_after',
                'taxable_amount',
                'gst_percentage',
                'gst_amount',
                'cgst_percentage',
                'cgst_amount',
                'sgst_percentage',
                'sgst_amount',
                'igst_percentage',
                'igst_amount',
                'gst_number',
                'penalty_reason',
                'penalty_reference',
                'penalty_points',
                'metadata',
                'processed_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('delivery_boy_transactions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};


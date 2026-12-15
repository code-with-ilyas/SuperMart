<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 — Sale return baqaya linkage.
 *
 * A completed sale return linked to a customer order creates a
 * "return credit" row in customer_payments (type = return_credit).
 * It behaves exactly like a cash payment for allocation purposes
 * (FIFO allocations raise orders.paid_amount and lower
 * orders.remaining_balance), so the ledger, payment reversal and
 * profit logic stay consistent. Any unallocated remainder is the
 * customer's advance credit.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_payments')) {
            return;
        }

        Schema::table('customer_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('customer_payments', 'type')) {
                $table->string('type', 30)->default('payment')->index();
            }

            if (! Schema::hasColumn('customer_payments', 'sale_return_id')) {
                $table->unsignedBigInteger('sale_return_id')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('customer_payments')) {
            return;
        }

        Schema::table('customer_payments', function (Blueprint $table) {
            if (Schema::hasColumn('customer_payments', 'sale_return_id')) {
                $table->dropColumn('sale_return_id');
            }

            if (Schema::hasColumn('customer_payments', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};

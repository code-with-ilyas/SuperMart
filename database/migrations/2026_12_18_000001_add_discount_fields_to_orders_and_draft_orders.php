<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 — POS bill discount.
 *
 * orders.discount already stores the discount amount (Rs). These two
 * columns remember HOW the cashier entered it (fixed Rs or %) so the
 * invoice can show "Discount (10%)" and returns can be audited.
 * Drafts keep the same pair so a saved draft restores its discount.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'discount_type')) {
                    $table->string('discount_type', 10)->nullable()->after('discount');
                }
                if (! Schema::hasColumn('orders', 'discount_value')) {
                    $table->decimal('discount_value', 15, 2)->default(0)->after('discount_type');
                }
            });
        }

        if (Schema::hasTable('draft_orders')) {
            Schema::table('draft_orders', function (Blueprint $table) {
                if (! Schema::hasColumn('draft_orders', 'discount_type')) {
                    $table->string('discount_type', 10)->nullable()->after('total');
                }
                if (! Schema::hasColumn('draft_orders', 'discount_value')) {
                    $table->decimal('discount_value', 15, 2)->default(0)->after('discount_type');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                foreach (['discount_type', 'discount_value'] as $column) {
                    if (Schema::hasColumn('orders', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('draft_orders')) {
            Schema::table('draft_orders', function (Blueprint $table) {
                foreach (['discount_type', 'discount_value'] as $column) {
                    if (Schema::hasColumn('draft_orders', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};

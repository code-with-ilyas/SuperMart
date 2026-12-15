<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1 (asal profit): store the FEFO cost snapshot on every sale
     * line so profit reports can compute true COGS instead of guessing
     * from purchases. Sale returns carry the cost of the stock restored
     * to batches so returned goods stop counting in COGS.
     *
     * Nullable on purpose: rows created before this migration keep NULL
     * until `php artisan orders:backfill-costs` fills them.
     */
    public function up(): void
    {
        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('order_items', 'unit_cost')) {
                    $table->decimal('unit_cost', 12, 2)->nullable()->after('price');
                }
                if (!Schema::hasColumn('order_items', 'cost_total')) {
                    $table->decimal('cost_total', 12, 2)->nullable()->after('unit_cost');
                }
            });
        }

        if (Schema::hasTable('sale_returns')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                if (!Schema::hasColumn('sale_returns', 'unit_cost')) {
                    $table->decimal('unit_cost', 12, 2)->nullable()->after('price');
                }
                if (!Schema::hasColumn('sale_returns', 'cost_total')) {
                    $table->decimal('cost_total', 12, 2)->nullable()->after('unit_cost');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_items')) {
            Schema::table('order_items', function (Blueprint $table) {
                foreach (['unit_cost', 'cost_total'] as $column) {
                    if (Schema::hasColumn('order_items', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('sale_returns')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                foreach (['unit_cost', 'cost_total'] as $column) {
                    if (Schema::hasColumn('sale_returns', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};

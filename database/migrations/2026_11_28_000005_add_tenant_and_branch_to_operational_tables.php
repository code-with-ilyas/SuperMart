<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected array $tables = [
        'product_categories',
        'product_units',
        'products',
        'expense_categories',
        'expenses',
        'recurring_expenses',
        'customers',
        'suppliers',
        'stock_outs',
        'orders',
        'order_items',
        'draft_orders',
        'stock_adjustments',
        'stocks',
        'stock_batches',
        'stock_disposals',
        'supplier_purchases',
        'supplier_purchase_items',
        'supplier_payments',
        'purchase_returns',
        'sale_returns',
        'mart_records',
        'stock_reports',
        'stock_report_items',
    ];

    protected array $uniqueConversions = [
        'product_categories' => [
            ['drop' => 'product_categories_code_unique', 'cols' => ['tenant_id', 'code']],
        ],
        'products' => [
            ['drop' => 'products_sku_unique', 'cols' => ['tenant_id', 'sku']],
            ['drop' => 'products_barcode_unique', 'cols' => ['tenant_id', 'barcode']],
        ],
        'expense_categories' => [
            ['drop' => 'expense_categories_code_unique', 'cols' => ['tenant_id', 'code']],
        ],
        'customers' => [
            ['drop' => 'customers_email_unique', 'cols' => ['tenant_id', 'email']],
        ],
        'suppliers' => [
            ['drop' => 'suppliers_email_unique', 'cols' => ['tenant_id', 'email']],
        ],
        'mart_records' => [
            ['drop' => 'mart_records_year_month_unique', 'cols' => ['tenant_id', 'year', 'month']],
        ],
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'tenant_id')) {
                    $table->foreignId('tenant_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('tenants')
                        ->cascadeOnDelete();
                }

                if (! Schema::hasColumn($tableName, 'branch_id')) {
                    $table->foreignId('branch_id')
                        ->nullable()
                        ->after('tenant_id')
                        ->constrained('branches')
                        ->nullOnDelete();
                }
            });
        }

        // Convert global unique indexes to tenant-scoped composite unique indexes
        foreach ($this->uniqueConversions as $tableName => $rules) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            foreach ($rules as $rule) {
                if ($this->indexExists($tableName, $rule['drop'])) {
                    Schema::table($tableName, function (Blueprint $table) use ($rule) {
                        $table->dropUnique($rule['drop']);
                    });
                }

                $compositeName = $tableName . '_' . implode('_', $rule['cols']) . '_unique';
                if (! $this->indexExists($tableName, $compositeName)) {
                    Schema::table($tableName, function (Blueprint $table) use ($rule, $compositeName) {
                        $table->unique($rule['cols'], $compositeName);
                    });
                }
            }
        }
    }

    public function down(): void
    {
        foreach ($this->uniqueConversions as $tableName => $rules) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            foreach ($rules as $rule) {
                $compositeName = $tableName . '_' . implode('_', $rule['cols']) . '_unique';
                if ($this->indexExists($tableName, $compositeName)) {
                    Schema::table($tableName, function (Blueprint $table) use ($compositeName) {
                        $table->dropUnique($compositeName);
                    });
                }
            }
        }

        foreach ($this->tables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'branch_id')) {
                    $table->dropConstrainedForeignId('branch_id');
                }
                if (Schema::hasColumn($tableName, 'tenant_id')) {
                    $table->dropConstrainedForeignId('tenant_id');
                }
            });
        }
    }

    protected function indexExists(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql') {
            $result = DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName]);
            return ! empty($result);
        }

        return false;
    }
};

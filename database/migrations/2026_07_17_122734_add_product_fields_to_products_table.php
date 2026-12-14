<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // ✅ Add missing fields if they don't exist
            if (!Schema::hasColumn('products', 'barcode')) {
                $table->string('barcode')->nullable()->unique()->after('sku');
            }
            
            if (!Schema::hasColumn('products', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('barcode');
            }
            
            if (!Schema::hasColumn('products', 'profit_margin')) {
                $table->decimal('profit_margin', 5, 2)->default(0)->after('price');
            }
            
            if (!Schema::hasColumn('products', 'cost_price')) {
                $table->decimal('cost_price', 12, 2)->default(0)->after('profit_margin');
            }
            
            if (!Schema::hasColumn('products', 'selling_price')) {
                $table->decimal('selling_price', 12, 2)->default(0)->after('cost_price');
            }
            
            if (!Schema::hasColumn('products', 'min_stock')) {
                $table->integer('min_stock')->default(10)->after('selling_price');
            }
            
            if (!Schema::hasColumn('products', 'status')) {
                $table->enum('status', ['active', 'inactive'])->default('active')->after('min_stock');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $columns = ['barcode', 'expiry_date', 'profit_margin', 'cost_price', 'selling_price', 'min_stock', 'status'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('products', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
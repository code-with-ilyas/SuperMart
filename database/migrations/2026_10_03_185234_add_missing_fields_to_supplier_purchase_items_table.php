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
        Schema::table('supplier_purchase_items', function (Blueprint $table) {
            // Add missing fields
            $table->decimal('profit_margin', 5, 2)->default(0)->after('subtotal');
            $table->decimal('selling_price', 10, 2)->default(0)->after('profit_margin');
            $table->string('barcode')->nullable()->after('selling_price');
            $table->date('expiry_date')->nullable()->after('barcode');
        });

        // Also add total_profit to supplier_purchases if missing
        if (!Schema::hasColumn('supplier_purchases', 'total_profit')) {
            Schema::table('supplier_purchases', function (Blueprint $table) {
                $table->decimal('total_profit', 12, 2)->default(0)->after('grand_total');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('supplier_purchase_items', function (Blueprint $table) {
            $table->dropColumn(['profit_margin', 'selling_price', 'barcode', 'expiry_date']);
        });

        if (Schema::hasColumn('supplier_purchases', 'total_profit')) {
            Schema::table('supplier_purchases', function (Blueprint $table) {
                $table->dropColumn('total_profit');
            });
        }
    }
};
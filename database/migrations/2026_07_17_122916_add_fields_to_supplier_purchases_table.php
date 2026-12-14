<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_purchases', function (Blueprint $table) {
            // ✅ Add missing fields if they don't exist
            if (!Schema::hasColumn('supplier_purchases', 'subtotal')) {
                $table->decimal('subtotal', 15, 2)->default(0)->after('total_amount');
            }
            
            if (!Schema::hasColumn('supplier_purchases', 'discount')) {
                $table->decimal('discount', 15, 2)->default(0)->after('subtotal');
            }
            
            if (!Schema::hasColumn('supplier_purchases', 'tax')) {
                $table->decimal('tax', 15, 2)->default(0)->after('discount');
            }
            
            if (!Schema::hasColumn('supplier_purchases', 'shipping_cost')) {
                $table->decimal('shipping_cost', 15, 2)->default(0)->after('tax');
            }
            
            if (!Schema::hasColumn('supplier_purchases', 'grand_total')) {
                $table->decimal('grand_total', 15, 2)->default(0)->after('shipping_cost');
            }
            
            if (!Schema::hasColumn('supplier_purchases', 'payment_status')) {
                $table->enum('payment_status', ['paid', 'unpaid', 'partial'])->default('unpaid')->after('grand_total');
            }
            
            if (!Schema::hasColumn('supplier_purchases', 'payment_method')) {
                $table->string('payment_method')->nullable()->after('payment_status');
            }
            
            if (!Schema::hasColumn('supplier_purchases', 'status')) {
                $table->enum('status', ['pending', 'approved', 'received', 'cancelled'])->default('pending')->after('payment_method');
            }
            
            if (!Schema::hasColumn('supplier_purchases', 'received_date')) {
                $table->date('received_date')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('supplier_purchases', function (Blueprint $table) {
            $columns = ['subtotal', 'discount', 'tax', 'shipping_cost', 'grand_total', 
                       'payment_status', 'payment_method', 'status', 'received_date'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('supplier_purchases', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
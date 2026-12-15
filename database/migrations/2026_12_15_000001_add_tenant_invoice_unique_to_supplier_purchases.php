<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('supplier_purchases') && Schema::hasColumn('supplier_purchases', 'tenant_id') && Schema::hasColumn('supplier_purchases', 'invoice_no')) {
            Schema::table('supplier_purchases', function (Blueprint $table) {
                $table->unique(['tenant_id', 'invoice_no'], 'supplier_purchases_tenant_invoice_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('supplier_purchases')) {
            Schema::table('supplier_purchases', function (Blueprint $table) {
                $table->dropUnique('supplier_purchases_tenant_invoice_unique');
            });
        }
    }
};

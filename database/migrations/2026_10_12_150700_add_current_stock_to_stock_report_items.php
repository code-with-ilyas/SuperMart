<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_report_items', function (Blueprint $table) {
            $table->decimal('current_stock', 15, 2)->default(0)->after('closing_stock');
            $table->decimal('stock_difference', 15, 2)->default(0)->after('current_stock');
        });

        // Also add total to reports
        Schema::table('stock_reports', function (Blueprint $table) {
            $table->decimal('total_current_stock', 15, 2)->default(0)->after('total_closing');
            $table->decimal('total_difference', 15, 2)->default(0)->after('total_current_stock');
        });
    }

    public function down(): void
    {
        Schema::table('stock_report_items', function (Blueprint $table) {
            $table->dropColumn(['current_stock', 'stock_difference']);
        });
        Schema::table('stock_reports', function (Blueprint $table) {
            $table->dropColumn(['total_current_stock', 'total_difference']);
        });
    }
};
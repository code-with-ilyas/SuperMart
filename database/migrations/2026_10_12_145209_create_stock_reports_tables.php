<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ========== STOCK REPORTS ==========
        Schema::create('stock_reports', function (Blueprint $table) {
            $table->id();
            $table->string('title');                       // e.g. "October 2026 Stock Report"
            $table->date('from_date');
            $table->date('to_date');
            $table->integer('total_products')->default(0);
            $table->decimal('total_stock_in', 15, 2)->default(0);
            $table->decimal('total_stock_out', 15, 2)->default(0);
            $table->decimal('total_opening', 15, 2)->default(0);
            $table->decimal('total_closing', 15, 2)->default(0);
            $table->decimal('total_purchase_value', 15, 2)->default(0);
            $table->decimal('total_sale_value', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('from_date');
            $table->index('to_date');
        });

        // ========== STOCK REPORT ITEMS ==========
        Schema::create('stock_report_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();

            // Frozen product details (snapshot at generation time)
            $table->string('product_name');
            $table->string('product_sku')->nullable();
            $table->string('category_name')->nullable();
            $table->string('unit_name')->nullable();

            // Stock movements
            $table->decimal('opening_stock', 15, 2)->default(0);
            $table->decimal('stock_in', 15, 2)->default(0);
            $table->decimal('stock_out', 15, 2)->default(0);
            $table->decimal('closing_stock', 15, 2)->default(0);

            // Frozen prices
            $table->decimal('cost_price', 15, 2)->default(0);
            $table->decimal('sale_price', 15, 2)->default(0);

            // Calculated values
            $table->decimal('purchase_value', 15, 2)->default(0);  // stock_in * cost_price
            $table->decimal('sale_value', 15, 2)->default(0);       // stock_out * sale_price

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_report_items');
        Schema::dropIfExists('stock_reports');
    }
};
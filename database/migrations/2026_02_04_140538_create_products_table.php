<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique();
            $table->string('barcode')->unique()->nullable();
            $table->foreignId('category_id')->constrained('product_categories')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('product_units')->cascadeOnDelete();
            $table->decimal('price', 10, 2);         // selling price
            $table->decimal('cost_price', 10, 2)->default(0);  // purchase price
            $table->decimal('min_stock', 10, 2)->default(0);   // minimum stock alert
            $table->boolean('expiry_applicable')->default(false);  // is expiry relevant
            $table->decimal('tax_rate', 5, 2)->default(0);  // percentage tax
            $table->boolean('status')->default(true);  // active/inactive
            $table->string('image')->nullable();      // product image path
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

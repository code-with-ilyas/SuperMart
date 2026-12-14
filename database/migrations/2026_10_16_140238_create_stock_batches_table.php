<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('stock_id')->nullable()->index();
            $table->string('batch_number')->nullable()->index();
            $table->date('expiry_date')->nullable()->index();
            $table->decimal('quantity', 10, 2)->default(0);
            $table->decimal('remaining_quantity', 10, 2)->default(0);
            $table->decimal('cost_per_unit', 10, 2)->default(0);
            $table->string('location')->default('Main Store');
            $table->string('supplier_reference')->nullable();
            $table->text('remarks')->nullable();
            $table->enum('status', ['active', 'depleted', 'expired', 'disposed'])
                  ->default('active')->index();
            $table->timestamps();
            $table->index(['product_id', 'expiry_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_batches');
    }
};
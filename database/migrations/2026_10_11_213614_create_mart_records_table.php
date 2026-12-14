<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mart_records', function (Blueprint $table) {
            $table->id();
            $table->integer('year');
            $table->integer('month');                       // 1-12
            $table->decimal('total_sale', 15, 2)->default(0);
            $table->decimal('total_expense', 15, 2)->default(0);
            $table->decimal('net_cash', 15, 2)->default(0); // sale - expense
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['year', 'month']); // Only one record per month
            $table->index('year');
            $table->index('month');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mart_records');
    }
};
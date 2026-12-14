<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            // Add order_id column to link stock transactions to orders
            $table->unsignedBigInteger('order_id')->nullable()->after('reference_id');
            $table->foreign('order_id')->references('id')->on('orders')->onDelete('set null');
            
            // Add index for better performance
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
            $table->dropColumn('order_id');
        });
    }
};
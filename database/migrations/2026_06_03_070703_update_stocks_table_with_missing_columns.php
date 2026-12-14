<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateStocksTableWithMissingColumns extends Migration
{
    public function up()
    {
        Schema::table('stocks', function (Blueprint $table) {
            // First, check what columns exist and add only missing ones
            
            // Add stock quantity column if not exists (try different possible names)
            if (!Schema::hasColumn('stocks', 'current_stock') && 
                !Schema::hasColumn('stocks', 'quantity') && 
                !Schema::hasColumn('stocks', 'qty')) {
                $table->integer('current_stock')->default(0)->after('product_id');
            }
            
            // Add min stock level column
            if (!Schema::hasColumn('stocks', 'min_stock_level') && 
                !Schema::hasColumn('stocks', 'min_level') && 
                !Schema::hasColumn('stocks', 'reorder_level')) {
                $table->integer('min_stock_level')->default(10)->after('current_stock');
            }
            
            // Add location column
            if (!Schema::hasColumn('stocks', 'location')) {
                $table->string('location')->default('Main Store')->nullable()->after('min_stock_level');
            }
            
            // Add expiry date column
            if (!Schema::hasColumn('stocks', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('location');
            }
        });
    }

    public function down()
    {
        Schema::table('stocks', function (Blueprint $table) {
            if (Schema::hasColumn('stocks', 'current_stock')) {
                $table->dropColumn('current_stock');
            }
            if (Schema::hasColumn('stocks', 'min_stock_level')) {
                $table->dropColumn('min_stock_level');
            }
            if (Schema::hasColumn('stocks', 'location')) {
                $table->dropColumn('location');
            }
            if (Schema::hasColumn('stocks', 'expiry_date')) {
                $table->dropColumn('expiry_date');
            }
        });
    }
}
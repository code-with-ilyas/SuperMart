<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStockColumnsToStocksTable extends Migration
{
    public function up()
    {
        Schema::table('stocks', function (Blueprint $table) {
            // Add missing columns if they don't exist
            if (!Schema::hasColumn('stocks', 'current_stock')) {
                $table->integer('current_stock')->default(0)->after('product_id');
            }
            
            if (!Schema::hasColumn('stocks', 'min_stock_level')) {
                $table->integer('min_stock_level')->default(10)->after('current_stock');
            }
            
            if (!Schema::hasColumn('stocks', 'location')) {
                $table->string('location')->default('Main Store')->after('min_stock_level');
            }
            
            if (!Schema::hasColumn('stocks', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('location');
            }
        });
    }

    public function down()
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn(['current_stock', 'min_stock_level', 'location', 'expiry_date']);
        });
    }
}
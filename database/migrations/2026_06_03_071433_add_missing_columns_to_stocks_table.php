<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMissingColumnsToStocksTable extends Migration
{
    public function up()
    {
        Schema::table('stocks', function (Blueprint $table) {
            // Add min stock level (alert when stock goes below this)
            if (!Schema::hasColumn('stocks', 'min_stock_level')) {
                $table->integer('min_stock_level')->default(10)->after('quantity');
            }
            
            // Add location/warehouse
            if (!Schema::hasColumn('stocks', 'location')) {
                $table->string('location')->default('Main Store')->nullable()->after('min_stock_level');
            }
            
            // Add expiry date
            if (!Schema::hasColumn('stocks', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('location');
            }
        });
    }

    public function down()
    {
        Schema::table('stocks', function (Blueprint $table) {
            $table->dropColumn(['min_stock_level', 'location', 'expiry_date']);
        });
    }
}
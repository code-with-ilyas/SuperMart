<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPaymentFieldsToOrdersTable extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'paid_amount')) {
                $table->decimal('paid_amount', 10, 2)->default(0)->after('total_amount');
            }
            if (! Schema::hasColumn('orders', 'remaining_balance')) {
                $table->decimal('remaining_balance', 10, 2)->default(0)->after('paid_amount');
            }
            if (! Schema::hasColumn('orders', 'payment_type')) {
                $table->string('payment_type')->default('cash')->after('remaining_balance');
            }
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['paid_amount', 'remaining_balance', 'payment_type']);
        });
    }
}
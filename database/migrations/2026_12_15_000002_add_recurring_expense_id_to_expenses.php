<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('expenses') || Schema::hasColumn('expenses', 'recurring_expense_id')) {
            return;
        }

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('recurring_expense_id')->nullable()->constrained('recurring_expenses')->nullOnDelete();
            $table->unique(['recurring_expense_id', 'expense_date'], 'expenses_recurring_date_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('expenses') || ! Schema::hasColumn('expenses', 'recurring_expense_id')) {
            return;
        }

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropUnique('expenses_recurring_date_unique');
            $table->dropConstrainedForeignId('recurring_expense_id');
        });
    }
};

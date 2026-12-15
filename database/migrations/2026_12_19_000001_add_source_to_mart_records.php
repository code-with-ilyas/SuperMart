<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mart_records', 'source')) {
            Schema::table('mart_records', function (Blueprint $table) {
                // 'auto' = amounts computed from system data (Phase 5);
                // null = old manually-entered record.
                $table->string('source', 20)->nullable()->after('notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('mart_records', 'source')) {
            Schema::table('mart_records', function (Blueprint $table) {
                $table->dropColumn('source');
            });
        }
    }
};

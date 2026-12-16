<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * POS Discount became a Super Admin per-account module
     * ('pos_discount' in Tenant::AVAILABLE_MODULES). Existing accounts
     * must keep the discount they already use, so add the module to
     * every tenant with an explicit module list that does not have it
     * yet. Tenants with a null list already have every module on.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tenants') || ! Schema::hasColumn('tenants', 'enabled_modules')) {
            return;
        }

        DB::table('tenants')
            ->whereNotNull('enabled_modules')
            ->orderBy('id')
            ->chunkById(100, function ($tenants) {
                foreach ($tenants as $tenant) {
                    $modules = json_decode((string) $tenant->enabled_modules, true);

                    if (! is_array($modules) || in_array('pos_discount', $modules, true)) {
                        continue;
                    }

                    $modules[] = 'pos_discount';

                    DB::table('tenants')
                        ->where('id', $tenant->id)
                        ->update(['enabled_modules' => json_encode(array_values($modules))]);
                }
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenants') || ! Schema::hasColumn('tenants', 'enabled_modules')) {
            return;
        }

        DB::table('tenants')
            ->whereNotNull('enabled_modules')
            ->orderBy('id')
            ->chunkById(100, function ($tenants) {
                foreach ($tenants as $tenant) {
                    $modules = json_decode((string) $tenant->enabled_modules, true);

                    if (! is_array($modules) || ! in_array('pos_discount', $modules, true)) {
                        continue;
                    }

                    $modules = array_values(array_diff($modules, ['pos_discount']));

                    DB::table('tenants')
                        ->where('id', $tenant->id)
                        ->update(['enabled_modules' => json_encode($modules)]);
                }
            });
    }
};

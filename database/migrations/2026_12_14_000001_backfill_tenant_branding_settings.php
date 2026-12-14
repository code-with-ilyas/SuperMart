<?php

use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every tenant account must carry its own branding rows so its name,
     * phone and email (set at account creation) appear across the whole
     * workspace and on print pages instead of the global defaults.
     * Idempotent: existing tenant-level values are never overwritten.
     */
    public function up(): void
    {
        if (! Schema::hasTable('tenants') || ! Schema::hasTable('site_settings')) {
            return;
        }

        Tenant::query()->chunkById(100, function ($tenants) {
            foreach ($tenants as $tenant) {
                $rows = SiteSetting::query()
                    ->where('tenant_id', $tenant->id)
                    ->pluck('value', 'key');

                $values = [];

                $brandName = $rows['brand_name'] ?? null;
                if ($brandName === null || $brandName === '' || $brandName === SiteSetting::HIDE_FLAG) {
                    $values['brand_name'] = $tenant->name;
                    if (! $rows->has('brand_accent')) {
                        $values['brand_accent'] = '';
                    }
                }

                $phone = $rows['support_phone'] ?? null;
                if (($phone === null || $phone === '') && ! empty($tenant->phone)) {
                    $values['support_phone'] = $tenant->phone;
                }

                $email = $rows['support_email'] ?? null;
                if (($email === null || $email === '') && ! empty($tenant->email)) {
                    $values['support_email'] = $tenant->email;
                }

                if ($values !== []) {
                    SiteSetting::setForTenant($tenant->id, $values);
                }
            }
        });
    }

    public function down(): void
    {
        // Data backfill only; nothing to roll back safely.
    }
};

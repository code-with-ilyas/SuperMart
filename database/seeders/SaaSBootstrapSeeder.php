<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class SaaSBootstrapSeeder extends Seeder
{
    protected array $operationalTables = [
        'product_categories',
        'product_units',
        'products',
        'expense_categories',
        'expenses',
        'recurring_expenses',
        'customers',
        'suppliers',
        'stock_outs',
        'orders',
        'order_items',
        'draft_orders',
        'stock_adjustments',
        'stocks',
        'stock_batches',
        'stock_disposals',
        'supplier_purchases',
        'supplier_purchase_items',
        'supplier_payments',
        'purchase_returns',
        'sale_returns',
        'mart_records',
        'stock_reports',
        'stock_report_items',
    ];

    public function run(): void
    {
        // 1. Seed Super Admin (strictly tenant_id = null, branch_id = null).
        // Credentials come from .env (SUPER_ADMIN_EMAIL / SUPER_ADMIN_PASSWORD)
        // via config/saas.php — never hardcode a password in this file.
        $superAdminEmail = config('saas.super_admin.email');
        $superAdminPassword = config('saas.super_admin.password');

        if ($superAdminEmail && $superAdminPassword) {
            User::updateOrCreate(
                ['email' => $superAdminEmail],
                [
                    'tenant_id'         => null,
                    'branch_id'         => null,
                    'name'              => config('saas.super_admin.name', 'Super Admin'),
                    'password'          => Hash::make($superAdminPassword),
                    'role'              => 'super_admin',
                    'email_verified_at' => now(),
                ]
            );
        } else {
            $this->command?->warn('SUPER_ADMIN_EMAIL / SUPER_ADMIN_PASSWORD not set in .env — super admin was not created. Set them and re-run this seeder.');
        }

        // 2. Seed Global Default SiteSettings (tenant_id = null)
        foreach (SiteSetting::DEFAULT_SETTINGS as $key => $value) {
            $exists = SiteSetting::query()->whereNull('tenant_id')->where('key', $key)->exists();
            if (! $exists) {
                SiteSetting::create([
                    'tenant_id' => null,
                    'key'       => $key,
                    'value'     => $value === '' && in_array($key, SiteSetting::CLEARABLE_KEYS, true)
                        ? SiteSetting::HIDE_FLAG
                        : $value,
                ]);
            }
        }

        // 3. Create or retrieve Default Primary Tenant + Main Branch for existing data
        $defaultTenant = Tenant::firstOrCreate(
            ['slug' => 'icc-2-mart'],
            [
                'name'                   => 'ICC 2 Mart',
                'owner_name'             => 'Admin',
                'email'                  => $superAdminEmail ?: 'admin@example.com',
                'phone'                  => '+92 300 0000000',
                'mode'                   => 'single',
                'branch_limit'           => 1,
                'is_active'              => true,
                'subscription_type'      => 'lifetime',
                'subscription_amount'    => 0,
                'subscription_starts_at' => now(),
                'grace_days'             => 7,
                'enabled_modules'        => array_keys(Tenant::AVAILABLE_MODULES),
            ]
        );

        $mainBranch = Branch::firstOrCreate(
            [
                'tenant_id'  => $defaultTenant->id,
                'is_primary' => true,
            ],
            [
                'name'            => 'Main Branch',
                'code'            => 'MAIN',
                'phone'           => $defaultTenant->phone,
                'is_active'       => true,
                'enabled_modules' => array_keys(Tenant::AVAILABLE_MODULES),
            ]
        );

        // 4. Backfill existing non-super-admin users
        User::query()
            ->whereNotIn('role', ['super_admin', 'Super Admin'])
            ->whereNull('tenant_id')
            ->update([
                'tenant_id' => $defaultTenant->id,
                'branch_id' => $mainBranch->id,
            ]);

        // 5. Backfill all existing operational records so zero data is orphaned
        foreach ($this->operationalTables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (Schema::hasColumn($table, 'tenant_id')) {
                DB::table($table)->whereNull('tenant_id')->update(['tenant_id' => $defaultTenant->id]);
            }
            if (Schema::hasColumn($table, 'branch_id')) {
                DB::table($table)->whereNull('branch_id')->update(['branch_id' => $mainBranch->id]);
            }
        }
    }
}

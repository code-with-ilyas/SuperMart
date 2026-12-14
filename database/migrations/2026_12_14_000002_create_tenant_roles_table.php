<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * System roles seeded for every tenant. Permission keys must stay in
     * sync with App\Models\TenantRole::PERMISSIONS.
     */
    protected array $systemRoles = [
        'admin' => [
            'name'        => 'Admin',
            'permissions' => ['dashboard', 'pos', 'products', 'stocks', 'customers', 'suppliers', 'purchases', 'expenses', 'reports', 'team', 'settings'],
        ],
        'manager' => [
            'name'        => 'Manager',
            'permissions' => ['dashboard', 'pos', 'products', 'stocks', 'customers', 'suppliers', 'purchases', 'expenses', 'reports'],
        ],
        'cashier' => [
            'name'        => 'Cashier',
            'permissions' => ['dashboard', 'pos', 'customers'],
        ],
        'accountant' => [
            'name'        => 'Accountant',
            'permissions' => ['dashboard', 'customers', 'suppliers', 'purchases', 'expenses', 'reports'],
        ],
    ];

    public function up(): void
    {
        Schema::create('tenant_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name', 100);
            $table->string('slug', 100);
            $table->json('permissions')->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'slug']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('role')
                ->constrained('tenant_roles')->nullOnDelete();
        });

        $this->backfillSystemRoles();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
        });

        Schema::dropIfExists('tenant_roles');
    }

    /**
     * Create the system roles for every tenant and assign existing users
     * based on their legacy `role` string (admin / cashier).
     */
    protected function backfillSystemRoles(): void
    {
        $now = now();

        $tenantIds = DB::table('tenants')->pluck('id');

        foreach ($tenantIds as $tenantId) {
            $roleIds = [];

            foreach ($this->systemRoles as $slug => $definition) {
                $existing = DB::table('tenant_roles')
                    ->where('tenant_id', $tenantId)
                    ->where('slug', $slug)
                    ->first();

                if ($existing) {
                    $roleIds[$slug] = $existing->id;
                    continue;
                }

                $roleIds[$slug] = DB::table('tenant_roles')->insertGetId([
                    'tenant_id'   => $tenantId,
                    'branch_id'   => null,
                    'name'        => $definition['name'],
                    'slug'        => $slug,
                    'permissions' => json_encode($definition['permissions']),
                    'is_system'   => true,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }

            DB::table('users')
                ->where('tenant_id', $tenantId)
                ->where('role', 'admin')
                ->whereNull('role_id')
                ->update(['role_id' => $roleIds['admin']]);

            DB::table('users')
                ->where('tenant_id', $tenantId)
                ->where('role', 'cashier')
                ->whereNull('role_id')
                ->update(['role_id' => $roleIds['cashier']]);
        }
    }
};

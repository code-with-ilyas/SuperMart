<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantRole extends Model
{
    use BelongsToTenant, HasFactory;

    /**
     * Permission catalogue: one boolean "access" flag per module.
     * A user either can open a module or cannot; there is no separate
     * view/manage split. The tenant Admin role always has every
     * permission, regardless of what is stored.
     */
    public const PERMISSIONS = [
        'dashboard' => 'Dashboard',
        'pos'       => 'Point of Sale (POS)',
        'products'  => 'Products, Categories & Units',
        'stocks'    => 'Stock Management',
        'customers' => 'Customers & Ledger',
        'suppliers' => 'Suppliers',
        'purchases' => 'Supplier Purchases & Payments',
        'expenses'  => 'Expenses',
        'reports'   => 'Reports & Analytics',
        'team'      => 'Staff, Roles & Branches',
        'settings'  => 'Settings',
    ];

    /**
     * System roles created for every tenant by the migration backfill
     * and by TenantRole::ensureSystemRoles().
     */
    public const SYSTEM_ROLES = [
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

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'slug',
        'permissions',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_system'   => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    public function isAdminRole(): bool
    {
        return $this->slug === 'admin';
    }

    /**
     * The effective permission list for this role. The Admin role is
     * always fully privileged, even if its stored list is trimmed.
     *
     * @return list<string>
     */
    public function permissionList(): array
    {
        if ($this->isAdminRole()) {
            return array_keys(self::PERMISSIONS);
        }

        return array_values(array_intersect(
            (array) ($this->permissions ?? []),
            array_keys(self::PERMISSIONS)
        ));
    }

    public function hasPermission(string $module): bool
    {
        return in_array($module, $this->permissionList(), true);
    }

    /**
     * Create the system roles for a tenant if they do not exist yet.
     * Used for tenants created after the backfill migration ran.
     */
    public static function ensureSystemRoles(int $tenantId): void
    {
        foreach (self::SYSTEM_ROLES as $slug => $definition) {
            static::withoutGlobalScope('tenant')->firstOrCreate(
                ['tenant_id' => $tenantId, 'slug' => $slug],
                [
                    'name'        => $definition['name'],
                    'permissions' => $definition['permissions'],
                    'is_system'   => true,
                ]
            );
        }
    }
}

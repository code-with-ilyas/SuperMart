<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'email',
        'password',
        'role',
        'role_id',
        'profile_photo',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }


    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function tenantRole()
    {
        return $this->belongsTo(TenantRole::class, 'role_id');
    }

    public function isSuperAdmin(): bool
    {
        return in_array(strtolower((string) $this->role), ['super_admin', 'super admin'], true);
    }

    public function isAdmin(): bool
    {
        if ($this->role === 'admin') {
            return true;
        }

        return $this->tenantRole !== null && $this->tenantRole->isAdminRole();
    }

    public function isCashier(): bool
    {
        if ($this->role === 'cashier') {
            return true;
        }

        return $this->tenantRole !== null && $this->tenantRole->slug === 'cashier';
    }

    /**
     * Human-friendly role label for the UI (topbar, team list).
     */
    public function roleLabel(): string
    {
        if ($this->isSuperAdmin()) {
            return 'Super Admin';
        }

        if ($this->tenantRole) {
            return $this->tenantRole->name;
        }

        return ucfirst((string) ($this->role ?: 'User'));
    }

    /**
     * The module permissions this user effectively has.
     *
     * - Super Admin and tenant Admins: everything.
     * - Users with an assigned tenant role: that role's list.
     * - Legacy users without role_id: cashier keeps POS + customers,
     *   everyone else keeps dashboard only.
     *
     * @return list<string>
     */
    public function permissionList(): array
    {
        if ($this->isSuperAdmin() || $this->isAdmin()) {
            return array_keys(TenantRole::PERMISSIONS);
        }

        if ($this->tenantRole) {
            return $this->tenantRole->permissionList();
        }

        if ($this->role === 'cashier') {
            return ['dashboard', 'pos', 'customers'];
        }

        return ['dashboard'];
    }

    public function hasPermission(string $module): bool
    {
        $permissions = $this->permissionList();

        if (in_array($module, $permissions, true)) {
            return true;
        }

        // The dashboard is the landing page after login: anyone with at
        // least one module can open it, so nobody is locked out.
        if ($module === 'dashboard') {
            return ! empty($permissions);
        }

        return false;
    }

    public function avatarUrl(): ?string
    {
        if (! empty($this->profile_photo) && file_exists(public_path($this->profile_photo))) {
            return asset($this->profile_photo);
        }

        return null;
    }
}

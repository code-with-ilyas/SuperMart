<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    public const AVAILABLE_MODULES = [
        'pos'                => 'Point of Sale (POS)',
        'pos_discount'       => 'POS Discount (Riaayat)',
        'products'           => 'Products, Categories & Units',
        'stocks'             => 'Stock Management',
        'stock_outs'         => 'Stock Out',
        'stock_adjustments'  => 'Stock Adjustments',
        'low_stock'          => 'Low Stock Alerts',
        'short_expiry'       => 'Short Expiry Tracking',
        'customers'          => 'Customers',
        'suppliers'          => 'Suppliers',
        'supplier_purchases' => 'Supplier Purchases',
        'sale_returns'       => 'Sale Returns',
        'expenses'           => 'Expenses & Categories',
        'recurring_expenses' => 'Recurring Expenses',
        'reports'            => 'Sales, Stock & Profit Reports',
        'trading_report'     => 'Purchase & Sales Report',
        'mart_records'       => 'Monthly Mart Records',
        'stock_reports'      => 'Saved Stock Reports',
    ];

    protected $fillable = [
        'name',
        'slug',
        'owner_name',
        'email',
        'phone',
        'mode',
        'branch_limit',
        'is_active',
        'subscription_type',
        'subscription_amount',
        'subscription_starts_at',
        'subscription_expires_at',
        'grace_days',
        'enabled_modules',
    ];

    protected function casts(): array
    {
        return [
            'is_active'               => 'boolean',
            'branch_limit'            => 'integer',
            'subscription_amount'     => 'decimal:2',
            'subscription_starts_at'  => 'datetime',
            'subscription_expires_at' => 'datetime',
            'grace_days'              => 'integer',
            'enabled_modules'         => 'array',
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(TenantRole::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(SiteSetting::class);
    }

    public function hasModule(string $module): bool
    {
        if ($this->enabled_modules === null) {
            return true;
        }

        return in_array($module, $this->enabled_modules, true);
    }

    /**
     * Super Admin per-account switch for the POS bill discount.
     * On by default (null module list = everything on, and the
     * 2026_12_20 backfill adds it to explicit lists).
     */
    public function discountEnabled(): bool
    {
        return $this->hasModule('pos_discount');
    }

    public function isLifetime(): bool
    {
        return $this->subscription_type === 'lifetime';
    }

    public function isMultiBranch(): bool
    {
        return $this->mode === 'multiple';
    }

    public function branchLimitLabel(): string
    {
        if (! $this->isMultiBranch()) {
            return 'Single Branch (1)';
        }

        return $this->branch_limit ? "Multi-Branch (Max {$this->branch_limit})" : 'Multi-Branch (Unlimited)';
    }

    public function graceEndsAt(): ?Carbon
    {
        if ($this->isLifetime() || ! $this->subscription_expires_at) {
            return null;
        }

        return $this->subscription_expires_at->copy()->addDays((int) ($this->grace_days ?? 7));
    }

    public function isExpired(): bool
    {
        if ($this->isLifetime() || ! $this->subscription_expires_at) {
            return false;
        }

        return now()->greaterThan($this->subscription_expires_at);
    }

    public function isInGracePeriod(): bool
    {
        if ($this->isLifetime() || ! $this->subscription_expires_at) {
            return false;
        }

        $graceEnd = $this->graceEndsAt();

        return $this->isExpired() && $graceEnd && now()->lessThanOrEqualTo($graceEnd);
    }

    public function isBeyondGracePeriod(): bool
    {
        if ($this->isLifetime() || ! $this->subscription_expires_at) {
            return false;
        }

        $graceEnd = $this->graceEndsAt();

        return $graceEnd !== null && now()->greaterThan($graceEnd);
    }

    public function isEffectivelyActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        return ! $this->isBeyondGracePeriod();
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return 'SUSPENDED';
        }

        if ($this->isLifetime()) {
            return 'LIFETIME';
        }

        if ($this->isBeyondGracePeriod()) {
            return 'EXPIRED';
        }

        if ($this->isInGracePeriod()) {
            return 'GRACE PERIOD';
        }

        return 'ACTIVE';
    }
}

<?php

namespace App\Models\Concerns;

use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $builder) {
            if (! auth()->check()) {
                return;
            }

            $user = auth()->user();
            if ($user->isSuperAdmin()) {
                return;
            }

            if ($user->tenant_id) {
                $builder->where($builder->getModel()->getTable() . '.tenant_id', $user->tenant_id);
            } else {
                // Defense-in-depth: an authenticated non-super-admin user
                // without a tenant must never see tenant data. Middleware
                // already blocks such users from ERP routes; this scope
                // makes sure no query path can leak rows either. Guests
                // (console/scheduler/public pages) returned earlier.
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            if (! auth()->check()) {
                return;
            }

            $user = auth()->user();
            if ($user->isSuperAdmin()) {
                return;
            }

            if (empty($model->tenant_id) && $user->tenant_id) {
                $model->tenant_id = $user->tenant_id;
            }

            if (empty($model->branch_id) && $user->branch_id) {
                $model->branch_id = $user->branch_id;
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function scopeForTenant(Builder $query, ?int $tenantId): Builder
    {
        return $query->withoutGlobalScope('tenant')->when($tenantId, fn ($q) => $q->where('tenant_id', $tenantId));
    }
}

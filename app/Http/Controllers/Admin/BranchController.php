<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BranchController extends Controller
{
    public function store(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'name'    => ['required', 'string', 'max:150'],
            'code'    => ['nullable', 'string', 'max:40'],
            'phone'   => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $tenant->isMultiBranch() || ($tenant->branch_limit !== null && $tenant->branches()->count() >= $tenant->branch_limit)) {
            return back()->withErrors(['branch' => "Branch limit reached for {$tenant->name}."]);
        }

        Branch::create([
            'tenant_id'       => $tenant->id,
            'name'            => $data['name'],
            'code'            => $data['code'] ?: strtoupper(Str::random(4)),
            'phone'           => $data['phone'] ?? null,
            'address'         => $data['address'] ?? null,
            'is_primary'      => false,
            'enabled_modules' => $tenant->enabled_modules,
            'is_active'       => true,
        ]);

        return back()->with('success', "Branch '{$data['name']}' added to {$tenant->name}.");
    }

    public function storeForCurrentTenant(Request $request): RedirectResponse
    {
        $tenant = auth()->user()->tenant;
        return $this->store($request, $tenant);
    }

    public function toggle(Branch $branch): RedirectResponse
    {
        $branch->update(['is_active' => ! $branch->is_active]);

        return back()->with('success', "Branch '{$branch->name}' status updated.");
    }
}

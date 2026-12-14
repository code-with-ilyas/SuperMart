<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $allTenants = Tenant::withCount(['branches', 'users'])->get();

        $stats = [
            'total'     => $allTenants->count(),
            'active'    => $allTenants->where('is_active', true)->count(),
            'suspended' => $allTenants->where('is_active', false)->count(),
            'single'    => $allTenants->where('mode', 'single')->count(),
            'multi'     => $allTenants->where('mode', 'multiple')->count(),
            'lifetime'  => $allTenants->where('subscription_type', 'lifetime')->count(),
        ];

        $query = Tenant::with(['branches', 'users.branch'])
            ->withCount(['branches', 'users'])
            ->latest();

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('owner_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'suspended') {
                $query->where('is_active', false);
            } elseif ($status === 'lifetime') {
                $query->where('subscription_type', 'lifetime');
            } elseif ($status === 'expiring') {
                $query->where('subscription_type', 'expiring');
            }
        }

        $tenants = $query->get();
        $modules = Tenant::AVAILABLE_MODULES;

        return view('admin.tenants.index', compact('tenants', 'stats', 'modules'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'                    => ['required', 'string', 'max:150'],
            'owner_name'              => ['required', 'string', 'max:150'],
            'branch_name'             => ['required', 'string', 'max:150'],
            'email'                   => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone'                   => ['nullable', 'string', 'max:40'],
            'password'                => ['required', 'string', 'min:6'],
            'owner_photo'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'mode'                    => ['required', 'in:single,multiple'],
            'branch_limit'            => ['nullable', 'integer', 'min:1', 'max:500'],
            'subscription_type'       => ['required', 'in:lifetime,expiring'],
            'subscription_amount'     => ['nullable', 'numeric', 'min:0'],
            'subscription_expires_at' => ['nullable', 'date'],
            'grace_days'              => ['nullable', 'integer', 'min:0', 'max:60'],
            'enabled_modules'         => ['nullable', 'array'],
        ]);

        $photoPath = null;
        if ($request->hasFile('owner_photo')) {
            $dir = public_path('uploads/avatars');
            File::ensureDirectoryExists($dir);
            $file = $request->file('owner_photo');
            $filename = 'owner-' . time() . '-' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $photoPath = 'uploads/avatars/' . $filename;
        }

        DB::transaction(function () use ($validated, $photoPath) {
            $baseSlug = Str::slug($validated['name']) ?: 'client';
            $slug = $baseSlug;
            $counter = 1;
            while (Tenant::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$counter}";
                $counter++;
            }

            $modules = ! empty($validated['enabled_modules'])
                ? array_values($validated['enabled_modules'])
                : array_keys(Tenant::AVAILABLE_MODULES);

            $tenant = Tenant::create([
                'name'                    => $validated['name'],
                'slug'                    => $slug,
                'owner_name'              => $validated['owner_name'],
                'email'                   => $validated['email'],
                'phone'                   => $validated['phone'] ?? null,
                'mode'                    => $validated['mode'],
                'branch_limit'            => $validated['mode'] === 'single' ? 1 : ($validated['branch_limit'] ?? null),
                'is_active'               => true,
                'subscription_type'       => $validated['subscription_type'],
                'subscription_amount'     => $validated['subscription_amount'] ?? 0,
                'subscription_starts_at'  => now(),
                'subscription_expires_at' => $validated['subscription_type'] === 'expiring'
                    ? ($validated['subscription_expires_at'] ?? now()->addMonth())
                    : null,
                'grace_days'              => $validated['grace_days'] ?? 7,
                'enabled_modules'         => $modules,
            ]);

            $branch = Branch::create([
                'tenant_id'       => $tenant->id,
                'name'            => $validated['branch_name'],
                'code'            => 'MAIN',
                'phone'           => $validated['phone'] ?? null,
                'is_primary'      => true,
                'enabled_modules' => $modules,
                'is_active'       => true,
            ]);

            User::create([
                'tenant_id'         => $tenant->id,
                'branch_id'         => $branch->id,
                'name'              => $validated['owner_name'],
                'email'             => $validated['email'],
                'password'          => Hash::make($validated['password']),
                'role'              => 'admin',
                'profile_photo'     => $photoPath,
                'email_verified_at' => now(),
            ]);

            SiteSetting::setForTenant($tenant->id, [
                'brand_name'    => $validated['name'],
                'brand_accent'  => '',
                'support_email' => $validated['email'],
                'support_phone' => $validated['phone'] ?? '',
            ]);
        });

        return redirect()->route('admin.tenants.index')
            ->with('success', 'New client organization, main branch, and admin account created.');
    }

    public function toggleStatus(Tenant $tenant): RedirectResponse
    {
        $tenant->update(['is_active' => ! $tenant->is_active]);

        return back()->with('success', "{$tenant->name} is now " . ($tenant->is_active ? 'ACTIVE' : 'SUSPENDED') . '.');
    }

    public function updateMode(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'mode'         => ['required', 'in:single,multiple'],
            'branch_limit' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $tenant->update([
            'mode'         => $data['mode'],
            'branch_limit' => $data['mode'] === 'single' ? 1 : ($data['branch_limit'] ?? null),
        ]);

        return back()->with('success', "Updated access mode for {$tenant->name}.");
    }

    public function updateSubscription(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'subscription_type'       => ['required', 'in:lifetime,expiring'],
            'subscription_amount'     => ['nullable', 'numeric', 'min:0'],
            'subscription_expires_at' => ['nullable', 'date'],
            'grace_days'              => ['nullable', 'integer', 'min:0', 'max:60'],
        ]);

        $tenant->update([
            'subscription_type'       => $data['subscription_type'],
            'subscription_amount'     => $data['subscription_amount'] ?? 0,
            'subscription_expires_at' => $data['subscription_type'] === 'expiring'
                ? ($data['subscription_expires_at'] ?? now()->addMonth())
                : null,
            'grace_days'              => $data['grace_days'] ?? 7,
        ]);

        return back()->with('success', "Updated subscription plan for {$tenant->name}.");
    }

    public function updateModules(Request $request, Tenant $tenant): RedirectResponse
    {
        $modules = array_values($request->input('enabled_modules', []));
        $tenant->update(['enabled_modules' => $modules]);

        return back()->with('success', "Updated enabled modules for {$tenant->name}.");
    }
}

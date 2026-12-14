<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    public function index()
    {
        $tenants = Tenant::withCount(['branches', 'users'])->latest()->get();

        $totalClients     = $tenants->count();
        $activeClients    = $tenants->where('is_active', true)->count();
        $suspendedClients = $tenants->where('is_active', false)->count();
        $singleModeCount  = $tenants->where('mode', 'single')->count();
        $multiModeCount   = $tenants->where('mode', 'multiple')->count();
        $totalBranches    = Branch::count();
        $totalTenantUsers = User::whereNotIn('role', ['super_admin', 'Super Admin'])->count();
        $totalRevenue     = (float) $tenants->sum('subscription_amount');

        $expiringSoon = $tenants->filter(function (Tenant $t) {
            return $t->is_active && ! $t->isLifetime() && $t->subscription_expires_at
                && ! $t->isExpired()
                && $t->subscription_expires_at->lessThanOrEqualTo(now()->addDays(15));
        });

        $graceClients = $tenants->filter(fn (Tenant $t) => $t->is_active && $t->isInGracePeriod());
        $expiredClients = $tenants->filter(fn (Tenant $t) => $t->is_active && $t->isBeyondGracePeriod());

        $recentTenants = $tenants->take(10);

        return view('admin.dashboard', compact(
            'totalClients',
            'activeClients',
            'suspendedClients',
            'singleModeCount',
            'multiModeCount',
            'totalBranches',
            'totalTenantUsers',
            'totalRevenue',
            'expiringSoon',
            'graceClients',
            'expiredClients',
            'recentTenants'
        ));
    }

    public function backup(): Response
    {
        $platformBrand = SiteSetting::getPlatformBrand();
        $slug = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($platformBrand['full_name'] ?: 'supermart-saas'));

        $payload = [
            'platform'    => $platformBrand['full_name'],
            'exported_at' => now()->toIso8601String(),
            'tenants'     => Tenant::with('branches')->get()->toArray(),
            'users'       => User::all()->toArray(),
            'settings'    => SiteSetting::all()->toArray(),
        ];

        $filename = trim($slug, '-') . '-platform-backup-' . now()->format('Y-m-d_His') . '.json';

        return response(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type'        => 'application/json',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}

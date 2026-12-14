<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantActive
{
    public function handle(Request $request, Closure $next, ?string $module = null): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // Super Admin must NEVER access client ERP operational routes
        if ($user->isSuperAdmin()) {
            abort(403, 'Super Admin accounts are restricted to the SaaS Control Center.');
        }

        $tenant = $user->tenant;

        if (! $tenant || ! $tenant->isEffectivelyActive()) {
            return response()->view('errors.tenant-suspended', [
                'tenant' => $tenant,
                'brand'  => SiteSetting::brandContext($tenant?->id),
            ], 403);
        }

        $request->attributes->set('active_tenant', $tenant);

        if ($module !== null && $module !== '') {
            if (! $tenant->hasModule($module)) {
                abort(403, "The '{$module}' module is not enabled for your organization.");
            }

            if ($user->branch && ! $user->branch->hasModule($module)) {
                abort(403, "The '{$module}' module is not enabled for your branch.");
            }
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStationAccess
{
    public function handle(Request $request, Closure $next, ?string $action = null): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $tenant = $user->tenant;
        if (! $tenant) {
            abort(403, 'No tenant assigned to this account.');
        }

        if ($action === 'create') {
            if (! $tenant->isMultiBranch() || ($tenant->branch_limit !== null && $tenant->branch_limit <= 1)) {
                abort(403, 'Single-branch plan does not allow creating additional branches.');
            }

            if ($tenant->branch_limit !== null && $tenant->branches()->count() >= $tenant->branch_limit) {
                abort(403, "Branch limit ({$tenant->branch_limit}) reached for your subscription plan.");
            }
        }

        return $next($request);
    }
}

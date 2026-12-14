<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Allow the request only when the signed-in tenant user holds the
     * given module permission (see App\Models\TenantRole::PERMISSIONS).
     *
     * Usage: ->middleware('permission:pos')
     *
     * This runs in addition to the tenant module-enabled checks
     * (EnsureTenantActive): the tenant must have the module enabled
     * AND the user's role must grant it.
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            abort(403, 'Super Admin accounts are restricted to the SaaS Control Center.');
        }

        if (! $user->hasPermission($module)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'You do not have permission to access this module. Please contact your account owner.',
                ], 403);
            }

            abort(403, 'You do not have permission to access this module. Please contact your account owner.');
        }

        return $next($request);
    }
}

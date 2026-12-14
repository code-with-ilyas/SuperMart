<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();
        $allowed = collect($roles)
            ->flatMap(fn ($r) => explode('|', $r))
            ->map(fn ($r) => strtolower(trim($r)))
            ->filter()
            ->all();

        $userRole = strtolower(trim((string) $user->role));
        $normalizedUserRole = $userRole === 'super admin' ? 'super_admin' : $userRole;

        foreach ($allowed as $role) {
            $normalizedAllowed = $role === 'super admin' ? 'super_admin' : $role;
            if ($normalizedUserRole === $normalizedAllowed) {
                return $next($request);
            }
        }

        abort(403, 'Unauthorized. You do not have permission to access this area.');
    }
}

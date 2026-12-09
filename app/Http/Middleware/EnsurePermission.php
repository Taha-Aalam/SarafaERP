<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Capability guard: the authenticated user must hold at least one of
     * the given capabilities (pipe-separated, resolved against the
     * role_permissions table via User::hasPermission()). Admins pass
     * implicitly. Missing/unknown capabilities deny by default.
     */
    public function handle(Request $request, Closure $next, string ...$capabilities): Response
    {
        $required = [];

        foreach ($capabilities as $chunk) {
            foreach (explode('|', $chunk) as $capability) {
                $capability = trim($capability);
                if ($capability !== '') {
                    $required[] = $capability;
                }
            }
        }

        $user = $request->user();

        if (! $user || ! $user->hasAnyPermission($required)) {
            abort(403, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}

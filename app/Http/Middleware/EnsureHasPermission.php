<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC gate (alias `rbac`): the route's name is the permission it needs. Admins skip it.
 * A protected route without a name can never be granted, so it is denied rather than left open.
 */
class EnsureHasPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $permission = $request->route()?->getName();

        abort_unless($user && $permission && $user->hasPermission($permission), 403);

        return $next($request);
    }
}

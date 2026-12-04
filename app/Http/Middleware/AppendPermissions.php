<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds `permissions` to the signed-in user wherever the API returns it (login, /user, settings...),
 * so the SPA can hide what the user may not do. The server still enforces every route.
 */
class AppendPermissions
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->user()?->append('permissions');

        return $next($request);
    }
}

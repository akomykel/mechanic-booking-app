<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Usage in routes:  PermissionMiddleware::class . ':bookings.view_all,bookings.view_own'  (any one is enough) */
class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $user = Auth::user();

        if (!$user || !$user->hasPermission(...$permissions)) {
            abort(403, 'You do not have access to this page.');
        }

        return $next($request);
    }
}

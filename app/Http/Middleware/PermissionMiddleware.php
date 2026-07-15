<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if ($user->user_role === 'super-admin') {
            return $next($request);
        }

        if (! $user->hasPermissionTo($permission)) {
            abort(403, 'Unauthorized. Missing permission: '.$permission);
        }

        return $next($request);
    }
}

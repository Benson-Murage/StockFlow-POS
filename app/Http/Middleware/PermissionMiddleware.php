<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if ($user->hasRole('super-admin')) {
            return $next($request);
        }

        if (! Permission::where('name', $permission)->where('guard_name', config('auth.defaults.guard', 'web'))->exists()
            || ! $user->hasPermissionTo($permission)) {
            abort(403, 'Unauthorized. Missing permission: '.$permission);
        }

        return $next($request);
    }
}

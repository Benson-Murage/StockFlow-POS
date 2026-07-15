<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        if (!$user || $user->user_role !== 'super-admin') {
            abort(403, 'Unauthorized. Super admin access required.');
        }

        return $next($request);
    }
}

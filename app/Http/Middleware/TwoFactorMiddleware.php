<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TwoFactorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->user_role === 'super-admin' && $user->two_factor_secret && ! $user->two_factor_confirmed_at) {
            return response()->json([
                'message' => 'Two-factor authentication confirmation required.',
                'requires_2fa' => true,
            ], 403);
        }

        return $next($request);
    }
}

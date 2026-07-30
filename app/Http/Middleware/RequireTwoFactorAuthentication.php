<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactorAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user && $user->user_role === 'super-admin' && $user->two_factor_confirmed_at) {
            $sessionKey = '2fa_verified_'.$user->id;
            $remember = $request->hasSession() && $request->session()->has($sessionKey);

            if (! $remember) {
                abort(403, 'Two-factor authentication confirmation required.');
            }
        }

        return $next($request);
    }
}

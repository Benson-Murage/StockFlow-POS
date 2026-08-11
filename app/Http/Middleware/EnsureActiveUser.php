<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    /**
     * Reject accounts deactivated after a session or API token was issued.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            if (auth('web')->check()) {
                auth('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account is inactive.',
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is inactive.',
            ]);
        }

        if ($user && $user->session_revoked_at) {
            $sessionCreatedAt = $request->session()->get('auth_created_at');

            if (!$sessionCreatedAt || $sessionCreatedAt->lt($user->session_revoked_at)) {
                if (auth('web')->check()) {
                    auth('web')->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Your session has been revoked. Please log in again.',
                    ], 403);
                }

                return redirect()->route('login')->withErrors([
                    'email' => 'Your session has been revoked. Please log in again.',
                ]);
            }
        }

        return $next($request);
    }
}

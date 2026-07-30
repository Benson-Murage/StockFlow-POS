<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class RateLimitMiddleware
{
    public function handle(Request $request, Closure $next, string $maxAttempts = '60,1', string $decaySeconds = '60', string $prefix = 'api'): Response
    {
        $key = $prefix.':'.($request->user()?->id ?? $request->ip());

        if (RateLimiter::tooManyAttempts($key, (int) str($maxAttempts)->explode(',')[0])) {
            return response()->json([
                'message' => 'Too many requests. Please try again later.',
            ], 429)->header('Retry-After', RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, (int) $decaySeconds);

        return $next($request);
    }
}

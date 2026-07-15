<?php

namespace App\Http\Middleware;

use App\Services\TokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Automatically refresh Sanctum API tokens that are approaching their
 * expiration so that long-lived mobile sessions do not suddenly disconnect.
 *
 * A refreshed token is returned to the client in the `X-New-Token` response
 * header. A short-lived cache entry prevents redundant refreshes on every
 * request while a token sits inside the refresh threshold.
 */
class RefreshTokenMiddleware
{
    /**
     * HTTP response header carrying the freshly issued token.
     *
     * @var string
     */
    public const NEW_TOKEN_HEADER = 'X-New-Token';

    /**
     * Create a new middleware instance.
     *
     * @param  TokenService  $tokenService  Injected token service.
     * @return void
     */
    public function __construct(protected TokenService $tokenService) {}

    /**
     * Handle an incoming request.
     *
     * @param  Request  $request  The incoming request.
     * @param  Closure  $next  The next middleware / controller.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Nothing to refresh when there is no authenticated token.
        if (! $request->user() || ! $request->user()->currentAccessToken()) {
            return $next($request);
        }

        /** @var PersonalAccessToken $token */
        $token = $request->user()->currentAccessToken();

        // Tokens without an expiration never need refreshing.
        if (! $token->expires_at) {
            return $next($request);
        }

        $threshold = (int) config('sanctum.refresh_threshold', 30);
        $expiresAt = $token->expires_at;

        // Token is still fresh - do not refresh.
        if ($expiresAt->gt(now()->addMinutes($threshold))) {
            return $next($request);
        }

        $cacheKey = 'token_refresh:'.$token->getKey();

        // A refresh was already issued for this token - avoid issuing another.
        if (Cache::has($cacheKey)) {
            return $next($request);
        }

        try {
            $newToken = $this->tokenService->handleTokenRefresh($request->user(), $request);

            // Remember that this token was refreshed for the remainder of the
            // threshold window so subsequent requests do not refresh again.
            Cache::put($cacheKey, true, now()->addMinutes($threshold));

            $response = $next($request);
            $response->headers->set(self::NEW_TOKEN_HEADER, $newToken);

            return $response;
        } catch (\Throwable $e) {
            Log::warning('Automatic token refresh failed.', [
                'token_id' => $token->getKey(),
                'user_id' => $token->tokenable_id ?? null,
                'error' => $e->getMessage(),
            ]);

            // Fail open: let the request continue with the existing token.
            return $next($request);
        }
    }
}

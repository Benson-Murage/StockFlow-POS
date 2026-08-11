<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $scriptSource = "'self' 'nonce-{$nonce}' https://cdn.jsdelivr.net https://unpkg.com https://cdnjs.cloudflare.com https://www.googletagmanager.com";

        // The stock Alpine CDN build used by the setup wizard evaluates its
        // directives dynamically. Limit this compatibility exception to the
        // unauthenticated local installer rather than weakening app-wide CSP.
        if ($request->is('install*')) {
            $scriptSource .= " 'unsafe-eval'";
        }

        // The desktop shell serves Laravel over a loopback HTTP address. A
        // browser that obeys upgrade-insecure-requests turns its own login
        // and Inertia requests into HTTPS, but the embedded PHP server does
        // not terminate TLS. Keep the upgrade requirement for real web hosts.
        $upgradeInsecureRequests = in_array($request->getHost(), ['127.0.0.1', 'localhost', '::1'], true)
            ? ''
            : 'upgrade-insecure-requests;';

        $csp = "default-src 'self'; ".
            "script-src {$scriptSource}; ".
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://unpkg.com https://fonts.bunny.net; ".
            "img-src 'self' data: https:; ".
            "font-src 'self' data: https://fonts.bunny.net; ".
            "connect-src 'self' ws: wss: https://www.google-analytics.com https://www.google.com; ".
            "frame-ancestors 'none'; ".
            "base-uri 'self'; ".
            "form-action 'self'; ".
            $upgradeInsecureRequests;

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');
        $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');

        return $response;
    }
}

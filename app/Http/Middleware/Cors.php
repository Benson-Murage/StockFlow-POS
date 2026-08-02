<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Cors
{
    protected $allowedOrigins = [
        'https://localhost:8000',
        'https://127.0.0.1:8000',
        'https://localhost:5173',
        'https://127.0.0.1:5173',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $origin = $request->headers->get('Origin');

        $allowedOrigins = $this->allowedOrigins;

        $envOrigins = env('CORS_ALLOWED_ORIGINS', '');
        if ($envOrigins) {
            $envOrigins = array_map('trim', explode(',', $envOrigins));
            $allowedOrigins = array_merge($allowedOrigins, $envOrigins);
        }

        if ($origin && in_array($origin, $allowedOrigins)) {
            header('Access-Control-Allow-Origin: '.$origin);
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-TOKEN');
            header('Access-Control-Allow-Credentials: true');
        }

        if ($request->getMethod() === 'OPTIONS') {
            return response('', 204);
        }

        return $next($request);
    }
}

<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
            \App\Http\Middleware\SanitizeInputMiddleware::class,
            \App\Http\Middleware\SecurityHeadersMiddleware::class,
        ]);

        $middleware->alias([
            'check.installed' => \App\Http\Middleware\CheckInstalled::class,
            'superadmin' => \App\Http\Middleware\IsSuperAdmin::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'cors' => \App\Http\Middleware\Cors::class,
            'security.headers' => \App\Http\Middleware\SecurityHeadersMiddleware::class,
            'refresh.token' => \App\Http\Middleware\RefreshTokenMiddleware::class,
            'rate.limit.api' => \App\Http\Middleware\RateLimitMiddleware::class,
            'active.user' => \App\Http\Middleware\EnsureActiveUser::class,
            '2fa.confirmed' => \App\Http\Middleware\TwoFactorMiddleware::class,
        ]);

        $middleware->appendToGroup('api', [
            \App\Http\Middleware\RefreshTokenMiddleware::class,
            \App\Http\Middleware\RateLimitMiddleware::class,
        ]);

        // Apply automatic token refresh to all API routes.
        $middleware->appendToGroup('api', [
            \App\Http\Middleware\RefreshTokenMiddleware::class,
        ]);

        // Rate limit sensitive forms
        $middleware->validateCsrfTokens(except: [
            '/api/*',
            '/install/*',
            '/automation/backup/run',
            '/dashboard/summary',
            '/dashboard/sold-items-summary',
            '/products/import',
            '/products/export',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() === 403) {
                $permission = $e->getMessage();
                $permission = str_replace('Unauthorized. Missing permission: ', '', $permission);

                return Inertia::render('Auth/Forbidden', [
                    'permission' => $permission,
                    'availablePermissions' => \Spatie\Permission\Models\Permission::all(['name'])->map(fn ($p) => [
                        'name' => $p->name,
                        'label' => ucwords(str_replace(['-', '_'], ' ', $p->name)),
                    ]),
                ]);
            }
        });
    })->create();

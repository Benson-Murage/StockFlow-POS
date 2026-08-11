<?php

namespace App\Http\Middleware;

use App\Models\PermissionRequest;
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

        if ($user->hasPermissionTo($permission)) {
            return $next($request);
        }

        $activeRequest = PermissionRequest::where('user_id', $user->id)
            ->where('permission_name', $permission)
            ->approved()
            ->first();

        if ($activeRequest) {
            return $next($request);
        }

        $singleUseOverride = PermissionRequest::where('user_id', $user->id)
            ->where('permission_name', $permission)
            ->where('status', 'approved')
            ->where('used', false)
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if ($singleUseOverride) {
            $singleUseOverride->update([
                'used' => true,
                'used_at' => now(),
            ]);

            return $next($request);
        }

        $expiredRequest = PermissionRequest::where('user_id', $user->id)
            ->where('permission_name', $permission)
            ->where('expires_at', '<=', now())
            ->latest()
            ->first();

        if ($expiredRequest) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => 'Permission expired.',
                    'permission' => $permission,
                ], 403);
            }

            return redirect()->to($this->homeRouteFor($user))->with('error', 'Your permission for ' . str_replace(['-', '_'], ' ', $permission) . ' has expired.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Unauthorized. Missing permission: '.$permission,
                'can_request' => true,
                'permission' => $permission,
            ], 403);
        }

        abort(403, 'Unauthorized. Missing permission: '.$permission);
    }

    protected function homeRouteFor($user): string
    {
        if ($user && $user->hasPermissionTo('dashboard')) {
            return '/dashboard';
        }

        $landing = [
            'pos' => '/pos',
            'sales' => '/sales',
            'products' => '/products',
            'customers' => '/customers',
            'vendors' => '/vendors',
            'inventory' => '/inventory',
            'collections' => '/collections',
            'expenses' => '/expenses',
            'charges' => '/charges',
            'quotations' => '/quotations',
            'sold-items' => '/sold-items',
            'purchases' => '/purchases',
            'payments' => '/payments',
            'reports' => '/reports/dailycash',
            'reloads' => '/reloads',
            'cheques' => '/cheques',
            'settings' => '/settings',
            'stores' => '/stores',
            'users' => '/users',
            'media' => '/media',
        ];

        foreach ($landing as $permission => $path) {
            if ($user && $user->hasPermissionTo($permission)) {
                return $path;
            }
        }

        return '/';
    }
}

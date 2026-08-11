<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
      * Display the login view.
      */
    public function create(): Response
    {
        $version = config('version.version');

        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'version' => $version,
        ]);
    }

    /**
      * Handle an incoming authentication request.
      */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();
        $request->session()->put('auth_created_at', now());

        $user = $request->user();

        Log::info('User logged in', [
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'email' => $user?->email,
        ]);

        if ($user && $user->user_role === 'super-admin') {
            if ($user->two_factor_secret && ! $user->two_factor_confirmed_at) {
                return redirect()->route('two-factor.challenge');
            }

            if ($user->two_factor_confirmed_at && ! $request->session()->has('2fa_verified_'.$user->id)) {
                return redirect()->route('two-factor.challenge');
            }
        }

        return redirect()->intended($this->homeRouteFor($user));
    }

    /**
      * Resolve the first navigable route for the authenticated user.
      * Falls back to the dashboard for users with the dashboard permission,
      * otherwise the first page their role can access.
      */
    protected function homeRouteFor($user): string
    {
        if ($user && $user->hasPermissionTo('dashboard')) {
            return route('dashboard', absolute: false);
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

    /**
      * Destroy an authenticated session.
      */
    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();

        Log::info('User logged out', [
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'email' => $user?->email,
        ]);

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}

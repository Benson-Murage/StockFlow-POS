<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TwoFactorChallengeController extends Controller
{
    public function create()
    {
        $user = Auth::user();

        if (! $user || $user->user_role !== 'super-admin' || ! $user->two_factor_confirmed_at) {
            return redirect()->route('dashboard');
        }

        if (session()->has('2fa_verified_'.$user->id)) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/TwoFactorChallenge');
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = Auth::user();

        if (! $user || $user->user_role !== 'super-admin' || ! $user->two_factor_confirmed_at) {
            return redirect()->route('dashboard');
        }

        $totp = app(\App\Services\TotpService::class);
        $secret = decrypt($user->two_factor_secret);

        if (! $totp->verify($secret, $request->input('code'))) {
            return back()->withErrors([
                'code' => ['The provided two-factor code is invalid.'],
            ]);
        }

        $request->session()->put('2fa_verified_'.$user->id, true);

        return redirect()->intended('/dashboard');
    }
}

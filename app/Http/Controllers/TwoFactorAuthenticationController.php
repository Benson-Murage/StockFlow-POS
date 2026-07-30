<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TwoFactorAuthenticationController extends Controller
{
    public function confirm(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = Auth::user();

        if (! $user || $user->user_role !== 'super-admin') {
            throw ValidationException::withMessages([
                'code' => ['Two-factor authentication is not required for your role.'],
            ]);
        }

        if (! $user->two_factor_secret) {
            throw ValidationException::withMessages([
                'code' => ['Two-factor authentication is not enabled for this account.'],
            ]);
        }

        if (! Hash::check($request->input('code'), $user->two_factor_recovery_codes)) {
            throw ValidationException::withMessages([
                'code' => ['The provided two-factor code is invalid.'],
            ]);
        }

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
        ])->save();

        return response()->json([
            'message' => 'Two-factor authentication confirmed successfully.',
        ]);
    }

    public function enable(Request $request)
    {
        $request->validate([
            'secret' => ['required', 'string'],
            'recovery_codes' => ['required', 'string'],
        ]);

        $user = Auth::user();

        if (! $user || $user->user_role !== 'super-admin') {
            throw ValidationException::withMessages([
                'secret' => ['Two-factor authentication setup is limited to super-admin users.'],
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => encrypt($request->input('secret')),
            'two_factor_recovery_codes' => Hash::make($request->input('recovery_codes')),
            'two_factor_confirmed_at' => null,
        ])->save();

        return response()->json([
            'message' => 'Two-factor authentication enabled. Please confirm with a recovery code.',
        ]);
    }

    public function disable(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = Auth::user();

        if (! $user || $user->user_role !== 'super-admin') {
            throw ValidationException::withMessages([
                'code' => ['Two-factor authentication is not enabled for this account.'],
            ]);
        }

        if (! Hash::check($request->input('code'), $user->two_factor_recovery_codes)) {
            throw ValidationException::withMessages([
                'code' => ['The provided two-factor code is invalid.'],
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return response()->json([
            'message' => 'Two-factor authentication disabled successfully.',
        ]);
    }
}

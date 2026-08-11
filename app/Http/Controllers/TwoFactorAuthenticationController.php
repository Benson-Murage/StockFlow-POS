<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TwoFactorAuthenticationController extends Controller
{
    public function __construct(private TotpService $totp) {}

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

        $code = $request->input('code');
        $secret = decrypt($user->two_factor_secret);
        $usedRecovery = false;
        if (! $this->totp->verify($secret, $code)) {
            $usedRecovery = $this->consumeRecoveryCode($user, $code);
            if (! $usedRecovery) {
                throw ValidationException::withMessages([
                    'code' => ['The provided two-factor code is invalid.'],
                ]);
            }
        }

        if (! $user->two_factor_confirmed_at) {
            $user->forceFill([
                'two_factor_confirmed_at' => now(),
            ])->save();
        }
        $request->session()->put('2fa_verified_'.$user->id, true);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => $usedRecovery ? '2fa_recovery_used' : '2fa_confirmed',
            'model_type' => User::class,
            'model_id' => $user->id,
            'old_values' => null,
            'new_values' => ['two_factor_confirmed_at' => $user->two_factor_confirmed_at?->toDateTimeString()],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
        ]);

        return response()->json([
            'message' => 'Two-factor authentication confirmed successfully.',
        ]);
    }

    public function enable(Request $request)
    {
        $request->validate([
            'secret' => ['nullable', 'string'],
            'recovery_codes' => ['nullable', 'string'],
        ]);

        $user = Auth::user();

        if (! $user || $user->user_role !== 'super-admin') {
            throw ValidationException::withMessages([
                'secret' => ['Two-factor authentication setup is limited to super-admin users.'],
            ]);
        }

        $totp = app(\App\Services\TotpService::class);
        $secret = $request->input('secret') ?: $totp->generateSecret();
        $codesInput = $request->input('recovery_codes');
        $codes = $codesInput ? $this->parseRecoveryCodes($codesInput) : $this->generateRecoveryCodes();
        if (count($codes) < 8) {
            $codes = $this->generateRecoveryCodes();
        }
        $hashedCodes = array_map(fn ($code) => Hash::make($code), $codes);

        $user->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => json_encode($hashedCodes),
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLog::create([
            'user_id' => $user->id,
            'action' => '2fa_enabled',
            'model_type' => User::class,
            'model_id' => $user->id,
            'old_values' => null,
            'new_values' => ['two_factor_secret' => '[REDACTED]', 'recovery_codes_count' => count($codes)],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
        ]);

        return response()->json([
            'message' => 'Two-factor authentication enabled. Please confirm with a recovery code.',
            'secret' => $secret,
            'recovery_codes' => implode("\n", $codes),
            'qr_code_url' => $totp->getQrCodeUrl('StockFlowPOS', $user->email, $secret),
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

        $code = $request->input('code');
        if (! $this->totp->verify(decrypt($user->two_factor_secret), $code) && ! $this->consumeRecoveryCode($user, $code)) {
            throw ValidationException::withMessages([
                'code' => ['The provided two-factor code is invalid.'],
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLog::create([
            'user_id' => $user->id,
            'action' => '2fa_disabled',
            'model_type' => User::class,
            'model_id' => $user->id,
            'old_values' => ['two_factor_secret' => '[REDACTED]', 'two_factor_recovery_codes' => '[REDACTED]', 'two_factor_confirmed_at' => $user->two_factor_confirmed_at?->toDateTimeString()],
            'new_values' => ['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
        ]);

        return response()->json([
            'message' => 'Two-factor authentication disabled successfully.',
        ]);
    }

    protected function parseRecoveryCodes(string $input): array
    {
        $codes = preg_split('/[\r\n,]+/', $input);
        $codes = array_map('trim', $codes);
        $codes = array_filter($codes, fn ($code) => $code !== '');

        return array_values($codes);
    }

    protected function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $codes[] = str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
        }
        return $codes;
    }

    protected function getRecoveryCodes(User $user): array
    {
        $raw = $user->two_factor_recovery_codes;

        if (empty($raw)) {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    protected function matchesRecoveryCode(string $code, array $hashedCodes): bool
    {
        foreach ($hashedCodes as $hashedCode) {
            if (Hash::check($code, $hashedCode)) {
                return true;
            }
        }

        return false;
    }

    protected function consumeRecoveryCode(User $user, string $code): bool
    {
        $codes = $this->getRecoveryCodes($user);
        foreach ($codes as $index => $hash) {
            if (Hash::check($code, $hash)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => json_encode(array_values($codes))])->save();
                return true;
            }
        }
        return false;
    }
}

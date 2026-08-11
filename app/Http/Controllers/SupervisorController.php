<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PermissionRequest;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SupervisorController extends Controller
{
    public function __construct(private TotpService $totp) {}

    public function authorize(Request $request)
    {
        $request->validate([
            'permission_name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'size:6'],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:60'],
            'admin_identifier' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string'],
            'action' => ['nullable', 'string', 'max:255'],
            'resource_type' => ['nullable', 'string', 'max:255'],
            'resource_id' => ['nullable', 'integer'],
        ]);

        $admin = User::where('email', $request->admin_identifier)
            ->orWhere('user_name', $request->admin_identifier)
            ->first();

        if (!$admin || !$admin->hasRole('super-admin')) {
            $this->logFailedAttempt($request, 'invalid_admin');
            return response()->json([
                'success' => false,
                'message' => 'Invalid supervisor credentials.',
            ], 403);
        }

        $settings = $admin->supervisor_settings ?? [];
        $requirePassword = $settings['require_password'] ?? false;

        if ($requirePassword && empty($request->password)) {
            $this->logFailedAttempt($request, 'missing_password', $admin);
            return response()->json([
                'success' => false,
                'message' => 'Password is required for supervisor override.',
            ], 403);
        }

        if ($requirePassword && !Hash::check($request->password, $admin->password)) {
            $this->logFailedAttempt($request, 'invalid_password', $admin);
            return response()->json([
                'success' => false,
                'message' => 'Invalid supervisor password.',
            ], 403);
        }

        if (!$admin->two_factor_secret || !$admin->two_factor_confirmed_at) {
            $this->logFailedAttempt($request, '2fa_not_enabled', $admin);
            return response()->json([
                'success' => false,
                'message' => 'Supervisor does not have 2FA enabled.',
            ], 403);
        }

        $secret = decrypt($admin->two_factor_secret);
        $code = $request->input('code');

        if (!$this->totp->verify($secret, $code)) {
            $this->logFailedAttempt($request, 'invalid_2fa', $admin);
            return response()->json([
                'success' => false,
                'message' => 'Invalid 2FA code.',
            ], 403);
        }

        $cashier = Auth::user();
        $duration = $request->duration_minutes ?? ($settings['default_duration'] ?? 5);

        if ($duration <= 1) {
            $duration = 1;
        }

        $expiresAt = now()->addMinutes($duration);

        $permissionRequest = PermissionRequest::create([
            'user_id' => $cashier->id,
            'approved_by' => $admin->id,
            'permission_name' => $request->permission_name,
            'action' => $request->action,
            'resource_type' => $request->resource_type,
            'resource_id' => $request->resource_id,
            'reason' => 'Supervisor override by ' . $admin->name,
            'admin_note' => 'Authorized via supervisor override',
            'status' => 'approved',
            'approved_at' => now(),
            'expires_at' => $expiresAt,
            'used' => false,
        ]);

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'supervisor_override',
            'model_type' => PermissionRequest::class,
            'model_id' => $permissionRequest->id,
            'old_values' => null,
            'new_values' => [
                'permission_name' => $request->permission_name,
                'action' => $request->action,
                'resource_type' => $request->resource_type,
                'resource_id' => $request->resource_id,
                'cashier_id' => $cashier->id,
                'cashier_name' => $cashier->name,
                'duration_minutes' => $duration,
                'expires_at' => $expiresAt->toDateTimeString(),
                'require_password' => $requirePassword,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Supervisor override granted for {$duration} minute(s).",
            'expires_at' => $expiresAt->toDateTimeString(),
            'single_use' => $request->action ? true : false,
        ]);
    }

    private function logFailedAttempt(Request $request, string $reason, ?User $admin = null): void
    {
        AuditLog::create([
            'user_id' => $admin?->id ?? null,
            'action' => 'supervisor_override_failed',
            'model_type' => User::class,
            'model_id' => $admin?->id ?? 0,
            'old_values' => null,
            'new_values' => [
                'reason' => $reason,
                'permission_name' => $request->permission_name,
                'admin_identifier' => $request->admin_identifier,
                'ip_address' => $request->ip(),
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
        ]);
    }
}

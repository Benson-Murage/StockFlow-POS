<?php

namespace App\Listeners;

use App\Models\AuditLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class LogAuthenticationEvent
{
    /**
     * Dispatch Laravel authentication events to their event-specific logger.
     */
    public function handle(Login|Logout|Failed|Lockout $event): void
    {
        match (true) {
            $event instanceof Login => $this->handleLogin($event),
            $event instanceof Logout => $this->handleLogout($event),
            $event instanceof Failed => $this->handleFailed($event),
            $event instanceof Lockout => $this->handleLockout($event),
        };
    }

    public function handleLogin(Login $event): void
    {
        $this->log('login', $event->user, null, [
            'user_id' => $event->user->id,
            'email' => $event->user->email,
            'name' => $event->user->name,
        ]);
    }

    public function handleLogout(Logout $event): void
    {
        $user = $event->user;
        if ($user) {
            $this->log('logout', $user, null, [
                'user_id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
            ]);
        }
    }

    public function handleFailed(Failed $event): void
    {
        $reason = 'Invalid credentials';
        if (isset($event->reason)) {
            $reason = is_object($event->reason) && method_exists($event->reason, 'getMessage')
                ? $event->reason->getMessage()
                : (string) $event->reason;
        } elseif (isset($event->credentials['email'])) {
            $reason = 'Invalid credentials for: '.$event->credentials['email'];
        }

        $this->log('login_failed', null, null, [
            'email' => $event->credentials['email'] ?? null,
            'reason' => $reason,
        ]);
    }

    public function handleLockout(Lockout $event): void
    {
        $this->log('login_lockout', null, null, [
            'email' => $event->request->input('email'),
            'throttle_key' => method_exists($event, 'throttleKey') ? $event->throttleKey : ($event->request->fingerprint() ?? null),
        ]);
    }

    private function log(string $event, ?object $user, ?array $oldValues, ?array $newValues): void
    {
        AuditLog::create([
            'user_id' => $user?->id ?? Auth::id(),
            'action' => $event,
            'model_type' => $user ? get_class($user) : null,
            'model_id' => $user?->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'url' => Request::fullUrl(),
            'method' => Request::method(),
            'metadata' => [
                'event' => $event,
                'auth_event' => true,
            ],
        ]);
    }
}

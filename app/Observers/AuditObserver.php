<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditObserver
{
    private const SENSITIVE_FIELDS = [
        'password',
        'password_hash',
        'password_confirmation',
        'api_token',
        'api_key',
        'secret',
        'token',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'private_key',
        'access_token',
        'refresh_token',
        'client_secret',
        'consumer_key',
        'consumer_secret',
        'passkey',
        'callback_secret',
        'mpesa_passkey',
        'mpesa_consumer_secret',
        'mpesa_access_token',
    ];

    public function created($model): void
    {
        $this->log('created', $model, null, $model->getAttributes());
    }

    public function updated($model): void
    {
        $this->log('updated', $model, $model->getOriginal(), $model->getAttributes());
    }

    public function deleted($model): void
    {
        $this->log('deleted', $model, $model->getAttributes(), null);
    }

    public function restored($model): void
    {
        $this->log('restored', $model, null, $model->getAttributes());
    }

    private function log(string $event, $model, ?array $oldValues, ?array $newValues): void
    {
        if (! is_object($model) || ! class_exists(get_class($model))) {
            return;
        }

        $userId = Auth::id();
        $request = request();
        $userAgent = $request ? $request->userAgent() : null;
        $ipAddress = $request ? $request->ip() : null;
        $url = $request ? $request->fullUrl() : null;
        $method = $request ? $request->method() : null;

        AuditLog::create([
            'user_id' => $userId,
            'action' => $event,
            'model_type' => get_class($model),
            'model_id' => $model->id ?? null,
            'old_values' => $oldValues ? $this->filterSensitive($oldValues) : null,
            'new_values' => $newValues ? $this->filterSensitive($newValues) : null,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'url' => $url,
            'method' => $method,
            'metadata' => [
                'model_class' => get_class($model),
                'event' => $event,
            ],
        ]);
    }

    private function filterSensitive(array $values): array
    {
        return collect($values)
            ->reject(function ($value, string $key) {
                return in_array(strtolower($key), self::SENSITIVE_FIELDS, true);
            })
            ->toArray();
    }
}

<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditObserver
{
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
            'old_values' => $oldValues,
            'new_values' => $newValues,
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
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class HealthController extends Controller
{
    public function check(): JsonResponse
    {
        $startTime = microtime(true);
        $checks = [
            'database' => $this->checkDatabase(),
            'cache' => $this->checkCache(),
            'storage' => $this->checkStorage(),
            'queue' => $this->checkQueue(),
        ];

        $status = 'ok';
        foreach ($checks as $check) {
            if (! $check['status']) {
                $status = 'degraded';
                break;
            }
        }

        if ($status === 'degraded') {
            foreach ($checks as $check) {
                if ($check['status'] === false && in_array($check['error'] ?? '', ['Connection refused', 'SQLSTATE', 'could not find driver', 'No such file or directory'])) {
                    $status = 'down';
                    break;
                }
            }
        }

        return response()->json([
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
            'service' => 'StockFlowPOS',
            'version' => config('version.version', '1.5.9'),
            'checks' => $checks,
            'uptime' => defined('LARAVEL_START') ? (int) round(microtime(true) - LARAVEL_START) : 0,
            'memory_usage' => memory_get_usage(),
            'memory_peak' => memory_get_peak_usage(),
        ], $status === 'down' ? 503 : 200);
    }

    private function checkDatabase(): array
    {
        $start = microtime(true);
        try {
            DB::connection()->getPdo();
            $responseTime = (int) round((microtime(true) - $start) * 1000);

            return [
                'status' => true,
                'response_time' => $responseTime,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            $responseTime = (int) round((microtime(true) - $start) * 1000);

            return [
                'status' => false,
                'response_time' => $responseTime,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function checkCache(): array
    {
        $start = microtime(true);
        try {
            $key = 'health_check_'.uniqid();
            Cache::put($key, 'ok', 10);
            $value = Cache::get($key);
            Cache::forget($key);
            $responseTime = (int) round((microtime(true) - $start) * 1000);

            return [
                'status' => $value === 'ok',
                'response_time' => $responseTime,
                'error' => $value === 'ok' ? null : 'Cache read/write mismatch',
            ];
        } catch (\Throwable $e) {
            $responseTime = (int) round((microtime(true) - $start) * 1000);

            return [
                'status' => false,
                'response_time' => $responseTime,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function checkStorage(): array
    {
        $start = microtime(true);
        try {
            $disk = Storage::disk(config('filesystems.default'));
            $writable = $disk->isWritable('/');
            $responseTime = (int) round((microtime(true) - $start) * 1000);

            return [
                'status' => $writable,
                'writable' => $writable,
                'response_time' => $responseTime,
                'error' => $writable ? null : 'Storage disk is not writable',
            ];
        } catch (\Throwable $e) {
            $responseTime = (int) round((microtime(true) - $start) * 1000);

            return [
                'status' => false,
                'writable' => false,
                'response_time' => $responseTime,
                'error' => $e->getMessage(),
            ];
        }
    }

    private function checkQueue(): array
    {
        $start = microtime(true);
        try {
            $connection = config('queue.default');
            $queue = Queue::connection();

            if ($connection === 'sync') {
                $responseTime = (int) round((microtime(true) - $start) * 1000);

                return [
                    'status' => true,
                    'connection' => $connection,
                    'response_time' => $responseTime,
                    'error' => null,
                ];
            }

            if ($connection === 'database') {
                if (! Schema::hasTable('jobs')) {
                    throw new \Exception('Jobs table not found');
                }
            } elseif ($connection === 'redis') {
                try {
                    \Illuminate\Support\Facades\Redis::ping();
                } catch (\Throwable $e) {
                    throw new \Exception('Redis connection failed: '.$e->getMessage());
                }
            }

            $responseTime = (int) round((microtime(true) - $start) * 1000);

            return [
                'status' => true,
                'connection' => $connection,
                'response_time' => $responseTime,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            $responseTime = (int) round((microtime(true) - $start) * 1000);

            return [
                'status' => false,
                'connection' => config('queue.default'),
                'response_time' => $responseTime,
                'error' => $e->getMessage(),
            ];
        }
    }
}

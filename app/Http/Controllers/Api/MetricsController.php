<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MpesaPayment;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class MetricsController extends Controller
{
    public function index(): JsonResponse
    {
        $data = Cache::remember('api.metrics', 300, function () {
            $connection = Config::get('database.default');

            return [
                'sales_today' => $this->getSalesMetrics(now()->startOfDay(), now()->endOfDay()),
                'sales_this_week' => $this->getSalesMetrics(now()->startOfWeek(), now()->endOfWeek()),
                'sales_this_month' => $this->getSalesMetrics(now()->startOfMonth(), now()->endOfMonth()),
                'low_stock_products' => $this->getLowStockCount(),
                'pending_orders' => Sale::where('status', 'pending')->count(),
                'active_users' => User::where('is_active', 1)->count(),
                'mpesa_pending' => MpesaPayment::where('status', 'pending')->count(),
                'database_size' => $this->getDatabaseSize($connection),
                'cache_hit_rate' => $this->getCacheHitRate(),
            ];
        });

        return response()->json($data);
    }

    private function getSalesMetrics($start, $end): array
    {
        $query = Sale::whereBetween('sale_date', [$start, $end])
            ->whereIn('status', ['completed', 'paid']);

        return [
            'count' => (int) $query->count(),
            'revenue' => (float) $query->sum('total_amount'),
            'profit' => (float) $query->sum('profit_amount'),
        ];
    }

    private function getLowStockCount(): int
    {
        $connection = Config::get('database.default');

        if ($connection === 'sqlite') {
            return ProductStock::whereRaw('quantity <= COALESCE((SELECT alert_quantity FROM products WHERE products.id = product_stocks.product_id), 0)')
                ->where('quantity', '>', 0)
                ->count();
        }

        return ProductStock::whereRaw('quantity <= COALESCE((SELECT alert_quantity FROM products WHERE products.id = product_stocks.product_id), 0)')
            ->where('quantity', '>', 0)
            ->count();
    }

    private function getDatabaseSize(string $connection): int
    {
        try {
            if ($connection === 'mysql' || $connection === 'mariadb') {
                $result = DB::selectOne('SELECT SUM(data_length + index_length) as size FROM information_schema.tables WHERE table_schema = DATABASE()');

                return (int) ($result->size ?? 0);
            }

            if ($connection === 'pgsql') {
                $result = DB::selectOne('SELECT pg_database_size(current_database()) as size');

                return (int) ($result->size ?? 0);
            }

            if ($connection === 'sqlite') {
                $database = Config::get('database.connections.sqlite.database');
                $database = $database ?: database_path('database.sqlite');

                return is_file($database) ? filesize($database) : 0;
            }
        } catch (\Throwable $e) {
            return 0;
        }

        return 0;
    }

    private function getCacheHitRate(): ?float
    {
        try {
            $store = Cache::getStore();
            $driver = Config::get('cache.default');

            if ($driver === 'redis') {
                $redis = \Illuminate\Support\Facades\Redis::connection('cache');
                $info = $redis->info('stats');
                $hits = (int) ($info['keyspace_hits'] ?? 0);
                $misses = (int) ($info['keyspace_misses'] ?? 0);
                $total = $hits + $misses;

                if ($total === 0) {
                    return null;
                }

                return round(($hits / $total) * 100, 2);
            }

            return null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}

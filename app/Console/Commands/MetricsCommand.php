<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\MetricsController;
use Illuminate\Console\Command;
use Illuminate\Http\JsonResponse;

class MetricsCommand extends Command
{
    protected $signature = 'metrics';

    protected $description = 'Display application metrics summary';

    public function handle(): int
    {
        $controller = new MetricsController;
        $response = $controller->index();

        if ($response instanceof JsonResponse) {
            $data = json_decode($response->getContent(), true);

            $this->line('=== StockFlowPOS Metrics ===');
            $this->line('');

            $this->line('Sales Today:');
            $this->line('  Count:   '.($data['sales_today']['count'] ?? 0));
            $this->line('  Revenue: '.number_format($data['sales_today']['revenue'] ?? 0, 2));
            $this->line('  Profit:  '.number_format($data['sales_today']['profit'] ?? 0, 2));
            $this->line('');

            $this->line('Sales This Week:');
            $this->line('  Count:   '.($data['sales_this_week']['count'] ?? 0));
            $this->line('  Revenue: '.number_format($data['sales_this_week']['revenue'] ?? 0, 2));
            $this->line('  Profit:  '.number_format($data['sales_this_week']['profit'] ?? 0, 2));
            $this->line('');

            $this->line('Sales This Month:');
            $this->line('  Count:   '.($data['sales_this_month']['count'] ?? 0));
            $this->line('  Revenue: '.number_format($data['sales_this_month']['revenue'] ?? 0, 2));
            $this->line('  Profit:  '.number_format($data['sales_this_month']['profit'] ?? 0, 2));
            $this->line('');

            $this->line('Low Stock Products: '.($data['low_stock_products'] ?? 0));
            $this->line('Pending Orders:      '.($data['pending_orders'] ?? 0));
            $this->line('Active Users:        '.($data['active_users'] ?? 0));
            $this->line('MPesa Pending:       '.($data['mpesa_pending'] ?? 0));
            $this->line('Database Size:       '.$this->formatBytes($data['database_size'] ?? 0));
            $this->line('Cache Hit Rate:      '.($data['cache_hit_rate'] !== null ? $data['cache_hit_rate'].'%' : 'N/A'));

            return 0;
        }

        $this->error('Unexpected response from metrics.');

        return 1;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2).' '.$units[$i];
    }
}

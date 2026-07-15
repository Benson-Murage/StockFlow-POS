<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$store_id = session('store_id', \App\Models\User::find(16)->store_id);
$isAdmin = true;

$totalSaleAmount = \App\Models\Sale::selectRaw('date(sale_date) as date, SUM(total_amount) as sale, 0 as cash, SUM(profit_amount) as profit')
    ->whereBetween('sale_date', [now()->startOfMonth()->subMonths(3), now()])
    ->groupBy('date');

$totalPayments = \App\Models\Transaction::selectRaw('date(transaction_date) as date, 0 as sale, SUM(amount) as cash, 0 as profit')
    ->whereBetween('transaction_date', [now()->startOfMonth()->subMonths(3), now()])
    ->where('payment_method', 'Cash')
    ->groupBy('date');

$saleChart = $totalSaleAmount->unionAll($totalPayments)
    ->orderBy('date')
    ->get()
    ->groupBy('date')
    ->map(function ($g, $d) {
        return [
            'date' => $g->first()->date,
            'sale' => $g->whereNotNull('sale')->sum('sale'),
            'cash' => $g->whereNotNull('cash')->sum('cash'),
            'profit' => $g->whereNotNull('profit')->sum('profit'),
        ];
    })->values()->toArray();

echo json_encode($saleChart, JSON_PRETTY_PRINT);
echo "\n";
echo "sale_date sample: " . \App\Models\Sale::value('sale_date') . "\n";
echo "profit_amount sample: " . \App\Models\Sale::value('profit_amount') . "\n";
echo "pm sample: " . \App\Models\Transaction::value('payment_method') . "\n";

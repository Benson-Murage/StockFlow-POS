<?php

namespace App\Services;

use App\Models\CashLog;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseTransaction;
use App\Models\SalaryRecord;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\ScheduledReport;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function getDailyCashReport(string $transactionDate, ?int $userId, int|string|null $storeId): array
    {
        if (empty($transactionDate)) {
            $transactionDate = Carbon::today()->toDateString();
        }

        $stores = Store::forCurrentUser()->select('id', 'name')->get();
        $users = $this->getUsersForFilter();

        $cashLogs = CashLog::where('cash_logs.transaction_date', $transactionDate)
            ->select(
                'cash_logs.transaction_date',
                'description',
                'cash_logs.amount',
                'cash_logs.source',
                'contacts.name',
                'transactions.sales_id',
                DB::raw('CASE WHEN cash_logs.amount > 0 THEN cash_logs.amount ELSE 0 END AS cash_in'),
                DB::raw('CASE WHEN cash_logs.amount < 0 THEN ABS(cash_logs.amount) ELSE 0 END AS cash_out'),
                DB::raw('
                    CASE 
                        WHEN cash_logs.source = "sales" THEN transactions.transaction_type 
                        WHEN cash_logs.source = "purchases" THEN purchase_transactions.transaction_type 
                        ELSE NULL 
                    END AS transaction_type
                ')
            )
            ->leftJoin('contacts', 'cash_logs.contact_id', '=', 'contacts.id')
            ->leftJoin('transactions', function ($join) {
                $join->on('cash_logs.reference_id', '=', 'transactions.id')
                    ->where('cash_logs.source', '=', 'sales');
            })
            ->leftJoin('purchase_transactions', function ($join) {
                $join->on('cash_logs.reference_id', '=', 'purchase_transactions.id')
                    ->where('cash_logs.source', '=', 'purchases');
            });

        if ($userId && $userId !== 'All') {
            $cashLogs->where('cash_logs.created_by', $userId);
        }

        if ($storeId && $storeId !== 'All') {
            $cashLogs->where('cash_logs.store_id', $storeId);
        } elseif (Auth::user()->user_role !== 'admin' && Auth::user()->user_role !== 'super-admin') {
            $cashLogs->where('cash_logs.store_id', Auth::user()->store_id);
        }

        return [
            'logs' => $cashLogs->get(),
            'stores' => $stores,
            'users' => $users,
        ];
    }

    public function getSalesReport(string $startDate, string $endDate, int|string|null $storeId): array
    {
        $salesQuery = Sale::with(['transactions' => function ($query) use ($startDate, $endDate) {
            $query->whereBetween('transaction_date', [$startDate, $endDate])
                ->whereNotIn('payment_method', ['Credit'])
                ->select('id', 'sales_id', 'transaction_date', 'amount', 'payment_method', 'transaction_type')
                ->orderBy('transaction_date', 'asc');
        }])
            ->select('id', 'invoice_number', 'sale_date', 'total_amount', 'profit_amount', 'status', 'store_id', 'discount')
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->orderBy('sale_date', 'desc');

        if ($storeId && $storeId !== 'All') {
            $salesQuery->where('store_id', $storeId);
        }

        $sales = $salesQuery->get();

        $report = [];
        foreach ($sales as $sale) {
            $report[] = [
                'date' => $sale->sale_date,
                'description' => "Sale #{$sale->invoice_number}",
                'receivable' => $sale->total_amount,
                'settled' => 0,
                'profit' => $sale->profit_amount,
                'sales_id' => $sale->id,
            ];

            foreach ($sale->transactions as $transaction) {
                $transactionDescription = ucfirst($transaction->payment_method).' | #'.$sale->invoice_number;
                $report[] = [
                    'date' => $transaction->transaction_date,
                    'description' => $transactionDescription,
                    'receivable' => 0,
                    'settled' => $transaction->amount,
                    'profit' => 0,
                    'sales_id' => $sale->id,
                ];
            }
        }

        usort($report, function ($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });

        return $report;
    }

    public function getSummaryReport(string $startDate, string $endDate, int|string|null $storeId): array
    {
        $salesQuery = Sale::whereBetween('sale_date', [$startDate, $endDate]);
        $purchaseQuery = Purchase::whereBetween('purchase_date', [$startDate, $endDate]);
        $expenseQuery = Expense::whereBetween('expense_date', [$startDate, $endDate]);

        if ($storeId && $storeId !== 'All') {
            $salesQuery->where('store_id', $storeId);
            $purchaseQuery->where('store_id', $storeId);
            $expenseQuery->where('store_id', $storeId);
        }

        $sales = $salesQuery->first();
        $saleItems = SaleItem::StoreId($storeId)
            ->DateFilter($startDate, $endDate)
            ->selectRaw('SUM((sale_items.quantity * sale_items.discount) + sale_items.flat_discount) as total_discount')
            ->first();

        $report = [];
        $report['total_sales'] = $sales->total_amount ?? 0;
        $report['total_profit'] = $sales->profit_amount ?? 0;
        $report['total_discount'] = ($saleItems->total_discount ?? 0) + ($sales->discount ?? 0);
        $report['total_purchases'] = $purchaseQuery->sum('total_amount');
        $report['total_expenses'] = $expenseQuery->sum('amount');
        $report['cash_sale'] = Transaction::StoreId($storeId)->DateFilter($startDate, $endDate)->whereIn('payment_method', ['cash', 'Cash'])->where('amount', '>=', 0)->sum('amount');
        $report['cash_refund'] = Transaction::StoreId($storeId)->DateFilter($startDate, $endDate)->whereIn('payment_method', ['cash', 'Cash'])->where('amount', '<', 0)->sum('amount');
        $report['cash_purchase'] = PurchaseTransaction::StoreId($storeId)->DateFilter($startDate, $endDate)->whereIn('payment_method', ['cash', 'Cash'])->sum('amount');
        $report['mpesa_sale'] = Transaction::StoreId($storeId)->DateFilter($startDate, $endDate)->whereIn('payment_method', ['MPesa', 'Mpesa', 'mpesa'])->where('amount', '>=', 0)->sum('amount');
        $report['mpesa_refund'] = Transaction::StoreId($storeId)->DateFilter($startDate, $endDate)->whereIn('payment_method', ['MPesa', 'Mpesa', 'mpesa'])->where('amount', '<', 0)->sum('amount');
        $report['salary_expense'] = SalaryRecord::StoreId($storeId)->DateFilter($startDate, $endDate)->sum('net_salary');
        $report['total_expenses'] += $report['salary_expense'];
        $report['card_sale'] = Transaction::StoreId($storeId)->DateFilter($startDate, $endDate)->whereIn('payment_method', ['Card', 'card'])->where('amount', '>=', 0)->sum('amount');
        $report['cheque_sale'] = Transaction::StoreId($storeId)->DateFilter($startDate, $endDate)->whereIn('payment_method', ['Cheque', 'cheque'])->where('amount', '>=', 0)->sum('amount');
        $report['credit_sale'] = Transaction::StoreId($storeId)->DateFilter($startDate, $endDate)->whereIn('payment_method', ['Credit', 'credit'])->where('amount', '>=', 0)->sum('amount');
        $report['total_payments'] = $report['cash_sale'] + $report['mpesa_sale'] + $report['card_sale'] + $report['cheque_sale'] + $report['credit_sale'];
        $report['net_profit'] = ($report['total_profit'] ?? 0) - $report['total_expenses'];
        $report['sales_count'] = Sale::StoreId($storeId)->DateFilter($startDate, $endDate)->count();
        $report['average_sale'] = $report['sales_count'] > 0 ? ($report['total_sales'] / $report['sales_count']) : 0;
        $report['outstanding_balance'] = ($report['total_sales'] ?? 0) - ($report['total_received'] ?? 0);

        return $report;
    }

    public function getProfitLossReport(string $startDate, string $endDate, int|string|null $storeId): array
    {
        $sales = Sale::StoreId($storeId)
            ->DateFilter($startDate, $endDate)
            ->selectRaw('SUM(total_amount) as total_sales, SUM(profit_amount) as gross_profit, SUM(discount) as total_discount')
            ->first();

        $cogs = SaleItem::StoreId($storeId)
            ->DateFilter($startDate, $endDate)
            ->selectRaw('SUM(quantity * unit_cost) as total_cogs')
            ->first();

        $expenses = Expense::StoreId($storeId)
            ->DateFilter($startDate, $endDate)
            ->selectRaw('SUM(amount) as total_expenses, source')
            ->groupBy('source')
            ->get();

        $salaryExpense = SalaryRecord::StoreId($storeId)
            ->DateFilter($startDate, $endDate)
            ->sum('net_salary');

        $total_expenses = $expenses->sum('total_expenses') + $salaryExpense;

        return [
            'total_sales' => $sales->total_sales ?? 0,
            'total_discount' => $sales->total_discount ?? 0,
            'net_sales' => ($sales->total_sales ?? 0) - ($sales->total_discount ?? 0),
            'cogs' => $cogs->total_cogs ?? 0,
            'gross_profit' => $sales->gross_profit ?? 0,
            'gross_profit_margin' => $sales->total_sales > 0 ? (($sales->gross_profit ?? 0) / $sales->total_sales) * 100 : 0,
            'operating_expenses' => $expenses,
            'salary_expense' => $salaryExpense,
            'total_expenses' => $total_expenses,
            'net_profit' => ($sales->gross_profit ?? 0) - $total_expenses,
            'net_profit_margin' => $sales->total_sales > 0 ? ((($sales->gross_profit ?? 0) - $total_expenses) / $sales->total_sales) * 100 : 0,
        ];
    }

    public function getInventoryAnalytics(?int $storeId, ?string $startDate, ?string $endDate): array
    {
        $storeFilter = $storeId && $storeId !== 'All' ? $storeId : null;

        $totalValuation = ProductStock::join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->selectRaw('SUM(product_stocks.quantity * product_batches.cost) as total_valuation, COUNT(DISTINCT product_stocks.product_id) as total_products')
            ->when($storeFilter, fn($q) => $q->where('product_stocks.store_id', $storeFilter))
            ->first();

        $lowStock = ProductStock::join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->join('products', 'product_batches.product_id', '=', 'products.id')
            ->selectRaw('products.name, product_stocks.quantity, products.alert_quantity, product_batches.cost, product_batches.price')
            ->when($storeFilter, fn($q) => $q->where('product_stocks.store_id', $storeFilter))
            ->where('product_batches.is_active', 1)
            ->where('product_stocks.quantity', '<=', DB::raw('products.alert_quantity'))
            ->orderBy('product_stocks.quantity', 'asc')
            ->limit(50)
            ->get();

        $categoryBreakdown = ProductStock::join('products', 'product_stocks.product_id', '=', 'products.id')
            ->join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->selectRaw('products.product_type, SUM(product_stocks.quantity) as total_qty, SUM(product_stocks.quantity * product_batches.cost) as total_value')
            ->when($storeFilter, fn($q) => $q->where('product_stocks.store_id', $storeFilter))
            ->groupBy('products.product_type')
            ->get();

        $movementTrend = InventoryTransaction::when($startDate && $endDate, fn($q) => $q->DateFilter($startDate, $endDate))
            ->when($storeFilter, fn($q) => $q->where('store_id', $storeFilter))
            ->selectRaw('DATE(transaction_date) as date, transaction_type, SUM(total) as total')
            ->groupBy('date', 'transaction_type')
            ->orderBy('date', 'asc')
            ->get();

        $outOfStock = ProductStock::join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->join('products', 'product_batches.product_id', '=', 'products.id')
            ->selectRaw('products.name, product_stocks.quantity')
            ->when($storeFilter, fn($q) => $q->where('product_stocks.store_id', $storeFilter))
            ->where('product_batches.is_active', 1)
            ->where('products.is_stock_managed', 1)
            ->where('product_stocks.quantity', '<=', 0)
            ->get();

        return [
            'total_valuation' => $totalValuation->total_valuation ?? 0,
            'total_products' => $totalValuation->total_products ?? 0,
            'low_stock_count' => $lowStock->count(),
            'out_of_stock_count' => $outOfStock->count(),
            'low_stock' => $lowStock,
            'category_breakdown' => $categoryBreakdown,
            'movement_trend' => $movementTrend,
            'out_of_stock' => $outOfStock,
        ];
    }

    public function getProductVelocityReport(int|string|null $storeId, string $startDate, string $endDate): array
    {
        $storeFilter = $storeId && $storeId !== 'All' ? $storeId : null;

        $productSales = SaleItem::selectRaw('products.id, products.name, SUM(sale_items.quantity) as total_qty_sold, SUM(sale_items.quantity * sale_items.unit_price) as total_revenue, COUNT(DISTINCT sales.id) as total_orders')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->when($storeFilter, fn($q) => $q->where('sales.store_id', $storeFilter))
            ->whereBetween('sales.sale_date', [$startDate, $endDate])
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_qty_sold', 'desc')
            ->get();

        $allProducts = Product::selectRaw('products.id, products.name, SUM(product_stocks.quantity) as current_stock')
            ->join('product_stocks', 'products.id', '=', 'product_stocks.product_id')
            ->join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->when($storeFilter, fn($q) => $q->where('product_stocks.store_id', $storeFilter))
            ->where('product_batches.is_active', 1)
            ->groupBy('products.id', 'products.name')
            ->get();

        $salesMap = $productSales->keyBy('id');

        $velocityData = $allProducts->map(function ($product) use ($salesMap) {
            $sales = $salesMap->get($product->id);
            $qtySold = $sales ? (float) ($sales->total_qty_sold ?? 0) : 0;
            $revenue = $sales ? (float) ($sales->total_revenue ?? 0) : 0;
            $orders = $sales ? (int) ($sales->total_orders ?? 0) : 0;
            $currentStock = (float) ($product->current_stock ?? 0);

            $velocityScore = $qtySold > 0 ? ($qtySold / max($currentStock, 1)) : 0;

            if ($qtySold === 0.0) {
                $category = 'Dead Stock';
            } elseif ($velocityScore >= 2) {
                $category = 'Fast Moving';
            } elseif ($velocityScore >= 0.5) {
                $category = 'Medium Moving';
            } else {
                $category = 'Slow Moving';
            }

            return [
                'id' => (int) $product->id,
                'name' => (string) $product->name,
                'qty_sold' => $qtySold,
                'revenue' => $revenue,
                'orders' => $orders,
                'current_stock' => $currentStock,
                'velocity_score' => (float) round($velocityScore, 2),
                'category' => $category,
            ];
        })->sortByDesc('velocity_score')->values();

        return [
            'fast_moving' => $velocityData->where('category', 'Fast Moving')->values()->toArray(),
            'medium_moving' => $velocityData->where('category', 'Medium Moving')->values()->toArray(),
            'slow_moving' => $velocityData->where('category', 'Slow Moving')->values()->toArray(),
            'dead_stock' => $velocityData->where('category', 'Dead Stock')->values()->toArray(),
            'total_products' => $velocityData->count(),
            'summary' => [
                'fast' => (int) $velocityData->where('category', 'Fast Moving')->count(),
                'medium' => (int) $velocityData->where('category', 'Medium Moving')->count(),
                'slow' => (int) $velocityData->where('category', 'Slow Moving')->count(),
                'dead' => (int) $velocityData->where('category', 'Dead Stock')->count(),
            ],
        ];
    }

    public function getScheduledReports(): \Illuminate\Database\Eloquent\Collection
    {
        return ScheduledReport::with(['creator', 'updater'])->latest()->get();
    }

    public function createScheduledReport(array $data): ScheduledReport
    {
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();
        $data['next_run_at'] = $this->calculateNextRun(
            $data['frequency'],
            $data['time_of_day'],
            $data['day_of_week'] ?? null,
            $data['day_of_month'] ?? null
        );

        return ScheduledReport::create($data);
    }

    public function updateScheduledReport(ScheduledReport $report, array $data): ScheduledReport
    {
        $data['updated_by'] = auth()->id();
        $data['next_run_at'] = $this->calculateNextRun(
            $data['frequency'],
            $data['time_of_day'],
            $data['day_of_week'] ?? null,
            $data['day_of_month'] ?? null
        );

        $report->update($data);

        return $report;
    }

    public function getBranchPerformanceReport(string $startDate, string $endDate): array
    {
        return [
            'branches' => Store::select('id', 'name')->get()->map(fn($store) => [
                'store_id' => $store->id,
                'store_name' => $store->name,
                'total_sales' => 0,
                'total_orders' => 0,
            ]),
        ];
    }

    public function getCashierPerformanceReport(string $startDate, string $endDate, ?int $storeId): array
    {
        return [
            'cashiers' => collect([]),
        ];
    }

    public function getPurchaseAnalytics(string $startDate, string $endDate, ?int $storeId): array
    {
        return [
            'total_purchases' => 0,
            'total_amount' => 0,
            'purchases' => collect([]),
        ];
    }

    public function getExpenseAnalytics(string $startDate, string $endDate, ?int $storeId): array
    {
        return [
            'total_expenses' => 0,
            'expenses' => collect([]),
        ];
    }

    public function getSavedReports(): array
    {
        return [
            'reports' => collect([]),
        ];
    }

    public function builderPreview(array $filters): array
    {
        return [
            'data' => collect([]),
        ];
    }

    public function exportReport(array $filters): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "No data available";
        }, 'report.csv');
    }

    private function getUsersForFilter()
    {
        if (Auth::user()->user_role === 'admin' || Auth::user()->user_role === 'super-admin') {
            return User::where('user_role', '!=', 'super-admin')->select('id', 'name')->get();
        }

        return User::where('id', Auth::id())->select('id', 'name')->get();
    }

    private function calculateNextRun(string $frequency, string $timeOfDay, ?string $dayOfWeek = null, ?string $dayOfMonth = null): Carbon
    {
        $time = Carbon::createFromFormat('H:i', $timeOfDay);
        $now = Carbon::now();

        switch ($frequency) {
            case 'daily':
                $next = $now->copy()->setTime($time->hour, $time->minute);
                if ($next->lessThan($now)) {
                    $next->addDay();
                }
                return $next;

            case 'weekly':
                $next = $now->copy()->setTime($time->hour, $time->minute);
                if ($dayOfWeek !== null) {
                    $next->next((int) $dayOfWeek);
                } else {
                    $next->next(Carbon::MONDAY);
                }
                return $next;

            case 'monthly':
                $next = $now->copy()->setTime($time->hour, $time->minute);
                if ($dayOfMonth !== null) {
                    $next->day((int) $dayOfMonth);
                } else {
                    $next->day(1);
                }
                if ($next->lessThan($now)) {
                    $next->addMonth();
                }
                return $next;

            default:
                return $now->addDay();
        }
    }
}
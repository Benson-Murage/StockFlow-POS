<?php

namespace App\Http\Controllers;

use App\Http\Requests\DailyCashReportRequest;
use App\Http\Requests\SalesReportRequest;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

use App\Models\CashLog;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseTransaction;
use App\Models\Sale;
use App\Models\SalaryRecord;
use App\Models\Setting;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;

class ReportController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function getDailyCashReport(DailyCashReportRequest $request)
    {
        $transactionDate = $request->validated('transaction_date') ?? now()->toDateString();
        $userId = $request->validated('user');
        $storeId = $request->validated('store_id');

        $data = $this->reportService->getDailyCashReport($transactionDate, $userId, $storeId);

        return Inertia::render('Report/DailyCashReport', [
            'pageLabel' => 'Daily Cash Report',
            'logs' => $data['logs'],
            'stores' => $data['stores'],
            'users' => $data['users'],
        ]);
    }

    public function storeDailyCashReport(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'transaction_date' => 'required|date',
            'transaction_type' => 'required|in:deposit,withdrawal,open_cashier,close_cashier',
            'description' => 'nullable|string|max:255',
            'store_id' => 'required|exists:stores,id',
        ]);

        $amount = $validated['amount'];
        $description = $validated['description'];
        $source = $validated['transaction_type'];

        if ($validated['transaction_type'] === 'deposit') {
            $amount = abs($amount);
            $actualTransactionType = 'cash_in';
        } elseif ($validated['transaction_type'] === 'withdrawal') {
            $amount = -abs($amount);
            $actualTransactionType = 'cash_out';
        } elseif ($validated['transaction_type'] === 'open_cashier') {
            $amount = abs($amount);
            $actualTransactionType = 'cash_in';
            $description = $description ?: 'Opening Cashier Balance';
            $source = 'deposit';
        } elseif ($validated['transaction_type'] === 'close_cashier') {
            $amount = -abs($amount);
            $actualTransactionType = 'cash_out';
            $description = $description ?: 'Closing Cashier Balance';
            $source = 'withdrawal';
        }

        CashLog::create([
            'description' => $description,
            'amount' => $amount,
            'transaction_date' => $validated['transaction_date'],
            'transaction_type' => $actualTransactionType,
            'store_id' => $validated['store_id'],
            'source' => $source,
            'created_by' => Auth::id(),
        ]);

        return response()->json([
            'message' => 'Transaction added successfully',
        ], 200);
    }

    public function getSalesReport(SalesReportRequest $request)
    {
        $validated = $request->validated();
        $report = $this->reportService->getSalesReport(
            $validated['start_date'] ?? Carbon::now()->toDateString(),
            $validated['end_date'] ?? Carbon::today()->toDateString(),
            $validated['store'] ?? null
        );

        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/SalesReport', [
            'pageLabel' => 'Sales Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getCustomerReport(Request $request, $id)
    {
        $contact = Contact::findOrFail($id);
        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        $sales = Sale::where('contact_id', $id)
            ->with(['saleItems', 'transactions'])
            ->get();

        $report = [
            'contact' => $contact,
            'sales' => $sales,
            'total_pending' => $sales->sum('total_amount'),
            'total_received' => $sales->sum('amount_received'),
        ];

        return Inertia::render('Report/CustomerReport', [
            'pageLabel' => 'Customer Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getVendorReport(Request $request, $id)
    {
        $contact = Contact::findOrFail($id);
        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        $purchases = Purchase::where('contact_id', $id)
            ->with(['purchaseItems', 'transactions'])
            ->get();

        $report = [
            'contact' => $contact,
            'purchases' => $purchases,
            'total_pending' => $purchases->sum('total_amount'),
            'total_paid' => $purchases->sum('amount_paid'),
        ];

        return Inertia::render('Report/VendorReport', [
            'pageLabel' => 'Vendor Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function viewOrderDetails(Request $request, $type)
    {
        $filters = $request->only(['start_date', 'end_date', 'store', 'status', 'per_page']);
        $orders = match ($type) {
            'sales' => Sale::query()
                ->select('id', 'invoice_number', 'sale_date', 'total_amount', 'status', 'store_id')
                ->when(isset($filters['start_date']) && isset($filters['end_date']), fn($q) => $q->whereBetween('sale_date', [$filters['start_date'], $filters['end_date']]))
                ->when(isset($filters['store']) && $filters['store'] !== 'All', fn($q) => $q->where('store_id', $filters['store']))
                ->when(isset($filters['status']) && $filters['status'] !== 'all', fn($q) => $q->where('status', $filters['status']))
                ->paginate($filters['per_page'] ?? 25),

            'purchases' => Purchase::query()
                ->select('id', 'reference_no', 'purchase_date', 'total_amount', 'status', 'store_id')
                ->when(isset($filters['start_date']) && isset($filters['end_date']), fn($q) => $q->whereBetween('purchase_date', [$filters['start_date'], $filters['end_date']]))
                ->when(isset($filters['store']) && $filters['store'] !== 'All', fn($q) => $q->where('store_id', $filters['store']))
                ->when(isset($filters['status']) && $filters['status'] !== 'all', fn($q) => $q->where('status', $filters['status']))
                ->paginate($filters['per_page'] ?? 25),

            'expenses' => Expense::query()
                ->select('id', 'description', 'amount', 'expense_date', 'source', 'store_id')
                ->when(isset($filters['start_date']) && isset($filters['end_date']), fn($q) => $q->whereBetween('expense_date', [$filters['start_date'], $filters['end_date']]))
                ->when(isset($filters['store']) && $filters['store'] !== 'All', fn($q) => $q->where('store_id', $filters['store']))
                ->paginate($filters['per_page'] ?? 25),

            default => collect([]),
        };

        return response()->json([
            'data' => $orders,
            'type' => $type,
        ]);
    }

    public function getSummaryReport(Request $request)
    {
        $filters = $request->only(['start_date', 'end_date', 'store']);
        $report = $this->reportService->getSummaryReport(
            $filters['start_date'] ?? Carbon::now()->startOfMonth()->toDateString(),
            $filters['end_date'] ?? Carbon::now()->endOfMonth()->toDateString(),
            $filters['store'] ?? null
        );
        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/SummaryReport', [
            'pageLabel' => 'Summary Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function builderPreview(Request $request)
    {
        $type = $request->input('type', 'sales');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $groupBy = $request->input('group_by', 'day');
        $store = $request->input('store');
        $contact = $request->input('contact');
        $paymentMethod = $request->input('payment_method');

        $data = match ($type) {
            'sales' => Sale::query()
                ->selectRaw('DATE(sale_date) as date, SUM(total_amount) as revenue, COUNT(*) as count')
                ->when($startDate && $endDate, fn($q) => $q->whereBetween('sale_date', [$startDate, $endDate]))
                ->when($store, fn($q) => $q->where('store_id', $store))
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get()
                ->map(fn($r) => ['date' => $r->date, 'revenue' => $r->revenue, 'count' => $r->count])
                ->toArray(),

            'inventory' => ProductStock::join('products', 'product_stocks.product_id', '=', 'products.id')
                ->selectRaw('products.name, SUM(product_stocks.quantity) as stock, SUM(product_stocks.quantity * product_batches.cost) as value')
                ->join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
                ->when($store, fn($q) => $q->where('product_stocks.store_id', $store))
                ->groupBy('products.name')
                ->orderBy('stock', 'desc')
                ->limit(50)
                ->get()
                ->map(fn($r) => ['name' => $r->name, 'stock' => $r->stock, 'value' => $r->value])
                ->toArray(),

            'contacts' => Contact::select('id', 'name', 'type', 'balance')
                ->when($contact, fn($q) => $q->where('id', $contact))
                ->get()
                ->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'type' => $r->type, 'balance' => $r->balance])
                ->toArray(),

            'payments' => Transaction::query()
                ->selectRaw('payment_method, SUM(amount) as revenue, COUNT(*) as transaction_count')
                ->when($startDate && $endDate, fn($q) => $q->whereBetween('transaction_date', [$startDate, $endDate]))
                ->when($store, fn($q) => $q->where('store_id', $store))
                ->groupBy('payment_method')
                ->get()
                ->map(fn($r) => ['payment_method' => $r->payment_method, 'revenue' => $r->revenue, 'count' => $r->transaction_count])
                ->toArray(),

            'employees' => SalaryRecord::query()
                ->selectRaw('employees.name, SUM(salary_records.net_salary) as net_salary, SUM(salary_records.allowances) as allowances, SUM(salary_records.deductions) as deductions')
                ->join('employees', 'salary_records.employee_id', '=', 'employees.id')
                ->when($startDate && $endDate, fn($q) => $q->whereBetween('salary_date', [$startDate, $endDate]))
                ->when($store, fn($q) => $q->where('salary_records.store_id', $store))
                ->groupBy('employees.name')
                ->get()
                ->map(fn($r) => ['name' => $r->name, 'net_salary' => $r->net_salary, 'allowances' => $r->allowances, 'deductions' => $r->deductions])
                ->toArray(),

            default => [],
        };

        return response()->json([
            'data' => $data,
            'type' => $type,
            'group_by' => $groupBy,
        ]);
    }

    public function builderStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'date_range' => 'nullable|array',
            'group_by' => 'nullable|string',
            'metrics' => 'nullable|array',
            'filters' => 'nullable|array',
        ]);

        $report = [
            'id' => uniqid(),
            'name' => $validated['name'],
            'type' => $validated['type'],
            'date_range' => $validated['date_range'] ?? [],
            'group_by' => $validated['group_by'] ?? 'day',
            'metrics' => $validated['metrics'] ?? [],
            'filters' => $validated['filters'] ?? [],
            'created_at' => now()->toDateTimeString(),
        ];

        Setting::updateOrCreate(
            ['meta_key' => 'report_' . strtolower(str_replace(' ', '_', $validated['name']))],
            ['meta_value' => json_encode($report)]
        );

        return response()->json([
            'message' => 'Report saved successfully',
            'data' => $report,
        ], 200);
    }

    public function getCustomerPendingReport(Request $request, $customer)
    {
        $contact = Contact::findOrFail($customer);
        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        $sales = Sale::where('contact_id', $customer)
            ->where('status', 'pending')
            ->with(['saleItems', 'transactions'])
            ->get();

        $report = [
            'contact' => $contact,
            'sales' => $sales,
            'total_pending' => $sales->sum('total_amount'),
            'total_received' => $sales->sum('amount_received'),
        ];

        return Inertia::render('Report/ContactPendingReport', [
            'pageLabel' => 'Customer Pending Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getVendorPendingReport(Request $request, $vendor)
    {
        $contact = Contact::findOrFail($vendor);
        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        $purchases = Purchase::where('contact_id', $vendor)
            ->where('status', 'pending')
            ->with(['purchaseItems', 'transactions'])
            ->get();

        $report = [
            'contact' => $contact,
            'purchases' => $purchases,
            'total_pending' => $purchases->sum('total_amount'),
            'total_paid' => $purchases->sum('amount_paid'),
        ];

        return Inertia::render('Report/VendorPendingReport', [
            'pageLabel' => 'Vendor Pending Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getProfitLossReport(Request $request)
    {
        $filters = $request->only(['start_date', 'end_date', 'store']);
        $report = $this->reportService->getProfitLossReport(
            $filters['start_date'] ?? Carbon::now()->startOfMonth()->toDateString(),
            $filters['end_date'] ?? Carbon::now()->endOfMonth()->toDateString(),
            $filters['store'] ?? null
        );
        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/ProfitLossReport', [
            'pageLabel' => 'Profit & Loss Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getInventoryAnalytics(Request $request)
    {
        $storeId = $request->input('store', session('store_id', auth()->id()));
        $report = $this->reportService->getInventoryAnalytics(
            $storeId,
            $request->start_date,
            $request->end_date ?? Carbon::now()->toDateString()
        );
        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/InventoryAnalyticsReport', [
            'pageLabel' => 'Inventory Analytics',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getProductVelocityReport(Request $request)
    {
        $storeId = $request->input('store', 'All');
        $startDate = $request->input('start_date', Carbon::now()->subMonths(3)->toDateString());
        $endDate = $request->end_date ?? Carbon::now()->toDateString();

        $report = $this->reportService->getProductVelocityReport($storeId, $startDate, $endDate);
        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/ProductVelocityReport', [
            'pageLabel' => 'Product Velocity Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getBranchPerformanceReport(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->end_date ?? Carbon::now()->endOfMonth()->toDateString();

        $report = $this->reportService->getBranchPerformanceReport($startDate, $endDate);

        return Inertia::render('Report/BranchPerformanceReport', [
            'pageLabel' => 'Branch Performance',
            'report' => $report,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    public function getCashierPerformanceReport(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->end_date ?? Carbon::now()->endOfMonth()->toDateString();
        $storeId = $request->input('store', 'All');

        $cashiers = User::whereIn('user_role', ['admin', 'cashier', 'manager'])
            ->when($storeId != 'All', fn($q) => $q->where('store_id', $storeId))
            ->get();

        $cashierData = $cashiers->map(function ($user) use ($startDate, $endDate, $storeId) {
            $sales = Sale::where('created_by', $user->id)
                ->when($storeId != 'All', fn($q) => $q->where('store_id', $storeId))
                ->DateFilter($startDate, $endDate)
                ->selectRaw('SUM(total_amount) as total_sales, SUM(profit_amount) as total_profit, COUNT(*) as total_transactions')
                ->first();

            $cashTransactions = Transaction::where('created_by', $user->id)
                ->when($storeId != 'All', fn($q) => $q->where('store_id', $storeId))
                ->DateFilter($startDate, $endDate)
                ->where('payment_method', 'Cash')
                ->selectRaw('SUM(amount) as cash_handled, COUNT(*) as cash_count')
                ->first();

            $refunds = Transaction::where('created_by', $user->id)
                ->when($storeId != 'All', fn($q) => $q->where('store_id', $storeId))
                ->DateFilter($startDate, $endDate)
                ->where('amount', '<', 0)
                ->sum('amount');

            $avgSale = ($sales->total_transactions ?? 0) > 0 ? ($sales->total_sales ?? 0) / ($sales->total_transactions ?? 0) : 0;

            return [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->user_role,
                'total_sales' => $sales->total_sales ?? 0,
                'total_profit' => $sales->total_profit ?? 0,
                'total_transactions' => $sales->total_transactions ?? 0,
                'cash_handled' => $cashTransactions->cash_handled ?? 0,
                'cash_count' => $cashTransactions->cash_count ?? 0,
                'refunds' => abs($refunds),
                'avg_transaction' => $avgSale,
            ];
        })->sortByDesc('total_sales')->values();

        $report = [
            'cashiers' => $cashierData,
            'totals' => [
                'total_sales' => $cashierData->sum('total_sales'),
                'total_profit' => $cashierData->sum('total_profit'),
                'total_transactions' => $cashierData->sum('total_transactions'),
                'cash_handled' => $cashierData->sum('cash_handled'),
                'refunds' => $cashierData->sum('refunds'),
            ],
        ];

        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/CashierPerformanceReport', [
            'pageLabel' => 'Cashier Performance',
            'stores' => $stores,
            'report' => $report,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    public function getPurchaseAnalytics(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->end_date ?? Carbon::now()->endOfMonth()->toDateString();
        $storeId = $request->input('store', 'All');

        $purchases = Purchase::with(['contact', 'purchaseItems'])
            ->when($storeId != 'All', fn($q) => $q->where('store_id', $storeId))
            ->DateFilter($startDate, $endDate)
            ->get();

        $topVendors = $purchases->groupBy('contact_id')
            ->map(function ($items, $contactId) {
                $contact = $items->first()->contact;
                return [
                    'vendor' => $contact->name ?? 'Unknown',
                    'total_purchases' => $items->sum('total_amount'),
                    'total_paid' => $items->sum('amount_paid'),
                    'purchase_count' => $items->count(),
                ];
            })
            ->sortByDesc('total_purchases')
            ->values();

        $topItems = PurchaseItem::selectRaw('products.name, SUM(purchase_items.quantity) as total_qty, SUM(purchase_items.quantity * purchase_items.unit_cost) as total_value')
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->join('products', 'purchase_items.product_id', '=', 'products.id')
            ->when($storeId != 'All', fn($q) => $q->where('purchases.store_id', $storeId))
            ->DateFilter($startDate, $endDate)
            ->groupBy('products.name')
            ->orderBy('total_value', 'desc')
            ->limit(20)
            ->get();

        $paymentMethods = PurchaseTransaction::selectRaw('payment_method, SUM(amount) as total, COUNT(*) as count')
            ->when($storeId != 'All', fn($q) => $q->where('store_id', $storeId))
            ->DateFilter($startDate, $endDate)
            ->groupBy('payment_method')
            ->get();

        $report = [
            'total_purchases' => $purchases->sum('total_amount'),
            'total_paid' => $purchases->sum('amount_paid'),
            'total_due' => $purchases->sum('total_amount') - $purchases->sum('amount_paid'),
            'purchase_count' => $purchases->count(),
            'top_vendors' => $topVendors,
            'top_items' => $topItems,
            'payment_methods' => $paymentMethods,
        ];

        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/PurchaseAnalyticsReport', [
            'pageLabel' => 'Purchase Analytics',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getExpenseAnalytics(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->end_date ?? Carbon::now()->endOfMonth()->toDateString();
        $storeId = $request->input('store', 'All');

        $expenses = Expense::when($storeId != 'All', fn($q) => $q->where('store_id', $storeId))
            ->DateFilter($startDate, $endDate)
            ->get();

        $byCategory = $expenses->groupBy('source')
            ->map(function ($items, $category) {
                return [
                    'category' => $category ?? 'Other',
                    'total' => $items->sum('amount'),
                    'count' => $items->count(),
                    'avg' => $items->avg('amount'),
                ];
            })
            ->sortByDesc('total')
            ->values();

        $trend = Expense::selectRaw('DATE(expense_date) as date, SUM(amount) as total, source')
            ->when($storeId != 'All', fn($q) => $q->where('store_id', $storeId))
            ->DateFilter($startDate, $endDate)
            ->groupBy('date', 'source')
            ->orderBy('date', 'asc')
            ->get();

        $topExpenses = $expenses->sortByDesc('amount')->take(20)->map(function ($e) {
            return [
                'date' => $e->expense_date,
                'category' => $e->source,
                'amount' => $e->amount,
                'note' => $e->note,
            ];
        })->values();

        $report = [
            'total_expenses' => $expenses->sum('amount'),
            'expense_count' => $expenses->count(),
            'avg_expense' => $expenses->avg('amount'),
            'by_category' => $byCategory,
            'trend' => $trend,
            'top_expenses' => $topExpenses,
        ];

        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/ExpenseAnalyticsReport', [
            'pageLabel' => 'Expense Analytics',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getSavedReports(Request $request)
    {
        $reports = Setting::where('meta_key', 'like', 'report_%')
            ->get()
            ->map(function ($setting) {
                $data = json_decode($setting->meta_value, true);
                return [
                    'id' => $data['id'] ?? str_replace('report_', '', $setting->meta_key),
                    'name' => $data['name'] ?? $setting->meta_key,
                    'type' => $data['type'] ?? 'custom',
                    'created_at' => $data['created_at'] ?? $setting->updated_at,
                    'meta_key' => $setting->meta_key,
                ];
            })
            ->values();

        return response()->json([
            'reports' => $reports,
        ]);
    }

    public function deleteSavedReport(Request $request, $id)
    {
        $setting = Setting::where('meta_key', 'report_' . $id)->first();

        if (! $setting) {
            return response()->json(['message' => 'Report not found'], 404);
        }

        $setting->delete();

        return response()->json(['message' => 'Report deleted successfully']);
    }

    public function runSavedReport(Request $request, $id)
    {
        $setting = Setting::where('meta_key', 'report_' . $id)->first();

        if (! $setting) {
            return response()->json(['message' => 'Report not found'], 404);
        }

        $reportData = json_decode($setting->meta_value, true);

        return response()->json([
            'report' => $reportData,
        ]);
    }

    public function exportReport(Request $request)
    {
        $reportType = $request->input('report_type');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $storeId = $request->input('store', 'All');
        $format = $request->input('format', 'csv');

        $filename = strtolower(str_replace(' ', '_', $reportType)) . '_' . date('Y-m-d_H-i-s');

        $data = match ($reportType) {
            'sales' => $this->getSalesExportData($startDate, $endDate, $storeId),
            'profit_loss' => [$this->reportService->getProfitLossReport($startDate, $endDate, $storeId)],
            'inventory' => $this->getInventoryExportData($storeId),
            'daily_cash' => $this->getDailyCashExportData($startDate, $endDate, $storeId),
            'product_velocity' => $this->reportService->getProductVelocityExportData($startDate, $endDate, $storeId),
            'branch_performance' => $this->reportService->getBranchPerformanceExportData($startDate, $endDate, $storeId),
            'cashier_performance' => $this->reportService->getCashierPerformanceExportData($startDate, $endDate, $storeId),
            'purchase_analytics' => $this->reportService->getPurchaseAnalyticsExportData($startDate, $endDate, $storeId),
            'expense_analytics' => $this->getExpenseAnalyticsExportData($startDate, $endDate, $storeId),
            default => [],
        };

        if ($format === 'csv') {
            return $this->exportCsv($data, $filename);
        }

        return response()->json(['message' => 'Export format not supported yet'], 422);
    }

    public function getScheduledReports()
    {
        $reports = $this->reportService->getScheduledReports();

        return response()->json([
            'data' => $reports,
        ]);
    }

    public function storeScheduledReport(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'report_type' => 'required|string',
            'frequency' => 'required|string|in:daily,weekly,monthly',
            'time_of_day' => 'required|string',
            'day_of_week' => 'nullable|string',
            'day_of_month' => 'nullable|string',
            'recipients' => 'nullable|array',
            'export_formats' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $report = $this->reportService->createScheduledReport($validated);

        return response()->json([
            'message' => 'Scheduled report created successfully',
            'data' => $report,
        ], 201);
    }

    public function updateScheduledReport(Request $request, $id)
    {
        $report = \App\Models\ScheduledReport::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'report_type' => 'required|string',
            'frequency' => 'required|string|in:daily,weekly,monthly',
            'time_of_day' => 'required|string',
            'day_of_week' => 'nullable|string',
            'day_of_month' => 'nullable|string',
            'recipients' => 'nullable|array',
            'export_formats' => 'nullable|array',
            'is_active' => 'boolean',
        ]);

        $report = $this->reportService->updateScheduledReport($report, $validated);

        return response()->json([
            'message' => 'Scheduled report updated successfully',
            'data' => $report,
        ]);
    }

    public function deleteScheduledReport(Request $request, $id)
    {
        $report = \App\Models\ScheduledReport::findOrFail($id);
        $report->delete();

        return response()->json(['message' => 'Scheduled report deleted successfully']);
    }

    public function toggleScheduledReport(Request $request, $id)
    {
        $report = \App\Models\ScheduledReport::findOrFail($id);
        $report->update([
            'is_active' => $request->is_active,
            'updated_by' => auth()->id(),
        ]);

        return response()->json(['message' => 'Report status updated', 'data' => $report]);
    }

    private function getSalesExportData($startDate, $endDate, $storeId): array
    {
        $sales = Sale::StoreId($storeId)
            ->DateFilter($startDate, $endDate)
            ->with(['contact', 'saleItems', 'transactions'])
            ->get();

        return $sales->map(function ($sale) {
            return [
                'Invoice No' => $sale->invoice_number,
                'Date' => $sale->sale_date,
                'Customer' => $sale->contact->name ?? 'Walk-in',
                'Total Amount' => $sale->total_amount,
                'Amount Received' => $sale->amount_received,
                'Discount' => $sale->discount,
                'Profit' => $sale->profit_amount,
                'Payment Method' => $sale->transactions->first()->payment_method ?? 'N/A',
                'Status' => $sale->status,
                'Store' => $sale->store->name ?? 'N/A',
            ];
        })->toArray();
    }

    private function getInventoryExportData($storeId): array
    {
        $items = ProductStock::join('products', 'product_stocks.product_id', '=', 'products.id')
            ->join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->leftJoin('stores', 'product_stocks.store_id', '=', 'stores.id')
            ->selectRaw('products.name, products.barcode, product_batches.batch_number, product_stocks.quantity, product_batches.cost, product_batches.price, stores.name as store_name')
            ->when($storeId != 'All', fn($q) => $q->where('product_stocks.store_id', $storeId))
            ->get();

        return $items->map(function ($item) {
            return [
                'Product Name' => $item->name,
                'Barcode' => $item->barcode,
                'Batch' => $item->batch_number,
                'Quantity' => $item->quantity,
                'Cost Price' => $item->cost,
                'Selling Price' => $item->price,
                'Valuation' => $item->quantity * $item->cost,
                'Store' => $item->store_name ?? 'N/A',
            ];
        })->toArray();
    }

    private function getDailyCashExportData($startDate, $endDate, $storeId): array
    {
        $transactions = Transaction::DateFilter($startDate, $endDate)
            ->when($storeId != 'All', fn($q) => $q->where('store_id', $storeId))
            ->with(['user', 'store'])
            ->get();

        return $transactions->map(function ($tx) {
            return [
                'Date' => $tx->transaction_date,
                'Type' => $tx->transaction_type,
                'Method' => $tx->payment_method,
                'Amount' => $tx->amount,
                'User' => $tx->user->name ?? 'N/A',
                'Store' => $tx->store->name ?? 'N/A',
                'Note' => $tx->note ?? '',
            ];
        })->toArray();
    }

    private function getExpenseAnalyticsExportData($startDate, $endDate, $storeId): array
    {
        $expenses = Expense::when($storeId != 'All', fn($q) => $q->where('store_id', $storeId))
            ->DateFilter($startDate, $endDate)
            ->get();

        return $expenses->map(function ($e) {
            return [
                'Date' => $e->expense_date,
                'Category' => $e->source,
                'Amount' => $e->amount,
                'Note' => $e->note ?? '',
            ];
        })->toArray();
    }

    private function exportCsv(array $data, string $filename)
    {
        if (empty($data)) {
            return response()->json(['message' => 'No data to export'], 422);
        }

        $headers = array_keys($data[0]);
        $callback = function () use ($headers, $data) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            foreach ($data as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '.csv"',
        ]);
    }
}
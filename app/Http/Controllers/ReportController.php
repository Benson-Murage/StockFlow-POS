<?php

namespace App\Http\Controllers;

use App\Models\CashLog;
use App\Models\Contact;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseTransaction;
use App\Models\SalaryRecord;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use App\Models\ProductStock;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\InventoryTransaction;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function getDailyCashReport(Request $request)
    {
        $transaction_date = $request->only(['transaction_date']);
        $user = $request->user;
        $store_id = $request->store_id;

        if (empty($transaction_date)) {
            $transaction_date = Carbon::today()->toDateString();
        }

        $stores = Store::forCurrentUser()->select('id', 'name')->get();
        if (Auth::user()->user_role !== 'admin' && Auth::user()->user_role !== 'super-admin') {
            $users = User::where('id', Auth::id())->select('id', 'name')->get();
        } else {
            $users = User::where('user_role', '!=', 'super-admin')->select('id', 'name')->get();
        }

        $cashLogs = CashLog::where('cash_logs.transaction_date', $transaction_date)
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

        if (isset($user) && $user !== 'All') {
            $cashLogs = $cashLogs->where('cash_logs.created_by', $user);
        }

        if (isset($store_id) && $store_id !== 'All') {
            $cashLogs = $cashLogs->where('cash_logs.store_id', $store_id);
        }

        if (Auth::user()->user_role === 'admin' || Auth::user()->user_role === 'super-admin') {
        } else {
            if (! isset($store_id)) {
                $cashLogs = $cashLogs->where('cash_logs.store_id', Auth::user()->store_id);
            }
        }

        $cashLogs = $cashLogs->get();

        return Inertia::render('Report/DailyCashReport', [
            'stores' => $stores,
            'logs' => $cashLogs,
            'users' => $users,
            'pageLabel' => 'Daily Cash Report',
        ]);
    }

    public function storeDailyCashReport(Request $request)
    {

        $request->validate([
            'amount' => 'required|numeric|min:0.01', // Ensure amount is a positive number
            'transaction_date' => 'required|date',
            'transaction_type' => 'required|in:deposit,withdrawal,open_cashier,close_cashier',
            'description' => 'nullable|string|max:255',
            'store_id' => 'required|exists:stores,id',
        ]);

        $amount = $request->amount;
        $description = $request->description;
        $source = $request->transaction_type;

        if ($request->transaction_type === 'deposit') {
            $amount = abs($amount);
            $actualTransactionType = 'cash_in';
        } elseif ($request->transaction_type === 'withdrawal') {
            $amount = -abs($amount);
            $actualTransactionType = 'cash_out';
        } elseif ($request->transaction_type === 'open_cashier') {
            $amount = abs($amount); // Opening cashier balance should be positive
            $actualTransactionType = 'cash_in';
            $description = $description ?: 'Opening Cashier Balance';
            $source = 'deposit';
        } elseif ($request->transaction_type === 'close_cashier') {
            $amount = -abs($amount); // Closing cashier balance as negative cash out
            $actualTransactionType = 'cash_out';
            $source = 'withdrawal';
            $description = $description ?: 'Closing Cashier Balance';
        }
        // Create a new Transaction instance
        $cashLog = new CashLog;
        $cashLog->description = $request->description;
        $cashLog->amount = $amount;
        $cashLog->transaction_date = $request->transaction_date;
        $cashLog->transaction_type = $actualTransactionType;
        $cashLog->store_id = $request->store_id;
        $cashLog->source = $source;
        // Save the transaction
        $cashLog->save();

        // Return a success response
        return response()->json([
            'message' => 'Transaction added successfully',
        ], 200);
    }

    public function getSalesReport(Request $request)
    {
        $start_date = $request->input('start_date', Carbon::now()->toDateString());
        $end_date = $request->input('end_date', Carbon::today()->toDateString());
        $store_id = $request->input('store');

        // Filter Sales within the specified date range
        $salesQuery = Sale::with(['transactions' => function ($query) use ($start_date, $end_date) {
            // Filter transactions within the date range
            $query->whereBetween('transaction_date', [$start_date, $end_date])
                ->whereNotIn('payment_method', ['Credit'])
                ->select('id', 'sales_id', 'transaction_date', 'amount', 'payment_method', 'transaction_type')
                ->orderBy('transaction_date', 'asc');
        }])
            ->select('id', 'invoice_number', 'sale_date', 'total_amount', 'profit_amount', 'status', 'store_id', 'discount')
            ->whereBetween('sale_date', [$start_date, $end_date]) // Filter Sales within the specified date range
            ->orderBy('sale_date', 'desc');

        if (isset($store_id) && $store_id !== 'All') {
            $salesQuery->where('store_id', $store_id);
        }
        // Execute the query to get the sales
        $sales = $salesQuery->get();
        $report = [];

        // Loop through each sale to build the report
        foreach ($sales as $sale) {
            // Add the Sale record to the report
            $report[] = [
                'date' => $sale->sale_date,
                'description' => "Sale #{$sale->invoice_number}",
                'receivable' => $sale->total_amount,
                'settled' => 0, // To be calculated based on transactions
                'profit' => $sale->profit_amount,
                'sales_id' => $sale->id,
            ];

            // Add the related Transaction records
            foreach ($sale->transactions as $transaction) {
                $transactionDescription = ucfirst($transaction->payment_method).' | #'.$sale->invoice_number;
                $report[] = [
                    'date' => $transaction->transaction_date,
                    'description' => $transactionDescription,
                    'receivable' => 0, // Transactions don’t affect receivables
                    'settled' => $transaction->amount, // Amount settled in the transaction
                    'profit' => 0, // Transactions don’t affect profit directly
                    'sales_id' => $sale->id,
                ];
            }
        }

        usort($report, function ($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });

        // return response()->json($report);

        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/SalesReport', [
            'stores' => $stores,
            'report' => $report,
            'pageLabel' => 'Sales Report',
        ]);
    }

    public function getCustomerReport(Request $request, $id)
    {
        $start_date = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $end_date = $request->input('end_date', Carbon::today()->toDateString());
        $contact_id = $id;

        // Fetch sales for the customer within the date range
        $salesQuery = Sale::with(['transactions' => function ($query) use ($start_date, $end_date) {
            // Filter transactions (payments and refunds) within the date range
            $query->whereBetween('transaction_date', [$start_date, $end_date])
                ->whereNotIn('payment_method', ['Credit', 'Account'])
                ->select('id', 'sales_id', 'transaction_date', 'amount', 'payment_method', 'transaction_type')
                ->orderBy('transaction_date', 'asc');
        }])
            ->select('id', 'invoice_number', 'sale_date', 'total_amount', 'profit_amount', 'status', 'store_id', 'contact_id')
            ->where('contact_id', $contact_id) // Filter sales for the specific customer
            ->whereBetween('sale_date', [$start_date, $end_date]) // Filter within the date range
            ->orderBy('sale_date', 'asc');

        // Execute the query to get sales
        $sales = $salesQuery->get();
        $report = [];

        // Calculate previous credits (payments) made by the customer
        $previousCredits = Transaction::where('contact_id', $contact_id)
            ->where('transaction_date', '<', $start_date)
            ->whereNotIn('payment_method', ['Credit', 'Account'])
            ->sum('amount');

        // If the sum of previous credits is negative, treat it as a debit
        $previousDebitsFromCredits = $previousCredits < 0 ? abs($previousCredits) : 0; // Refunds or negative credits treated as debits

        // Calculate the previous debits (amounts owed by the customer)
        $previousDebits = Sale::where('contact_id', $contact_id)
            ->where('sale_date', '<', $start_date)
            ->sum('total_amount');

        // Combine both previous debits and credits into a single row
        $report = [
            [
                'date' => '-', // Static label to show it's previous data
                'description' => 'Previous Balance', // Combined previous data
                'debit' => $previousDebits + $previousDebitsFromCredits, // Previous Debits + Refunds (treated as debit)
                'credit' => $previousCredits > 0 ? $previousCredits : 0, // Previous Credits (positive amounts paid)
            ],
        ];

        // Loop through each sale to build the report
        foreach ($sales as $sale) {
            // Add the Sale record to the report (debit - amount owed)
            $report[] = [
                'date' => $sale->sale_date,
                'description' => "Sale #{$sale->invoice_number}",
                'debit' => $sale->total_amount, // Amount owed by customer
                'credit' => 0, // No payment yet
            ];

            // Add related Transaction records (payment or refund - credit)
            foreach ($sale->transactions as $transaction) {
                $transactionDescription = ucfirst($transaction->payment_method).' | #'.$sale->invoice_number;
                $report[] = [
                    'date' => $transaction->transaction_date,
                    'description' => $transactionDescription,
                    'debit' => 0, // No amount owed due to the payment
                    'credit' => $transaction->amount, // Amount paid by the customer
                ];
            }
        }

        $independentTransactions = Transaction::where('contact_id', $id)
            ->whereNull('sales_id') // These transactions are not linked to any sale
            ->whereBetween('transaction_date', [$start_date, $end_date]) // Filter within the date range
            ->orderBy('transaction_date', 'asc')
            ->get();

        foreach ($independentTransactions as $transaction) {
            $transactionDescription = ucfirst($transaction->payment_method).' #'.str_pad($transaction->id, 4, '0', STR_PAD_LEFT).($transaction->note ? ' | '.$transaction->note : '');
            // Check if transaction type is 'account' and the amount is negative, then treat it as debit
            if ($transaction->transaction_type === 'account' && $transaction->amount < 0) {
                $debit = abs($transaction->amount); // Negative amount means debit (amount owed)
                $credit = 0; // No credit in this case
            } else {
                $debit = 0; // No amount owed for other transaction types
                $credit = $transaction->amount; // Amount paid by the customer
            }

            $report[] = [
                'date' => $transaction->transaction_date,
                'description' => $transactionDescription,
                'debit' => $debit, // Amount owed (if it's an 'account' transaction with a negative amount)
                'credit' => $credit, // Amount paid (for other cases)
            ];
        }

        usort($report, function ($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });

        // return response()->json($report)

        $stores = Store::forCurrentUser()->select('id', 'name')->get();
        $contacts = Contact::select('id', 'name', 'balance')->customers()->get();
        $contact = Contact::find($contact_id);

        return Inertia::render('Report/ContactReport', [
            'stores' => $stores,
            'report' => $report,
            'contacts' => $contacts,
            'contact' => $contact,
            'type' => 'customer',
            'pageLabel' => 'Customer Report',
            'previousCredits' => $previousCredits,
            'previousDebits' => $previousDebits,
        ]);
    }

    public function getVendorReport(Request $request, $id)
    {
        $start_date = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $end_date = $request->input('end_date', Carbon::today()->toDateString());
        $contact_id = $id;

        // Fetch purchases from the supplier within the date range
        $purchasesQuery = Purchase::with(['transactions' => function ($query) use ($start_date, $end_date) {
            // Filter transactions (payments and refunds) within the date range
            $query->whereBetween('transaction_date', [$start_date, $end_date])
                ->whereNotIn('payment_method', ['Credit', 'Account'])
                ->select('id', 'purchase_id', 'transaction_date', 'amount', 'payment_method', 'transaction_type')
                ->orderBy('transaction_date', 'asc');
        }])
            ->select('id', 'reference_no', 'purchase_date', 'total_amount', 'discount', 'amount_paid', 'status', 'store_id', 'contact_id')
            ->where('contact_id', $contact_id) // Filter purchases for the specific supplier
            ->whereBetween('purchase_date', [$start_date, $end_date]) // Filter within the date range
            ->orderBy('purchase_date', 'asc');

        // Execute the query to get purchases
        $purchases = $purchasesQuery->get();
        $report = [];

        // Calculate previous credits (payments made to the supplier before the date range)
        $previousCredits = PurchaseTransaction::where('contact_id', $contact_id)
            ->where('transaction_date', '<', $start_date)
            ->whereNotIn('payment_method', ['Credit', 'Account'])
            ->sum('amount');

        // If the sum of previous credits is negative, treat it as a debit
        $previousDebitsFromCredits = $previousCredits < 0 ? abs($previousCredits) : 0; // Refunds or negative credits treated as debits

        // Calculate the previous debits (purchases owed to the supplier before the date range)
        $previousDebits = Purchase::where('contact_id', $contact_id)
            ->where('purchase_date', '<', $start_date)
            ->sum('total_amount');

        // Combine both previous debits and credits into a single row
        $report[] = [
            'date' => '-', // Static label to show it's previous data
            'description' => 'Previous Balance', // Combined previous data
            'debit' => $previousDebits + $previousDebitsFromCredits, // Previous Debits + Refunds (treated as debit)
            'credit' => $previousCredits > 0 ? $previousCredits : 0, // Previous Credits (positive amounts paid)
        ];

        // Loop through each purchase to build the report
        foreach ($purchases as $purchase) {
            // Add the Purchase record to the report (debit - amount owed to the supplier)
            $report[] = [
                'date' => $purchase->purchase_date,
                'description' => "Purchase #{$purchase->reference_no}",
                'debit' => $purchase->total_amount, // Amount owed to the supplier
                'credit' => 0, // No payment yet
            ];

            // Add related Transaction records (payment or refund - credit)
            foreach ($purchase->transactions as $transaction) {
                $transactionDescription = ucfirst($transaction->payment_method).' | #'.$purchase->reference_no;
                $report[] = [
                    'date' => $transaction->transaction_date,
                    'description' => $transactionDescription,
                    'debit' => 0, // No amount owed due to the payment
                    'credit' => $transaction->amount, // Amount paid to the supplier
                ];
            }
        }

        // Include independent transactions (e.g., payments not linked to purchases)
        $independentTransactions = PurchaseTransaction::where('contact_id', $id)
            ->whereNull('purchase_id') // These transactions are not linked to any purchase
            ->whereBetween('transaction_date', [$start_date, $end_date]) // Filter within the date range
            ->orderBy('transaction_date', 'asc')
            ->get();

        foreach ($independentTransactions as $transaction) {
            $transactionDescription = ucfirst($transaction->payment_method).($transaction->note ? ' | '.$transaction->note : '');
            // Check if transaction type is 'account' and the amount is negative, then treat it as debit
            if ($transaction->transaction_type === 'account' && $transaction->amount < 0) {
                $debit = abs($transaction->amount); // Negative amount means debit (amount owed)
                $credit = 0; // No credit in this case
            } else {
                $debit = 0; // No amount owed for other transaction types
                $credit = $transaction->amount; // Amount paid to the supplier
            }

            $report[] = [
                'date' => $transaction->transaction_date,
                'description' => $transactionDescription,
                'debit' => $debit, // Amount owed (if it's an 'account' transaction with a negative amount)
                'credit' => $credit, // Amount paid (for other cases)
            ];
        }

        // Sort the report by date
        usort($report, function ($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });

        $stores = Store::forCurrentUser()->select('id', 'name')->get();
        $contacts = Contact::select('id', 'name', 'balance')->vendors()->get();
        $contact = Contact::find($contact_id);

        return Inertia::render('Report/ContactReport', [
            'stores' => $stores,
            'report' => $report,
            'contacts' => $contacts,
            'contact' => $contact,
            'type' => 'vendor',
            'pageLabel' => 'Vendor Report',
            'previousCredits' => $previousCredits,
            'previousDebits' => $previousDebits,
        ]);
    }

    public function viewOrderDetails(Request $request, $type)
    {
        $transaction_id = $request->transaction_id;
        $query = ($type === 'sale') ? Transaction::query() : PurchaseTransaction::query();
        $query = $query->select('amount', 'payment_method', 'transaction_date', 'id', 'parent_id');
        $query = ($type === 'sale') ? $query->where('sales_id', $transaction_id) : $query->where('purchase_id', $transaction_id);
        $paymentResults = $query->get();
        // Item Query
        $itemQuery = ($type === 'sale') ? SaleItem::query() : PurchaseItem::query();
        $itemQuery = $itemQuery->select(
            'batch_number',
            DB::raw(($type === 'sale') ? 'sale_items.quantity as quantity' : 'purchase_items.quantity as quantity'),
            'unit_price',
            'unit_cost',
            DB::raw(($type === 'sale') ? 'sale_items.discount as discount' : 'purchase_items.discount as discount'),
            DB::raw('COALESCE(products.name, '.
                ($type === 'sale' ? 'sale_items.description' : 'purchase_items.description').') as name')
        );

        // Join with the products table to get the product name
        if ($type === 'sale') {
            $itemQuery = $itemQuery->leftJoin('products', 'sale_items.product_id', '=', 'products.id')
                ->leftJoin('product_batches', 'sale_items.batch_id', '=', 'product_batches.id')
                ->where('sale_items.sale_id', $transaction_id);
        } else {
            $itemQuery = $itemQuery->leftJoin('products', 'purchase_items.product_id', '=', 'products.id')
                ->leftJoin('product_batches', 'purchase_items.batch_id', '=', 'product_batches.id')
                ->where('purchase_items.purchase_id', $transaction_id);
        }

        // Get the details of the sale or purchase
        $detailsQuery = ($type === 'sale') ? Sale::query() : Purchase::query();
        $detailsQuery = $detailsQuery->select(
            'contacts.name as contact_name',
            'total_amount',
            'discount',
            DB::raw(($type === 'sale') ? 'sales.sale_date as date' : 'purchases.purchase_date as date')
        );
        $detailsQuery = $detailsQuery->leftJoin('contacts', ($type === 'sale') ? 'sales.contact_id' : 'purchases.contact_id', '=', 'contacts.id');
        $detailsQuery = $detailsQuery->where(($type === 'sale') ? 'sales.id' : 'purchases.id', $transaction_id);
        $details = $detailsQuery->first();

        // Execute the query and get the item results
        $itemResults = $itemQuery->get();

        // Return both payment and item results as a JSON response
        return response()->json([
            'payments' => $paymentResults,
            'items' => $itemResults,
            'details' => $details,
        ]);
    }

    public function getSummaryReport()
    {
        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        $start_date = request()->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $end_date = request()->input('end_date', Carbon::today()->toDateString());
        $store_id = request()->input('store', 'All');

        $report = [];
        $sales = Sale::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
            ->selectRaw('
                SUM(total_amount) as total_sales,
                SUM(CASE WHEN total_amount < amount_received THEN total_amount ELSE amount_received END) as total_received,
                SUM(profit_amount) as total_profit,
                SUM(discount) as sale_discount
            ')
            ->first();

        $report['total_sales'] = $sales->total_sales;
        $report['total_received'] = $sales->total_received;
        $report['total_profit'] = $sales->total_profit;

        $sale_items = SaleItem::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
            ->selectRaw('SUM((quantity * discount) + flat_discount) as total_discount')
            ->first();

        $report['total_discount'] = $sale_items->total_discount + $sales->sale_discount;
        $report['total_expenses'] = Expense::StoreId($store_id)->DateFilter($start_date, $end_date)->sum('amount');
        $report['cash_sale'] = Transaction::StoreId($store_id)->DateFilter($start_date, $end_date)->whereIn('payment_method', ['cash', 'Cash'])->where('amount', '>=', 0)->sum('amount');
        $report['cash_refund'] = Transaction::StoreId($store_id)->DateFilter($start_date, $end_date)->whereIn('payment_method', ['cash', 'Cash'])->where('amount', '<', 0)->sum('amount');
        $report['cash_purchase'] = PurchaseTransaction::StoreId($store_id)->DateFilter($start_date, $end_date)->whereIn('payment_method', ['cash', 'Cash'])->sum('amount');
        $report['mpesa_sale'] = Transaction::StoreId($store_id)->DateFilter($start_date, $end_date)->whereIn('payment_method', ['MPesa', 'Mpesa', 'mpesa'])->where('amount', '>=', 0)->sum('amount');
        $report['mpesa_refund'] = Transaction::StoreId($store_id)->DateFilter($start_date, $end_date)->whereIn('payment_method', ['MPesa', 'Mpesa', 'mpesa'])->where('amount', '<', 0)->sum('amount');
        $report['salary_expense'] = SalaryRecord::StoreId($store_id)->DateFilter($start_date, $end_date)->sum('net_salary');
        $report['total_expenses'] += $report['salary_expense'];

        // Enhanced metrics
        $report['card_sale'] = Transaction::StoreId($store_id)->DateFilter($start_date, $end_date)->whereIn('payment_method', ['Card', 'card'])->where('amount', '>=', 0)->sum('amount');
        $report['cheque_sale'] = Transaction::StoreId($store_id)->DateFilter($start_date, $end_date)->whereIn('payment_method', ['Cheque', 'cheque'])->where('amount', '>=', 0)->sum('amount');
        $report['credit_sale'] = Transaction::StoreId($store_id)->DateFilter($start_date, $end_date)->whereIn('payment_method', ['Credit', 'credit'])->where('amount', '>=', 0)->sum('amount');

        // Total payments received
        $report['total_payments'] = $report['cash_sale'] + $report['mpesa_sale'] + $report['card_sale'] + $report['cheque_sale'] + $report['credit_sale'];

        // Net profit after expenses
        $report['net_profit'] = ($report['total_profit'] ?? 0) - $report['total_expenses'];

        // Sales count
        $report['sales_count'] = Sale::StoreId($store_id)->DateFilter($start_date, $end_date)->count();

        // Average sale amount
        $report['average_sale'] = $report['sales_count'] > 0 ? ($report['total_sales'] / $report['sales_count']) : 0;

        // Outstanding balance (sales not fully paid)
        $report['outstanding_balance'] = ($report['total_sales'] ?? 0) - ($report['total_received'] ?? 0);

        return Inertia::render('Report/SummaryReport', [
            'pageLabel' => 'Summary Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function builderPreview(Request $request)
    {
        $type = $request->input('type', 'sales');
        $start_date = $request->input('start_date');
        $end_date = $request->input('end_date');
        $group_by = $request->input('group_by', 'day');
        $store = $request->input('store');
        $contact = $request->input('contact');
        $payment_method = $request->input('payment_method');

        $data = [];

        switch ($type) {
            case 'sales':
                $query = Sale::query()
                    ->selectRaw('DATE(sale_date) as date, SUM(total_amount) as revenue, COUNT(*) as count')
                    ->when($start_date && $end_date, fn($q) => $q->whereBetween('sale_date', [$start_date, $end_date]))
                    ->when($store, fn($q) => $q->where('store_id', $store))
                    ->groupBy('date')
                    ->orderBy('date', 'asc')
                    ->get();
                $data = $query->map(fn($r) => ['date' => $r->date, 'revenue' => $r->revenue, 'count' => $r->count])->toArray();
                break;

            case 'inventory':
                $query = ProductStock::join('products', 'product_stocks.product_id', '=', 'products.id')
                    ->selectRaw('products.name, SUM(product_stocks.quantity) as stock, SUM(product_stocks.quantity * product_batches.cost) as value')
                    ->join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
                    ->when($store, fn($q) => $q->where('product_stocks.store_id', $store))
                    ->groupBy('products.name')
                    ->orderBy('stock', 'desc')
                    ->limit(50)
                    ->get();
                $data = $query->map(fn($r) => ['name' => $r->name, 'stock' => $r->stock, 'value' => $r->value])->toArray();
                break;

            case 'contacts':
                $query = Contact::select('id', 'name', 'type', 'balance')
                    ->when($contact, fn($q) => $q->where('id', $contact))
                    ->get();
                $data = $query->map(fn($r) => ['id' => $r->id, 'name' => $r->name, 'type' => $r->type, 'balance' => $r->balance])->toArray();
                break;

            case 'payments':
                $query = Transaction::query()
                    ->selectRaw('payment_method, SUM(amount) as revenue, COUNT(*) as transaction_count')
                    ->when($start_date && $end_date, fn($q) => $q->whereBetween('transaction_date', [$start_date, $end_date]))
                    ->when($store, fn($q) => $q->where('store_id', $store))
                    ->groupBy('payment_method')
                    ->get();
                $data = $query->map(fn($r) => ['payment_method' => $r->payment_method, 'revenue' => $r->revenue, 'count' => $r->transaction_count])->toArray();
                break;

            case 'employees':
                $query = SalaryRecord::query()
                    ->selectRaw('employees.name, SUM(salary_records.net_salary) as net_salary, SUM(salary_records.allowances) as allowances, SUM(salary_records.deductions) as deductions')
                    ->join('employees', 'salary_records.employee_id', '=', 'employees.id')
                    ->when($start_date && $end_date, fn($q) => $q->whereBetween('salary_date', [$start_date, $end_date]))
                    ->when($store, fn($q) => $q->where('salary_records.store_id', $store))
                    ->groupBy('employees.name')
                    ->get();
                $data = $query->map(fn($r) => ['name' => $r->name, 'net_salary' => $r->net_salary, 'allowances' => $r->allowances, 'deductions' => $r->deductions])->toArray();
                break;
        }

        return response()->json([
            'data' => $data,
            'type' => $type,
            'group_by' => $group_by,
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
        $start_date = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $end_date = $request->end_date ?? Carbon::now()->endOfMonth()->toDateString();
        $store_id = $request->input('store', 'All');

        $sales = Sale::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
            ->selectRaw('SUM(total_amount) as total_sales, SUM(profit_amount) as gross_profit, SUM(discount) as total_discount')
            ->first();

        $cogs = SaleItem::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
            ->selectRaw('SUM(quantity * unit_cost) as total_cogs')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->first();

        $expenses = Expense::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
            ->selectRaw('SUM(amount) as total_expenses, source')
            ->groupBy('source')
            ->get();

        $salaryExpense = SalaryRecord::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
            ->sum('net_salary');

        $total_expenses = $expenses->sum('total_expenses') + $salaryExpense;

        $report = [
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

        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/ProfitLossReport', [
            'pageLabel' => 'Profit & Loss Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getInventoryAnalytics(Request $request)
    {
        $store_id = $request->input('store', session('store_id', auth()->id()));

        $totalValuation = ProductStock::join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->selectRaw('SUM(product_stocks.quantity * product_batches.cost) as total_valuation, COUNT(DISTINCT product_stocks.product_id) as total_products')
            ->when($store_id != 'All', fn($q) => $q->where('product_stocks.store_id', $store_id))
            ->first();

        $lowStock = ProductStock::join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->join('products', 'product_batches.product_id', '=', 'products.id')
            ->selectRaw('products.name, product_stocks.quantity, products.alert_quantity, product_batches.cost, product_batches.price')
            ->when($store_id != 'All', fn($q) => $q->where('product_stocks.store_id', $store_id))
            ->where('product_batches.is_active', 1)
            ->where('product_stocks.quantity', '<=', DB::raw('products.alert_quantity'))
            ->orderBy('product_stocks.quantity', 'asc')
            ->limit(50)
            ->get();

        $categoryBreakdown = ProductStock::join('products', 'product_stocks.product_id', '=', 'products.id')
            ->join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->selectRaw('products.product_type, SUM(product_stocks.quantity) as total_qty, SUM(product_stocks.quantity * product_batches.cost) as total_value')
            ->when($store_id != 'All', fn($q) => $q->where('product_stocks.store_id', $store_id))
            ->groupBy('products.product_type')
            ->get();

        $movementTrend = InventoryTransaction::DateFilter($request->start_date, $request->end_date ?? Carbon::now()->toDateString())
            ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
            ->selectRaw('DATE(transaction_date) as date, transaction_type, SUM(total) as total')
            ->groupBy('date', 'transaction_type')
            ->orderBy('date', 'asc')
            ->get();

        $outOfStock = ProductStock::join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->join('products', 'product_batches.product_id', '=', 'products.id')
            ->selectRaw('products.name, product_stocks.quantity')
            ->when($store_id != 'All', fn($q) => $q->where('product_stocks.store_id', $store_id))
            ->where('product_batches.is_active', 1)
            ->where('products.is_stock_managed', 1)
            ->where('product_stocks.quantity', '<=', 0)
            ->get();

        $report = [
            'total_valuation' => $totalValuation->total_valuation ?? 0,
            'total_products' => $totalValuation->total_products ?? 0,
            'low_stock_count' => $lowStock->count(),
            'out_of_stock_count' => $outOfStock->count(),
            'low_stock' => $lowStock,
            'category_breakdown' => $categoryBreakdown,
            'movement_trend' => $movementTrend,
            'out_of_stock' => $outOfStock,
        ];

        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/InventoryAnalyticsReport', [
            'pageLabel' => 'Inventory Analytics',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getProductVelocityReport(Request $request)
    {
        $start_date = $request->input('start_date', Carbon::now()->subMonths(3)->toDateString());
        $end_date = $request->end_date ?? Carbon::now()->toDateString();
        $store_id = $request->input('store', 'All');

        $productSales = SaleItem::selectRaw('products.id, products.name, SUM(sale_items.quantity) as total_qty_sold, SUM(sale_items.quantity * sale_items.unit_price) as total_revenue, COUNT(DISTINCT sales.id) as total_orders')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->when($store_id != 'All', fn($q) => $q->where('sales.store_id', $store_id))
            ->whereBetween('sales.sale_date', [$start_date, $end_date])
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_qty_sold', 'desc')
            ->get();

        $allProducts = Product::selectRaw('products.id, products.name, SUM(product_stocks.quantity) as current_stock')
            ->join('product_stocks', 'products.id', '=', 'product_stocks.product_id')
            ->join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->when($store_id != 'All', fn($q) => $q->where('product_stocks.store_id', $store_id))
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

        $fastMoving = $velocityData->where('category', 'Fast Moving');
        $mediumMoving = $velocityData->where('category', 'Medium Moving');
        $slowMoving = $velocityData->where('category', 'Slow Moving');
        $deadStock = $velocityData->where('category', 'Dead Stock');

        $report = [
            'fast_moving' => $fastMoving->toArray(),
            'medium_moving' => $mediumMoving->toArray(),
            'slow_moving' => $slowMoving->toArray(),
            'dead_stock' => $deadStock->toArray(),
            'total_products' => $velocityData->count(),
            'summary' => [
                'fast' => (int) $fastMoving->count(),
                'medium' => (int) $mediumMoving->count(),
                'slow' => (int) $slowMoving->count(),
                'dead' => (int) $deadStock->count(),
            ],
        ];

        $stores = Store::forCurrentUser()->select('id', 'name')->get();

        return Inertia::render('Report/ProductVelocityReport', [
            'pageLabel' => 'Product Velocity Report',
            'stores' => $stores,
            'report' => $report,
        ]);
    }

    public function getBranchPerformanceReport(Request $request)
    {
        $start_date = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $end_date = $request->end_date ?? Carbon::now()->endOfMonth()->toDateString();

        $stores = Store::forCurrentUser()->get();

        $branchData = $stores->map(function ($store) use ($start_date, $end_date) {
            $sales = Sale::where('store_id', $store->id)
                ->DateFilter($start_date, $end_date)
                ->selectRaw('SUM(total_amount) as total_sales, SUM(profit_amount) as total_profit, COUNT(*) as total_transactions, SUM(discount) as total_discount')
                ->first();

            $transactions = Transaction::where('store_id', $store->id)
                ->DateFilter($start_date, $end_date)
                ->selectRaw('SUM(amount) as total_received, COUNT(*) as payment_count')
                ->first();

            $expenses = Expense::where('store_id', $store->id)
                ->DateFilter($start_date, $end_date)
                ->sum('amount');

            $salary = SalaryRecord::where('store_id', $store->id)
                ->DateFilter($start_date, $end_date)
                ->sum('net_salary');

            $users = \App\Models\User::where('store_id', $store->id)->count();

            return [
                'id' => $store->id,
                'name' => $store->name,
                'location' => $store->location,
                'total_sales' => $sales->total_sales ?? 0,
                'total_profit' => $sales->total_profit ?? 0,
                'total_transactions' => $sales->total_transactions ?? 0,
                'total_received' => $transactions->total_received ?? 0,
                'expenses' => $expenses,
                'salary' => $salary,
                'total_expenses' => $expenses + $salary,
                'net_profit' => ($sales->total_profit ?? 0) - ($expenses + $salary),
                'users' => $users,
                'avg_transaction' => ($sales->total_transactions ?? 0) > 0 ? ($sales->total_sales ?? 0) / ($sales->total_transactions ?? 0) : 0,
            ];
        });

        $report = [
            'branches' => $branchData,
            'totals' => [
                'total_sales' => $branchData->sum('total_sales'),
                'total_profit' => $branchData->sum('total_profit'),
                'total_expenses' => $branchData->sum('total_expenses'),
                'total_transactions' => $branchData->sum('total_transactions'),
                'net_profit' => $branchData->sum('net_profit'),
            ],
        ];

        return Inertia::render('Report/BranchPerformanceReport', [
            'pageLabel' => 'Branch Performance',
            'report' => $report,
            'start_date' => $start_date,
            'end_date' => $end_date,
        ]);
    }

    public function getCashierPerformanceReport(Request $request)
    {
        $start_date = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $end_date = $request->end_date ?? Carbon::now()->endOfMonth()->toDateString();
        $store_id = $request->input('store', 'All');

        $cashiers = \App\Models\User::whereIn('user_role', ['admin', 'cashier', 'manager'])
            ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
            ->get();

        $cashierData = $cashiers->map(function ($user) use ($start_date, $end_date, $store_id) {
            $sales = Sale::where('created_by', $user->id)
                ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
                ->DateFilter($start_date, $end_date)
                ->selectRaw('SUM(total_amount) as total_sales, SUM(profit_amount) as total_profit, COUNT(*) as total_transactions')
                ->first();

            $cashTransactions = Transaction::where('created_by', $user->id)
                ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
                ->DateFilter($start_date, $end_date)
                ->where('payment_method', 'Cash')
                ->selectRaw('SUM(amount) as cash_handled, COUNT(*) as cash_count')
                ->first();

            $refunds = Transaction::where('created_by', $user->id)
                ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
                ->DateFilter($start_date, $end_date)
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
            'start_date' => $start_date,
            'end_date' => $end_date,
        ]);
    }

    public function getPurchaseAnalytics(Request $request)
    {
        $start_date = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $end_date = $request->end_date ?? Carbon::now()->endOfMonth()->toDateString();
        $store_id = $request->input('store', 'All');

        $purchases = Purchase::with(['contact', 'purchaseItems'])
            ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
            ->DateFilter($start_date, $end_date)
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
            ->when($store_id != 'All', fn($q) => $q->where('purchases.store_id', $store_id))
            ->DateFilter($start_date, $end_date)
            ->groupBy('products.name')
            ->orderBy('total_value', 'desc')
            ->limit(20)
            ->get();

        $paymentMethods = PurchaseTransaction::selectRaw('payment_method, SUM(amount) as total, COUNT(*) as count')
            ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
            ->DateFilter($start_date, $end_date)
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
        $start_date = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $end_date = $request->end_date ?? Carbon::now()->endOfMonth()->toDateString();
        $store_id = $request->input('store', 'All');

        $expenses = Expense::when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
            ->DateFilter($start_date, $end_date)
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
            ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
            ->DateFilter($start_date, $end_date)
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
        $report_type = $request->input('report_type');
        $start_date = $request->input('start_date');
        $end_date = $request->input('end_date');
        $store_id = $request->input('store', 'All');
        $format = $request->input('format', 'csv');

        $filename = strtolower(str_replace(' ', '_', $report_type)) . '_' . date('Y-m-d_H-i-s');

        switch ($report_type) {
            case 'sales':
                $data = $this->getSalesExportData($start_date, $end_date, $store_id);
                break;
            case 'profit_loss':
                $data = $this->getProfitLossExportData($start_date, $end_date, $store_id);
                break;
            case 'inventory':
                $data = $this->getInventoryExportData($store_id);
                break;
            case 'daily_cash':
                $data = $this->getDailyCashExportData($start_date, $end_date, $store_id);
                break;
            case 'product_velocity':
                $data = $this->getProductVelocityExportData($start_date, $end_date, $store_id);
                break;
            case 'branch_performance':
                $data = $this->getBranchPerformanceExportData($start_date, $end_date);
                break;
            case 'cashier_performance':
                $data = $this->getCashierPerformanceExportData($start_date, $end_date, $store_id);
                break;
            case 'purchase_analytics':
                $data = $this->getPurchaseAnalyticsExportData($start_date, $end_date, $store_id);
                break;
            case 'expense_analytics':
                $data = $this->getExpenseAnalyticsExportData($start_date, $end_date, $store_id);
                break;
            default:
                $data = [];
        }

        if ($format === 'csv') {
            return $this->exportCsv($data, $filename);
        }

        return response()->json(['message' => 'Export format not supported yet'], 422);
    }

    private function getSalesExportData($start_date, $end_date, $store_id)
    {
        $sales = Sale::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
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

    private function getProfitLossExportData($start_date, $end_date, $store_id)
    {
        $summary = $this->getProfitLossReportData($start_date, $end_date, $store_id);
        return [$summary];
    }

    private function getInventoryExportData($store_id)
    {
        $items = ProductStock::join('products', 'product_stocks.product_id', '=', 'products.id')
            ->join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->leftJoin('stores', 'product_stocks.store_id', '=', 'stores.id')
            ->selectRaw('products.name, products.barcode, product_batches.batch_number, product_stocks.quantity, product_batches.cost, product_batches.price, stores.name as store_name')
            ->when($store_id != 'All', fn($q) => $q->where('product_stocks.store_id', $store_id))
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

    private function getDailyCashExportData($start_date, $end_date, $store_id)
    {
        $transactions = Transaction::DateFilter($start_date, $end_date)
            ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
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

    private function getExpenseAnalyticsExportData($start_date, $end_date, $store_id)
    {
        $expenses = Expense::when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
            ->DateFilter($start_date, $end_date)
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

    private function getProductVelocityExportData($start_date, $end_date, $store_id)
    {
        $productSales = SaleItem::selectRaw('products.id, products.name, SUM(sale_items.quantity) as total_qty_sold, SUM(sale_items.quantity * sale_items.unit_price) as total_revenue')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->when($store_id != 'All', fn($q) => $q->where('sales.store_id', $store_id))
            ->whereBetween('sales.sale_date', [$start_date, $end_date])
            ->groupBy('products.id', 'products.name')
            ->get();

        $allProducts = Product::join('product_stocks', 'products.id', '=', 'product_stocks.product_id')
            ->join('product_batches', 'product_stocks.batch_id', '=', 'product_batches.id')
            ->selectRaw('products.id, products.name, product_stocks.quantity as current_stock')
            ->when($store_id != 'All', fn($q) => $q->where('product_stocks.store_id', $store_id))
            ->where('product_batches.is_active', 1)
            ->groupBy('products.id', 'products.name', 'product_stocks.quantity')
            ->get();

        $salesMap = $productSales->keyBy('id');

        return $allProducts->map(function ($product) use ($salesMap) {
            $sales = $salesMap->get($product->id);
            $qtySold = $sales ? $sales->total_qty_sold : 0;
            $revenue = $sales ? $sales->total_revenue : 0;
            $currentStock = $product->current_stock ?? 0;
            $velocityScore = $qtySold > 0 ? round(($qtySold / max($currentStock, 1)), 2) : 0;
            $category = $velocityScore >= 2 ? 'Fast Moving' : ($velocityScore >= 0.5 ? 'Medium Moving' : 'Slow Moving');

            return [
                'Product' => $product->name,
                'Qty Sold' => $qtySold,
                'Revenue' => $revenue,
                'Current Stock' => $currentStock,
                'Velocity Score' => $velocityScore,
                'Category' => $category,
            ];
        })->toArray();
    }

    private function getBranchPerformanceExportData($start_date, $end_date, $store_id)
    {
        $stores = Store::forCurrentUser()->get();

        return $stores->map(function ($store) use ($start_date, $end_date) {
            $sales = Sale::where('store_id', $store->id)
                ->DateFilter($start_date, $end_date)
                ->selectRaw('SUM(total_amount) as total_sales, SUM(profit_amount) as total_profit, COUNT(*) as total_transactions')
                ->first();

            $expenses = Expense::where('store_id', $store->id)
                ->DateFilter($start_date, $end_date)
                ->sum('amount');

            $salary = SalaryRecord::where('store_id', $store->id)
                ->DateFilter($start_date, $end_date)
                ->sum('net_salary');

            return [
                'Branch' => $store->name,
                'Location' => $store->location ?? '',
                'Sales' => $sales->total_sales ?? 0,
                'Profit' => $sales->total_profit ?? 0,
                'Transactions' => $sales->total_transactions ?? 0,
                'Expenses' => $expenses + $salary,
                'Net Profit' => ($sales->total_profit ?? 0) - ($expenses + $salary),
            ];
        })->toArray();
    }

    private function getCashierPerformanceExportData($start_date, $end_date, $store_id)
    {
        $cashiers = \App\Models\User::whereIn('user_role', ['admin', 'cashier', 'manager'])
            ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
            ->get();

        return $cashiers->map(function ($user) use ($start_date, $end_date, $store_id) {
            $sales = Sale::where('created_by', $user->id)
                ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
                ->DateFilter($start_date, $end_date)
                ->selectRaw('SUM(total_amount) as total_sales, SUM(profit_amount) as total_profit, COUNT(*) as total_transactions')
                ->first();

            $cashTransactions = Transaction::where('created_by', $user->id)
                ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
                ->DateFilter($start_date, $end_date)
                ->where('payment_method', 'Cash')
                ->sum('amount');

            $refunds = Transaction::where('created_by', $user->id)
                ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
                ->DateFilter($start_date, $end_date)
                ->where('amount', '<', 0)
                ->sum('amount');

            return [
                'Cashier' => $user->name,
                'Role' => $user->user_role,
                'Sales' => $sales->total_sales ?? 0,
                'Profit' => $sales->total_profit ?? 0,
                'Transactions' => $sales->total_transactions ?? 0,
                'Cash Handled' => $cashTransactions,
                'Refunds' => abs($refunds),
            ];
        })->toArray();
    }

    private function getPurchaseAnalyticsExportData($start_date, $end_date, $store_id)
    {
        $purchases = Purchase::with(['contact'])
            ->when($store_id != 'All', fn($q) => $q->where('store_id', $store_id))
            ->DateFilter($start_date, $end_date)
            ->get();

        return $purchases->map(function ($purchase) {
            return [
                'Reference' => $purchase->reference_no,
                'Date' => $purchase->purchase_date,
                'Vendor' => $purchase->contact->name ?? 'Unknown',
                'Total Amount' => $purchase->total_amount,
                'Amount Paid' => $purchase->amount_paid,
                'Status' => $purchase->status,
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

    private function getProfitLossReportData($start_date, $end_date, $store_id)
    {
        $sales = Sale::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
            ->selectRaw('SUM(total_amount) as total_sales, SUM(profit_amount) as gross_profit, SUM(discount) as total_discount')
            ->first();

        $cogs = SaleItem::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
            ->selectRaw('SUM(quantity * unit_cost) as total_cogs')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->first();

        $expenses = Expense::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
            ->selectRaw('SUM(amount) as total_expenses')
            ->first();

        $salaryExpense = SalaryRecord::StoreId($store_id)
            ->DateFilter($start_date, $end_date)
            ->sum('net_salary');

        $total_expenses = ($expenses->total_expenses ?? 0) + $salaryExpense;

        return [
            'Period' => "$start_date to $end_date",
            'Total Sales' => $sales->total_sales ?? 0,
            'Discounts' => $sales->total_discount ?? 0,
            'Net Sales' => ($sales->total_sales ?? 0) - ($sales->total_discount ?? 0),
            'COGS' => $cogs->total_cogs ?? 0,
            'Gross Profit' => $sales->gross_profit ?? 0,
            'Operating Expenses' => $expenses->total_expenses ?? 0,
            'Salary Expense' => $salaryExpense,
            'Total Expenses' => $total_expenses,
            'Net Profit' => ($sales->gross_profit ?? 0) - $total_expenses,
        ];
    }

    public function getScheduledReports(Request $request)
    {
        $reports = \App\Models\ScheduledReport::with(['creator', 'updater'])->latest()->get();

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

        $validated['created_by'] = auth()->id();
        $validated['updated_by'] = auth()->id();
        $validated['next_run_at'] = $this->calculateNextRun($validated['frequency'], $validated['time_of_day'], $validated['day_of_week'] ?? null, $validated['day_of_month'] ?? null);

        $report = \App\Models\ScheduledReport::create($validated);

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

        $validated['updated_by'] = auth()->id();
        $validated['next_run_at'] = $this->calculateNextRun($validated['frequency'], $validated['time_of_day'], $validated['day_of_week'] ?? null, $validated['day_of_month'] ?? null);

        $report->update($validated);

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

    private function calculateNextRun($frequency, $timeOfDay, $dayOfWeek = null, $dayOfMonth = null)
    {
        $time = \Carbon\Carbon::createFromFormat('H:i', $timeOfDay);
        $now = \Carbon\Carbon::now();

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
                    $next->next(\Carbon\Carbon::MONDAY);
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

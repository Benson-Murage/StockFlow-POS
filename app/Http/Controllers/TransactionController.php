<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class TransactionController extends Controller
{
    public function __construct(private TransactionService $transactionService) {}

    public function storeCustomerTransaction(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'transaction_date' => 'required|date',
            'note' => 'nullable|string',
            'contact_id' => 'required|exists:contacts,id',
            'transaction_id' => 'nullable|exists:sales,id',
            'store_id' => 'required|exists:stores,id',
        ]);

        $success = $this->transactionService->storeCustomerTransaction($validated);

        if ($success) {
            return response()->json([
                'message' => 'Payment added successfully',
            ], 200);
        }

        return response()->json(['error' => 'Transaction failed'], 500);
    }

    public function storeVendorTransaction(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string',
            'transaction_date' => 'required|date',
            'note' => 'nullable|string',
            'contact_id' => 'required|exists:contacts,id',
            'transaction_id' => 'nullable|exists:purchases,id',
            'store_id' => 'required|exists:stores,id',
        ]);

        $success = $this->transactionService->storeVendorTransaction($validated);

        if ($success) {
            return response()->json([
                'message' => 'Payment added successfully',
            ], 200);
        }

        return response()->json(['error' => 'Transaction failed'], 500);
    }

    public function getPayments($type, $filters)
    {
        $query = ($type === 'sales') ? Transaction::query() : \App\Models\PurchaseTransaction::query();

        $query->select(
            ($type === 'sales' ? 'transactions.id' : 'purchase_transactions.id'),
            ($type === 'sales' ? 'sales_id as reference_id' : 'purchase_id as reference_id'),
            'store_id',
            'contact_id',
            'contacts.name as contact_name',
            'transaction_date',
            'amount',
            'payment_method',
            'transaction_type',
            'parent_id',
            'note',
        )
            ->join('contacts', 'contact_id', '=', 'contacts.id')
            ->orderBy('transaction_date', 'desc');

        if (isset($filters['contact_id'])) {
            $query->where('contact_id', $filters['contact_id']);
        }

        if (isset($filters['payment_method']) && $filters['payment_method'] !== 'All') {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('transaction_date', [$filters['start_date'], $filters['end_date']]);
        }

        $perPage = $filters['per_page'] ?? 100;
        $results = $query->paginate($perPage);
        $results->appends($filters);

        return $results;
    }

    public function viewPayments(Request $request, $type = 'sales')
    {
        $filters = $request->only(['contact_id', 'payment_method', 'start_date', 'end_date']);
        $transactions = $this->getPayments($type, $filters);

        if ($type === 'sales') {
            $contacts = Contact::select('id', 'name', 'balance')->customers()->get();
        } else {
            $contacts = Contact::select('id', 'name', 'balance')->vendors()->get();
        }

        $contact_id = $request->contact_id ?? null;

        return Inertia::render('Payment/Payment', [
            'payments' => $transactions,
            'transactionType' => $type,
            'pageLabel' => 'Payments',
            'contacts' => $contacts,
            'selected_contact' => $contact_id,
        ]);
    }

    public function findPayments(Request $request, $type)
    {
        $transactionId = $request->transaction_id;
        $query = ($type === 'sale') ? Transaction::query() : \App\Models\PurchaseTransaction::query();
        $query = $query->select('amount', 'payment_method', 'transaction_date');
        $query = ($type === 'sale') ? $query->where('sales_id', $transactionId) : $query->where('purchase_id', $transactionId);

        $results = $query->get();

        return response()->json(['payments' => $results]);
    }

    public function deletePayment(Request $request, $type)
    {
        $user = Auth::user();
        $transactionId = $request->transaction_id;

        $result = $this->transactionService->deletePayment($type, $transactionId, $user);

        if ($result['success']) {
            return response()->json(['message' => $result['message']]);
        }

        return response()->json(['error' => $result['message']], 400);
    }
}
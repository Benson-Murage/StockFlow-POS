<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseTransaction;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class PurchaseController extends Controller
{
    public function getPurchases($filters)
    {
        $query = Purchase::query();
        $query->select(
            'purchases.id',
            'contact_id',            // Customer ID
            'purchase_date',              // Purchase date
            'total_amount',           // Total amount (Total amount after discount [net_total - discount])
            'amount_paid',
            'discount',                // Discount
            'store_id',
            'status',
            'contacts.name',
        )
            ->leftJoin('contacts', 'purchases.contact_id', '=', 'contacts.id')
            ->orderBy('purchase_date', 'desc');

        if (isset($filters['contact_id'])) {
            $query->where('contact_id', $filters['contact_id']);
        }

        if (isset($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('purchase_date', [$filters['start_date'], $filters['end_date']]);
        }
        $results = $query->paginate(25);
        $results->appends($filters);

        return $results;
    }

    public function index(Request $request)
    {
        $filters = $request->only(['contact_id', 'start_date', 'end_date', 'status']);
        $contacts = Contact::select('id', 'name', 'balance')->vendors()->get();
        $purchases = $this->getPurchases($filters);

        return Inertia::render('Purchase/Purchase', [
            'purchases' => $purchases,
            'pageLabel' => 'Purchases',
            'contacts' => $contacts,
        ]);
    }

    public function create()
    {
        $contacts = Contact::select('id', 'name', 'balance')->vendors()->get();
        $stores = Store::select('id', 'name')->get();

        // Get M-Pesa configuration
        $miscSettings = \App\Models\Setting::where('meta_key', 'misc_settings')->first();
        $miscSettings = json_decode($miscSettings->meta_value ?? '{}', true);
        $mpesaEnabled = ($miscSettings['mpesa_enabled'] ?? 'off') === 'on';
        $mpesaConfigured = $this->isMpesaConfigured();

        return Inertia::render('Purchase/PurchaseForm/PurchaseForm', [
            'products' => [],
            'vendors' => $contacts,
            'stores' => $stores,
            'pageLabel' => 'New Purchase',
            'mpesa_enabled' => $mpesaEnabled && $mpesaConfigured,
            'mpesa_env_configured' => $mpesaConfigured,
        ]);
    }

    /**
     * Check if MPesa is properly configured (not just non-empty, but also not dummy values)
     */
    private function isMpesaConfigured(): bool
    {
        $consumerKey = config('mpesa.consumer_key');
        $consumerSecret = config('mpesa.consumer_secret');
        $shortcode = config('mpesa.shortcode');
        $passkey = config('mpesa.passkey');

        return ! empty($consumerKey) && ! empty($consumerSecret) &&
               ! empty($shortcode) && ! empty($passkey) &&
               ! in_array($consumerKey, ['dummy_key', 'your_consumer_key_here']) &&
               ! in_array($consumerSecret, ['dummy_secret', 'your_consumer_secret_here']) &&
               ! in_array($shortcode, ['dummy_shortcode', 'your_shortcode_here']) &&
               ! in_array($passkey, ['dummy_passkey', 'your_passkey_here']);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'store_id' => 'required|integer',
            'contact_id' => 'required|integer',
            'purchase_date' => 'required|date',
            'net_total' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'reference_no' => 'nullable|string|max:255',
            'note' => 'nullable|string',
            'cartItems' => 'required|array|min:1',
            'cartItems.*.id' => 'required|integer',
            'cartItems.*.batch_id' => 'nullable|integer',
            'cartItems.*.quantity' => 'required|numeric|min:0.01',
            'cartItems.*.price' => 'required|numeric|min:0',
            'cartItems.*.cost' => 'required|numeric|min:0',
            'cartItems.*.name' => 'required|string|max:255',
            'cartItems.*.product_type' => 'required|string|max:255',
            'cartItems.*.status' => 'required|string|max:255',
            'cartItems.*.batch_number' => 'nullable|string|max:255',
            'payments' => 'nullable|array',
            'payments.*.amount' => 'required|numeric|min:0.01',
            'payments.*.payment_method' => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $cartItems = $validatedData['cartItems'] ?? [];
            $payments = $validatedData['payments'] ?? [];

            if (empty($cartItems)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No items in purchase cart',
                ], 422);
            }

            $purchase = Purchase::create([
                'store_id' => $validatedData['store_id'],
                'contact_id' => $validatedData['contact_id'],
                'purchase_date' => $validatedData['purchase_date'],
                'total_amount' => $validatedData['net_total'],
                'discount' => $validatedData['discount'] ?? 0,
                'amount_paid' => 0,
                'profit_amount' => $request->profit_amount ?? 0,
                'payment_status' => $validatedData['payment_status'] ?? 'pending',
                'status' => $validatedData['status'] ?? 'pending',
                'reference_no' => $validatedData['reference_no'] ?? null,
                'note' => $validatedData['note'] ?? null,
            ]);

            foreach ($cartItems as $item) {
                $description = null;
                $item_id = $item['id'];
                $batch_id = $item['batch_id'];

                if ($item['product_type'] == 'custom') {
                    $description = $item['name'];
                    $item_id = null;
                    $batch_id = null;
                } elseif ($item['status'] == 'new') {
                    $productBatch = ProductBatch::create([
                        'product_id' => $item['id'],
                        'batch_number' => $item['batch_number'],
                        'cost' => $item['cost'],
                        'price' => $item['price'],
                        'expiry_date' => null,
                    ]);

                    $batch_id = $productBatch->id;
                } else {
                    $productBatch = ProductBatch::where('batch_number', $item['batch_number'])
                        ->where('product_id', $item['id'])
                        ->where('cost', $item['cost'])
                        ->first();

                    if ($productBatch) {
                        $batch_id = $productBatch->id;
                        $productBatch->price = $item['price'];
                        $productBatch->save();
                    } else {
                        throw new \Exception("Batch not found for item: {$item['name']}");
                    }
                }

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item_id,
                    'batch_id' => $batch_id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                    'unit_cost' => $item['cost'],
                    'purchase_date' => $purchase->purchase_date,
                    'description' => $description,
                ]);

                if ($item['product_type'] == 'simple') {
                    $productStock = ProductStock::firstOrCreate(
                        [
                            'store_id' => $purchase->store_id,
                            'batch_id' => $batch_id,
                            'product_id' => $item['id'],
                        ],
                        [
                            'quantity' => 0,
                        ]
                    );

                    $productStock->quantity += $item['quantity'];
                    $productStock->save();
                }
            }

            $purchaseAmountPaid = 0;
            foreach ($payments as $payment) {
                $transactionData = [
                    'purchase_id' => $purchase->id,
                    'store_id' => $purchase->store_id,
                    'contact_id' => $purchase->contact_id,
                    'transaction_date' => now(),
                    'amount' => $payment['amount'],
                    'payment_method' => $payment['payment_method'],
                ];

                if ($payment['payment_method'] != 'Credit') {
                    if ($payment['payment_method'] == 'Account') {
                        $transactionData['transaction_type'] = 'account';
                        Contact::where('id', $purchase->contact_id)->increment('balance', $payment['amount']);
                    } else {
                        $transactionData['transaction_type'] = 'purchase';
                    }

                    $purchaseAmountPaid += $payment['amount'];
                    PurchaseTransaction::create($transactionData);
                } elseif ($payment['payment_method'] == 'Credit') {
                    $transactionData['transaction_type'] = 'purchase';
                    PurchaseTransaction::create($transactionData);
                    Contact::where('id', $purchase->contact_id)->increment('balance', $payment['amount']);
                }
            }
            if ($purchaseAmountPaid >= $purchase->total_amount) {
                $purchase->status = 'completed';
            }
            $purchase->amount_paid = $purchaseAmountPaid;
            $purchase->save();

            DB::commit();

            return response()->json([
                'message' => 'Purchase created successfully!',
                'purchase' => $purchase,
                'cartItems' => $cartItems,
                'payments' => $payments,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Transaction failed', [
                'error_message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Collection;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\CashLog;
use App\Models\MpesaPayment;
use App\Models\ProductStock;
use App\Models\ReloadAndBillMeta;
use App\Services\CheckoutService;
use App\Services\DiscountService;
use App\Services\InventoryService;
use App\Services\MpesaService;
use App\Services\ReceiptDataService;
use App\Services\ReceiptService;
use App\Services\ReturnService;
use App\Services\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class POSController extends Controller
{
    protected CheckoutService $checkoutService;
    protected DiscountService $discountService;
    protected InventoryService $inventoryService;
    protected ReceiptService $receiptService;
    protected ReturnService $returnService;
    protected SaleService $saleService;

    public function __construct(
        CheckoutService $checkoutService,
        DiscountService $discountService,
        InventoryService $inventoryService,
        ReceiptService $receiptService,
        ReturnService $returnService,
        SaleService $saleService
    ) {
        $this->checkoutService = $checkoutService;
        $this->discountService = $discountService;
        $this->inventoryService = $inventoryService;
        $this->receiptService = $receiptService;
        $this->returnService = $returnService;
        $this->saleService = $saleService;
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

    public function getProducts($filters = [])
    {
        $allProducts = $filters['all_products'] ?? false;

        $query = Product::query();
        $query->select(
            'products.id',
            'products.image_url',
            'products.name',
            'products.is_stock_managed',
            DB::raw("COALESCE(pb.batch_number, 'N/A') AS batch_number"),
            DB::raw('COALESCE(product_stocks.quantity, 0) AS quantity'),
            DB::raw('COALESCE(product_stocks.quantity, 0) AS stock_quantity'),
            'pb.cost',
            'pb.price',
            'pb.id AS batch_id',
            'products.meta_data',
            'products.product_type',
            'products.alert_quantity',
            'pb.discount',
            'pb.discount_percentage'
        )
            ->leftJoin('product_batches AS pb', 'products.id', '=', 'pb.product_id') // Join with product_batches using product_id
            ->leftJoin('product_stocks', 'pb.id', '=', 'product_stocks.batch_id') // Join with product_stocks using batch_id
            ->where('product_stocks.store_id', session('store_id', Auth::user()->store_id ?? 1))
            ->where('pb.is_active', 1);

        // Apply category filter if set
        // Apply collection filter if set (supports categories, tags, brands via pivot)
        if (isset($filters['collection_id'])) {
            $query->join('collection_product', 'products.id', '=', 'collection_product.product_id')
                ->where('collection_product.collection_id', $filters['collection_id']);
        }
        // Apply category filter if set (legacy/direct column)
        elseif (isset($filters['category_id'])) {
            $query->where('products.category_id', $filters['category_id']);
        } elseif (! isset($filters['all_products'])) {
            $query->where('pb.is_featured', 1);
        }

        $productsQuery = $query->groupBy(
            'products.id',
            'products.image_url',
            'products.name',
            'products.discount',
            'products.is_stock_managed',
            DB::raw("COALESCE(pb.batch_number, 'N/A')"),
            'pb.cost',
            'pb.price',
            'pb.id',
            'product_stocks.quantity',
            'products.product_type',
            'products.meta_data',
            'products.alert_quantity',
            'pb.discount',
            'pb.discount_percentage'
        );

        if (! isset($allProducts)) {
            $productsQuery->limit(20);
        }

        $products = $productsQuery->get();

        // Convert image_url to proper storage URLs
        $products = $products->map(function ($item) {
            if (! empty($item->image_url)) {
                $item->image_url = Storage::url($item->image_url);
            }

            return $item;
        });

        return $products;
    }

    public function getProductsByFilter(Request $request)
    {
        $categoryId = $request->input('category_id');
        $collectionId = $request->input('collection_id');
        $allProducts = $request->input('all_products');

        $filters = [];

        if ($collectionId) {
            $filters['collection_id'] = $collectionId;
        } elseif ($categoryId != 0) {
            $filters['category_id'] = $categoryId;
        }

        // Return all products
        if ($allProducts == 'true') {
            $filters['all_products'] = true;
        }

        $products = $this->getProducts($filters);

        return response()->json($products);
    }

    public function index()
    {
        $contacts = Contact::select('id', 'name', 'balance')->customers()->get();
        $currentStore = Store::find(session('store_id', Auth::user()->store_id));

        if (! $currentStore) {
            return redirect()->route('store'); // Adjust the route name as necessary
        }
        $categories = Collection::where('collection_type', 'category')->get();
        $allCollections = Collection::all();
        $products = $this->getProducts();
        $miscSettings = Setting::where('meta_key', 'misc_settings')->first();
        $miscSettings = $miscSettings ? json_decode($miscSettings->meta_value, true) : [];
        $cart_first_focus = $miscSettings['cart_first_focus'] ?? 'quantity';
        $mpesaEnabled = ($miscSettings['mpesa_enabled'] ?? 'off') === 'on';
        $mpesaConfigured = $this->isMpesaConfigured();

        // Get default charges
        $defaultCharges = Charge::where('is_active', true)
            ->where('is_default', true)
            ->get()
            ->map(function ($charge) {
                return [
                    'id' => $charge->id,
                    'name' => $charge->name,
                    'charge_type' => $charge->charge_type,
                    'rate_value' => $charge->rate_value,
                    'rate_type' => $charge->rate_type,
                    'is_active' => $charge->is_active,
                ];
            })
            ->toArray();

        return Inertia::render('POS/POS', [
            'products' => $products,
            'urlImage' => url('/storage/'),
            'customers' => $contacts,
            'currentStore' => $currentStore->name,
            'return_sale' => false,
            'sale_id' => null,
            'sale_id' => null,
            'categories' => $categories,
            'all_collections' => $allCollections,
            'cart_first_focus' => $cart_first_focus,
            'misc_settings' => $miscSettings,
            'default_charges' => $defaultCharges,
            'mpesa_enabled' => $mpesaEnabled && $mpesaConfigured,
            'mpesa_env_configured' => $mpesaConfigured,
        ]);
    }

    public function editSale(Request $request, $sale_id)
    {
        $sale = Sale::findOrFail($sale_id);
        $contacts = Contact::select('id', 'name', 'balance')->where('id', $sale->contact_id)->get();
        $currentStore = Store::find($sale->store_id);

        $categories = Collection::where('collection_type', 'category')->get();
        $allCollections = Collection::all();
        $products = $this->getProducts();
        $miscSettings = Setting::where('meta_key', 'misc_settings')->first();
        $miscSettings = json_decode($miscSettings->meta_value, true);
        $cart_first_focus = $miscSettings['cart_first_focus'] ?? 'quantity';
        $mpesaEnabled = ($miscSettings['mpesa_enabled'] ?? 'off') === 'on';
        $mpesaConfigured = $this->isMpesaConfigured();

        // Get charges from the sale's sale_items
        $defaultCharges = SaleItem::where('sale_id', $sale_id)
            ->where('item_type', 'charge')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->charge_id ?? $item->id ?? rand(100000, 999999),
                    'name' => $item->description ?? 'Charge',
                    'charge_type' => $item->charge_type ?? 'custom',
                    'rate_value' => $item->rate_value ?? 0,
                    'rate_type' => $item->rate_type ?? 'fixed',
                    'is_active' => true,
                ];
            })
            ->values()
            ->toArray();

        return Inertia::render('POS/POS', [
            'products' => $products,
            'urlImage' => url('/storage/'),
            'customers' => $contacts,
            'currentStore' => $currentStore->name,
            'return_sale' => false,
            'sale_id' => $sale->id,
            'sale_id' => $sale->id,
            'categories' => $categories,
            'all_collections' => $allCollections,
            'cart_first_focus' => $cart_first_focus,
            'edit_sale' => true,
            'sale_data' => $sale,
            'misc_settings' => $miscSettings,
            'default_charges' => $defaultCharges,
            'mpesa_enabled' => $mpesaEnabled && $mpesaConfigured,
            'mpesa_env_configured' => $mpesaConfigured,
        ]);
    }

    public function returnIndex(Request $request, $sale_id)
    {
        $sale = Sale::find($sale_id);
        $contacts = Contact::select('id', 'name', 'balance')->where('id', $sale->contact_id)->get();
        $currentStore = Store::find($sale->store_id);

        $miscSettings = Setting::where('meta_key', 'misc_settings')->first();
        $miscSettings = json_decode($miscSettings->meta_value, true);
        $cart_first_focus = $miscSettings['cart_first_focus'] ?? 'quantity';
        $mpesaEnabled = ($miscSettings['mpesa_enabled'] ?? 'off') === 'on';
        $mpesaConfigured = $this->isMpesaConfigured();

        if (! $currentStore) {
            return redirect()->route('store'); // Adjust the route name as necessary
        }

        $products = Product::select(
            'products.id',
            'products.image_url',
            'products.name',
            'si.discount',
            'products.is_stock_managed',
            DB::raw("COALESCE(pb.batch_number, 'N/A') AS batch_number"),
            'si.unit_cost as cost',
            'si.unit_price as price',
            'si.quantity',
            'products.meta_data',
            'products.product_type',
            'si.batch_id'
        )
            ->join('sale_items AS si', function ($join) use ($sale_id) {
                $join->on('products.id', '=', 'si.product_id')
                    ->where('si.sale_id', '=', $sale_id) // Ensure product is associated with the given sale_id
                    ->where(function ($q) {
                        $q->where('si.item_type', '!=', 'charge')
                            ->orWhereNull('si.item_type');
                    });
            })
            ->leftJoin('product_batches AS pb', 'products.id', '=', 'pb.product_id') // Join with product_batches using product_id
            ->leftJoin('product_stocks AS ps', 'pb.id', '=', 'si.batch_id') // Join with product_stocks using batch_id

            ->groupBy(
                'products.id',
                'products.image_url',
                'products.name',
                'si.discount',
                'products.is_stock_managed',
                DB::raw("COALESCE(pb.batch_number, 'N/A')"),
                'si.unit_cost',
                'si.unit_price',
                'si.batch_id',
                'si.quantity',
                'products.product_type',
                'products.meta_data'
            )
            ->get();

        // Convert image_url to proper storage URLs
        $products = $products->map(function ($item) {
            if (! empty($item->image_url)) {
                $item->image_url = Storage::url($item->image_url);
            }

            return $item;
        });

        // Get original charges from sale_items
        $defaultCharges = SaleItem::where('sale_id', $sale_id)
            ->where('item_type', 'charge')
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->charge_id ?? $item->id ?? rand(100000, 999999),
                    'name' => $item->description ?? 'Charge',
                    'charge_type' => $item->charge_type ?? 'custom',
                    'rate_value' => $item->rate_value ?? 0,
                    'rate_type' => $item->rate_type ?? 'fixed',
                    'is_active' => true,
                ];
            })
            ->values()
            ->toArray();

        return Inertia::render('POS/POS', [
            'products' => $products,
            'urlImage' => url('/storage/'),
            'customers' => $contacts,
            'return_sale' => true,
            'sale_id' => $sale_id,
            'cart_first_focus' => $cart_first_focus,
            'misc_settings' => $miscSettings,
            'default_charges' => $defaultCharges,
            'mpesa_enabled' => $mpesaEnabled && $mpesaConfigured,
            'mpesa_env_configured' => $mpesaConfigured,
        ]);
    }

    public function prepareSaleData(Request $request)
    {
        $edit_sale = $request->input('edit_sale');
        $edit_sale_id = $request->input('edit_sale_id');

        // Get store_id from request, session, or authenticated user (in that order)
        $storeId = $request->input('store_id')
            ?? session('store_id')
            ?? (Auth::user() ? Auth::user()->store_id : null);

        $saleData = [
            'store_id' => $storeId,
            'reference_id' => $request->input('return_sale_id'),
            'sale_type' => $request->input('return_sale') ? 'return' : 'sale',
            'contact_id' => $request->input('contact_id'),
            'sale_date' => $request->input('sale_date', Carbon::now()->toDateString()),
            'sale_time' => $request->input('sale_time', Carbon::now()->format('H:i:s')),
            'total_amount' => $request->input('net_total'),
            'discount' => $request->input('discount'),
            'amount_received' => $request->input('amount_received', 0),
            'profit_amount' => $request->input('profit_amount', 0),
            'status' => 'pending',
            'payment_status' => 'pending',
            'note' => $request->input('note'),
            'created_by' => Auth::id() ?? $request->input('created_by'),
            'cart_snapshot' => json_encode($request->input('cartItems')),
        ];

        // Add invoice_number if provided (for offline sync)
        if ($request->has('invoice_number') && ! empty($request->input('invoice_number'))) {
            $saleData['invoice_number'] = $request->input('invoice_number');
        }

        if ($edit_sale && $edit_sale_id) {
            $sale = Sale::findOrFail($edit_sale_id);
            $sale->update($saleData);

            // Restore stock
            foreach ($sale->saleItems as $item) {
                $product = Product::find($item->product_id);

                if ($product->is_stock_managed) {
                    $stock = ProductStock::where('store_id', $sale->store_id)
                        ->where('batch_id', $item->batch_id)
                        ->first();
                    if ($stock) {
                        $restoreQty = $item->quantity + ($item->free_quantity ?? 0);
                        $stock->quantity += $restoreQty;
                        $stock->save();
                    }
                }
            }

            // Update contact balance
            foreach ($sale->transactions as $transaction) {
                if (in_array($transaction->payment_method, ['Account', 'Credit'])) {
                    Contact::where('id', $sale->contact_id)
                        ->increment('balance', $transaction->amount);
                }

                if ($transaction->payment_method == 'Cash') {
                    CashLog::where('reference_id', $transaction->id)->where('source', 'sales')->delete();
                }
            }

            // Remove transactions and sale items
            SaleItem::where('sale_id', $sale->id)->delete();
            Transaction::where('sales_id', $sale->id)->delete();
        } else {
            $sale = Sale::create($saleData);
        }

        return $sale;
    }

    public function checkout(Request $request)
    {
        $amountReceived = $request->input('amount_received', 0);
        $total = $request->input('net_total');
        $cartItems = $request->input('cartItems');
        $charges = $request->input('charges', []);
        $paymentMethod = $request->input('payment_method', 'none');
        $payments = $request->input('payments', []);
        $mpesaPending = false;

        if (empty($cartItems) || ! is_array($cartItems)) {
            return response()->json(['error' => 'Cart items are required'], 422);
        }

        if ($total === null || $total < 0) {
            return response()->json(['error' => 'Invalid total amount'], 422);
        }

        // Validate cart item / payment structure (defends against tampered payloads).
        $validator = Validator::make($request->all(), [
            'cartItems' => 'required|array|min:1',
            'cartItems.*.id' => 'required|integer',
            'cartItems.*.batch_id' => 'required|integer',
            'cartItems.*.quantity' => 'required|numeric',
            'cartItems.*.price' => 'required|numeric|min:0',
            'cartItems.*.cost' => 'required|numeric|min:0',
            'cartItems.*.discount' => 'nullable|numeric|min:0',
            'cartItems.*.flat_discount' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'amount_received' => 'nullable|numeric',
            'payments' => 'nullable|array',
            'payments.*.amount' => 'required_with:payments|numeric|min:0.01',
            'payments.*.payment_method' => 'required_with:payments|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed.',
                'messages' => $validator->errors(),
            ], 422);
        }

        $isReturn = (bool) $request->input('return_sale');
        $saleDiscount = (float) $request->input('discount', 0);

        // Server-side total recomputation. Never trust the client-supplied net_total.
        $computedSubtotal = 0;
        foreach ($cartItems as $item) {
            $computedSubtotal += ($item['quantity'] * (($item['price'] ?? 0) - ($item['discount'] ?? 0)))
                - ($item['flat_discount'] ?? 0);
        }

        $computedCharges = 0;
        if (! $isReturn && ! empty($charges) && is_array($charges)) {
            foreach ($charges as $charge) {
                $rateType = $charge['rate_type'] ?? 'fixed';
                $rateValue = (float) ($charge['rate_value'] ?? 0);
                $computedCharges += $rateType === 'percentage'
                    ? (max(0, $computedSubtotal - $saleDiscount) * $rateValue) / 100
                    : $rateValue;
            }
        }

        $expectedTotal = round($computedSubtotal - $saleDiscount + $computedCharges, 2);
        $providedTotal = round((float) $total, 2);

        // Allow a small tolerance for rounding differences between client and server.
        if (abs($expectedTotal - $providedTotal) > 0.5) {
            return response()->json([
                'error' => 'Total amount mismatch. Please refresh and retry the sale.',
                'expected' => $expectedTotal,
                'received' => $providedTotal,
            ], 422);
        }

        DB::beginTransaction();
        try {
            $sale = $this->prepareSaleData($request);

            if ($paymentMethod == 'Cash') {
                Transaction::create([
                    'sales_id' => $sale->id,
                    'store_id' => $sale->store_id,
                    'contact_id' => $sale->contact_id,
                    'transaction_date' => $sale->sale_date,
                    'amount' => $total,
                    'payment_method' => 'Cash',
                    'transaction_type' => 'sale',
                ]);

                $sale->amount_received = $total;
                $sale->status = 'completed';
                $sale->payment_status = 'completed';
                $sale->save();
            } else {
                foreach ($payments as $payment) {
                    if (! isset($payment['amount']) || ! isset($payment['payment_method'])) {
                        continue;
                    }

                    $transactionData = [
                        'sales_id' => $sale->id,
                        'store_id' => $sale->store_id,
                        'contact_id' => $sale->contact_id,
                        'transaction_date' => $sale->sale_date,
                        'amount' => $payment['amount'],
                        'payment_method' => $payment['payment_method'],
                    ];

                    if ($payment['payment_method'] === 'MPesa') {
                        $phone = $payment['phone'] ?? null;
                        if (empty($phone)) {
                            throw new \InvalidArgumentException('MPesa phone number is required.');
                        }

                        $mpesaPayment = MpesaPayment::create([
                            'sale_id' => $sale->id,
                            'phone' => $phone,
                            'amount' => $payment['amount'],
                            'status' => 'pending',
                        ]);

                        $mpesaResponse = app(MpesaService::class)->initiateStkPush(
                            (float) $payment['amount'],
                            $phone,
                            'SALE-'.$sale->id,
                            'StockFlowPOS Sale'
                        );

                        $mpesaPayment->update([
                            'merchant_request_id' => $mpesaResponse['MerchantRequestID'] ?? null,
                            'checkout_request_id' => $mpesaResponse['CheckoutRequestID'] ?? null,
                        ]);

                        $mpesaPending = true;
                    } elseif ($payment['payment_method'] != 'Credit') {
                        if ($payment['payment_method'] == 'Account') {
                            $transactionData['transaction_type'] = 'account';
                            Contact::where('id', $sale->contact_id)->decrement('balance', $payment['amount']);
                        } else {
                            $transactionData['transaction_type'] = 'sale';
                        }

                        $amountReceived += $payment['amount'];

                        Transaction::create($transactionData);
                    } elseif ($payment['payment_method'] == 'Credit') {
                        $transactionData['transaction_type'] = 'sale';
                        Transaction::create($transactionData);
                        Contact::where('id', $sale->contact_id)->decrement('balance', $payment['amount']);
                    }
                }

                if (! $mpesaPending && $amountReceived >= $total) {
                    $sale->payment_status = 'completed';
                    $sale->status = 'completed';
                } elseif ($mpesaPending) {
                    $sale->payment_status = 'pending_mpesa';
                    $sale->status = 'pending';
                }

                $sale->amount_received = $amountReceived;
                $sale->save();
            }

            $productLineTotal = 0;
            $returnedQuantity = 0;

            foreach ($cartItems as $item) {
                $lineTotal = ($item['quantity'] * ($item['price'] - $item['discount'])) - ($item['flat_discount'] ?? 0);
                $productLineTotal += $lineTotal;
                $returnedQuantity += $item['quantity'];

                $sale_item = SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['id'],
                    'batch_id' => $item['batch_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['price'],
                    'unit_cost' => $item['cost'],
                    'discount' => $item['discount'] ?? 0,
                    'flat_discount' => $item['flat_discount'] ?? 0,
                    'sale_date' => $sale->sale_date,
                    'description' => isset($item['category_name']) ? $item['category_name'] : null,
                    'is_free' => isset($item['is_free']) ? $item['is_free'] : 0,
                    'free_quantity' => isset($item['free_quantity']) ? $item['free_quantity'] : 0,
                ]);

                if ($item['is_stock_managed'] == 1) {
                    $productStock = ProductStock::where('store_id', $sale->store_id)
                        ->where('batch_id', $item['batch_id'])
                        ->lockForUpdate()
                        ->first();

                    if ($productStock) {
                        $deduction = $item['quantity'] + ($item['free_quantity'] ?? 0);

                        if ($sale->sale_type === 'return') {
                            $productStock->quantity += $deduction;
                        } else {
                            if ($productStock->quantity < $deduction) {
                                DB::rollBack();

                                return response()->json([
                                    'error' => 'Insufficient stock for the selected batch. Available: '
                                        .$productStock->quantity.', requested: '.$deduction,
                                ], 422);
                            }
                            $productStock->quantity -= $deduction;
                        }

                        $productStock->save();
                    } else {
                        DB::rollBack();

                        return response()->json(['error' => 'Stock for product not found in the specified store or batch'], 422);
                    }
                }

                if ($item['product_type'] == 'reload') {
                    $validator = Validator::make($item, [
                        'account_number' => 'required',
                    ]);

                    if ($validator->fails()) {
                        return response()->json([
                            'error' => 'Account number is required for reload product type.',
                            'messages' => $validator->errors(),
                        ], 400);
                    }

                    ReloadAndBillMeta::create([
                        'sale_item_id' => $sale_item->id,
                        'transaction_type' => 'reload',
                        'account_number' => $item['account_number'],
                        'commission' => $item['commission'],
                        'additional_commission' => $item['additional_commission'],
                        'description' => $item['product_type'],
                    ]);
                }
            }

            $chargeBaseAmount = $productLineTotal - $sale->discount;

            $totalChargeAmount = 0;
            $isReturn = $sale->sale_type === 'return';
            $returnProportionPercentage = 0;

            if ($isReturn && $sale->reference_id) {
                $originalSale = Sale::find($sale->reference_id);

                if ($originalSale) {
                    $originalProducts = SaleItem::where('sale_id', $originalSale->id)
                        ->where(function ($query) {
                            $query->where('item_type', '!=', 'charge')
                                ->orWhereNull('item_type');
                        })
                        ->get();

                    $originalQuantity = 0;
                    foreach ($originalProducts as $item) {
                        $originalQuantity += $item->quantity;
                    }

                    if ($originalQuantity > 0) {
                        $returnProportionPercentage = ($returnedQuantity / $originalQuantity) * 100;
                    }

                    $originalCharges = SaleItem::where('sale_id', $originalSale->id)
                        ->where('item_type', 'charge')
                        ->get();

                    if ($originalCharges->isNotEmpty()) {
                        foreach ($originalCharges as $originalCharge) {
                            $reversalAmount = ($originalCharge->unit_price * $returnProportionPercentage) / 100;
                            $totalChargeAmount -= $reversalAmount;

                            SaleItem::create([
                                'sale_id' => $sale->id,
                                'item_type' => 'charge',
                                'charge_id' => $originalCharge->charge_id,
                                'charge_type' => $originalCharge->charge_type,
                                'rate_value' => $originalCharge->rate_value,
                                'rate_type' => $originalCharge->rate_type,
                                'base_amount' => $chargeBaseAmount,
                                'quantity' => 1,
                                'unit_price' => -$reversalAmount,
                                'unit_cost' => 0,
                                'sale_date' => $sale->sale_date,
                                'description' => $originalCharge->description.' (Reversal)',
                                'notes' => 'Proportional reversal: '.round($returnProportionPercentage, 2).'% of original',
                            ]);
                        }
                    }
                }
            } else {
                if (! empty($charges)) {
                    foreach ($charges as $charge) {
                        $chargeAmount = 0;

                        if ($charge['rate_type'] === 'percentage') {
                            $chargeAmount = ($chargeBaseAmount * $charge['rate_value']) / 100;
                        } else {
                            $chargeAmount = $charge['rate_value'];
                        }

                        $totalChargeAmount += $chargeAmount;

                        SaleItem::create([
                            'sale_id' => $sale->id,
                            'item_type' => 'charge',
                            'charge_id' => $charge['id'],
                            'charge_type' => $charge['charge_type'],
                            'rate_value' => $charge['rate_value'],
                            'rate_type' => $charge['rate_type'],
                            'base_amount' => $chargeBaseAmount,
                            'quantity' => 1,
                            'unit_price' => $chargeAmount,
                            'unit_cost' => 0,
                            'sale_date' => $sale->sale_date,
                            'description' => $charge['name'],
                        ]);
                    }
                }
            }

            if ($totalChargeAmount != 0) {
                $sale->total_charge_amount = $totalChargeAmount;
                $sale->save();
            }

            DB::commit();

            try {
                $receiptData = $mpesaPending ? null : ReceiptDataService::getReceiptData($sale->id);
            } catch (\Throwable $e) {
                Log::warning('Receipt generation failed', [
                    'sale_id' => $sale->id,
                    'error' => $e->getMessage(),
                ]);
                $receiptData = null;
            }

            return response()->json([
                'message' => $mpesaPending
                    ? 'MPesa payment initiated. Awaiting confirmation.'
                    : 'Sale recorded successfully!',
                'sale_id' => $sale->id,
                'receipt' => $receiptData,
                'mpesa_pending' => $mpesaPending,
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

    public function customerDisplay()
    {
        return Inertia::render('POS/CustomerDisplay', []);
    }
}

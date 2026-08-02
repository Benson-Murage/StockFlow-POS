<?php

namespace App\Http\Controllers;

use App\Models\CashLog;
use App\Models\Charge;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\MpesaPayment;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Store;
use App\Models\Transaction;
use App\Services\CheckoutService;
use App\Services\DiscountService;
use App\Services\InventoryService;
use App\Services\MpesaService;
use App\Services\PosService;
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
    public function __construct(
        private CheckoutService $checkoutService,
        private DiscountService $discountService,
        private InventoryService $inventoryService,
        private ReceiptService $receiptService,
        private ReturnService $returnService,
        private SaleService $saleService,
        private PosService $posService
    ) {}

    private function isMpesaConfigured(): bool
    {
        return app(MpesaService::class)->isConfigured();
    }

    public function index()
    {
        $data = $this->posService->getPosPageData();

        return Inertia::render('POS/POS', array_merge($data, [
            'return_sale' => false,
            'sale_id' => null,
            'edit_sale' => false,
            'sale_data' => null,
        ]));
    }

    public function editSale(Request $request, $sale_id)
    {
        $sale = Sale::findOrFail($sale_id);
        $data = $this->posService->getPosPageData($sale_id);

        return Inertia::render('POS/POS', array_merge($data, [
            'return_sale' => false,
            'sale_id' => $sale->id,
            'edit_sale' => true,
            'sale_data' => $sale,
        ]));
    }

    public function returnIndex(Request $request, $sale_id)
    {
        $sale = Sale::findOrFail($sale_id);
        $data = $this->posService->getPosPageData($sale_id, true);

        return Inertia::render('POS/POS', array_merge($data, [
            'return_sale' => true,
            'sale_id' => $sale_id,
            'edit_sale' => false,
            'sale_data' => $sale,
        ]));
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

        if ($allProducts == 'true') {
            $filters['all_products'] = true;
        }

        $products = $this->posService->getProducts(null, false, $filters);

        return response()->json($products);
    }

    public function prepareSaleData(Request $request)
    {
        return $this->saleService->prepareSaleData($request->all(), (bool) $request->input('edit_sale'), $request->input('edit_sale_id'));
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

        $validator = Validator::make($request->all(), [
            'cartItems' => 'required|array|min:1',
            'cartItems.*.id' => 'required|integer',
            'cartItems.*.batch_id' => 'required|integer',
            'cartItems.*.quantity' => 'required|numeric|min:0.01',
            'cartItems.*.price' => 'required|numeric|min:0',
            'cartItems.*.cost' => 'required|numeric|min:0',
            'cartItems.*.discount' => 'nullable|numeric|min:0',
            'cartItems.*.flat_discount' => 'nullable|numeric|min:0',
            'cartItems.*.is_stock_managed' => 'required|boolean',
            'cartItems.*.product_type' => 'required|string',
            'discount' => 'nullable|numeric|min:0',
            'amount_received' => 'nullable|numeric',
            'payment_method' => 'required|string|in:Cash,Credit,Account,MPesa,Cheque,Card',
            'payments' => 'nullable|array',
            'payments.*.amount' => 'required_with:payments|numeric|min:0.01',
            'payments.*.payment_method' => 'required_with:payments|string|in:Cash,Credit,Account,MPesa,Cheque,Card',
            'charges' => 'nullable|array',
            'charges.*.id' => 'required|integer|exists:charges,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation failed.',
                'messages' => $validator->errors(),
            ], 422);
        }

        foreach ($cartItems as $item) {
            $product = Product::find($item['id']);
            $batch = ProductBatch::whereKey($item['batch_id'])
                ->where('product_id', $item['id'])
                ->where('is_active', true)
                ->first();

            if (! $product || ! $batch || (bool) $item['is_stock_managed'] !== (bool) $product->is_stock_managed) {
                return response()->json(['error' => 'Invalid product or batch selection.'], 422);
            }

            if (round((float) $item['price'], 2) !== round((float) $batch->price, 2)
                || round((float) $item['cost'], 2) !== round((float) $batch->cost, 2)
                || (float) ($item['discount'] ?? 0) > (float) $batch->price) {
                return response()->json(['error' => 'Product pricing has changed. Please refresh and retry the sale.'], 422);
            }
        }

        foreach ($charges as $charge) {
            $configuredCharge = Charge::whereKey($charge['id'])->where('is_active', true)->first();
            if (! $configuredCharge
                || $charge['rate_type'] !== $configuredCharge->rate_type
                || round((float) $charge['rate_value'], 2) !== round((float) $configuredCharge->rate_value, 2)) {
                return response()->json(['error' => 'Invalid charge configuration.'], 422);
            }
        }

        if ($request->boolean('return_sale')) {
            $originalSale = Sale::find($request->input('return_sale_id'));
            if (! $originalSale || (! Auth::user()->hasRole('super-admin') && $originalSale->store_id !== Auth::user()->store_id)) {
                return response()->json(['error' => 'Original sale was not found in your store.'], 404);
            }
        }

        $isReturn = (bool) $request->input('return_sale');
        $saleDiscount = (float) $request->input('discount', 0);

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

        if (abs($expectedTotal - $providedTotal) > 0.5) {
            return response()->json([
                'error' => 'Total amount mismatch. Please refresh and retry the sale.',
                'expected' => $expectedTotal,
                'received' => $providedTotal,
            ], 422);
        }

        DB::beginTransaction();
        try {
            $sale = $this->saleService->prepareSaleData($request->all(), (bool) $request->input('edit_sale'), $request->input('edit_sale_id'));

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
                $amountReceived = 0;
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

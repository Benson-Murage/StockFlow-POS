<?php

namespace App\Services;

use App\Models\CashLog;
use App\Models\Charge;
use App\Models\Collection;
use App\Models\Contact;
use App\Models\MpesaPayment;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\ReloadAndBillMeta;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Store;
use App\Models\Transaction;
use App\Services\MpesaService;
use App\Services\ReceiptDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class CheckoutService
{
    public function validateCheckoutRequest(array $data): array
    {
        $validator = Validator::make($data, [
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
            return ['valid' => false, 'errors' => $validator->errors()];
        }

        return ['valid' => true];
    }

    public function computeTotals(array $cartItems, float $discount, array $charges, bool $isReturn): array
    {
        $computedSubtotal = 0;
        foreach ($cartItems as $item) {
            $computedSubtotal += ($item['quantity'] * (($item['price'] ?? 0) - ($item['discount'] ?? 0)))
                - ($item['flat_discount'] ?? 0);
        }

        $computedCharges = 0;
        if (! $isReturn && ! empty($charges)) {
            foreach ($charges as $charge) {
                $rateType = $charge['rate_type'] ?? 'fixed';
                $rateValue = (float) ($charge['rate_value'] ?? 0);
                $computedCharges += $rateType === 'percentage'
                    ? (max(0, $computedSubtotal - $discount) * $rateValue) / 100
                    : $rateValue;
            }
        }

        $expectedTotal = round($computedSubtotal - $discount + $computedCharges, 2);

        return [
            'subtotal' => $computedSubtotal,
            'charges' => $computedCharges,
            'total' => $expectedTotal,
        ];
    }

    public function processSale(array $data, bool $isReturn, float $saleDiscount): Sale
    {
        $saleData = [
            'store_id' => $data['store_id'] ?? session('store_id') ?? (Auth::user() ? Auth::user()->store_id : null),
            'reference_id' => $data['return_sale_id'] ?? null,
            'sale_type' => $isReturn ? 'return' : 'sale',
            'contact_id' => $data['contact_id'],
            'sale_date' => $data['sale_date'] ?? Carbon::now()->toDateString(),
            'sale_time' => $data['sale_time'] ?? Carbon::now()->format('H:i:s'),
            'total_amount' => $data['net_total'],
            'discount' => $data['discount'],
            'amount_received' => $data['amount_received'] ?? 0,
            'profit_amount' => $data['profit_amount'] ?? 0,
            'status' => 'pending',
            'payment_status' => 'pending',
            'note' => $data['note'],
            'created_by' => Auth::id() ?? $data['created_by'],
            'cart_snapshot' => json_encode($data['cartItems']),
        ];

        if (! empty($data['invoice_number'])) {
            $saleData['invoice_number'] = $data['invoice_number'];
        }

        $editSale = $data['edit_sale'] ?? false;
        $editSaleId = $data['edit_sale_id'] ?? null;

        if ($editSale && $editSaleId) {
            return $this->updateExistingSale($editSaleId, $saleData, $data);
        }

        return Sale::create($saleData);
    }

    private function updateExistingSale(int $saleId, array $saleData, array $requestData): Sale
    {
        $sale = Sale::findOrFail($saleId);
        $sale->update($saleData);

        foreach ($sale->saleItems as $item) {
            $product = Product::find($item->product_id);
            if ($product && $product->is_stock_managed) {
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

        foreach ($sale->transactions as $transaction) {
            if (in_array($transaction->payment_method, ['Account', 'Credit'])) {
                Contact::where('id', $sale->contact_id)
                    ->increment('balance', $transaction->amount);
            }
            if ($transaction->payment_method == 'Cash') {
                CashLog::where('reference_id', $transaction->id)->where('source', 'sales')->delete();
            }
        }

        SaleItem::where('sale_id', $sale->id)->delete();
        Transaction::where('sales_id', $sale->id)->delete();

        return $sale;
    }

    public function processPayment(Sale $sale, array $payments, float $total, float $amountReceived, string $paymentMethod): array
    {
        $mpesaPending = false;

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

        return ['mpesa_pending' => $mpesaPending, 'amount_received' => $amountReceived];
    }

    public function processSaleItems(Sale $sale, array $cartItems, bool $isReturn): array
    {
        $productLineTotal = 0;
        $returnedQuantity = 0;

        foreach ($cartItems as $item) {
            $lineTotal = ($item['quantity'] * ($item['price'] - $item['discount'])) - ($item['flat_discount'] ?? 0);
            $productLineTotal += $lineTotal;
            $returnedQuantity += $item['quantity'];

            $saleItem = SaleItem::create([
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
                            return ['error' => 'Insufficient stock for the selected batch. Available: '
                                .$productStock->quantity.', requested: '.$deduction];
                        }
                        $productStock->quantity -= $deduction;
                    }

                    $productStock->save();
                } else {
                    DB::rollBack();
                    return ['error' => 'Stock for product not found in the specified store or batch'];
                }
            }

            if ($item['product_type'] == 'reload') {
                $validator = Validator::make($item, [
                    'account_number' => 'required',
                ]);

                if ($validator->fails()) {
                    return ['error' => 'Account number is required for reload product type.', 'messages' => $validator->errors()];
                }

                ReloadAndBillMeta::create([
                    'sale_item_id' => $saleItem->id,
                    'transaction_type' => 'reload',
                    'account_number' => $item['account_number'],
                    'commission' => $item['commission'],
                    'additional_commission' => $item['additional_commission'],
                    'description' => $item['product_type'],
                ]);
            }
        }

        return ['productLineTotal' => $productLineTotal, 'returnedQuantity' => $returnedQuantity];
    }

    public function processCharges(Sale $sale, array $cartItems, float $discount, array $charges): float
    {
        $productLineTotal = 0;
        foreach ($cartItems as $item) {
            $productLineTotal += ($item['quantity'] * ($item['price'] - $item['discount'])) - ($item['flat_discount'] ?? 0);
        }

        $chargeBaseAmount = $productLineTotal - $discount;
        $totalChargeAmount = 0;
        $isReturn = $sale->sale_type === 'return';

        if ($isReturn && $sale->reference_id) {
            $originalSale = Sale::find($sale->reference_id);
            if ($originalSale) {
                $originalProducts = SaleItem::where('sale_id', $originalSale->id)
                    ->where(function ($query) {
                        $query->where('item_type', '!=', 'charge')
                            ->orWhereNull('item_type');
                    })->get();

                $originalQuantity = 0;
                foreach ($originalProducts as $item) {
                    $originalQuantity += $item->quantity;
                }

                if ($originalQuantity > 0) {
                    $returnProportionPercentage = ($sale->saleItems->sum('quantity') / $originalQuantity) * 100;
                } else {
                    $returnProportionPercentage = 0;
                }

                $originalCharges = SaleItem::where('sale_id', $originalSale->id)
                    ->where('item_type', 'charge')->get();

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

        return $totalChargeAmount;
    }

    /**
     * Process a full checkout flow: validate, compute totals,
     * create/update sale, process payments, adjust stock, and handle charges.
     */
    public function processCheckout(Request $request): \Illuminate\Http\JsonResponse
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

        $validator = $this->validateCheckoutRequest($request->all());
        if (! $validator['valid']) {
            return response()->json([
                'error' => 'Validation failed.',
                'messages' => $validator['errors'],
            ], 422);
        }

        $isReturn = (bool) $request->input('return_sale');
        $saleDiscount = (float) $request->input('discount', 0);

        $totals = $this->computeTotals($cartItems, $saleDiscount, $charges, $isReturn);
        $expectedTotal = $totals['total'];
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
            $sale = $this->processSale($request->all(), $isReturn, $saleDiscount);

            $paymentResult = $this->processPayment($sale, $payments, $total, $amountReceived, $paymentMethod);
            $mpesaPending = $paymentResult['mpesa_pending'] ?? false;
            $amountReceived = $paymentResult['amount_received'] ?? $amountReceived;

            $itemsResult = $this->inventoryService->updateStockForSale($sale, $cartItems, $isReturn);
            if (isset($itemsResult['error'])) {
                DB::rollBack();
                return response()->json(['error' => $itemsResult['error']], 422);
            }

            $totalChargeAmount = $this->processCharges($sale, $cartItems, $saleDiscount, $charges);

            DB::commit();

            $receiptData = $mpesaPending ? null : app(ReceiptService::class)->getReceiptData($sale->id);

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
}
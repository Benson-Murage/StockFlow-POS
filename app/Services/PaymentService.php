<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\MpesaPayment;
use App\Models\Transaction;
use App\Services\MpesaService;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function processCashPayment(Sale $sale, float $total): void
    {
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
    }

    public function processMpesaPayment(Sale $sale, array $payment, float $amountReceived): array
    {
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

        return ['mpesa_pending' => true, 'mpesa_payment_id' => $mpesaPayment->id];
    }

    public function processAccountPayment(Sale $sale, array $payment, float $amountReceived): void
    {
        Transaction::create([
            'sales_id' => $sale->id,
            'store_id' => $sale->store_id,
            'contact_id' => $sale->contact_id,
            'transaction_date' => $sale->sale_date,
            'amount' => $payment['amount'],
            'payment_method' => $payment['payment_method'],
            'transaction_type' => 'account',
        ]);

        Contact::where('id', $sale->contact_id)->decrement('balance', $payment['amount']);
        $amountReceived += $payment['amount'];
    }

    public function processCreditPayment(Sale $sale, array $payment, float $amountReceived): void
    {
        Transaction::create([
            'sales_id' => $sale->id,
            'store_id' => $sale->store_id,
            'contact_id' => $sale->contact_id,
            'transaction_date' => $sale->sale_date,
            'amount' => $payment['amount'],
            'payment_method' => $payment['payment_method'],
            'transaction_type' => 'sale',
        ]);

        Contact::where('id', $sale->contact_id)->decrement('balance', $payment['amount']);
        $amountReceived += $payment['amount'];
    }

    public function processGenericPayment(Sale $sale, array $payment, float $amountReceived): void
    {
        Transaction::create([
            'sales_id' => $sale->id,
            'store_id' => $sale->store_id,
            'contact_id' => $sale->contact_id,
            'transaction_date' => $sale->sale_date,
            'amount' => $payment['amount'],
            'payment_method' => $payment['payment_method'],
            'transaction_type' => 'sale',
        ]);

        $amountReceived += $payment['amount'];
    }

    public function finalizeSalePayment(Sale $sale, float $amountReceived, float $total, bool $mpesaPending): void
    {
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
}
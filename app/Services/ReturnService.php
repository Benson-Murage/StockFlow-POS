<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Contact;
use App\Models\CashLog;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class ReturnService
{
    public function processReturn(Sale $sale, array $data): Sale
    {
        return DB::transaction(function () use ($sale, $data) {
            $sale->update([
                'store_id' => $data['store_id'] ?? session('store_id'),
                'reference_id' => $data['return_sale_id'],
                'sale_type' => 'return',
                'contact_id' => $data['contact_id'],
                'sale_date' => $data['sale_date'] ?? now()->toDateString(),
                'sale_time' => $data['sale_time'] ?? now()->format('H:i:s'),
                'total_amount' => $data['net_total'],
                'discount' => $data['discount'],
                'amount_received' => $data['amount_received'] ?? 0,
                'profit_amount' => $data['profit_amount'] ?? 0,
                'status' => 'pending',
                'payment_status' => 'pending',
                'note' => $data['note'],
                'created_by' => Auth::id() ?? $data['created_by'],
                'cart_snapshot' => json_encode($data['cartItems']),
            ]);

            if (! empty($data['invoice_number'])) {
                $sale->invoice_number = $data['invoice_number'];
                $sale->save();
            }

            return $sale;
        });
    }

    public function reverseOriginalCharges(Sale $sale, float $chargeBaseAmount): float
    {
        $totalChargeAmount = 0;

        if ($sale->reference_id) {
            $originalSale = Sale::find($sale->reference_id);
            if ($originalSale) {
                $originalProducts = SaleItem::where('sale_id', $originalSale->id)
                    ->where(function ($query) {
                        $query->where('item_type', '!=', 'charge')
                            ->orWhereNull('item_type');
                    })->get();

                $originalQuantity = $originalProducts->sum('quantity');
                $returnedQuantity = $sale->saleItems->sum('quantity');

                if ($originalQuantity > 0) {
                    $returnProportionPercentage = ($returnedQuantity / $originalQuantity) * 100;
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
        }

        return $totalChargeAmount;
    }
}
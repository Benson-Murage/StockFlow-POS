<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SaleService
{
    public function prepareSaleData(array $data, bool $editSale, ?int $editSaleId): Sale
    {
        $user = Auth::user();
        $storeId = $user && ! $user->hasRole('super-admin')
            ? $user->store_id
            : ($data['store_id'] ?? session('store_id') ?? $user?->store_id);

        $saleData = [
            'store_id' => $storeId,
            'reference_id' => $data['return_sale_id'] ?? null,
            'sale_type' => ($data['return_sale'] ?? false) ? 'return' : 'sale',
            'contact_id' => $data['contact_id'],
            'sale_date' => $data['sale_date'] ?? Carbon::now()->toDateString(),
            'sale_time' => $data['sale_time'] ?? Carbon::now()->format('H:i:s'),
            'total_amount' => $data['net_total'],
            'discount' => $data['discount'],
            'amount_received' => $data['amount_received'] ?? 0,
            'profit_amount' => $data['profit_amount'] ?? 0,
            'status' => 'pending',
            'payment_status' => 'pending',
            'note' => $data['note'] ?? null,
            'created_by' => Auth::id() ?? $data['created_by'],
            'cart_snapshot' => json_encode($data['cartItems']),
        ];

        if (! empty($data['invoice_number'])) {
            $saleData['invoice_number'] = $data['invoice_number'];
        }

        if ($editSale && $editSaleId) {
            return $this->updateExistingSale($editSaleId, $saleData, $data);
        }

        return Sale::create($saleData);
    }

    private function updateExistingSale(int $saleId, array $saleData, array $requestData): Sale
    {
        $sale = Sale::findOrFail($saleId);

        if (Auth::check() && ! Auth::user()->hasRole('super-admin') && $sale->store_id !== Auth::user()->store_id) {
            abort(404);
        }
        $sale->update($saleData);

        foreach ($sale->saleItems as $item) {
            $product = \App\Models\Product::find($item->product_id);
            if ($product && $product->is_stock_managed) {
                $stock = \App\Models\ProductStock::where('store_id', $sale->store_id)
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
                \App\Models\Contact::where('id', $sale->contact_id)
                    ->increment('balance', $transaction->amount);
            }
            if ($transaction->payment_method == 'Cash') {
                \App\Models\CashLog::where('reference_id', $transaction->id)->where('source', 'sales')->delete();
            }
        }

        SaleItem::where('sale_id', $sale->id)->delete();
        \App\Models\Transaction::where('sales_id', $sale->id)->delete();

        return $sale;
    }
}

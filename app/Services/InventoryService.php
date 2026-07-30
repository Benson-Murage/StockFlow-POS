<?php

namespace App\Services;

use App\Models\ProductStock;
use App\Models\SaleItem;
use App\Models\Sale;
use App\Models\ReloadAndBillMeta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InventoryService
{
    public function updateStockForSale(Sale $sale, array $cartItems): array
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
                $result = $this->adjustStock($sale, $item, $saleItem);
                if (isset($result['error'])) {
                    return $result;
                }
            }

            if ($item['product_type'] == 'reload') {
                $result = $this->validateReloadItem($item, $saleItem);
                if (isset($result['error'])) {
                    return $result;
                }
            }
        }

        return ['productLineTotal' => $productLineTotal, 'returnedQuantity' => $returnedQuantity];
    }

    public function adjustStock(Sale $sale, array $item, SaleItem $saleItem): array
    {
        $productStock = ProductStock::where('store_id', $sale->store_id)
            ->where('batch_id', $item['batch_id'])
            ->lockForUpdate()
            ->first();

        if (! $productStock) {
            DB::rollBack();
            return ['error' => 'Stock for product not found in the specified store or batch'];
        }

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

        return [];
    }

    public function validateReloadItem(array $item, SaleItem $saleItem): array
    {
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

        return [];
    }
}
<?php

namespace App\Services;

use App\Models\ProductBatch;
use App\Models\ProductStock;
use Illuminate\Support\Facades\DB;

class InventoryCostService
{
    public function getBatchCosts(int $productId, int $storeId): array
    {
        $batches = ProductBatch::query()
            ->join('product_stocks', 'product_batches.id', '=', 'product_stocks.batch_id')
            ->where('product_batches.product_id', $productId)
            ->where('product_stocks.store_id', $storeId)
            ->where('product_stocks.quantity', '>', 0)
            ->orderBy('product_batches.created_at')
            ->select(
                'product_batches.id',
                'product_batches.batch_number',
                'product_batches.cost',
                'product_stocks.quantity'
            )
            ->get();

        return $batches->map(function ($batch) {
            return [
                'id' => (int) $batch->id,
                'batch_number' => (string) $batch->batch_number,
                'cost' => (float) $batch->cost,
                'quantity' => (float) $batch->quantity,
            ];
        })->all();
    }

    public function getFifoCost(int $productId, int $storeId, int $requestedQuantity): array
    {
        $batches = $this->getBatchCosts($productId, $storeId);

        $remaining = $requestedQuantity;
        $totalCost = 0.0;

        foreach ($batches as $batch) {
            if ($remaining <= 0) {
                break;
            }

            $take = (float) min($remaining, $batch['quantity']);
            $totalCost += $take * $batch['cost'];
            $remaining -= $take;
        }

        return [
            'total_cost' => $totalCost,
            'remaining_quantity' => (int) max(0, $remaining),
            'batches_used' => count($batches),
        ];
    }

    public function getWeightedAverageCost(int $productId, int $storeId): float
    {
        $batches = $this->getBatchCosts($productId, $storeId);

        $totalQuantity = 0.0;
        $totalCost = 0.0;

        foreach ($batches as $batch) {
            $totalQuantity += $batch['quantity'];
            $totalCost += $batch['quantity'] * $batch['cost'];
        }

        if ($totalQuantity > 0) {
            return (float) ($totalCost / $totalQuantity);
        }

        return 0.0;
    }

    public function computeInventoryValuation(int $storeId): array
    {
        $batches = ProductBatch::query()
            ->join('product_stocks', 'product_batches.id', '=', 'product_stocks.batch_id')
            ->when($storeId > 0, fn ($q) => $q->where('product_stocks.store_id', $storeId))
            ->get([
                'product_batches.id',
                'product_batches.product_id',
                'product_batches.cost',
                'product_stocks.quantity',
                'product_stocks.store_id',
            ]);

        $totalValue = 0.0;
        $rows = [];

        foreach ($batches as $batch) {
            $value = (float) $batch->quantity * (float) $batch->cost;
            $totalValue += $value;

            $rows[] = [
                'batch_id' => (int) $batch->id,
                'product_id' => (int) $batch->product_id,
                'store_id' => (int) $batch->store_id,
                'quantity' => (float) $batch->quantity,
                'unit_cost' => (float) $batch->cost,
                'value' => $value,
            ];
        }

        return [
            'total_value' => $totalValue,
            'rows' => $rows,
        ];
    }
}

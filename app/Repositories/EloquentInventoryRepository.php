<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\InventoryItem;
use App\Models\InventoryItemStore;
use App\Models\InventoryTransaction;
use App\Models\InventoryTransactionItem;
use App\Models\Store;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EloquentInventoryRepository implements InventoryRepositoryInterface
{
    /**
     * Get a paginated list of inventory items applying the given filters.
     *
     * Supported filters: store_id, search, per_page, with_trashed.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator
    {
        $query = InventoryItem::query()
            ->with(['stores.store', 'stores' => function ($q) use ($filters) {
                if (! empty($filters['store_id'])) {
                    $q->where('store_id', $filters['store_id']);
                }
            }]);

        if (! empty($filters['store_id'])) {
            $query->whereHas('stores', function ($q) use ($filters) {
                $q->where('store_id', $filters['store_id']);
            });
        }

        if (! empty($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }

        if (! empty($filters['with_trashed'])) {
            $query->withTrashed();
        }

        $perPage = ! empty($filters['per_page']) ? (int) $filters['per_page'] : 15;

        return $query->latest()->paginate($perPage);
    }

    /**
     * Find an inventory item by its primary key.
     */
    public function find(int|string $id): ?InventoryItem
    {
        return InventoryItem::with(['stores.store', 'transactions.transaction'])
            ->find($id);
    }

    /**
     * Create a new inventory item.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): InventoryItem
    {
        return InventoryItem::create($data);
    }

    /**
     * Update an existing inventory item.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?InventoryItem
    {
        $item = $this->find($id);

        if (! $item) {
            return null;
        }

        $item->update($data);

        return $item->fresh();
    }

    /**
     * Delete (soft delete) an inventory item.
     */
    public function delete(int|string $id): bool
    {
        $item = InventoryItem::find($id);

        if (! $item) {
            return false;
        }

        return $item->delete();
    }

    /**
     * Get the current stock levels for a given store.
     *
     * @return Collection<int, InventoryItemStore>
     */
    public function getStockByStore(int|string $storeId): Collection
    {
        return InventoryItemStore::with(['item', 'store'])
            ->where('store_id', $storeId)
            ->get();
    }

    /**
     * Adjust the stock of an item in a store by a given quantity.
     *
     * @param  string  $type  Either 'add' or 'subtract'.
     */
    public function adjustStock(int|string $itemId, int|string $storeId, int|float $quantity, string $type): ?InventoryItemStore
    {
        return DB::transaction(function () use ($itemId, $storeId, $quantity, $type) {
            $stock = InventoryItemStore::firstOrNew([
                'inventory_item_id' => $itemId,
                'store_id' => $storeId,
            ]);

            if (! $stock->exists) {
                $stock->quantity = 0;
            }

            $stock->quantity = (float) $stock->quantity + ($type === 'add' ? (float) $quantity : -(float) $quantity);

            if ($stock->quantity < 0) {
                $stock->quantity = 0;
            }

            $stock->save();

            $this->logTransaction($storeId, $itemId, $type === 'add' ? (float) $quantity : -(float) $quantity);

            return $stock->fresh(['item', 'store']);
        });
    }

    /**
     * Transfer stock of an item between two stores.
     */
    public function transferStock(int|string $itemId, int|string $sourceStoreId, int|string $destinationStoreId, int|float $quantity): bool
    {
        return (bool) DB::transaction(function () use ($itemId, $sourceStoreId, $destinationStoreId, $quantity) {
            $source = InventoryItemStore::firstOrNew([
                'inventory_item_id' => $itemId,
                'store_id' => $sourceStoreId,
            ]);

            $available = (float) ($source->quantity ?? 0);

            if ($available < (float) $quantity) {
                return false;
            }

            $source->quantity = $available - (float) $quantity;
            $source->save();

            $destination = InventoryItemStore::firstOrNew([
                'inventory_item_id' => $itemId,
                'store_id' => $destinationStoreId,
            ]);

            $destination->quantity = (float) ($destination->quantity ?? 0) + (float) $quantity;
            $destination->save();

            $this->logTransaction($sourceStoreId, $itemId, -(float) $quantity, 'transfer');
            $this->logTransaction($destinationStoreId, $itemId, (float) $quantity, 'transfer');

            return true;
        });
    }

    /**
     * Get inventory transaction logs applying the given filters.
     *
     * Supported filters: store_id, start_date, end_date, transaction_type,
     * inventory_item_id, per_page, with_trashed.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getTransactionLogs(array $filters = []): LengthAwarePaginator
    {
        $query = InventoryTransaction::query()
            ->with(['store', 'items.item', 'creator']);

        if (! empty($filters['store_id'])) {
            $query->where('store_id', $filters['store_id']);
        }

        if (! empty($filters['transaction_type'])) {
            $query->where('transaction_type', $filters['transaction_type']);
        }

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $query->whereBetween('transaction_date', [$filters['start_date'], $filters['end_date']]);
        }

        if (! empty($filters['inventory_item_id'])) {
            $query->whereHas('items', function ($q) use ($filters) {
                $q->where('inventory_item_id', $filters['inventory_item_id']);
            });
        }

        if (! empty($filters['with_trashed'])) {
            $query->withTrashed();
        }

        $perPage = ! empty($filters['per_page']) ? (int) $filters['per_page'] : 15;

        return $query->latest('transaction_date')->paginate($perPage);
    }

    /**
     * Create an inventory transaction with a single line item.
     */
    protected function logTransaction(int|string $storeId, int|string $itemId, int|float $quantity, string $type = 'adjustment'): InventoryTransaction
    {
        $transaction = InventoryTransaction::create([
            'store_id' => $storeId,
            'transaction_type' => $type,
            'reason' => $type === 'transfer' ? 'Stock transfer' : 'Stock adjustment',
            'transaction_date' => now(),
            'total' => $quantity,
            'created_by' => auth()->id(),
        ]);

        InventoryTransactionItem::create([
            'inventory_transaction_id' => $transaction->id,
            'inventory_item_id' => $itemId,
            'quantity' => $quantity,
            'transaction_date' => now(),
        ]);

        return $transaction;
    }
}

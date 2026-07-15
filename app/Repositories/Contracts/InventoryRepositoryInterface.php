<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\InventoryItem;
use App\Models\InventoryItemStore;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InventoryRepositoryInterface
{
    /**
     * Get a paginated list of inventory items applying the given filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator;

    /**
     * Find an inventory item by its primary key.
     */
    public function find(int|string $id): ?InventoryItem;

    /**
     * Create a new inventory item.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): InventoryItem;

    /**
     * Update an existing inventory item.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?InventoryItem;

    /**
     * Delete (soft delete) an inventory item.
     */
    public function delete(int|string $id): bool;

    /**
     * Get the current stock levels for a given store.
     *
     * @return Collection<int, InventoryItemStore>
     */
    public function getStockByStore(int|string $storeId): Collection;

    /**
     * Adjust the stock of an item in a store by a given quantity.
     *
     * @param  string  $type  Either 'add' or 'subtract'.
     */
    public function adjustStock(int|string $itemId, int|string $storeId, int|float $quantity, string $type): ?InventoryItemStore;

    /**
     * Transfer stock of an item between two stores.
     */
    public function transferStock(int|string $itemId, int|string $sourceStoreId, int|string $destinationStoreId, int|float $quantity): bool;

    /**
     * Get inventory transaction logs applying the given filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getTransactionLogs(array $filters = []): LengthAwarePaginator;
}

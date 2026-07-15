<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Product;
use App\Models\ProductBatch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ProductRepositoryInterface
{
    /**
     * Get a paginated list of products applying the given filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator;

    /**
     * Find a product by its primary key.
     */
    public function find(int|string $id): ?Product;

    /**
     * Find multiple products by an array of primary keys.
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, Product>
     */
    public function findByIds(array $ids): Collection;

    /**
     * Create a new product.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product;

    /**
     * Update an existing product.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?Product;

    /**
     * Delete (soft delete) a product.
     */
    public function delete(int|string $id): bool;

    /**
     * Search products by a free text query.
     *
     * @return Collection<int, Product>
     */
    public function search(string $query): Collection;

    /**
     * Get all active products.
     *
     * @return Collection<int, Product>
     */
    public function getActiveProducts(): Collection;

    /**
     * Get all products available in a given store.
     *
     * @return Collection<int, Product>
     */
    public function getProductsByStore(int|string $storeId): Collection;

    /**
     * Find a product batch by its primary key.
     */
    public function findBatch(int|string $batchId): ?ProductBatch;

    /**
     * Create a new product batch.
     *
     * @param  array<string, mixed>  $data
     */
    public function createBatch(array $data): ProductBatch;

    /**
     * Update an existing product batch.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateBatch(int|string $id, array $data): ?ProductBatch;
}

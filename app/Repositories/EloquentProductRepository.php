<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentProductRepository implements ProductRepositoryInterface
{
    /**
     * Get a paginated list of products applying the given filters.
     *
     * Supported filters: store_id, category_id, brand_id, is_active, search,
     * is_stock_managed, per_page, with_trashed.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['batches', 'stocks.store', 'attachment']);

        if (! empty($filters['store_id'])) {
            $query->whereHas('stocks', function ($q) use ($filters) {
                $q->where('store_id', $filters['store_id']);
            });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['brand_id'])) {
            $query->where('brand_id', $filters['brand_id']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (isset($filters['is_stock_managed'])) {
            $query->where('is_stock_managed', $filters['is_stock_managed']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%')
                    ->orWhere('barcode', 'like', '%'.$search.'%');
            });
        }

        if (! empty($filters['with_trashed'])) {
            $query->withTrashed();
        }

        $perPage = ! empty($filters['per_page']) ? (int) $filters['per_page'] : 15;

        return $query->latest()->paginate($perPage);
    }

    /**
     * Find a product by its primary key.
     */
    public function find(int|string $id): ?Product
    {
        return Product::with(['batches', 'stocks.store', 'attachment', 'collections'])
            ->find($id);
    }

    /**
     * Find multiple products by an array of primary keys.
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, Product>
     */
    public function findByIds(array $ids): Collection
    {
        return Product::with(['batches', 'stocks.store'])
            ->whereIn('id', $ids)
            ->get();
    }

    /**
     * Create a new product.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        return Product::create($data);
    }

    /**
     * Update an existing product.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?Product
    {
        $product = $this->find($id);

        if (! $product) {
            return null;
        }

        $product->update($data);

        return $product->fresh();
    }

    /**
     * Delete (soft delete) a product.
     */
    public function delete(int|string $id): bool
    {
        $product = Product::find($id);

        if (! $product) {
            return false;
        }

        return $product->delete();
    }

    /**
     * Search products by a free text query.
     *
     * @return Collection<int, Product>
     */
    public function search(string $query): Collection
    {
        return Product::with(['batches', 'stocks.store'])
            ->where('name', 'like', '%'.$query.'%')
            ->orWhere('sku', 'like', '%'.$query.'%')
            ->orWhere('barcode', 'like', '%'.$query.'%')
            ->where('is_active', true)
            ->limit(50)
            ->get();
    }

    /**
     * Get all active products.
     *
     * @return Collection<int, Product>
     */
    public function getActiveProducts(): Collection
    {
        return Product::with(['batches', 'stocks.store'])
            ->where('is_active', true)
            ->get();
    }

    /**
     * Get all products available in a given store.
     *
     * @return Collection<int, Product>
     */
    public function getProductsByStore(int|string $storeId): Collection
    {
        return Product::with(['batches', 'stocks' => function ($q) use ($storeId) {
            $q->where('store_id', $storeId);
        }])
            ->whereHas('stocks', function ($q) use ($storeId) {
                $q->where('store_id', $storeId);
            })
            ->get();
    }

    /**
     * Find a product batch by its primary key.
     */
    public function findBatch(int|string $batchId): ?ProductBatch
    {
        return ProductBatch::with(['product', 'stocks.store', 'contact'])
            ->find($batchId);
    }

    /**
     * Create a new product batch.
     *
     * @param  array<string, mixed>  $data
     */
    public function createBatch(array $data): ProductBatch
    {
        return ProductBatch::create($data);
    }

    /**
     * Update an existing product batch.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateBatch(int|string $id, array $data): ?ProductBatch
    {
        $batch = $this->findBatch($id);

        if (! $batch) {
            return null;
        }

        $batch->update($data);

        return $batch->fresh();
    }
}

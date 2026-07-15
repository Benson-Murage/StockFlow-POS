<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Purchase;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PurchaseRepositoryInterface
{
    /**
     * Get a paginated list of purchases applying the given filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator;

    /**
     * Find a purchase by its primary key.
     */
    public function find(int|string $id): ?Purchase;

    /**
     * Create a new purchase.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Purchase;

    /**
     * Update an existing purchase.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?Purchase;

    /**
     * Delete (soft delete) a purchase.
     */
    public function delete(int|string $id): bool;

    /**
     * Get aggregated purchases report data for the given filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getPurchasesReport(array $filters = []): array;
}

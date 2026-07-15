<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Sale;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface SaleRepositoryInterface
{
    /**
     * Get a paginated list of sales applying the given filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator;

    /**
     * Find a sale by its primary key.
     */
    public function find(int|string $id): ?Sale;

    /**
     * Create a new sale.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Sale;

    /**
     * Update an existing sale.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?Sale;

    /**
     * Delete (soft delete) a sale.
     */
    public function delete(int|string $id): bool;

    /**
     * Find a sale by its invoice number.
     */
    public function getByInvoice(string $invoiceNumber): ?Sale;

    /**
     * Get aggregated sales report data for the given filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getSalesReport(array $filters = []): array;

    /**
     * Get the individual sale items for the given filters.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, \App\Models\SaleItem>
     */
    public function getSoldItems(array $filters = []): Collection;
}

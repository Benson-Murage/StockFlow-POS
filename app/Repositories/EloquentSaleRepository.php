<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Repositories\Contracts\SaleRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EloquentSaleRepository implements SaleRepositoryInterface
{
    /**
     * Get a paginated list of sales applying the given filters.
     *
     * Supported filters: store_id, start_date, end_date, status, payment_status,
     * contact_id, search, per_page, with_trashed.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator
    {
        $query = Sale::query()
            ->with(['store', 'contact', 'saleItems.product', 'saleItems.batch']);

        if (! empty($filters['store_id'])) {
            $query->storeId($filters['store_id']);
        }

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $query->dateFilter($filters['start_date'], $filters['end_date']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (! empty($filters['contact_id'])) {
            $query->where('contact_id', $filters['contact_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', '%'.$search.'%')
                    ->orWhere('reference_id', 'like', '%'.$search.'%')
                    ->orWhereHas('contact', function ($c) use ($search) {
                        $c->where('name', 'like', '%'.$search.'%');
                    });
            });
        }

        if (! empty($filters['with_trashed'])) {
            $query->withTrashed();
        }

        $perPage = ! empty($filters['per_page']) ? (int) $filters['per_page'] : 15;

        return $query->latest('sale_date')->paginate($perPage);
    }

    /**
     * Find a sale by its primary key.
     */
    public function find(int|string $id): ?Sale
    {
        return Sale::with(['store', 'contact', 'saleItems.product', 'saleItems.batch', 'mpesaPayments'])
            ->find($id);
    }

    /**
     * Create a new sale.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Sale
    {
        return Sale::create($data);
    }

    /**
     * Update an existing sale.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?Sale
    {
        $sale = $this->find($id);

        if (! $sale) {
            return null;
        }

        $sale->update($data);

        return $sale->fresh();
    }

    /**
     * Delete (soft delete) a sale.
     */
    public function delete(int|string $id): bool
    {
        $sale = Sale::find($id);

        if (! $sale) {
            return false;
        }

        return $sale->delete();
    }

    /**
     * Find a sale by its invoice number.
     */
    public function getByInvoice(string $invoiceNumber): ?Sale
    {
        return Sale::with(['store', 'contact', 'saleItems.product', 'saleItems.batch'])
            ->where('invoice_number', $invoiceNumber)
            ->first();
    }

    /**
     * Get aggregated sales report data for the given filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getSalesReport(array $filters = []): array
    {
        $query = Sale::query()->whereNull('deleted_at');

        if (! empty($filters['store_id'])) {
            $query->storeId($filters['store_id']);
        }

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $query->dateFilter($filters['start_date'], $filters['end_date']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $totals = (clone $query)->select([
            DB::raw('COUNT(*) as total_sales'),
            DB::raw('COALESCE(SUM(total_amount), 0) as total_amount'),
            DB::raw('COALESCE(SUM(discount), 0) as total_discount'),
            DB::raw('COALESCE(SUM(amount_received), 0) as total_received'),
            DB::raw('COALESCE(SUM(profit_amount), 0) as total_profit'),
        ])->first();

        $byPaymentStatus = (clone $query)
            ->select('payment_status', DB::raw('COUNT(*) as count'), DB::raw('COALESCE(SUM(total_amount), 0) as amount'))
            ->groupBy('payment_status')
            ->get();

        $byDay = (clone $query)
            ->select(DB::raw('DATE(sale_date) as date'), DB::raw('COALESCE(SUM(total_amount), 0) as amount'))
            ->groupBy(DB::raw('DATE(sale_date)'))
            ->orderBy('date')
            ->get();

        return [
            'totals' => $totals,
            'by_payment_status' => $byPaymentStatus,
            'by_day' => $byDay,
        ];
    }

    /**
     * Get the individual sale items for the given filters.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, SaleItem>
     */
    public function getSoldItems(array $filters = []): Collection
    {
        $query = SaleItem::query()
            ->with(['product', 'batch', 'sale.store', 'sale.contact']);

        if (! empty($filters['store_id'])) {
            $query->storeId($filters['store_id']);
        }

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $query->dateFilter($filters['start_date'], $filters['end_date']);
        }

        if (! empty($filters['product_id'])) {
            $query->where('product_id', $filters['product_id']);
        }

        return $query->latest('sale_date')->get();
    }
}

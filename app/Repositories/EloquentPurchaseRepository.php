<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Purchase;
use App\Repositories\Contracts\PurchaseRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class EloquentPurchaseRepository implements PurchaseRepositoryInterface
{
    /**
     * Get a paginated list of purchases applying the given filters.
     *
     * Supported filters: store_id, start_date, end_date, status, payment_status,
     * contact_id, search, per_page, with_trashed.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator
    {
        $query = Purchase::query()
            ->with(['store', 'vendor', 'items.product', 'items.batch']);

        if (! empty($filters['store_id'])) {
            $query->where('store_id', $filters['store_id']);
        }

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $query->whereBetween('purchase_date', [$filters['start_date'], $filters['end_date']]);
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
                $q->where('reference_no', 'like', '%'.$search.'%')
                    ->orWhereHas('vendor', function ($c) use ($search) {
                        $c->where('name', 'like', '%'.$search.'%');
                    });
            });
        }

        if (! empty($filters['with_trashed'])) {
            $query->withTrashed();
        }

        $perPage = ! empty($filters['per_page']) ? (int) $filters['per_page'] : 15;

        return $query->latest('purchase_date')->paginate($perPage);
    }

    /**
     * Find a purchase by its primary key.
     */
    public function find(int|string $id): ?Purchase
    {
        return Purchase::with(['store', 'vendor', 'items.product', 'items.batch', 'transactions'])
            ->find($id);
    }

    /**
     * Create a new purchase.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Purchase
    {
        return Purchase::create($data);
    }

    /**
     * Update an existing purchase.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?Purchase
    {
        $purchase = $this->find($id);

        if (! $purchase) {
            return null;
        }

        $purchase->update($data);

        return $purchase->fresh();
    }

    /**
     * Delete (soft delete) a purchase.
     */
    public function delete(int|string $id): bool
    {
        $purchase = Purchase::find($id);

        if (! $purchase) {
            return false;
        }

        return $purchase->delete();
    }

    /**
     * Get aggregated purchases report data for the given filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getPurchasesReport(array $filters = []): array
    {
        $query = Purchase::query()->whereNull('deleted_at');

        if (! empty($filters['store_id'])) {
            $query->where('store_id', $filters['store_id']);
        }

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $query->whereBetween('purchase_date', [$filters['start_date'], $filters['end_date']]);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $totals = (clone $query)->select([
            DB::raw('COUNT(*) as total_purchases'),
            DB::raw('COALESCE(SUM(total_amount), 0) as total_amount'),
            DB::raw('COALESCE(SUM(discount), 0) as total_discount'),
            DB::raw('COALESCE(SUM(amount_paid), 0) as total_paid'),
            DB::raw('COALESCE(SUM(profit_amount), 0) as total_profit'),
        ])->first();

        $byPaymentStatus = (clone $query)
            ->select('payment_status', DB::raw('COUNT(*) as count'), DB::raw('COALESCE(SUM(total_amount), 0) as amount'))
            ->groupBy('payment_status')
            ->get();

        $byVendor = (clone $query)
            ->with('vendor')
            ->select('contact_id', DB::raw('COALESCE(SUM(total_amount), 0) as amount'))
            ->groupBy('contact_id')
            ->orderByDesc('amount')
            ->get();

        $byDay = (clone $query)
            ->select(DB::raw('DATE(purchase_date) as date'), DB::raw('COALESCE(SUM(total_amount), 0) as amount'))
            ->groupBy(DB::raw('DATE(purchase_date)'))
            ->orderBy('date')
            ->get();

        return [
            'totals' => $totals,
            'by_payment_status' => $byPaymentStatus,
            'by_vendor' => $byVendor,
            'by_day' => $byDay,
        ];
    }
}

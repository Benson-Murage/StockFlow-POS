<?php

namespace Tests\Unit\Repositories;

use App\Models\Sale;
use App\Models\Store;
use App\Repositories\Contracts\SaleRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('sale repository scope store_id filters by store', function () {
    $store1 = Store::create([
        'name' => 'Store 1',
        'address' => '123 St',
        'contact_number' => '111',
        'sale_prefix' => 'S1',
        'current_sale_number' => 0,
    ]);

    $store2 = Store::create([
        'name' => 'Store 2',
        'address' => '456 St',
        'contact_number' => '222',
        'sale_prefix' => 'S2',
        'current_sale_number' => 0,
    ]);

    Sale::create([
        'store_id' => $store1->id,
        'sale_date' => now()->toDateString(),
        'total_amount' => 100,
        'status' => 'completed',
        'payment_status' => 'completed',
    ]);

    Sale::create([
        'store_id' => $store2->id,
        'sale_date' => now()->toDateString(),
        'total_amount' => 200,
        'status' => 'completed',
        'payment_status' => 'completed',
    ]);

    $saleRepository = app(SaleRepositoryInterface::class);
    $store1Sales = $saleRepository->all(['store_id' => $store1->id]);

    expect($store1Sales)->toHaveCount(1);
    expect($store1Sales->first()->total_amount)->toBe(100);
});

test('sale repository scope date_filter filters by date range', function () {
    $store = Store::create([
        'name' => 'Date Filter Store',
        'address' => '789 Date St',
        'contact_number' => '333',
        'sale_prefix' => 'DS',
        'current_sale_number' => 0,
    ]);

    Sale::create([
        'store_id' => $store->id,
        'sale_date' => '2026-01-15',
        'total_amount' => 100,
        'status' => 'completed',
        'payment_status' => 'completed',
    ]);

    Sale::create([
        'store_id' => $store->id,
        'sale_date' => '2026-06-20',
        'total_amount' => 200,
        'status' => 'completed',
        'payment_status' => 'completed',
    ]);

    $saleRepository = app(SaleRepositoryInterface::class);
    $filtered = $saleRepository->all([
        'store_id' => $store->id,
        'start_date' => '2026-01-01',
        'end_date' => '2026-03-31',
    ]);

    expect($filtered)->toHaveCount(1);
    expect($filtered->first()->total_amount)->toBe(100);
});

test('sale repository scope status filters by status', function () {
    $store = Store::create([
        'name' => 'Status Filter Store',
        'address' => '789 Status St',
        'contact_number' => '444',
        'sale_prefix' => 'SS',
        'current_sale_number' => 0,
    ]);

    Sale::create([
        'store_id' => $store->id,
        'sale_date' => now()->toDateString(),
        'total_amount' => 100,
        'status' => 'completed',
        'payment_status' => 'completed',
    ]);

    Sale::create([
        'store_id' => $store->id,
        'sale_date' => now()->toDateString(),
        'total_amount' => 200,
        'status' => 'pending',
        'payment_status' => 'pending',
    ]);

    $saleRepository = app(SaleRepositoryInterface::class);
    $completed = $saleRepository->all(['store_id' => $store->id, 'status' => 'completed']);
    $pending = $saleRepository->all(['store_id' => $store->id, 'status' => 'pending']);

    expect($completed)->toHaveCount(1);
    expect($pending)->toHaveCount(1);
});

test('sale repository scope search filters by invoice number', function () {
    $store = Store::create([
        'name' => 'Search Filter Store',
        'address' => '789 Search St',
        'contact_number' => '555',
        'sale_prefix' => 'SFS',
        'current_sale_number' => 0,
    ]);

    Sale::create([
        'store_id' => $store->id,
        'sale_date' => now()->toDateString(),
        'total_amount' => 100,
        'status' => 'completed',
        'payment_status' => 'completed',
        'invoice_number' => 'INV-001',
    ]);

    Sale::create([
        'store_id' => $store->id,
        'sale_date' => now()->toDateString(),
        'total_amount' => 200,
        'status' => 'completed',
        'payment_status' => 'completed',
        'invoice_number' => 'INV-002',
    ]);

    $saleRepository = app(SaleRepositoryInterface::class);
    $results = $saleRepository->all(['store_id' => $store->id, 'search' => 'INV-001']);

    expect($results)->toHaveCount(1);
    expect($results->first()->invoice_number)->toBe('INV-001');
});

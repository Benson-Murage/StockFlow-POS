<?php

namespace Tests\Unit\Repositories;

use App\Models\Sale;
use App\Models\Store;
use App\Repositories\Contracts\SaleRepositoryInterface;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class SaleRepositoryScopeTest extends TestCase
{
    use DatabaseMigrations;

    protected SaleRepositoryInterface $saleRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->saleRepository = app(SaleRepositoryInterface::class);
    }

    public function test_sale_repository_scope_store_id_filters_by_store(): void
    {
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

        $store1Sales = $this->saleRepository->all(['store_id' => $store1->id]);

        $this->assertCount(1, $store1Sales);
        $this->assertEquals(100, $store1Sales->first()->total_amount);
    }

    public function test_sale_repository_scope_date_filter_filters_by_date_range(): void
    {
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

        $filtered = $this->saleRepository->all([
            'store_id' => $store->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-03-31',
        ]);

        $this->assertCount(1, $filtered);
        $this->assertEquals(100, $filtered->first()->total_amount);
    }

    public function test_sale_repository_scope_status_filters_by_status(): void
    {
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

        $completed = $this->saleRepository->all(['store_id' => $store->id, 'status' => 'completed']);
        $pending = $this->saleRepository->all(['store_id' => $store->id, 'status' => 'pending']);

        $this->assertCount(1, $completed);
        $this->assertCount(1, $pending);
    }

    public function test_sale_repository_scope_search_filters_by_invoice_number(): void
    {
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

        $results = $this->saleRepository->all(['store_id' => $store->id, 'search' => 'INV-001']);

        $this->assertCount(1, $results);
        $this->assertEquals('INV-001', $results->first()->invoice_number);
    }
}

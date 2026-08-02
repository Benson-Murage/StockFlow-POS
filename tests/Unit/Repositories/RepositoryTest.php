<?php

namespace Tests\Unit\Repositories;

use App\Models\Contact;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Store;
use App\Repositories\Contracts\ContactRepositoryInterface;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Repositories\Contracts\SaleRepositoryInterface;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RepositoryTest extends TestCase
{
    use DatabaseMigrations;

    protected SaleRepositoryInterface $saleRepository;

    protected ProductRepositoryInterface $productRepository;

    protected ContactRepositoryInterface $contactRepository;

    protected InventoryRepositoryInterface $inventoryRepository;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);

        $permissions = [
            'pos', 'products', 'inventory', 'sales', 'customers', 'vendors',
            'charges', 'collections', 'expenses', 'quotations', 'reloads',
            'cheques', 'sold-items', 'purchases', 'payments', 'stores',
            'employees', 'payroll', 'media', 'settings', 'users',
            'dashboard', 'reports', 'sale-templates', 'quantity', 'profile', 'audit',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $this->saleRepository = app(SaleRepositoryInterface::class);
        $this->productRepository = app(ProductRepositoryInterface::class);
        $this->contactRepository = app(ContactRepositoryInterface::class);
        $this->inventoryRepository = app(InventoryRepositoryInterface::class);
    }

    public function test_sale_repository_can_create_and_find(): void
    {
        $store = Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $customer = Contact::create([
            'name' => 'Test Customer',
            'email' => 'customer@test.com',
            'phone' => '1234567890',
            'type' => 'customer',
            'balance' => 0,
        ]);

        $saleData = [
            'store_id' => $store->id,
            'contact_id' => $customer->id,
            'sale_date' => now()->toDateString(),
            'total_amount' => 100,
            'discount' => 0,
            'amount_received' => 100,
            'status' => 'completed',
            'payment_status' => 'completed',
            'sale_type' => 'sale',
        ];

        $sale = $this->saleRepository->create($saleData);

        $this->assertNotNull($sale->id);
        $this->assertEquals(100, $sale->total_amount);

        $found = $this->saleRepository->find($sale->id);
        $this->assertEquals($sale->id, $found->id);
    }

    public function test_product_repository_can_search(): void
    {
        $product = Product::create([
            'name' => 'Unique Search Product',
            'sku' => 'SEARCH-001',
            'unit' => 'pcs',
            'quantity' => 50,
            'is_stock_managed' => 1,
            'is_active' => 1,
            'product_type' => 'normal',
        ]);

        $results = $this->productRepository->search('Unique Search');
        $this->assertCount(1, $results);
        $this->assertEquals($product->id, $results->first()->id);
    }

    public function test_contact_repository_can_find_customers_and_vendors(): void
    {
        $customer = Contact::create([
            'name' => 'Customer One',
            'email' => 'cust@test.com',
            'phone' => '111',
            'type' => 'customer',
        ]);

        $vendor = Contact::create([
            'name' => 'Vendor One',
            'email' => 'vend@test.com',
            'phone' => '222',
            'type' => 'vendor',
        ]);

        $customers = $this->contactRepository->customers();
        $this->assertTrue($customers->contains('id', $customer->id));
        $this->assertFalse($customers->contains('id', $vendor->id));

        $vendors = $this->contactRepository->vendors();
        $this->assertTrue($vendors->contains('id', $vendor->id));
        $this->assertFalse($vendors->contains('id', $customer->id));
    }

    public function test_inventory_repository_can_transfer_stock(): void
    {
        $storeA = Store::create([
            'name' => 'Store A',
            'address' => '123 A St',
            'contact_number' => '111',
            'sale_prefix' => 'A',
            'current_sale_number' => 0,
        ]);

        $storeB = Store::create([
            'name' => 'Store B',
            'address' => '456 B St',
            'contact_number' => '222',
            'sale_prefix' => 'B',
            'current_sale_number' => 0,
        ]);

        $inventoryItem = \App\Models\InventoryItem::create([
            'name' => 'Transfer Item',
            'batch_number' => 'T-001',
            'unit_type' => 'pcs',
            'alert_quantity' => 5,
            'cost' => 10,
        ]);

        \App\Models\InventoryItemStore::create([
            'inventory_item_id' => $inventoryItem->id,
            'store_id' => $storeA->id,
            'quantity' => 100,
        ]);

        $result = $this->inventoryRepository->transferStock(
            $inventoryItem->id,
            $storeA->id,
            $storeB->id,
            30
        );

        $this->assertTrue($result);

        $sourceStock = \App\Models\InventoryItemStore::where('inventory_item_id', $inventoryItem->id)
            ->where('store_id', $storeA->id)
            ->first();
        $this->assertEquals(70, $sourceStock->quantity);

        $destStock = \App\Models\InventoryItemStore::where('inventory_item_id', $inventoryItem->id)
            ->where('store_id', $storeB->id)
            ->first();
        $this->assertEquals(30, $destStock->quantity);
    }

    public function test_sale_repository_filters_by_store(): void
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
}

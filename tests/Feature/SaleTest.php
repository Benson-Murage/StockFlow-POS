<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SaleTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;
    protected Store $store;
    protected Product $product;
    protected ProductBatch $batch;
    protected Contact $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        $permissions = ['sales', 'pos', 'products'];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions($permissions);

        $this->store = Store::create([
            'name' => 'Test Store', 'address' => '123 Test St',
            'contact_number' => '1234567890', 'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'admin',
            'user_role' => 'admin', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

        $this->customer = Contact::create([
            'name' => 'Test Customer', 'contact_type' => 'customer', 'balance' => 0,
        ]);

        $this->product = Product::create([
            'name' => 'Test Product', 'sku' => 'TP-001', 'barcode' => 'TP123',
            'quantity' => 100, 'cost' => 10, 'price' => 20,
            'is_stock_managed' => 1, 'is_active' => 1, 'product_type' => 'normal',
        ]);

        $this->batch = ProductBatch::create([
            'product_id' => $this->product->id, 'batch_number' => 'DEFAULT',
            'cost' => 10, 'price' => 20, 'is_active' => 1,
        ]);

        ProductStock::create([
            'store_id' => $this->store->id, 'batch_id' => $this->batch->id,
            'quantity' => 100, 'product_id' => $this->product->id,
        ]);

        session(['store_id' => $this->store->id]);
    }

    protected function createSale(int $qty = 2): Sale
    {
        $sale = Sale::create([
            'store_id' => $this->store->id,
            'contact_id' => $this->customer->id,
            'sale_date' => now()->toDateString(),
            'sale_time' => now()->format('H:i:s'),
            'total_amount' => $qty * 20,
            'discount' => 0,
            'amount_received' => $qty * 20,
            'status' => 'completed',
            'payment_status' => 'completed',
            'created_by' => $this->admin->id,
            'invoice_number' => '2026/0001/0001',
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'batch_id' => $this->batch->id,
            'quantity' => $qty,
            'unit_price' => 20,
            'unit_cost' => 10,
            'sale_date' => $sale->sale_date,
        ]);

        return $sale;
    }

    public function test_sales_index(): void
    {
        $this->actingAs($this->admin)->get('/sales')->assertStatus(200);
    }

    public function test_sales_index_with_filters(): void
    {
        $this->actingAs($this->admin)
            ->get('/sales?start_date=' . now()->subMonth()->toDateString() . '&end_date=' . now()->toDateString())
            ->assertStatus(200);
    }

    public function test_sales_receipt(): void
    {
        $sale = $this->createSale();
        $this->actingAs($this->admin)->get("/receipt/{$sale->id}")->assertStatus(200);
    }

    public function test_sales_receipt_404(): void
    {
        $this->actingAs($this->admin)->get('/receipt/99999')->assertStatus(404);
    }

    public function test_sold_items(): void
    {
        $this->actingAs($this->admin)->get('/sold-items')->assertStatus(200);
    }

    public function test_sold_items_summary(): void
    {
        $this->actingAs($this->admin)->get('/sold-items-summary')->assertStatus(200);
    }

    public function test_sold_items_summary_with_filters(): void
    {
        $this->actingAs($this->admin)
            ->get('/sold-items-summary?start_date=' . now()->subDays(7)->toDateString() . '&end_date=' . now()->toDateString())
            ->assertStatus(200);
    }

    public function test_delete_sale(): void
    {
        $sale = $this->createSale();
        $this->actingAs($this->admin)->delete("/sales/{$sale->id}")
            ->assertStatus(200)->assertJson(['message' => 'Sale deleted successfully']);
        $this->assertSoftDeleted('sales', ['id' => $sale->id]);
    }

    public function test_delete_sale_404(): void
    {
        $this->actingAs($this->admin)->delete('/sales/99999')->assertStatus(404);
    }

    public function test_sale_status(): void
    {
        $sale = $this->createSale();
        $this->actingAs($this->admin)->get("/api/sales/{$sale->id}/status")->assertStatus(200);
    }

    public function test_sale_status_404(): void
    {
        $this->actingAs($this->admin)->get('/api/sales/99999/status')->assertStatus(404);
    }

    public function test_sale_receipt_api(): void
    {
        $sale = $this->createSale();
        $this->actingAs($this->admin)->get("/api/sales/{$sale->id}/receipt")->assertStatus(200);
    }

    public function test_sale_receipt_api_404(): void
    {
        $this->actingAs($this->admin)->get('/api/sales/99999/receipt')->assertStatus(404);
    }

    public function test_sale_notification(): void
    {
        $sale = $this->createSale();
        $this->actingAs($this->admin)->get("/sale-notification/{$sale->id}")->assertStatus(200);
    }

    public function test_sale_notification_404(): void
    {
        $this->actingAs($this->admin)->get('/sale-notification/99999')->assertStatus(404);
    }

    public function test_pending_sales_receipt(): void
    {
        $this->actingAs($this->admin)->get('/pending-sales-receipt/' . $this->customer->id)->assertStatus(200);
    }

    public function test_get_sales_excluding(): void
    {
        $this->actingAs($this->admin)->post('/api/sales/exclude')->assertStatus(200);
    }

    public function test_get_sales_excluding_with_filters(): void
    {
        $this->actingAs($this->admin)->post('/api/sales/exclude', [
            'start_date' => now()->subDays(7)->toDateString(),
            'end_date' => now()->toDateString(),
        ])->assertStatus(200);
    }

    public function test_unauthenticated_user_cannot_access_sales(): void
    {
        $this->get('/sales')->assertRedirect('/login');
    }

    public function test_unauthenticated_user_cannot_delete_sale(): void
    {
        $this->delete('/sales/1')->assertRedirect('/login');
    }
}

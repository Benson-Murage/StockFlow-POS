<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\Collection;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;
    protected Store $store;
    protected Contact $customer;
    protected Product $product;
    protected ProductBatch $batch;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        $permissions = ['pos', 'products', 'sales'];
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions($permissions);

        $this->store = Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

        $this->customer = Contact::create([
            'name' => 'Test Customer',
            'contact_type' => 'customer',
            'balance' => 0,
        ]);

        $category = Collection::create([
            'name' => 'Test Category',
            'collection_type' => 'category',
            'slug' => 'test-category',
        ]);

        $this->product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TP-001',
            'barcode' => 'TP123456',
            'quantity' => 100,
            'cost' => 10,
            'price' => 20,
            'is_stock_managed' => 1,
            'is_active' => 1,
            'product_type' => 'normal',
            'category_id' => $category->id,
        ]);

        $this->batch = ProductBatch::create([
            'product_id' => $this->product->id,
            'batch_number' => 'DEFAULT',
            'cost' => 10,
            'price' => 20,
            'discount' => 0,
            'discount_percentage' => 0,
            'quantity' => 100,
            'is_active' => 1,
        ]);

        ProductStock::create([
            'store_id' => $this->store->id,
            'batch_id' => $this->batch->id,
            'quantity' => 100,
            'product_id' => $this->product->id,
        ]);

        Charge::create([
            'name' => 'Delivery Charge',
            'amount' => 10,
            'rate_value' => 10,
            'rate_type' => 'fixed',
            'charge_type' => 'fixed',
            'is_active' => 1,
        ]);

        session(['store_id' => $this->store->id]);
    }

    protected function cartItem(int $qty = 2, float $price = 20, float $cost = 10): array
    {
        return [
            'id' => $this->product->id,
            'batch_id' => $this->batch->id,
            'quantity' => $qty,
            'price' => $price,
            'cost' => $cost,
            'discount' => 0,
            'flat_discount' => 0,
            'product_type' => 'normal',
            'is_stock_managed' => 1,
            'category_name' => null,
        ];
    }

    public function test_admin_can_view_pos_page(): void
    {
        $this->actingAs($this->admin)->get('/pos')->assertStatus(200);
    }

    public function test_pos_filter_products(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/pos/filter', ['all_products' => 'true'])
            ->assertStatus(200);
    }

    public function test_pos_filter_by_category(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/pos/filter', ['category_id' => 1])
            ->assertStatus(200);
    }

    public function test_pos_quick_create_product(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/pos/quick-create-product', [
                'name' => 'Quick Product',
                'barcode' => 'QP123456',
                'cost' => 10,
                'price' => 20,
                'quantity' => 100,
            ])->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_pos_checkout_cash(): void
    {
        $total = 40;
        $this->actingAs($this->admin)->postJson('/pos/checkout', [
            'cartItems' => [$this->cartItem()],
            'net_total' => $total,
            'discount' => 0,
            'amount_received' => $total,
            'payment_method' => 'Cash',
            'charges' => [],
            'contact_id' => $this->customer->id,
        ])->assertStatus(201)->assertJson(['message' => 'Sale recorded successfully!']);
    }

    public function test_pos_checkout_with_charge(): void
    {
        $this->actingAs($this->admin)->postJson('/pos/checkout', [
            'cartItems' => [$this->cartItem()],
            'net_total' => 50,
            'discount' => 0,
            'amount_received' => 50,
            'payment_method' => 'Cash',
            'charges' => [
                ['id' => Charge::first()->id, 'name' => 'Delivery', 'charge_type' => 'fixed', 'rate_type' => 'fixed', 'rate_value' => 10],
            ],
            'contact_id' => $this->customer->id,
        ])->assertStatus(201);
    }

    public function test_pos_checkout_validation_fails(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/pos/checkout', [
                'cartItems' => [],
                'net_total' => 0,
                'contact_id' => $this->customer->id,
            ])->assertStatus(422);
    }

    public function test_pos_checkout_total_mismatch(): void
    {
        $this->actingAs($this->admin)->postJson('/pos/checkout', [
            'cartItems' => [$this->cartItem()],
            'net_total' => 9999,
            'discount' => 0,
            'amount_received' => 9999,
            'payment_method' => 'Cash',
            'charges' => [],
            'contact_id' => $this->customer->id,
        ])->assertStatus(422)
        ->assertJson(['error' => 'Total amount mismatch. Please refresh and retry the sale.']);
    }

    public function test_pos_checkout_insufficient_stock(): void
    {
        $this->actingAs($this->admin)->postJson('/pos/checkout', [
            'cartItems' => [$this->cartItem(9999)],
            'net_total' => 9999 * 20,
            'discount' => 0,
            'amount_received' => 9999 * 20,
            'payment_method' => 'Cash',
            'charges' => [],
            'contact_id' => $this->customer->id,
        ])->assertStatus(422);
    }

    public function test_pos_customer_display(): void
    {
        $this->actingAs($this->admin)->get('/pos/customer-display')->assertStatus(200);
    }

    public function test_pos_edit_sale(): void
    {
        $sale = Sale::create([
            'store_id' => $this->store->id,
            'contact_id' => $this->customer->id,
            'sale_date' => now()->toDateString(),
            'sale_time' => now()->format('H:i:s'),
            'total_amount' => 100,
            'discount' => 0,
            'amount_received' => 100,
            'status' => 'completed',
            'payment_status' => 'completed',
            'created_by' => $this->admin->id,
            'invoice_number' => '2026/0001/0001',
        ]);

        $this->actingAs($this->admin)->get("/pos/{$sale->id}/edit")->assertStatus(200);
    }
}

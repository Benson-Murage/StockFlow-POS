<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PosCheckoutTest extends TestCase
{
    use DatabaseMigrations;

    protected User $superAdmin;

    protected User $cashier;

    protected Store $store;

    protected Product $product;

    protected ProductBatch $batch;

    protected ProductStock $stock;

    protected Contact $customer;

    protected Charge $charge;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'cashier']);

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

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'superadmin',
            'user_role' => 'super-admin',
            'store_id' => 1,
            'is_active' => 1,
        ]);
        $this->superAdmin->assignRole('super-admin');

        $this->cashier = User::create([
            'name' => 'Cashier',
            'email' => 'cashier@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'cashier',
            'user_role' => 'cashier',
            'store_id' => 1,
            'is_active' => 1,
        ]);
        $this->cashier->assignRole('cashier');
        $cashierRole = Role::where('name', 'cashier')->first();
        $cashierRole->syncPermissions(['pos', 'sales', 'dashboard']);

        $this->store = Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $this->product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'barcode' => '123456789',
            'unit' => 'pcs',
            'quantity' => 100,
            'alert_quantity' => 10,
            'is_stock_managed' => 1,
            'is_active' => 1,
            'product_type' => 'normal',
        ]);

        $this->batch = ProductBatch::create([
            'product_id' => $this->product->id,
            'batch_number' => 'BATCH-001',
            'cost' => 10,
            'price' => 20,
            'quantity' => 100,
        ]);

        $this->stock = ProductStock::create([
            'store_id' => $this->store->id,
            'batch_id' => $this->batch->id,
            'product_id' => $this->product->id,
            'quantity' => 100,
        ]);

        $this->customer = Contact::create([
            'name' => 'Test Customer',
            'email' => 'customer@test.com',
            'phone' => '1234567890',
            'type' => 'customer',
            'balance' => 0,
        ]);

        $this->charge = Charge::create([
            'name' => 'Test Charge',
            'charge_type' => 'percentage',
            'rate_value' => 10,
            'rate_type' => 'percentage',
            'is_active' => 1,
        ]);
    }

    public function test_cashier_can_access_pos_page(): void
    {
        session(['store_id' => $this->store->id]);
        $this->actingAs($this->cashier)
            ->get('/pos')
            ->assertStatus(200);
    }

    public function test_pos_checkout_creates_sale_and_deducts_stock(): void
    {
        $cartItems = [
            [
                'id' => $this->product->id,
                'batch_id' => $this->batch->id,
                'quantity' => 2,
                'price' => 20,
                'cost' => 10,
                'discount' => 0,
                'flat_discount' => 0,
                'is_stock_managed' => 1,
                'is_free' => false,
                'free_quantity' => 0,
                'product_type' => 'normal',
                'category_name' => null,
            ],
        ];

        $payload = [
            'cartItems' => $cartItems,
            'net_total' => 40,
            'discount' => 0,
            'amount_received' => 40,
            'payment_method' => 'Cash',
            'payments' => [
                ['payment_method' => 'Cash', 'amount' => 40],
            ],
            'charges' => [],
            'store_id' => $this->store->id,
            'contact_id' => $this->customer->id,
        ];

        $this->actingAs($this->cashier)
            ->post('/pos/checkout', $payload)
            ->assertStatus(201)
            ->assertJson([
                'message' => 'Sale recorded successfully!',
            ]);

        $this->assertDatabaseHas('sales', [
            'store_id' => $this->store->id,
            'contact_id' => $this->customer->id,
            'total_amount' => 40,
            'amount_received' => 40,
            'status' => 'completed',
            'payment_status' => 'completed',
        ]);

        $this->assertDatabaseHas('sale_items', [
            'product_id' => $this->product->id,
            'batch_id' => $this->batch->id,
            'quantity' => 2,
            'unit_price' => 20,
        ]);

        $this->assertDatabaseHas('transactions', [
            'payment_method' => 'Cash',
            'amount' => 40,
            'transaction_type' => 'sale',
        ]);

        $this->stock->refresh();
        $this->assertEquals(98, $this->stock->quantity);
    }

    public function test_pos_checkout_requires_authentication(): void
    {
        $payload = [
            'cartItems' => [],
            'net_total' => 0,
            'payment_method' => 'Cash',
        ];

        $this->post('/pos/checkout', $payload)
            ->assertStatus(302)
            ->assertRedirect('/login');
    }

    public function test_pos_checkout_validates_cart_items(): void
    {
        $payload = [
            'cartItems' => [],
            'net_total' => 0,
            'payment_method' => 'Cash',
        ];

        $this->actingAs($this->cashier)
            ->post('/pos/checkout', $payload)
            ->assertStatus(422);
    }

    public function test_return_sale_adds_stock_back(): void
    {
        $sale = Sale::create([
            'store_id' => $this->store->id,
            'contact_id' => $this->customer->id,
            'sale_date' => now()->toDateString(),
            'total_amount' => 40,
            'discount' => 0,
            'amount_received' => 40,
            'status' => 'completed',
            'payment_status' => 'completed',
            'sale_type' => 'sale',
            'created_by' => $this->cashier->id,
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'batch_id' => $this->batch->id,
            'quantity' => 2,
            'unit_price' => 20,
            'unit_cost' => 10,
            'sale_date' => $sale->sale_date,
        ]);

        $this->stock->update(['quantity' => 98]);

        $cartItems = [
            [
                'id' => $this->product->id,
                'batch_id' => $this->batch->id,
                'quantity' => 2,
                'price' => 20,
                'cost' => 10,
                'discount' => 0,
                'flat_discount' => 0,
                'is_stock_managed' => 1,
                'is_free' => false,
                'free_quantity' => 0,
                'product_type' => 'normal',
                'category_name' => null,
            ],
        ];

        $payload = [
            'cartItems' => $cartItems,
            'net_total' => 40,
            'discount' => 0,
            'amount_received' => 0,
            'payment_method' => 'Cash',
            'payments' => [],
            'charges' => [],
            'store_id' => $this->store->id,
            'contact_id' => $this->customer->id,
            'return_sale' => true,
            'return_sale_id' => $sale->id,
            'reference_id' => $sale->id,
            'sale_type' => 'return',
        ];

        $this->actingAs($this->cashier)
            ->post('/pos/checkout', $payload)
            ->assertStatus(201);

        $this->stock->refresh();
        $this->assertEquals(100, $this->stock->quantity);
    }

    public function test_superadmin_can_delete_sale(): void
    {
        $sale = Sale::create([
            'store_id' => $this->store->id,
            'contact_id' => $this->customer->id,
            'sale_date' => now()->toDateString(),
            'total_amount' => 40,
            'discount' => 0,
            'amount_received' => 40,
            'status' => 'completed',
            'payment_status' => 'completed',
            'created_by' => $this->superAdmin->id,
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $this->product->id,
            'batch_id' => $this->batch->id,
            'quantity' => 2,
            'unit_price' => 20,
            'unit_cost' => 10,
            'sale_date' => $sale->sale_date,
        ]);

        $this->stock->update(['quantity' => 98]);

        $this->actingAs($this->superAdmin)
            ->delete("/sales/{$sale->id}")
            ->assertStatus(200)
            ->assertJson(['message' => 'Sale deleted successfully']);

        $this->assertSoftDeleted('sales', ['id' => $sale->id]);
        $this->stock->refresh();
        $this->assertEquals(100, $this->stock->quantity);
    }

    public function test_cashier_cannot_delete_sale(): void
    {
        $sale = Sale::create([
            'store_id' => $this->store->id,
            'contact_id' => $this->customer->id,
            'sale_date' => now()->toDateString(),
            'total_amount' => 40,
            'created_by' => $this->superAdmin->id,
        ]);

        $this->actingAs($this->cashier)
            ->delete("/sales/{$sale->id}")
            ->assertStatus(403);
    }

    public function test_checkout_rejects_negative_quantity_before_creating_a_sale(): void
    {
        $this->actingAs($this->cashier)->postJson('/pos/checkout', [
            'cartItems' => [[
                'id' => $this->product->id,
                'batch_id' => $this->batch->id,
                'quantity' => -1,
                'price' => 20,
                'cost' => 10,
                'is_stock_managed' => true,
                'product_type' => 'normal',
            ]],
            'net_total' => 20,
            'payment_method' => 'Cash',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(100.0, (float) $this->stock->fresh()->quantity);
    }

    public function test_checkout_rejects_client_supplied_price_manipulation(): void
    {
        $this->actingAs($this->cashier)->postJson('/pos/checkout', [
            'cartItems' => [[
                'id' => $this->product->id,
                'batch_id' => $this->batch->id,
                'quantity' => 1,
                'price' => 1,
                'cost' => 0,
                'is_stock_managed' => true,
                'product_type' => 'normal',
            ]],
            'net_total' => 1,
            'payment_method' => 'Cash',
        ])->assertUnprocessable()
            ->assertJsonPath('error', 'Product pricing has changed. Please refresh and retry the sale.');

        $this->assertDatabaseCount('sales', 0);
    }
}

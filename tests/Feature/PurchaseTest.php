<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;

    protected Store $store;

    protected Product $product;

    protected ProductBatch $batch;

    protected Contact $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);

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

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions($permissions);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => 1,
            'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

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

        $this->vendor = Contact::create([
            'name' => 'Test Vendor',
            'email' => 'vendor@test.com',
            'phone' => '1234567890',
            'type' => 'vendor',
            'balance' => 0,
        ]);
    }

    public function test_admin_can_create_purchase(): void
    {
        $cartItems = [
            [
                'id' => $this->product->id,
                'batch_id' => $this->batch->id,
                'quantity' => 50,
                'price' => 20,
                'cost' => 10,
                'name' => 'Test Product',
                'product_type' => 'simple',
                'status' => 'existing',
                'batch_number' => 'BATCH-001',
            ],
        ];

        $payload = [
            'store_id' => $this->store->id,
            'contact_id' => $this->vendor->id,
            'purchase_date' => now()->toDateString(),
            'net_total' => 500,
            'discount' => 0,
            'status' => 'completed',
            'payment_status' => 'paid',
            'cartItems' => $cartItems,
            'payments' => [
                ['payment_method' => 'Cash', 'amount' => 500],
            ],
        ];

        $this->actingAs($this->admin)
            ->post('/purchase/store', $payload)
            ->assertStatus(201)
            ->assertJson([
                'message' => 'Purchase created successfully!',
            ]);

        $this->assertDatabaseHas('purchases', [
            'store_id' => $this->store->id,
            'contact_id' => $this->vendor->id,
            'total_amount' => 500,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('purchase_items', [
            'product_id' => $this->product->id,
            'batch_id' => $this->batch->id,
            'quantity' => 50,
        ]);

        $this->assertDatabaseHas('purchase_transactions', [
            'payment_method' => 'Cash',
            'amount' => 500,
            'transaction_type' => 'purchase',
        ]);
    }

    public function test_purchase_credit_payment_increments_vendor_balance(): void
    {
        $initialBalance = $this->vendor->balance;

        $cartItems = [
            [
                'id' => $this->product->id,
                'batch_id' => $this->batch->id,
                'quantity' => 50,
                'price' => 20,
                'cost' => 10,
                'name' => 'Test Product',
                'product_type' => 'simple',
                'status' => 'existing',
                'batch_number' => 'BATCH-001',
            ],
        ];

        $payload = [
            'store_id' => $this->store->id,
            'contact_id' => $this->vendor->id,
            'purchase_date' => now()->toDateString(),
            'net_total' => 500,
            'discount' => 0,
            'status' => 'pending',
            'payment_status' => 'pending',
            'cartItems' => $cartItems,
            'payments' => [
                ['payment_method' => 'Credit', 'amount' => 500],
            ],
        ];

        $this->actingAs($this->admin)
            ->post('/purchase/store', $payload)
            ->assertStatus(201);

        $this->vendor->refresh();
        $this->assertEquals($initialBalance + 500, $this->vendor->balance);
    }

    public function test_purchase_adds_stock_to_inventory(): void
    {
        $cartItems = [
            [
                'id' => $this->product->id,
                'batch_id' => $this->batch->id,
                'quantity' => 50,
                'price' => 20,
                'cost' => 10,
                'name' => 'Test Product',
                'product_type' => 'simple',
                'status' => 'existing',
                'batch_number' => 'BATCH-001',
            ],
        ];

        $payload = [
            'store_id' => $this->store->id,
            'contact_id' => $this->vendor->id,
            'purchase_date' => now()->toDateString(),
            'net_total' => 500,
            'discount' => 0,
            'status' => 'completed',
            'payment_status' => 'paid',
            'cartItems' => $cartItems,
            'payments' => [
                ['payment_method' => 'Cash', 'amount' => 500],
            ],
        ];

        $initialStockRecord = ProductStock::where('store_id', $this->store->id)
            ->where('batch_id', $this->batch->id)
            ->first();
        $initialStock = $initialStockRecord ? $initialStockRecord->quantity : 0;

        $this->actingAs($this->admin)
            ->post('/purchase/store', $payload)
            ->assertStatus(201);

        $stock = ProductStock::where('store_id', $this->store->id)
            ->where('batch_id', $this->batch->id)
            ->first();

        $this->assertNotNull($stock);
        $this->assertEquals($initialStock + 50, $stock->quantity);
    }

    public function test_purchase_requires_authentication(): void
    {
        $payload = [
            'store_id' => $this->store->id,
            'contact_id' => $this->vendor->id,
            'purchase_date' => now()->toDateString(),
            'net_total' => 500,
            'cartItems' => [],
        ];

        $this->post('/purchase/store', $payload)
            ->assertStatus(302)
            ->assertRedirect('/login');
    }
}

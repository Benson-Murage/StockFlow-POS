<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QuickCreateProductTest extends TestCase
{
    use DatabaseMigrations;

    protected User $cashier;

    protected User $admin;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        foreach (['pos', 'products', 'sales', 'dashboard'] as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $this->store = Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');
        Role::where('name', 'admin')->first()->syncPermissions(['pos', 'products', 'sales', 'dashboard']);

        $this->cashier = User::create([
            'name' => 'Cashier',
            'email' => 'cashier@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'cashier',
            'user_role' => 'cashier',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->cashier->assignRole('cashier');
        Role::where('name', 'cashier')->first()->syncPermissions(['pos', 'sales', 'dashboard']);
    }

    public function test_quick_create_makes_product_batch_and_stock(): void
    {
        session(['store_id' => $this->store->id]);

        $response = $this->actingAs($this->admin)->postJson('/products/quick-create', [
            'name' => 'Scanned Item',
            'barcode' => '999888777',
            'cost' => 15,
            'price' => 25,
            'quantity' => 8,
            'is_stock_managed' => true,
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('product.name', 'Scanned Item')
            ->assertJsonPath('product.barcode', '999888777')
            ->assertJsonPath('product.price', 25);

        $this->assertDatabaseHas('products', ['barcode' => '999888777', 'name' => 'Scanned Item']);

        $product = Product::where('barcode', '999888777')->first();
        $this->assertNotNull($product);

        $this->assertDatabaseHas('product_batches', ['product_id' => $product->id, 'cost' => 15, 'price' => 25]);
        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->id,
            'store_id' => $this->store->id,
            'quantity' => 8,
        ]);
    }

    public function test_quick_create_rejects_duplicate_barcode(): void
    {
        session(['store_id' => $this->store->id]);

        Product::create([
            'name' => 'Existing',
            'barcode' => 'DUP-123',
            'is_stock_managed' => 1,
            'is_active' => 1,
            'product_type' => 'normal',
        ]);

        $this->actingAs($this->admin)->postJson('/products/quick-create', [
            'name' => 'New One',
            'barcode' => 'DUP-123',
            'cost' => 5,
            'price' => 10,
        ])->assertStatus(422);
    }

    public function test_quick_create_requires_name_cost_price(): void
    {
        session(['store_id' => $this->store->id]);

        $this->actingAs($this->admin)->postJson('/products/quick-create', [
            'barcode' => 'X-1',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'cost', 'price']);
    }

    public function test_cashier_can_quick_create_from_pos_endpoint(): void
    {
        session(['store_id' => $this->store->id]);

        $this->actingAs($this->cashier)->postJson('/pos/quick-create-product', [
            'name' => 'POS Item',
            'barcode' => 'POS-555',
            'cost' => 3,
            'price' => 7,
            'quantity' => 2,
        ])->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('products', ['barcode' => 'POS-555']);
    }

    public function test_quick_create_stock_lands_in_active_store(): void
    {
        $otherStore = Store::create([
            'name' => 'Second Store',
            'address' => '456 Other St',
            'contact_number' => '5555555555',
            'sale_prefix' => 'SS',
            'current_sale_number' => 0,
        ]);

        session(['store_id' => $otherStore->id]);

        $this->actingAs($this->admin)->postJson('/products/quick-create', [
            'name' => 'Store Scoped',
            'barcode' => 'SCOPE-1',
            'cost' => 1,
            'price' => 2,
            'quantity' => 5,
        ])->assertStatus(200);

        $product = Product::where('barcode', 'SCOPE-1')->first();
        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->id,
            'store_id' => $otherStore->id,
            'quantity' => 5,
        ]);
    }
}

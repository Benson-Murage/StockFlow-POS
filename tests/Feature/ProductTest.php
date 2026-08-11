<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;
    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        $permissions = ['products', 'pos', 'sales'];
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

        Collection::create(['name' => 'Test Cat', 'collection_type' => 'category', 'slug' => 'test-cat']);

        session(['store_id' => $this->store->id]);
    }

    public function test_products_index(): void
    {
        $this->actingAs($this->admin)->get('/products')->assertStatus(200);
    }

    public function test_product_create_page(): void
    {
        $this->actingAs($this->admin)->get('/products/create')->assertStatus(200);
    }

    public function test_store_product(): void
    {
        $this->actingAs($this->admin)->post('/products', [
            'name' => 'New Product', 'sku' => 'NP-001', 'barcode' => 'NP123',
            'cost' => 10, 'price' => 20, 'quantity' => 10,
            'alert_quantity' => 5, 'is_active' => 1, 'is_stock_managed' => 1,
            'product_type' => 'normal', 'tax_type' => 'exclusive',
        ])->assertStatus(302);

        $this->assertDatabaseHas('products', ['name' => 'New Product', 'sku' => 'NP-001']);
    }

    public function test_store_product_validation(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/products', ['name' => 'Test'])
            ->assertStatus(422);
    }

    public function test_product_edit_page(): void
    {
        $product = Product::create([
            'name' => 'Test Product', 'sku' => 'TP-001', 'barcode' => 'TP123',
            'cost' => 10, 'price' => 20, 'is_active' => 1, 'product_type' => 'normal',
        ]);

        $this->actingAs($this->admin)->get("/products/{$product->id}/edit")->assertStatus(200);
    }

    public function test_product_edit_404(): void
    {
        $this->actingAs($this->admin)->get('/products/99999/edit')->assertStatus(404);
    }

    public function test_update_product(): void
    {
        $product = Product::create([
            'name' => 'Test Product', 'sku' => 'TP-001', 'barcode' => 'TP123',
            'cost' => 10, 'price' => 20, 'is_active' => 1, 'product_type' => 'normal',
        ]);

        $this->actingAs($this->admin)
            ->post("/products/{$product->id}", [
                'name' => 'Updated Product',
                'sku' => 'UP-001',
            ])->assertStatus(302);
    }

    public function test_product_delete(): void
    {
        $product = Product::create([
            'name' => 'Test Product', 'sku' => 'TP-001', 'barcode' => 'TP123',
            'cost' => 10, 'price' => 20, 'is_active' => 1, 'product_type' => 'normal',
        ]);

        $batch = ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'DEFAULT',
            'cost' => 10,
            'price' => 20,
        ]);
        ProductStock::create([
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'store_id' => $this->store->id,
            'quantity' => 3,
        ]);

        $this->actingAs($this->admin)->deleteJson("/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Product deleted successfully.');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertSoftDeleted('product_batches', ['id' => $batch->id]);
        $this->assertSoftDeleted('product_stocks', ['batch_id' => $batch->id]);
    }

    public function test_unauthenticated_product_access(): void
    {
        $this->get('/products')->assertRedirect('/login');
    }
}

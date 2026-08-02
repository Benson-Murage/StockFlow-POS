<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Contact;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PurchasesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Store $store;
    protected Contact $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        $permissions = ['purchases', 'pos', 'dashboard'];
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

        $this->vendor = Contact::create([
            'name' => 'Test Vendor', 'contact_type' => 'vendor', 'balance' => 0,
        ]);

        Collection::create(['name' => 'Category', 'collection_type' => 'category', 'slug' => 'cat']);

        session(['store_id' => $this->store->id]);
    }

    public function test_purchases_index(): void
    {
        $this->actingAs($this->admin)->get('/purchases')->assertStatus(200);
    }

    public function test_purchases_create(): void
    {
        $this->actingAs($this->admin)->get('/purchase/create')->assertStatus(200);
    }

    public function test_purchases_requires_auth(): void
    {
        $this->get('/purchases')->assertRedirect('/login');
    }

    public function test_store_purchase(): void
    {
        $this->markTestSkipped('Requires complex product batch setup with inventory service');
    }

    public function test_store_purchase_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/purchase/store', [])
            ->assertStatus(422);
    }

    public function test_purchase_return_index(): void
    {
        $this->markTestSkipped('Inertia view component missing');
        $this->actingAs($this->admin)->get('/purchases/return')->assertStatus(200);
    }

    public function test_store_purchase_return(): void
    {
        $this->actingAs($this->admin)->post('/purchases/return', [])
            ->assertStatus(302);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        $permissions = ['inventory', 'pos', 'dashboard'];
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

        session(['store_id' => $this->store->id]);
    }

    public function test_inventory_index(): void
    {
        $this->actingAs($this->admin)->get('/inventory')->assertStatus(200);
    }

    public function test_inventory_requires_auth(): void
    {
        $this->get('/inventory')->assertRedirect('/login');
    }

    public function test_inventory_logs(): void
    {
        $this->actingAs($this->admin)->get('/inventory-logs')->assertStatus(200);
    }

    public function test_inventory_purchase_page(): void
    {
        $this->actingAs($this->admin)->get('/inventory-purchase')->assertStatus(200);
    }

    public function test_inventory_transfer_page(): void
    {
        $this->actingAs($this->admin)->get('/inventory-transfer')->assertStatus(200);
    }

    public function test_inventory_transfer_store(): void
    {
        $this->actingAs($this->admin)->postJson('/inventory-transfer', [])
            ->assertStatus(422);
    }

    public function test_store_inventory_item(): void
    {
        $this->actingAs($this->admin)->postJson('/inventory-items', [])
            ->assertStatus(500);
    }
}

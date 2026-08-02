<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $cashier;
    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        $this->store = Store::create([
            'name' => 'Test Store', 'address' => '123 Test St',
            'contact_number' => '1234567890', 'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $adminRole = Role::firstOrCreate(['name' => 'admin']);

        Permission::firstOrCreate(['name' => 'dashboard']);
        Permission::firstOrCreate(['name' => 'pos']);
        Permission::firstOrCreate(['name' => 'products']);
        Permission::firstOrCreate(['name' => 'sales']);
        Permission::firstOrCreate(['name' => 'purchases']);
        Permission::firstOrCreate(['name' => 'settings']);
        Permission::firstOrCreate(['name' => 'expenses']);
        Permission::firstOrCreate(['name' => 'users']);
        Permission::firstOrCreate(['name' => 'stores']);

        $adminRole->syncPermissions(['dashboard', 'pos', 'products', 'sales', 'purchases', 'settings', 'expenses', 'users', 'stores']);

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'admin',
            'user_role' => 'admin', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

        $this->cashier = User::create([
            'name' => 'Cashier', 'email' => 'cashier@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'cashier',
            'user_role' => 'cashier', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);
        $this->cashier->assignRole('cashier');
        $cashierRole = Role::where('name', 'cashier')->first();
        $cashierRole->syncPermissions(['pos', 'dashboard']);

        session(['store_id' => $this->store->id]);
    }

    public function test_admin_can_access_pos(): void
    {
        $this->actingAs($this->admin)->get('/pos')->assertStatus(200);
    }

    public function test_cashier_can_access_pos(): void
    {
        $this->actingAs($this->cashier)->get('/pos')->assertStatus(200);
    }

    public function test_cashier_cannot_access_settings(): void
    {
        $this->actingAs($this->cashier)->get('/settings')->assertStatus(403);
    }

    public function test_cashier_cannot_access_users(): void
    {
        $this->actingAs($this->cashier)->get('/users')->assertStatus(403);
    }

    public function test_cashier_cannot_access_stores(): void
    {
        $this->actingAs($this->cashier)->get('/stores')->assertStatus(403);
    }

    public function test_cashier_can_access_dashboard(): void
    {
        $this->actingAs($this->cashier)->get('/dashboard')->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access_protected_routes(): void
    {
        $this->get('/pos')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/settings')->assertRedirect('/login');
    }

    public function test_super_admin_has_all_permissions(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'super@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'super',
            'user_role' => 'super-admin', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);
        $superAdmin->assignRole('super-admin');

        $this->actingAs($superAdmin)->get('/pos')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/settings')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/users')->assertStatus(200);
    }
}

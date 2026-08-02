<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChargeTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        Permission::firstOrCreate(['name' => 'charges']);
        Permission::firstOrCreate(['name' => 'pos']);
        Permission::firstOrCreate(['name' => 'dashboard']);

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions(['charges', 'pos', 'dashboard']);

        $store = Store::create([
            'name' => 'Test Store', 'address' => '123 Test St',
            'contact_number' => '1234567890', 'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'admin',
            'user_role' => 'admin', 'store_id' => $store->id, 'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

        session(['store_id' => $store->id]);
    }

    public function test_charges_index(): void
    {
        $this->actingAs($this->admin)->get('/charges')->assertStatus(200);
    }

    public function test_charges_requires_auth(): void
    {
        $this->get('/charges')->assertRedirect('/login');
    }

    public function test_store_charge(): void
    {
        $this->actingAs($this->admin)->post('/charges', [
            'name' => 'Service Fee',
            'charge_type' => 'service',
            'rate_value' => 10,
            'rate_type' => 'percentage',
            'is_active' => 1,
        ])->assertStatus(302);

        $this->assertDatabaseHas('charges', ['name' => 'Service Fee']);
    }

    public function test_store_charge_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/charges', ['name' => ''])
            ->assertStatus(422);
    }

    public function test_store_charge_duplicate(): void
    {
        Charge::create([
            'name' => 'Duplicate', 'charge_type' => 'service',
            'rate_value' => 10, 'rate_type' => 'fixed', 'is_active' => 1,
        ]);

        $this->actingAs($this->admin)->postJson('/charges', [
            'name' => 'Duplicate', 'charge_type' => 'service',
            'rate_value' => 10, 'rate_type' => 'fixed', 'is_active' => 1,
        ])->assertStatus(422);
    }

    public function test_update_charge(): void
    {
        $charge = Charge::create([
            'name' => 'Test Charge', 'charge_type' => 'service',
            'rate_value' => 10, 'rate_type' => 'fixed', 'is_active' => 1,
        ]);

        $this->actingAs($this->admin)->put("/charges/{$charge->id}", [
            'name' => 'Updated Charge', 'charge_type' => 'service',
            'rate_value' => 20, 'rate_type' => 'percentage',
        ])->assertStatus(302);
    }

    public function test_delete_charge(): void
    {
        $charge = Charge::create([
            'name' => 'Delete Me', 'charge_type' => 'service',
            'rate_value' => 10, 'rate_type' => 'fixed', 'is_active' => 1,
        ]);

        $this->actingAs($this->admin)->delete("/charges/{$charge->id}")->assertStatus(302);
    }

    public function test_get_active_charges(): void
    {
        $this->actingAs($this->admin)->get('/charges/active')->assertStatus(200);
    }

    public function test_get_default_charges(): void
    {
        $this->actingAs($this->admin)->get('/charges/default')->assertStatus(200);
    }
}

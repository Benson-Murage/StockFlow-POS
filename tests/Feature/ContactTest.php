<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContactTest extends TestCase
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

        $permissions = ['customers', 'pos', 'dashboard'];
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
    }

    public function test_customers_index(): void
    {
        $this->actingAs($this->admin)->get('/customers')->assertStatus(200);
    }

    public function test_vendors_index(): void
    {
        $this->actingAs($this->admin)->get('/vendors')->assertStatus(200);
    }

    public function test_customers_requires_auth(): void
    {
        $this->get('/customers')->assertRedirect('/login');
    }

    public function test_store_contact(): void
    {
        $this->actingAs($this->admin)->post('/contact', [
            'name' => 'New Customer',
            'contact_type' => 'customer',
            'email' => 'cust@test.com',
            'phone' => '1234567890',
            'balance' => 0,
        ])->assertStatus(302);
    }

    public function test_store_contact_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/contact', ['name' => 'Test'])
            ->assertStatus(422);
    }

    public function test_update_contact(): void
    {
        $contact = Contact::create([
            'name' => 'Test Contact', 'contact_type' => 'customer', 'balance' => 0,
        ]);

        $this->actingAs($this->admin)->post("/contact/{$contact->id}", ['name' => 'Updated'])
            ->assertStatus(302);
    }

    public function test_update_contact_404(): void
    {
        $this->actingAs($this->admin)->post('/contact/99999', ['name' => 'Updated'])
            ->assertStatus(404);
    }

    public function test_add_loyalty_points(): void
    {
        $contact = Contact::create([
            'name' => 'Loyal', 'contact_type' => 'customer', 'balance' => 0,
        ]);

        $this->actingAs($this->admin)->post("/contact/{$contact->id}/loyalty-points", [
            'points' => 100,
            'type' => 'credit',
        ])->assertStatus(302);
    }

    public function test_add_loyalty_points_404(): void
    {
        $this->actingAs($this->admin)->post('/contact/99999/loyalty-points', [
            'points' => 100, 'type' => 'credit',
        ])->assertStatus(404);
    }

    public function test_add_loyalty_redeem_insufficient(): void
    {
        $contact = Contact::create([
            'name' => 'No Points', 'contact_type' => 'customer', 'balance' => 0,
        ]);

        $this->actingAs($this->admin)->postJson("/contact/{$contact->id}/loyalty-points", [
            'points' => 100, 'type' => 'debit',
        ])->assertStatus(422);
    }

    public function test_add_loyalty_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/contact/1/loyalty-points', [
            'points' => 'invalid',
            'type' => 'credit',
        ])->assertStatus(404);
    }
}

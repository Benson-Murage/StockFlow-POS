<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        Permission::firstOrCreate(['name' => 'stores']);
        Permission::firstOrCreate(['name' => 'pos']);
        Permission::firstOrCreate(['name' => 'dashboard']);

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions(['stores', 'pos', 'dashboard']);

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

    public function test_stores_index(): void
    {
        $this->actingAs($this->admin)->get('/stores')->assertStatus(200);
    }

    public function test_stores_requires_auth(): void
    {
        $this->get('/stores')->assertRedirect('/login');
    }

    public function test_unauthorized_user_cannot_access_stores(): void
    {
        $user = User::create([
            'name' => 'No Perms', 'email' => 'no@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'no',
            'user_role' => 'cashier', 'store_id' => 1, 'is_active' => 1,
        ]);
        Role::firstOrCreate(['name' => 'no-perms']);
        $user->assignRole('no-perms');

        $this->actingAs($user)->get('/stores')->assertStatus(403);
    }

    public function test_store_create(): void
    {
        $this->actingAs($this->admin)->post('/store', [
            'name' => 'New Store', 'address' => '456 New St',
            'contact_number' => '5555555555', 'sale_prefix' => 'NS',
            'current_sale_number' => 0,
        ])->assertStatus(302);

        $this->assertDatabaseHas('stores', ['name' => 'New Store']);
    }

    public function test_store_create_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/store', ['name' => ''])
            ->assertStatus(422);
    }

    public function test_store_update(): void
    {
        $store = Store::create([
            'name' => 'Old Store', 'address' => '123 Old St',
            'contact_number' => '1234567890', 'sale_prefix' => 'OS',
            'current_sale_number' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post("/store/{$store->id}", [
                'name' => 'Updated Store', 'address' => '123 Old St',
                'contact_number' => '1234567890', 'sale_prefix' => 'OS',
                'current_sale_number' => 0,
            ])->assertStatus(302);
    }

    public function test_store_update_validation(): void
    {
        $store = Store::create([
            'name' => 'Old Store', 'address' => '123 Old St',
            'contact_number' => '1234567890', 'sale_prefix' => 'OS',
            'current_sale_number' => 0,
        ]);

        $this->actingAs($this->admin)
            ->postJson("/store/{$store->id}", ['name' => ''])
            ->assertStatus(422);
    }

    public function test_change_selected_store(): void
    {
        $store = Store::create([
            'name' => 'Second Store', 'address' => '456 Sec St',
            'contact_number' => '5555555555', 'sale_prefix' => 'SS',
            'current_sale_number' => 0,
        ]);

        $this->actingAs($this->admin)
            ->post('/change-store', ['store_id' => $store->id])
            ->assertStatus(200);
    }

    public function test_change_store_404(): void
    {
        $this->actingAs($this->admin)->post('/change-store', ['store_id' => 99999])
            ->assertStatus(302);
    }

    public function test_admin_cannot_delete_selected_store(): void
    {
        $this->actingAs($this->admin)
            ->post("/store/{$this->admin->store_id}/delete")
            ->assertStatus(302);
    }

    public function test_store_delete_404(): void
    {
        $this->actingAs($this->admin)->post('/store/99999/delete')->assertStatus(404);
    }
}

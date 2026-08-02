<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserTest extends TestCase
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

        Permission::firstOrCreate(['name' => 'users']);
        Permission::firstOrCreate(['name' => 'pos']);
        Permission::firstOrCreate(['name' => 'dashboard']);

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions(['users', 'pos', 'dashboard']);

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

    public function test_users_index(): void
    {
        $this->actingAs($this->admin)->get('/users')->assertStatus(200);
    }

    public function test_users_requires_auth(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_admin_cannot_view_role_definitions(): void
    {
        $this->actingAs($this->admin)->get('/user/role')->assertForbidden();
    }

    public function test_admin_cannot_create_role_definitions(): void
    {
        $this->actingAs($this->admin)->post('/user/role', [
            'user_role' => 'New Role',
            'permissions' => ['pos'],
        ])->assertForbidden();
    }

    public function test_admin_cannot_submit_invalid_role_definition(): void
    {
        $this->actingAs($this->admin)->post('/user/role', ['user_role' => 'admin'])
            ->assertForbidden();
    }

    public function test_admin_cannot_update_role_definition(): void
    {
        $this->actingAs($this->admin)
            ->post("/user/{$this->admin->id}/role", [
                'user_role' => 'admin',
                'permissions' => ['pos'],
            ])->assertForbidden();
    }

    public function test_admin_cannot_probe_role_definition_ids(): void
    {
        $this->actingAs($this->admin)
            ->post('/user/99999/role', ['user_role' => 'admin', 'permissions' => ['pos']])
            ->assertForbidden();
    }

    public function test_store_user(): void
    {
        $this->actingAs($this->admin)->post('/user', [
            'name' => 'New User', 'email' => 'newuser@test.com',
            'password' => 'SecurePass123!xyz', 'user_name' => 'newuser',
            'user_role' => 'admin', 'store_id' => $this->store->id,
        ])->assertStatus(302);
    }

    public function test_store_user_validation_email(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/user', ['name' => 'Test', 'email' => 'not-an-email'])
            ->assertStatus(422);
    }

    public function test_store_user_validation_password(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/user', ['name' => 'Test', 'email' => 't@test.com', 'password' => 'weak'])
            ->assertStatus(422);
    }

    public function test_store_user_duplicate_email(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/user', ['name' => 'Dup', 'email' => 'admin@test.com',
                'password' => 'SecurePass123!xyz', 'user_name' => 'dup', 'user_role' => 'admin'])
            ->assertStatus(422);
    }

    public function test_update_user(): void
    {
        $user = User::create([
            'name' => 'Test User', 'email' => 'test@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'testuser',
            'user_role' => 'admin', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);
        $user->assignRole('admin');

        $this->actingAs($this->admin)
            ->post("/user/{$user->id}", [
                'name' => 'Updated', 'email' => 'test@test.com',
                'user_name' => 'testuser',
                'user_role' => 'admin', 'store_id' => $this->store->id,
            ])->assertStatus(302);
    }

    public function test_update_user_validation(): void
    {
        $user = User::create([
            'name' => 'Test', 'email' => 'test2@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'test2',
            'user_role' => 'admin', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);

        $this->actingAs($this->admin)
            ->postJson("/user/{$user->id}", ['name' => '', 'email' => 'invalid'])
            ->assertStatus(422);
    }

    public function test_deactivate_user(): void
    {
        $user = User::create([
            'name' => 'Deactivate', 'email' => 'deact@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'deact',
            'user_role' => 'admin', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);
        $user->assignRole('admin');

        $this->actingAs($this->admin)
            ->post("/users/{$user->id}/deactivate")->assertStatus(200);
    }

    public function test_cannot_deactivate_self(): void
    {
        $this->actingAs($this->admin)
            ->post("/users/{$this->admin->id}/deactivate")->assertStatus(403);
    }

    public function test_deactivate_user_404(): void
    {
        $this->actingAs($this->admin)
            ->post('/users/99999/deactivate')->assertStatus(404);
    }
}

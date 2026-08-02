<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthTest extends TestCase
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

        $permissions = ['dashboard'];
        foreach ($permissions as $permission) {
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
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions($permissions);

        session(['store_id' => $this->store->id]);
    }

    public function test_guest_can_view_login_page(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ])->assertStatus(302)->assertRedirect();
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'wrong-password',
        ])->assertStatus(302)->assertSessionHasErrors('email');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $this->actingAs($this->admin)
            ->post('/logout')->assertStatus(302)->assertRedirect('/');
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertStatus(200);
    }

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertStatus(302)->assertRedirect('/login');
    }
}

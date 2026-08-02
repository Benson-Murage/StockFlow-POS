<?php

namespace Tests\Feature\Auth;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        $permissions = ['pos', 'dashboard', 'sales', 'products', 'customers', 'vendors',
            'inventory', 'collections', 'expenses', 'charges', 'quotations', 'sold-items',
            'purchases', 'payments', 'reports', 'reloads', 'cheques', 'settings', 'stores',
            'users', 'media'];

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
    }

    protected function makeUser(string $email = 'test@test.com'): User
    {
        $user = User::create([
            'name' => 'Test User', 'email' => $email,
            'password' => Hash::make('SecurePass123!'), 'user_name' => 'testuser',
            'user_role' => 'admin', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);
        $user->assignRole('admin');
        return $user;
    }

    public function test_login_page(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    public function test_login_with_valid_credentials(): void
    {
        $this->makeUser();

        $this->post('/login', [
            'email' => 'test@test.com', 'password' => 'SecurePass123!',
        ])->assertRedirect('/dashboard');
    }

    public function test_login_with_wrong_password(): void
    {
        $this->makeUser();

        $this->post('/login', [
            'email' => 'test@test.com', 'password' => 'WrongPassword',
        ])->assertSessionHasErrors();
    }

    public function test_login_with_nonexistent_email(): void
    {
        $this->post('/login', [
            'email' => 'nonexistent@test.com', 'password' => 'password',
        ])->assertSessionHasErrors();
    }

    public function test_login_validation(): void
    {
        $this->post('/login', [])->assertSessionHasErrors();
    }

    public function test_logout(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
    }

    public function test_guest_middleware_redirects(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_redirect_if_authenticated(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get('/login')->assertRedirect('/dashboard');
    }
}

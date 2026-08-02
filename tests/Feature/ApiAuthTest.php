<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);

        $this->store = Store::create([
            'name' => 'Test Store', 'address' => '123 Test St',
            'contact_number' => '1234567890', 'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        User::create([
            'name' => 'Test User', 'email' => 'test@test.com',
            'password' => Hash::make('SecurePass123!'), 'user_name' => 'testuser',
            'user_role' => 'admin', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);
    }

    public function test_api_login_success(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'test@test.com',
            'password' => 'SecurePass123!',
        ])->assertStatus(200);
    }

    public function test_api_login_wrong_password(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'test@test.com',
            'password' => 'WrongPassword',
        ])->assertStatus(422);
    }

    public function test_api_login_nonexistent_user(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'nouser@test.com',
            'password' => 'password',
        ])->assertStatus(422);
    }

    public function test_api_login_validation(): void
    {
        $this->postJson('/api/auth/login', [])->assertStatus(422);
    }

    public function test_api_login_inactive_user(): void
    {
        $user = User::create([
            'name' => 'Inactive', 'email' => 'inactive@test.com',
            'password' => Hash::make('SecurePass123!'), 'user_name' => 'inactive',
            'user_role' => 'admin', 'store_id' => $this->store->id, 'is_active' => 0,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'inactive@test.com',
            'password' => 'SecurePass123!',
        ])->assertStatus(422);
    }

    public function test_api_metrics(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin', 'email' => 'super@test.com',
            'password' => Hash::make('SecurePass123!'), 'user_name' => 'super',
            'user_role' => 'super-admin', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);
        $superAdmin->assignRole('super-admin');

        $response = $this->postJson('/api/auth/login', [
            'email' => 'super@test.com', 'password' => 'SecurePass123!',
        ]);

        $response->assertStatus(200);
        $token = $response->json('token');

        $this->getJson('/api/metrics', [
            'Authorization' => 'Bearer ' . $token,
        ])->assertStatus(200);
    }
}

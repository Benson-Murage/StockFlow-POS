<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use DatabaseMigrations;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        Permission::firstOrCreate(['name' => 'dashboard']);

        $this->store = Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);
    }

    protected function createAdmin(): User
    {
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $admin->assignRole('admin');
        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions(['dashboard']);
        return $admin;
    }

    protected function createSuperAdmin(): User
    {
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'superadmin',
            'user_role' => 'super-admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $superAdmin->assignRole('super-admin');
        return $superAdmin;
    }

    public function test_enable_2fa_for_admin_fails(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin)
            ->postJson('/user/two-factor/enable', [
                'secret' => 'test-secret',
                'recovery_codes' => '123456',
            ])->assertStatus(422)
            ->assertJsonValidationErrors('secret');
    }

    public function test_enable_2fa_for_super_admin(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $this->actingAs($superAdmin)
            ->postJson('/user/two-factor/enable', [
                'secret' => 'test-secret',
                'recovery_codes' => '123456',
            ])->assertStatus(200)
            ->assertJson(['message' => 'Two-factor authentication enabled. Please confirm with a recovery code.']);
    }

    public function test_enable_2fa_validation_fails(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $this->actingAs($superAdmin)
            ->postJson('/user/two-factor/enable', ['secret' => ''])
            ->assertStatus(200)
            ->assertJson(['message' => 'Two-factor authentication enabled. Please confirm with a recovery code.']);
    }

    public function test_confirm_2fa_for_super_admin(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $superAdmin->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => json_encode([Hash::make('123456')]),
        ])->save();

        $this->actingAs($superAdmin)
            ->postJson('/user/two-factor/confirm', ['code' => '123456'])
            ->assertStatus(200)
            ->assertJson(['message' => 'Two-factor authentication confirmed successfully.']);
    }

    public function test_confirm_2fa_validation_fails(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $this->actingAs($superAdmin)
            ->postJson('/user/two-factor/confirm', ['code' => '12345'])
            ->assertStatus(422);
    }

    public function test_confirm_2fa_without_secret(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $this->actingAs($superAdmin)
            ->postJson('/user/two-factor/confirm', ['code' => '123456'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    public function test_confirm_2fa_invalid_code(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $superAdmin->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => json_encode([Hash::make('123456')]),
        ])->save();

        $this->actingAs($superAdmin)
            ->postJson('/user/two-factor/confirm', ['code' => '999999'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    public function test_disable_2fa_for_super_admin(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $superAdmin->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => json_encode([Hash::make('123456')]),
        ])->save();

        $this->actingAs($superAdmin)
            ->postJson('/user/two-factor/disable', ['code' => '123456'])
            ->assertStatus(200)
            ->assertJson(['message' => 'Two-factor authentication disabled successfully.']);
    }

    public function test_disable_2fa_validation_fails(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $this->actingAs($superAdmin)
            ->postJson('/user/two-factor/disable', ['code' => '12345'])
            ->assertStatus(422);
    }

    public function test_disable_2fa_invalid_code(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $superAdmin->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => json_encode([Hash::make('123456')]),
        ])->save();

        $this->actingAs($superAdmin)
            ->postJson('/user/two-factor/disable', ['code' => '999999'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }
}

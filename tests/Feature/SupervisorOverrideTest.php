<?php

namespace Tests\Feature;

use App\Models\PermissionRequest;
use App\Models\Store;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SupervisorOverrideTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;
    private User $superAdmin;
    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'cashier']);
        Permission::firstOrCreate(['name' => 'sales']);

        $this->store = Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'superadmin',
            'user_role' => 'super-admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->superAdmin->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->superAdmin->assignRole('super-admin');

        $this->cashier = User::create([
            'name' => 'Cashier',
            'email' => 'cashier@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'cashier',
            'user_role' => 'cashier',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->cashier->assignRole('cashier');
    }

    public function test_supervisor_override_requires_super_admin(): void
    {
        $this->actingAs($this->cashier)
            ->postJson('/api/supervisor/authorize', [
                'permission_name' => 'sales',
                'code' => '123456',
                'admin_identifier' => 'cashier@test.com',
            ])->assertStatus(403)
            ->assertJson(['message' => 'Invalid supervisor credentials.']);
    }

    public function test_supervisor_override_requires_2fa_enabled(): void
    {
        $adminWithout2FA = User::create([
            'name' => 'Admin No 2FA',
            'email' => 'adminno2fa@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'adminno2fa',
            'user_role' => 'super-admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $adminWithout2FA->assignRole('super-admin');

        $this->actingAs($this->cashier)
            ->postJson('/api/supervisor/authorize', [
                'permission_name' => 'sales',
                'code' => '123456',
                'admin_identifier' => 'adminno2fa@test.com',
            ])->assertStatus(403)
            ->assertJson(['message' => 'Supervisor does not have 2FA enabled.']);
    }

    public function test_supervisor_override_grants_temporary_permission(): void
    {
        $secret = 'test-secret';
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret));
        $bits = '';
        foreach (str_split($secret) as $char) {
            $position = strpos($alphabet, $char);
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }
        $output = '';
        foreach (str_split(substr($bits, 0, intdiv(strlen($bits), 8) * 8), 8) as $chunk) {
            $output .= chr(bindec($chunk));
        }
        $counter = intdiv(time(), 30);
        $hash = hash_hmac('sha1', pack('N*', 0, $counter), $output, true);
        $offset = ord($hash[19]) & 15;
        $value = ((ord($hash[$offset]) & 127) << 24) | (ord($hash[$offset + 1]) << 16) | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);
        $validCode = str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);

        $this->actingAs($this->cashier)
            ->postJson('/api/supervisor/authorize', [
                'permission_name' => 'sales',
                'code' => $validCode,
                'duration_minutes' => 30,
                'admin_identifier' => 'superadmin@test.com',
            ])->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('permission_requests', [
            'user_id' => $this->cashier->id,
            'approved_by' => $this->superAdmin->id,
            'permission_name' => 'sales',
            'status' => 'approved',
        ]);
    }
}

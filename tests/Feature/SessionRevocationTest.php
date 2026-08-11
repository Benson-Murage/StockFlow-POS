<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SessionRevocationTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);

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
        $this->superAdmin->assignRole('super-admin');
    }

    public function test_admin_can_revoke_all_sessions(): void
    {
        $this->actingAs($this->superAdmin)
            ->post('/profile/revoke-sessions', [
                'password' => 'SecurePass123!',
            ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($this->superAdmin->fresh()->session_revoked_at);
    }

    public function test_revoked_session_cannot_access_protected_routes(): void
    {
        $this->superAdmin->update(['session_revoked_at' => now()->subMinute()]);
        $this->superAdmin->refresh();

        $this->actingAs($this->superAdmin)
            ->get('/dashboard')
            ->assertRedirect('/login');
    }

    public function test_active_session_can_access_protected_routes(): void
    {
        $this->actingAs($this->superAdmin)
            ->get('/dashboard')
            ->assertOk();
    }
}

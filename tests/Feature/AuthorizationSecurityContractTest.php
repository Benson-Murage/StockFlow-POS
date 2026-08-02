<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorizationSecurityContractTest extends TestCase
{
    use RefreshDatabase;

    private Store $storeA;
    private Store $storeB;
    private User $admin;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super-admin', 'admin', 'manager', 'cashier', 'employee'] as $name) {
            Role::create(['name' => $name]);
        }
        foreach (['users', 'dashboard', 'pos'] as $name) {
            Permission::create(['name' => $name]);
        }
        Role::findByName('admin')->givePermissionTo(['users', 'dashboard', 'pos']);
        Role::findByName('cashier')->givePermissionTo(['dashboard', 'pos']);

        $this->storeA = Store::factory()->create();
        $this->storeB = Store::factory()->create();
        $this->admin = $this->user('admin@example.test', 'admin', $this->storeA);
        $this->superAdmin = $this->user('super@example.test', 'super-admin', $this->storeA);
    }

    public function test_guest_is_redirected_and_cashier_is_forbidden_from_user_management(): void
    {
        $cashier = $this->user('cashier@example.test', 'cashier', $this->storeA);

        $this->get('/users')->assertRedirect('/login');
        $this->actingAs($cashier)->get('/users')->assertForbidden();
    }

    public function test_mutable_role_column_cannot_grant_super_admin_access(): void
    {
        $forged = $this->user('forged@example.test', 'cashier', $this->storeA);
        $forged->update(['user_role' => 'super-admin']);

        $this->actingAs($forged)->get('/clear-cache')->assertForbidden();
    }

    public function test_admin_cannot_create_a_super_admin_account(): void
    {
        $this->actingAs($this->admin)->post('/user', $this->userPayload('new-super@example.test', 'super-admin', $this->storeB->id))
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'new-super@example.test']);
    }

    public function test_admin_cannot_change_role_definitions_or_modify_another_store_user(): void
    {
        $otherStoreCashier = $this->user('other@example.test', 'cashier', $this->storeB);

        $this->actingAs($this->admin)->post('/user/role', [
            'user_role' => 'escalated-role',
            'permissions' => ['users'],
        ])->assertForbidden();

        $this->actingAs($this->admin)->post('/user/'.$otherStoreCashier->id, $this->userPayload(
            $otherStoreCashier->email,
            'manager',
            $this->storeA->id,
            $otherStoreCashier->user_name,
        ))->assertForbidden();

        $this->assertFalse($otherStoreCashier->fresh()->hasRole('manager'));
    }

    public function test_super_admin_can_manage_role_definitions_and_users_in_any_store(): void
    {
        $this->actingAs($this->superAdmin)->post('/user/role', [
            'user_role' => 'auditor',
            'permissions' => ['dashboard'],
        ])->assertRedirect('/user/role');

        $this->actingAs($this->superAdmin)->post('/user', $this->userPayload('branch@example.test', 'manager', $this->storeB->id))
            ->assertRedirect('/users');

        $user = User::where('email', 'branch@example.test')->firstOrFail();
        $this->assertSame($this->storeB->id, $user->store_id);
        $this->assertTrue($user->hasRole('manager'));
    }

    public function test_unknown_required_permission_is_denied_without_a_server_error(): void
    {
        $cashier = $this->user('limited@example.test', 'cashier', $this->storeA);
        Route::middleware(['auth', 'permission:not-configured'])->get('/authorization-test/missing-permission', fn () => 'unreachable');

        $this->actingAs($cashier)->get('/authorization-test/missing-permission')->assertForbidden();
    }

    private function user(string $email, string $role, Store $store): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'user_name' => str($email)->before('@'),
            'user_role' => $role,
            'store_id' => $store->id,
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function userPayload(string $email, string $role, int $storeId, ?string $username = null): array
    {
        return [
            'name' => 'Managed User',
            'email' => $email,
            'user_name' => $username ?: (string) str($email)->before('@'),
            'password' => 'SecurePassword123!',
            'user_role' => $role,
            'store_id' => $storeId,
        ];
    }
}

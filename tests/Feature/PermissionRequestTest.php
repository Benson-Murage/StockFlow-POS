<?php

namespace Tests\Feature;

use App\Models\PermissionRequest;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissionRequestTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;
    private User $admin;
    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'cashier']);
        Permission::firstOrCreate(['name' => 'sales']);
        Permission::firstOrCreate(['name' => 'products']);

        $this->store = Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'super-admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->admin->assignRole('super-admin');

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

    public function test_cashier_can_request_permission(): void
    {
        $this->actingAs($this->cashier)
            ->post('/permission-requests', [
                'permission_name' => 'sales',
                'reason' => 'Need to process sales',
                'duration_minutes' => 60,
            ])->assertRedirect();

        $this->assertDatabaseHas('permission_requests', [
            'user_id' => $this->cashier->id,
            'permission_name' => 'sales',
            'status' => 'pending',
        ]);
    }

    public function test_admin_can_approve_permission_request(): void
    {
        $request = PermissionRequest::create([
            'user_id' => $this->cashier->id,
            'permission_name' => 'sales',
            'reason' => 'Need sales access',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post("/permission-requests/{$request->id}/approve", [
                'admin_note' => 'Approved for 1 hour',
                'duration_minutes' => 60,
            ])->assertRedirect();

        $this->assertDatabaseHas('permission_requests', [
            'id' => $request->id,
            'status' => 'approved',
            'approved_by' => $this->admin->id,
        ]);
    }

    public function test_admin_can_reject_permission_request(): void
    {
        $request = PermissionRequest::create([
            'user_id' => $this->cashier->id,
            'permission_name' => 'sales',
            'reason' => 'Need sales access',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin)
            ->post("/permission-requests/{$request->id}/reject", [
                'admin_note' => 'Not needed',
            ])->assertRedirect();

        $this->assertDatabaseHas('permission_requests', [
            'id' => $request->id,
            'status' => 'rejected',
            'approved_by' => $this->admin->id,
        ]);
    }

    public function test_permission_request_auto_expires(): void
    {
        $request = PermissionRequest::create([
            'user_id' => $this->cashier->id,
            'permission_name' => 'sales',
            'reason' => 'Need sales access',
            'status' => 'approved',
            'expires_at' => now()->subMinute(),
        ]);

        $this->artisan('permissions:expire');

        $this->assertDatabaseHas('permission_requests', [
            'id' => $request->id,
            'status' => 'rejected',
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        $permissions = [
            'pos', 'products', 'inventory', 'sales', 'customers', 'vendors',
            'charges', 'collections', 'expenses', 'quotations', 'reloads',
            'cheques', 'sold-items', 'purchases', 'payments', 'stores',
            'employees', 'payroll', 'media', 'settings', 'users',
            'dashboard', 'reports', 'sale-templates', 'quantity', 'profile', 'audit',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => 1,
            'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

        $this->cashier = User::create([
            'name' => 'Cashier',
            'email' => 'cashier@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'cashier',
            'user_role' => 'cashier',
            'store_id' => 1,
            'is_active' => 1,
        ]);
        $this->cashier->assignRole('cashier');
        $cashierRole = Role::where('name', 'cashier')->first();
        $cashierRole->syncPermissions(['pos', 'sales', 'dashboard']);
    }

    public function test_admin_can_access_pos_page(): void
    {
        $this->actingAs($this->admin)
            ->get('/pos')
            ->assertStatus(200);
    }

    public function test_cashier_can_access_pos_page(): void
    {
        $this->actingAs($this->cashier)
            ->get('/pos')
            ->assertStatus(200);
    }

    public function test_unauthorized_user_cannot_access_settings(): void
    {
        $this->actingAs($this->cashier)
            ->get('/settings')
            ->assertStatus(403);
    }

    public function test_admin_can_access_settings(): void
    {
        $this->actingAs($this->admin)
            ->get('/settings')
            ->assertStatus(200);
    }

    public function test_unauthorized_user_cannot_delete_sale(): void
    {
        $sale = \App\Models\Sale::create([
            'store_id' => 1,
            'contact_id' => 1,
            'sale_date' => now()->toDateString(),
            'total_amount' => 100,
            'status' => 'completed',
            'payment_status' => 'completed',
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->cashier)
            ->delete("/sales/{$sale->id}")
            ->assertStatus(403);
    }

    public function test_admin_can_delete_sale(): void
    {
        $sale = \App\Models\Sale::create([
            'store_id' => 1,
            'contact_id' => 1,
            'sale_date' => now()->toDateString(),
            'total_amount' => 100,
            'status' => 'completed',
            'payment_status' => 'completed',
            'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->delete("/sales/{$sale->id}")
            ->assertStatus(200);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $this->get('/dashboard')
            ->assertRedirect('/login');
    }

    public function test_unauthenticated_user_is_redirected_to_login_on_pos(): void
    {
        $this->get('/pos')
            ->assertRedirect('/login');
    }
}

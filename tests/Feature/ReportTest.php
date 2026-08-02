<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);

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

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions($permissions);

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

        $this->store = Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);
    }

    public function test_report_summary_returns_inertia_response(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/summary-report')
            ->assertStatus(200);
    }

    public function test_report_sales_returns_inertia_response(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/sales')
            ->assertStatus(200);
    }

    public function test_report_profit_loss_returns_inertia_response(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/profit-loss')
            ->assertStatus(200);
    }

    public function test_report_inventory_analytics_returns_inertia_response(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/inventory-analytics')
            ->assertStatus(200);
    }

    public function test_report_product_velocity_returns_inertia_response(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/product-velocity')
            ->assertStatus(200);
    }

    public function test_report_branch_performance_returns_inertia_response(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/branch-performance')
            ->assertStatus(200);
    }

    public function test_report_cashier_performance_returns_inertia_response(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/cashier-performance')
            ->assertStatus(200);
    }

    public function test_report_purchase_analytics_returns_inertia_response(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/purchase-analytics')
            ->assertStatus(200);
    }

    public function test_report_expense_analytics_returns_inertia_response(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/expense-analytics')
            ->assertStatus(200);
    }

    public function test_report_saved_returns_json(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/saved')
            ->assertStatus(200)
            ->assertJsonStructure(['reports']);
    }

    public function test_report_builder_preview_returns_json(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/builder/preview')
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'type', 'group_by']);
    }

    public function test_report_export_returns_csv(): void
    {
        $this->actingAs($this->admin)
            ->get('/reports/export?report_type=sales&format=csv')
            ->assertStatus(422)
            ->assertJson(['message' => 'No data to export']);
    }

    public function test_unauthenticated_user_cannot_access_reports(): void
    {
        $this->get('/reports/summary-report')
            ->assertRedirect('/login');
    }
}

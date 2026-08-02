<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        $permissions = ['dashboard', 'pos', 'sales'];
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

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'admin',
            'user_role' => 'admin', 'store_id' => $this->store->id, 'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

        session(['store_id' => $this->store->id]);
    }

    public function test_dashboard_index(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertStatus(200);
    }

    public function test_dashboard_requires_auth(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_dashboard_summary(): void
    {
        $this->actingAs($this->admin)->post('/dashboard/summary')->assertStatus(200);
    }

    public function test_dashboard_summary_with_dates(): void
    {
        $this->actingAs($this->admin)->post('/dashboard/summary', [
            'start_date' => now()->subDays(30)->toDateString(),
            'end_date' => now()->toDateString(),
        ])->assertStatus(200);
    }

    public function test_dashboard_sold_items_summary(): void
    {
        $this->actingAs($this->admin)->post('/dashboard/sold-items-summary')->assertStatus(200);
    }

    public function test_dashboard_sold_items_summary_with_dates(): void
    {
        $this->actingAs($this->admin)->post('/dashboard/sold-items-summary', [
            'start_date' => now()->subDays(30)->toDateString(),
            'end_date' => now()->toDateString(),
        ])->assertStatus(200);
    }

    public function test_dashboard_widgets(): void
    {
        $this->actingAs($this->admin)->get('/dashboard/widgets')->assertStatus(200);
    }
}

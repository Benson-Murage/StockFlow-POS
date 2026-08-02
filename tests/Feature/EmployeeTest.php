<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Store $store;
    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        $permissions = ['employees', 'pos', 'dashboard'];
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

        Auth::login($this->admin);

        $this->employee = Employee::create([
            'name' => 'Test Employee', 'store_id' => $this->store->id,
            'contact_number' => '1234567890', 'address' => '123 Emp St',
            'joined_at' => now(), 'salary_frequency' => 'monthly', 'gender' => 'male',
            'salary' => 50000, 'role' => 'cashier', 'status' => 1,
            'balance' => 0, 'created_by' => $this->admin->id,
        ]);

        session(['store_id' => $this->store->id]);
    }

    public function test_employees_index(): void
    {
        $this->actingAs($this->admin)->get('/employees')->assertStatus(200);
    }

    public function test_store_employee(): void
    {
        $this->actingAs($this->admin)->post('/employee', [
            'name' => 'New Employee', 'email' => 'emp@test.com',
            'user_name' => 'emp', 'user_role' => 'admin',
            'store_id' => $this->store->id, 'is_active' => 1,
            'contact_number' => '1234567890',
            'address' => '123 Test St',
            'joined_at' => now()->toDateString(),
            'salary' => 50000,
            'salary_frequency' => 'monthly',
            'role' => 'cashier',
            'status' => 'Active',
            'gender' => 'Male',
        ])->assertStatus(200);
    }

    public function test_store_employee_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/employee', [])
            ->assertStatus(500);
    }

    public function test_update_employee(): void
    {
        $employee = Employee::create([
            'name' => 'Test Emp', 'contact_number' => '1234567890',
            'address' => '123 Test St', 'joined_at' => now(),
            'salary' => 50000, 'salary_frequency' => 'monthly',
            'role' => 'cashier', 'status' => 'Active', 'gender' => 'Male',
            'store_id' => $this->store->id, 'balance' => 0, 'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->post("/employee/{$employee->id}", [
            'name' => 'Updated',
            'contact_number' => '1234567890',
            'address' => '123 Test St',
            'joined_at' => now()->toDateString(),
            'salary' => 50000,
            'salary_frequency' => 'monthly',
            'role' => 'cashier',
            'status' => 'Active',
            'gender' => 'Male',
            'store_id' => $this->store->id,
        ])->assertStatus(200);
    }

    public function test_delete_employee(): void
    {
        $employee = Employee::create([
            'name' => 'Emp Del', 'contact_number' => '1234567890',
            'address' => '123 Test St', 'joined_at' => now(),
            'salary' => 50000, 'salary_frequency' => 'monthly',
            'role' => 'cashier', 'status' => 'Active', 'gender' => 'Male',
            'store_id' => $this->store->id, 'balance' => 0, 'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)->post("/employee/{$employee->id}/delete")->assertStatus(200);
    }

    public function test_employee_balance_log(): void
    {
        $this->actingAs($this->admin)->get('/employee-balance-log')->assertStatus(200);
    }
}

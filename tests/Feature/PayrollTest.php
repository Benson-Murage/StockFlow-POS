<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\SalaryRecord;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PayrollTest extends TestCase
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

        $permissions = ['employees', 'payroll', 'pos', 'dashboard'];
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

    public function test_payroll_index(): void
    {
        $this->actingAs($this->admin)->get('/payroll')->assertStatus(200);
    }

    public function test_payroll_requires_auth(): void
    {
        Auth::logout();
        $this->get('/payroll')->assertRedirect('/login');
    }

    public function test_store_salary_record(): void
    {
        $this->actingAs($this->admin)->post('/salary-records', [
            'employee_id' => $this->employee->id,
            'salary_date' => now()->toDateString(),
            'basic_salary' => 50000,
            'allowances' => 0,
            'deductions' => 0,
            'gross_salary' => 50000,
            'net_salary' => 50000,
            'salary_from' => 'Cash Drawer',
            'store_id' => $this->store->id,
            'adjusts_balance' => 0,
            'employee_name' => $this->employee->name,
        ])->assertStatus(200);
    }

    public function test_store_salary_record_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/salary-records', [])
            ->assertStatus(422);
    }

    public function test_store_adjustment(): void
    {
        Auth::login($this->admin);
        $record = SalaryRecord::create([
            'employee_id' => $this->employee->id,
            'salary_date' => now()->toDateString(),
            'basic_salary' => 50000,
            'allowances' => 0,
            'deductions' => 0,
            'gross_salary' => 50000,
            'net_salary' => 50000,
            'salary_from' => 'Cash Drawer',
            'store_id' => $this->store->id,
            'adjusts_balance' => 0,
        ]);

        $this->actingAs($this->admin)->post("/salary-records/{$record->id}/adjustments", [
            'type' => 'adjustment', 'amount' => 1000, 'reason' => 'Bonus',
        ])->assertStatus(200);
    }

    public function test_delete_salary_record(): void
    {
        Auth::login($this->admin);
        $record = SalaryRecord::create([
            'employee_id' => $this->employee->id,
            'salary_date' => now()->toDateString(),
            'basic_salary' => 50000,
            'allowances' => 0,
            'deductions' => 0,
            'gross_salary' => 50000,
            'net_salary' => 50000,
            'salary_from' => 'Bank Transfer',
            'store_id' => $this->store->id,
            'adjusts_balance' => 0,
        ]);

        $this->actingAs($this->admin)->post("/salary/{$record->id}/delete")->assertStatus(200);
    }

    public function test_delete_salary_404(): void
    {
        $this->actingAs($this->admin)->post('/salary/99999/delete')->assertStatus(404);
    }

    public function test_adjustments_index(): void
    {
        Auth::login($this->admin);
        $record = SalaryRecord::create([
            'employee_id' => $this->employee->id,
            'salary_date' => now()->toDateString(),
            'basic_salary' => 50000,
            'allowances' => 0,
            'deductions' => 0,
            'gross_salary' => 50000,
            'net_salary' => 50000,
            'salary_from' => 'Bank Transfer',
            'store_id' => $this->store->id,
            'adjusts_balance' => 0,
        ]);

        $this->actingAs($this->admin)
            ->get("/salary-records/{$record->id}/adjustments")->assertStatus(200);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExpensesTest extends TestCase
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

        $permissions = ['expenses', 'pos', 'settings', 'dashboard'];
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

    public function test_expenses_index(): void
    {
        $this->actingAs($this->admin)->get('/expenses')->assertStatus(200);
    }

    public function test_expenses_requires_auth(): void
    {
        $this->get('/expenses')->assertRedirect('/login');
    }

    public function test_store_expense(): void
    {
        $this->actingAs($this->admin)->post('/expense', [
            'description' => 'Office Supplies',
            'amount' => 500,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'Cash',
            'source' => 'drawer',
            'store_id' => $this->store->id,
        ])->assertStatus(200);
    }

    public function test_delete_expense(): void
    {
        Auth::login($this->admin);
        $expense = Expense::create([
            'description' => 'Delete Me', 'amount' => 100,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'Cash', 'source' => 'cash',
            'store_id' => $this->store->id,
        ]);

        $this->actingAs($this->admin)->post("/expense/{$expense->id}/delete")->assertStatus(200);
    }

    public function test_cash_log_for_drawer_source(): void
    {
        $this->actingAs($this->admin)->postJson('/expense', [
            'description' => 'Cash Expense',
            'amount' => 200,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'Cash',
            'source' => 'drawer',
            'store_id' => $this->store->id,
        ])->assertStatus(200);
    }
}

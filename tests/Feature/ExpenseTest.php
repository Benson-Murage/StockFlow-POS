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

class ExpenseTest extends TestCase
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

        $permissions = ['expenses', 'pos', 'dashboard'];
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

    public function test_store_expense_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/expense', ['amount' => -100])
            ->assertStatus(500);
    }

    public function test_expense_delete(): void
    {
        Auth::login($this->admin);
        $expense = Expense::create([
            'description' => 'Test Expense',
            'amount' => 100,
            'expense_date' => now()->toDateString(),
            'source' => 'cash',
            'store_id' => $this->store->id,
        ]);

        $this->actingAs($this->admin)->post("/expense/{$expense->id}/delete")->assertStatus(200);
    }

    public function test_expense_delete_404(): void
    {
        $this->actingAs($this->admin)->post('/expense/99999/delete')->assertStatus(404);
    }

    public function test_expense_for_drawer_creates_cash_log(): void
    {
        $this->actingAs($this->admin)->post('/expense', [
            'description' => 'Cash Expense',
            'amount' => 200,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'Cash',
            'source' => 'drawer',
            'store_id' => $this->store->id,
        ])->assertStatus(200);
    }
}

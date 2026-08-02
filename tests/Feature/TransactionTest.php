<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TransactionTest extends TestCase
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

        $permissions = ['transactions', 'payments', 'pos', 'dashboard'];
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

        $this->customer = Contact::create([
            'name' => 'Test Customer', 'contact_type' => 'customer', 'balance' => 0,
        ]);

        session(['store_id' => $this->store->id]);
    }

    public function test_payments_view(): void
    {
        $this->actingAs($this->admin)->get('/payments/sale')->assertStatus(200);
    }

    public function test_customer_transaction_store(): void
    {
        $this->actingAs($this->admin)->post('/customer-transaction', [
            'amount' => 100,
            'payment_method' => 'Cash',
            'transaction_date' => now()->toDateString(),
            'note' => 'Test payment',
            'contact_id' => $this->customer->id,
            'store_id' => $this->store->id,
        ])->assertStatus(200);
    }

    public function test_vendor_transaction_store(): void
    {
        $this->actingAs($this->admin)->post('/vendor-transaction', [
            'amount' => 100,
            'payment_method' => 'Cash',
            'transaction_date' => now()->toDateString(),
            'note' => 'Test payment',
            'contact_id' => $this->customer->id,
            'store_id' => $this->store->id,
        ])->assertStatus(200);
    }

    public function test_find_payments(): void
    {
        $this->actingAs($this->admin)->post('/getpayments/sale', [
            'transaction_id' => 1,
        ])->assertStatus(200);
    }

    public function test_delete_payment(): void
    {
        $this->actingAs($this->admin)->post('/delete-payment/sale', [
            'transaction_id' => 1,
        ])->assertStatus(400);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Cheque;
use App\Models\Contact;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChequeTest extends TestCase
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

        $permissions = ['cheques', 'pos', 'dashboard'];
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

        $this->vendor = Contact::create([
            'name' => 'Test Vendor', 'contact_type' => 'vendor', 'balance' => 0,
        ]);

        Setting::create([
            'meta_key' => 'misc_settings',
            'meta_value' => json_encode(['cheque_alert' => 3]),
        ]);

        session(['store_id' => $this->store->id]);
    }

    public function test_cheques_index(): void
    {
        $this->actingAs($this->admin)->get('/cheques')->assertStatus(200);
    }

    public function test_store_cheque(): void
    {
        $this->actingAs($this->admin)->post('/cheques/store', [
            'cheque_number' => 'CHQ-001',
            'cheque_date' => now()->toDateString(),
            'name' => 'Test Cheque',
            'amount' => 1000,
            'bank' => 'Test Bank',
            'status' => 'pending',
            'remark' => 'Test remark',
            'direction' => 'received',
            'store_id' => $this->store->id,
            'issued_date' => now()->toDateString(),
        ])->assertStatus(201);
    }

    public function test_store_cheque_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/cheques/store', [])
            ->assertStatus(422);
    }

    public function test_update_cheque(): void
    {
        $cheque = Cheque::create([
            'cheque_number' => 'CHQ-002',
            'cheque_date' => now()->toDateString(),
            'name' => 'Test Cheque',
            'amount' => 500,
            'bank' => 'Test Bank',
            'status' => 'pending',
            'remark' => 'Test',
            'direction' => 'received',
            'store_id' => $this->store->id,
            'issued_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->admin)->post("/cheques/{$cheque->id}/update", [
            'cheque_number' => 'CHQ-002-Updated',
            'cheque_date' => now()->toDateString(),
            'name' => 'Updated Cheque',
            'amount' => 600,
            'bank' => 'Test Bank',
            'status' => 'pending',
            'remark' => 'Updated',
            'direction' => 'received',
            'store_id' => $this->store->id,
            'issued_date' => now()->toDateString(),
        ])->assertStatus(200);
    }

    public function test_delete_cheque(): void
    {
        $cheque = Cheque::create([
            'cheque_number' => 'CHQ-003',
            'contact_id' => $this->vendor->id,
            'amount' => 500,
            'date' => now()->toDateString(),
            'is_received' => 1,
            'store_id' => $this->store->id,
        ]);

        $this->actingAs($this->admin)->post("/cheques/{$cheque->id}/destroy")->assertStatus(200);
    }

    public function test_delete_cheque_404(): void
    {
        $this->actingAs($this->admin)->post('/cheques/99999/destroy')->assertStatus(404);
    }
}

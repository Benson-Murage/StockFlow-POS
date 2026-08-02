<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        Permission::firstOrCreate(['name' => 'settings']);
        Permission::firstOrCreate(['name' => 'pos']);
        Permission::firstOrCreate(['name' => 'dashboard']);

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions(['settings', 'pos', 'dashboard']);

        $store = Store::create([
            'name' => 'Test Store', 'address' => '123 Test St',
            'contact_number' => '1234567890', 'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'admin',
            'user_role' => 'admin', 'store_id' => $store->id, 'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');
    }

    public function test_settings_index(): void
    {
        $this->actingAs($this->admin)->get('/settings')->assertStatus(200);
    }

    public function test_settings_requires_auth(): void
    {
        $this->get('/settings')->assertRedirect('/login');
    }

    public function test_settings_requires_permission(): void
    {
        $user = User::create([
            'name' => 'Cashier', 'email' => 'cashier@test.com',
            'password' => bcrypt('SecurePass123!'), 'user_name' => 'cashier',
            'user_role' => 'cashier', 'store_id' => 1, 'is_active' => 1,
        ]);
        $user->assignRole('cashier');

        $this->actingAs($user)->get('/settings')->assertStatus(403);
    }

    public function test_settings_update(): void
    {
        $this->actingAs($this->admin)->post('/settings-update', [
            'company_name' => 'Updated Company',
            'company_address' => 'New Address',
        ])->assertStatus(200);
    }

    public function test_barcode_template(): void
    {
        $this->actingAs($this->admin)->get('/settings/barcode-template')->assertStatus(200);
    }

    public function test_save_barcode_template(): void
    {
        $this->actingAs($this->admin)->post('/api/barcode-template', [
            'template' => 'test-template',
        ])->assertStatus(200);
    }

    public function test_custom_css(): void
    {
        $this->actingAs($this->admin)->get('/settings/custom-css')->assertStatus(200);
    }

    public function test_update_custom_css(): void
    {
        $this->actingAs($this->admin)->post('/settings/custom-css', [
            'custom_css' => 'body { color: red; }',
        ])->assertStatus(200);
    }

    public function test_receipt_template(): void
    {
        $this->actingAs($this->admin)->get('/settings/receipt-template')->assertStatus(200);
    }

    public function test_quote_template(): void
    {
        $this->actingAs($this->admin)->get('/settings/quote-template')->assertStatus(200);
    }

    public function test_module_toggle(): void
    {
        $this->actingAs($this->admin)->post('/settings/module/toggle', [
            'module' => 'pos',
            'enabled' => true,
        ])->assertStatus(200);
    }

    public function test_workflow_automation(): void
    {
        $this->actingAs($this->admin)->get('/settings/workflow-automation')->assertStatus(200);
    }

    public function test_permission_builder(): void
    {
        $this->actingAs($this->admin)->get('/user/permission-builder')->assertStatus(200);
    }

    public function test_get_template(): void
    {
        $this->actingAs($this->admin)->post('/settings/get-template', [
            'template' => 'receipt',
        ])->assertStatus(200);
    }

    public function test_save_template(): void
    {
        $this->actingAs($this->admin)->post('/settings/save-template', [
            'template' => 'receipt',
            'content' => 'test',
        ])->assertStatus(200);
    }
}

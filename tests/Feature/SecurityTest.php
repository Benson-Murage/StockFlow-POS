<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use DatabaseMigrations;

    protected User $superAdmin;

    protected User $regularUser;

    protected Store $store;

    protected Product $product;

    protected Contact $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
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

        $superAdminRole = Role::where('name', 'super-admin')->first();
        $superAdminRole->syncPermissions(Permission::all());

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions($permissions);

        $cashierRole = Role::where('name', 'cashier')->first();
        $cashierRole->syncPermissions(['pos', 'dashboard']);

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'superadmin',
            'user_role' => 'super-admin',
            'store_id' => 1,
            'is_active' => 1,
        ]);
        $this->superAdmin->assignRole('super-admin');

        $this->regularUser = User::create([
            'name' => 'Regular User',
            'email' => 'user@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'regularuser',
            'user_role' => 'cashier',
            'store_id' => 1,
            'is_active' => 1,
        ]);

        $cashierRole = Role::where('name', 'cashier')->first();
        $cashierRole->syncPermissions(['pos', 'dashboard']);

        $this->store = Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $this->product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'unit' => 'pcs',
            'quantity' => 100,
            'is_stock_managed' => 1,
            'is_active' => 1,
            'product_type' => 'normal',
        ]);

        $this->customer = Contact::create([
            'name' => 'Test Customer',
            'email' => 'customer@test.com',
            'phone' => '1234567890',
            'type' => 'customer',
            'balance' => 0,
        ]);
    }

    public function test_installer_redirects_when_already_installed(): void
    {
        File::put(storage_path('installed'), date('Y-m-d H:i:s'));

        $this->get('/install')
            ->assertStatus(404);
    }

    public function test_backup_routes_require_superadmin(): void
    {
        $this->actingAs($this->regularUser)
            ->get('/api/backups')
            ->assertStatus(403);

        $this->actingAs($this->superAdmin)
            ->get('/api/backups')
            ->assertStatus(200);
    }

    public function test_receipt_routes_require_permission(): void
    {
        $sale = \App\Models\Sale::create([
            'store_id' => $this->store->id,
            'contact_id' => $this->customer->id,
            'sale_date' => now()->toDateString(),
            'total_amount' => 100,
            'status' => 'completed',
            'payment_status' => 'completed',
            'created_by' => $this->superAdmin->id,
        ]);

        $this->actingAs($this->regularUser)
            ->get("/receipt/{$sale->id}")
            ->assertStatus(403);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => 1,
            'is_active' => 1,
        ]);
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get("/receipt/{$sale->id}")
            ->assertStatus(200);
    }

    public function test_settings_routes_require_permission(): void
    {
        $this->actingAs($this->regularUser)
            ->get('/settings')
            ->assertStatus(403);

        $this->actingAs($this->superAdmin)
            ->get('/settings')
            ->assertStatus(200);
    }

    public function test_user_routes_require_permission(): void
    {
        $this->actingAs($this->regularUser)
            ->get('/users')
            ->assertStatus(403);

        $this->actingAs($this->superAdmin)
            ->get('/users')
            ->assertStatus(200);
    }

    public function test_password_validation_requires_complexity(): void
    {
        $weakPasswords = [
            'short',
            'alllowercase123!',
            'ALLUPPERCASE123!',
            'NoNumbers!',
            'NoSpecial123',
            'no numbers or special',
        ];

        foreach ($weakPasswords as $password) {
            $response = $this->actingAs($this->superAdmin)
                ->post('/user', [
                    'name' => 'Test User',
                    'email' => 'test'.uniqid().'@test.com',
                    'password' => $password,
                    'user_name' => 'testuser'.uniqid(),
                    'user_role' => 'cashier',
                    'store_id' => $this->store->id,
                ]);

            $response->assertSessionHasErrors('password');
        }

        $strongPassword = 'Str0ng!Pass123';
        $response = $this->actingAs($this->superAdmin)
            ->post('/user', [
                'name' => 'Test User',
                'email' => 'test'.uniqid().'@test.com',
                'password' => $strongPassword,
                'user_name' => 'testuser'.uniqid(),
                'user_role' => 'cashier',
                'store_id' => $this->store->id,
            ]);

        $response->assertRedirect('/users');
    }

    public function test_cors_middleware_allows_configured_origins(): void
    {
        $response = $this->call('OPTIONS', '/api/health', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:5173',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);

        $response->assertStatus(204);
        $this->assertTrue($response->headers->has('Access-Control-Allow-Origin'));
    }
}

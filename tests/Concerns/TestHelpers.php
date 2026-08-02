<?php

namespace Tests\Concerns;

use App\Models\Store;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

trait TestHelpers
{
    protected function setUpPermissionsAndRoles(?array $permissions = null): void
    {
        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);
        Role::firstOrCreate(['name' => 'manager']);

        $permissions = $permissions ?? [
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

        $superAdminRole = Role::where('name', 'super-admin')->first();
        $superAdminRole->syncPermissions(Permission::all());
    }

    protected function createAdminUser(array $overrides = []): User
    {
        $store = Store::first() ?? Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $admin = User::create(array_merge([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => $store->id,
            'is_active' => 1,
        ], $overrides));

        $admin->assignRole('admin');

        return $admin;
    }

    protected function createCashierUser(array $overrides = []): User
    {
        $store = Store::first() ?? Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $cashier = User::create(array_merge([
            'name' => 'Cashier',
            'email' => 'cashier@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'cashier',
            'user_role' => 'cashier',
            'store_id' => $store->id,
            'is_active' => 1,
        ], $overrides));

        $cashier->assignRole('cashier');
        $cashierRole = Role::where('name', 'cashier')->first();
        $cashierRole->syncPermissions(['pos', 'sales', 'dashboard']);

        return $cashier;
    }

    protected function createSuperAdminUser(array $overrides = []): User
    {
        $store = Store::first() ?? Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $admin = User::create(array_merge([
            'name' => 'Super Admin',
            'email' => 'super@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'superadmin',
            'user_role' => 'super-admin',
            'store_id' => $store->id,
            'is_active' => 1,
        ], $overrides));

        $admin->assignRole('super-admin');

        return $admin;
    }

    protected function createUnauthorizedUser(array $overrides = []): User
    {
        $store = Store::first() ?? Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        Role::firstOrCreate(['name' => 'no-perms']);

        $user = User::create(array_merge([
            'name' => 'No Perms',
            'email' => 'noperms@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'noperms',
            'user_role' => 'no-perms',
            'store_id' => $store->id,
            'is_active' => 1,
        ], $overrides));

        $user->assignRole('no-perms');

        return $user;
    }
}

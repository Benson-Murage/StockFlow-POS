<?php

namespace Database\Seeders;
use Illuminate\Support\Facades\Hash;

use App\Models\User;
use App\Models\Store;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        Store::create([
            'name' => 'StockFlowPOS',
            'address'=>'Your business address',
            'contact_number'=>'00000001',
            'sale_prefix'=>'IS',
            'current_sale_number'=>0,
        ]);

        $superAdminRole = Role::firstOrCreate(['name' => 'super-admin']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $cashierRole = Role::firstOrCreate(['name' => 'cashier']);

        $permissions = [
            'pos',
            'products',
            'inventory',
            'sales',
            'customers',
            'vendors',
            'charges',
            'collections',
            'expenses',
            'quotations',
            'reloads',
            'cheques',
            'sold-items',
            'purchases',
            'payments',
            'stores',
            'employees',
            'payroll',
            'media',
            'settings',
            'users',
            'audit',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
        $superAdminRole->givePermissionTo(Permission::all());

        $adminPermissions = [
            'pos',
            'products',
            'inventory',
            'sales',
            'customers',
            'vendors',
            'charges',
            'collections',
            'expenses',
            'quotations',
            'reloads',
            'cheques',
            'sold-items',
            'purchases',
            'payments',
            'stores',
            'employees',
            'payroll',
            'media',
            'settings',
            'users',
            'audit',
        ];
        $adminRole->givePermissionTo($adminPermissions);

        $userPermissions = [
            'products',
            'pos'
        ];
        $cashierRole->givePermissionTo($userPermissions);
        // Create or update admin users without resetting passwords if they exist
        $masterPassword = env('SEEDER_MASTER_PASSWORD', 'admin123');
        $adminPassword = env('SEEDER_ADMIN_PASSWORD', 'admin123');
        $userPassword = env('SEEDER_USER_PASSWORD', 'admin123');
        
        $superAdmin = User::updateOrCreate(
            ['email' => 'super.admin@stockflow.com'],
            [
                'name' => 'Super Admin',
                'user_name' => 'superadmin',
                'user_role' => 'super-admin',
                'store_id' => 1,
                'password' => Hash::make($masterPassword),
            ]
        );
        $superAdmin->assignRole($superAdminRole);
        
        $admin = User::updateOrCreate(
            ['email' => 'admin@stockflow.com'],
            [
                'name' => 'Admin',
                'user_name' => 'admin',
                'user_role' => 'admin',
                'store_id' => 1,
                'password' => Hash::make($adminPassword),
            ]
        );
        $admin->assignRole($adminRole);
        
        $user = User::updateOrCreate(
            ['email' => 'user@stockflow.com'],
            [
                'name' => 'User',
                'user_name' => 'user',
                'user_role' => 'cashier',
                'store_id' => 1,
                'password' => Hash::make($userPassword),
            ]
        );
        $user->assignRole($cashierRole);
        
        // Log generated credentials for initial setup
        if (env('APP_ENV') === 'local') {
            logger()->info('Seeder credentials generated', [
                'superadmin_email' => 'super.admin@stockflow.com',
                'superadmin_password' => $masterPassword,
                'admin_email' => 'admin@stockflow.com',
                'admin_password' => $adminPassword,
                'user_email' => 'user@stockflow.com',
                'user_password' => $userPassword,
            ]);
        }

        $this->call([
            ContactSeeder::class,
            SettingSeeder::class,
            EmployeeSeeder::class,
        ]);
    }
}

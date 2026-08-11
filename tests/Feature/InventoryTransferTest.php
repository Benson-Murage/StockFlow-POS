<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\InventoryItemStore;
use App\Models\InventoryTransaction;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InventoryTransferTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;

    protected Store $storeA;

    protected Store $storeB;

    protected InventoryItem $inventoryItem;

    protected InventoryItemStore $stockA;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);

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

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions($permissions);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => 1,
            'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

        $this->storeA = Store::create([
            'name' => 'Store A',
            'address' => '123 A St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'SA',
            'current_sale_number' => 0,
        ]);

        $this->storeB = Store::create([
            'name' => 'Store B',
            'address' => '456 B St',
            'contact_number' => '0987654321',
            'sale_prefix' => 'SB',
            'current_sale_number' => 0,
        ]);

        $this->inventoryItem = InventoryItem::create([
            'name' => 'Test Inventory Item',
            'batch_number' => 'INV-001',
            'unit_type' => 'pcs',
            'alert_quantity' => 10,
            'cost' => 15,
        ]);

        $this->stockA = InventoryItemStore::create([
            'inventory_item_id' => $this->inventoryItem->id,
            'store_id' => $this->storeA->id,
            'quantity' => 100,
        ]);
    }

    public function test_inventory_transfer_debits_source_and_credits_destination(): void
    {
        $payload = [
            'inventory_item_id' => $this->inventoryItem->id,
            'source_store_id' => $this->storeA->id,
            'destination_store_id' => $this->storeB->id,
            'quantity' => 25,
            'reason' => 'Test transfer',
            'transaction_date' => now()->toDateString(),
        ];

        $this->actingAs($this->admin)
            ->post('/inventory-transfer', $payload)
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Stock transferred successfully',
            ]);

        $this->stockA->refresh();
        $this->assertEquals(75, $this->stockA->quantity);

        $this->assertDatabaseHas('inventory_item_stores', [
            'inventory_item_id' => $this->inventoryItem->id,
            'store_id' => $this->storeB->id,
            'quantity' => 25,
        ]);

        $sourceTransaction = InventoryTransaction::where('store_id', $this->storeA->id)
            ->where('transaction_type', 'transfer')
            ->firstOrFail();
        $destinationTransaction = InventoryTransaction::where('store_id', $this->storeB->id)
            ->where('transaction_type', 'transfer')
            ->firstOrFail();

        $this->assertDatabaseHas('inventory_transaction_items', [
            'inventory_transaction_id' => $sourceTransaction->id,
            'inventory_item_id' => $this->inventoryItem->id,
            'quantity' => -25,
        ]);

        $this->assertDatabaseHas('inventory_transaction_items', [
            'inventory_transaction_id' => $destinationTransaction->id,
            'inventory_item_id' => $this->inventoryItem->id,
            'quantity' => 25,
        ]);
    }

    public function test_inventory_transfer_requires_sufficient_stock(): void
    {
        $payload = [
            'inventory_item_id' => $this->inventoryItem->id,
            'source_store_id' => $this->storeA->id,
            'destination_store_id' => $this->storeB->id,
            'quantity' => 200,
            'reason' => 'Excessive transfer',
            'transaction_date' => now()->toDateString(),
        ];

        $this->actingAs($this->admin)
            ->post('/inventory-transfer', $payload)
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Insufficient stock in source store',
            ]);

        $this->stockA->refresh();
        $this->assertEquals(100, $this->stockA->quantity);
    }

    public function test_inventory_transfer_requires_authentication(): void
    {
        $payload = [
            'inventory_item_id' => $this->inventoryItem->id,
            'source_store_id' => $this->storeA->id,
            'destination_store_id' => $this->storeB->id,
            'quantity' => 10,
            'transaction_date' => now()->toDateString(),
        ];

        $this->post('/inventory-transfer', $payload)
            ->assertStatus(302)
            ->assertRedirect('/login');
    }

    public function test_inventory_transfer_validates_same_store(): void
    {
        $payload = [
            'inventory_item_id' => $this->inventoryItem->id,
            'source_store_id' => $this->storeA->id,
            'destination_store_id' => $this->storeA->id,
            'quantity' => 10,
            'transaction_date' => now()->toDateString(),
        ];

        $this->actingAs($this->admin)
            ->postJson('/inventory-transfer', $payload)
            ->assertStatus(422);
    }
}

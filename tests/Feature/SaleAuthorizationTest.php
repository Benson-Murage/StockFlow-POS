<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\Store;
use App\Models\User;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SaleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private Store $storeA;
    private Store $storeB;
    private User $adminA;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = Role::create(['name' => 'admin']);
        $superAdmin = Role::create(['name' => 'super-admin']);
        Permission::create(['name' => 'sales']);
        $admin->givePermissionTo('sales');

        $this->storeA = Store::factory()->create();
        $this->storeB = Store::factory()->create();
        $this->adminA = User::factory()->create(['store_id' => $this->storeA->id, 'user_role' => 'admin']);
        $this->adminA->assignRole($admin);
    }

    public function test_admin_cannot_read_or_delete_sales_from_another_store(): void
    {
        $otherSale = $this->sale($this->storeB);

        $this->actingAs($this->adminA)->getJson('/api/sales/'.$otherSale->id.'/status')->assertNotFound();
        $this->actingAs($this->adminA)->getJson('/api/sales/'.$otherSale->id.'/receipt')->assertNotFound();
        $this->actingAs($this->adminA)->deleteJson('/sales/'.$otherSale->id)->assertNotFound();

        $this->assertDatabaseHas('sales', ['id' => $otherSale->id, 'deleted_at' => null]);
    }

    public function test_sales_exclusion_endpoint_only_returns_current_store_sales(): void
    {
        $ownSale = $this->sale($this->storeA);
        $otherSale = $this->sale($this->storeB);

        $response = $this->actingAs($this->adminA)->postJson('/api/sales/exclude');

        $response->assertOk()
            ->assertJsonPath('sales.total', 1)
            ->assertJsonPath('sales.data.0.id', $ownSale->id);
        $this->assertNotSame($ownSale->id, $otherSale->id);
    }

    public function test_sale_service_ignores_client_supplied_store_for_non_super_admins(): void
    {
        $this->actingAs($this->adminA);

        $sale = app(SaleService::class)->prepareSaleData([
            'store_id' => $this->storeB->id,
            'contact_id' => null,
            'net_total' => 10,
            'discount' => 0,
            'cartItems' => [],
        ], false, null);

        $this->assertSame($this->storeA->id, $sale->store_id);
    }

    public function test_super_admin_can_access_sales_from_any_store(): void
    {
        $superAdmin = User::factory()->create(['store_id' => $this->storeA->id, 'user_role' => 'super-admin']);
        $superAdmin->assignRole('super-admin');
        $otherSale = $this->sale($this->storeB);

        $this->actingAs($superAdmin)->getJson('/api/sales/'.$otherSale->id.'/status')
            ->assertOk()
            ->assertJsonPath('status', 'completed');
    }

    private function sale(Store $store): Sale
    {
        return Sale::create([
            'store_id' => $store->id,
            'sale_date' => now()->toDateString(),
            'total_amount' => 20,
            'discount' => 0,
            'amount_received' => 20,
            'status' => 'completed',
            'payment_status' => 'completed',
            'invoice_number' => 'INV-'.str()->random(12),
        ]);
    }
}

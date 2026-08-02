<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CollectionTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);

        Permission::firstOrCreate(['name' => 'collections']);
        Permission::firstOrCreate(['name' => 'pos']);
        Permission::firstOrCreate(['name' => 'dashboard']);

        $adminRole = Role::where('name', 'admin')->first();
        $adminRole->syncPermissions(['collections', 'pos', 'dashboard']);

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

    public function test_collections_index(): void
    {
        $this->actingAs($this->admin)->get('/collections')->assertStatus(200);
    }

    public function test_store_collection(): void
    {
        $this->actingAs($this->admin)->post('/collection', [
            'name' => 'Test Category',
            'collection_type' => 'category',
            'description' => 'Test desc',
        ])->assertStatus(302);

        $this->assertDatabaseHas('collections', ['name' => 'Test Category']);
    }

    public function test_store_collection_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/collection', ['name' => ''])
            ->assertStatus(422);
    }

    public function test_store_collection_duplicate(): void
    {
        Collection::create(['name' => 'Dup', 'collection_type' => 'category', 'slug' => 'dup']);

        $this->actingAs($this->admin)->postJson('/collection', [
            'name' => 'Dup', 'collection_type' => 'category',
        ])->assertStatus(422);
    }

    public function test_update_collection(): void
    {
        $collection = Collection::create(['name' => 'Old', 'collection_type' => 'category', 'slug' => 'old']);
        $this->actingAs($this->admin)->post("/collection/{$collection->id}", [
            'name' => 'Updated', 'collection_type' => 'category',
        ])->assertStatus(302);
    }

    public function test_quick_create_collection(): void
    {
        $this->actingAs($this->admin)->postJson('/collections/quick-create', [
            'name' => 'Quick Cat', 'collection_type' => 'category',
        ])->assertStatus(201);
    }

    public function test_quick_create_validation(): void
    {
        $this->actingAs($this->admin)->postJson('/collections/quick-create', ['name' => ''])
            ->assertStatus(422);
    }

    public function test_delete_collection(): void
    {
        $collection = Collection::create(['name' => 'Del', 'collection_type' => 'category', 'slug' => 'del']);
        $this->actingAs($this->admin)->delete("/collections/{$collection->id}")->assertStatus(200);
    }

    public function test_delete_collection_404(): void
    {
        $this->actingAs($this->admin)->delete('/collections/99999')->assertStatus(404);
    }
}

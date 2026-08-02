<?php

namespace Tests\Feature;

use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductCsvTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;

    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin']);
        foreach (['pos', 'products', 'sales', 'dashboard'] as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $this->store = Store::create([
            'name' => 'Main Store',
            'address' => '1 Main St',
            'contact_number' => '123',
            'sale_prefix' => 'MS',
            'current_sale_number' => 0,
        ]);

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');
        Role::where('name', 'admin')->first()->syncPermissions(['pos', 'products', 'sales', 'dashboard']);
    }

    private function csvUpload(string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'csv').'.csv';
        file_put_contents($path, $contents);

        return new UploadedFile($path, 'products.csv', 'text/csv', null, true);
    }

    public function test_template_downloads(): void
    {
        $response = $this->actingAs($this->admin)
            ->get('/products/import/template')
            ->assertStatus(200);

        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
    }

    public function test_import_creates_new_products(): void
    {
        session(['store_id' => $this->store->id]);

        $csv = "name,barcode,sku,category,cost,price,quantity,alert_quantity,unit,is_stock_managed\n"
            ."Milk 1L,111222333,MK-1,Dairy,50,70,20,5,pcs,1\n"
            ."Sugar 1kg,444555666,SG-1,Groceries,90,120,15,3,pcs,1\n";

        $response = $this->actingAs($this->admin)->post('/products/import', [
            'csv_file' => $this->csvUpload($csv),
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true, 'created' => 2, 'updated' => 0, 'failed' => 0]);

        $this->assertDatabaseHas('products', ['barcode' => '111222333', 'name' => 'Milk 1L']);
        $this->assertDatabaseHas('products', ['barcode' => '444555666', 'name' => 'Sugar 1kg']);
        $this->assertDatabaseHas('collections', ['name' => 'Dairy', 'collection_type' => 'category']);

        $product = Product::where('barcode', '111222333')->first();
        $this->assertDatabaseHas('product_batches', ['product_id' => $product->id, 'price' => 70]);
        $this->assertDatabaseHas('product_stocks', [
            'product_id' => $product->id,
            'store_id' => $this->store->id,
            'quantity' => 20,
        ]);
    }

    public function test_import_updates_existing_by_barcode(): void
    {
        session(['store_id' => $this->store->id]);

        $product = Product::create([
            'name' => 'Old Name',
            'barcode' => '777',
            'is_stock_managed' => 1,
            'is_active' => 1,
            'product_type' => 'normal',
        ]);
        $batch = ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'DEFAULT',
            'cost' => 10,
            'price' => 15,
            'is_active' => 1,
        ]);
        ProductStock::create([
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'store_id' => $this->store->id,
            'quantity' => 5,
        ]);

        $csv = "name,barcode,cost,price,quantity\n"
            ."New Name,777,12,25,40\n";

        $this->actingAs($this->admin)->post('/products/import', [
            'csv_file' => $this->csvUpload($csv),
        ])->assertStatus(200)
            ->assertJson(['success' => true, 'created' => 0, 'updated' => 1]);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'New Name']);
        $this->assertDatabaseHas('product_batches', ['id' => $batch->id, 'price' => 25]);
        $this->assertDatabaseHas('product_stocks', [
            'batch_id' => $batch->id,
            'store_id' => $this->store->id,
            'quantity' => 40,
        ]);
    }

    public function test_import_reports_bad_rows_without_failing_file(): void
    {
        session(['store_id' => $this->store->id]);

        $csv = "name,barcode,cost,price,quantity\n"
            .",999,10,20,5\n"                 // missing name -> error row 2
            ."Good Product,888,10,abc,5\n"    // invalid price -> error row 3
            ."Valid One,555,10,30,5\n";       // ok

        $response = $this->actingAs($this->admin)->post('/products/import', [
            'csv_file' => $this->csvUpload($csv),
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true, 'created' => 1, 'failed' => 2]);

        $this->assertDatabaseHas('products', ['barcode' => '555']);
        $this->assertDatabaseMissing('products', ['barcode' => '888']);
    }

    public function test_export_returns_csv(): void
    {
        session(['store_id' => $this->store->id]);

        $product = Product::create([
            'name' => 'Exportable',
            'barcode' => 'EXP-1',
            'is_stock_managed' => 1,
            'is_active' => 1,
            'product_type' => 'normal',
        ]);
        $batch = ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'DEFAULT',
            'cost' => 5,
            'price' => 9,
            'is_active' => 1,
        ]);
        ProductStock::create([
            'product_id' => $product->id,
            'batch_id' => $batch->id,
            'store_id' => $this->store->id,
            'quantity' => 12,
        ]);

        $response = $this->actingAs($this->admin)->get('/products/export?store_id='.$this->store->id);
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));

        $content = $response->streamedContent();
        $this->assertStringContainsString('Exportable', $content);
        $this->assertStringContainsString('EXP-1', $content);
    }
}

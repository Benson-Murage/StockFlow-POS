<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use DatabaseMigrations;

    protected User $admin;
    protected Store $store;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);

        Permission::firstOrCreate(['name' => 'media']);
        Permission::firstOrCreate(['name' => 'settings']);
        Permission::firstOrCreate(['name' => 'products']);

        $adminRole = Role::where('name', 'admin')->first();
        if (! $adminRole) {
            $adminRole = Role::create(['name' => 'admin']);
        }
        $adminRole->syncPermissions(['media', 'settings', 'products']);

        $this->store = Store::create([
            'name' => 'Test Store',
            'address' => '123 Test St',
            'contact_number' => '1234567890',
            'sale_prefix' => 'TS',
            'current_sale_number' => 0,
        ]);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

        session(['store_id' => $this->store->id]);
        Storage::fake('public');
    }

    public function test_admin_can_view_media_index(): void
    {
        Attachment::create([
            'path' => 'uploads/test-image.jpg',
            'file_name' => 'Test Image',
            'size' => 102400,
            'attachment_type' => 'image',
            'alt_text' => 'Test',
            'title' => 'Test',
        ]);

        $this->actingAs($this->admin)->get('/media')->assertStatus(200);
    }

    public function test_media_index_empty(): void
    {
        $this->actingAs($this->admin)->get('/media')->assertStatus(200);
    }

    public function test_migrate_images(): void
    {
        $this->markTestSkipped('File migration requires real filesystem access');
        $this->actingAs($this->admin)->get('/migrate-images')->assertStatus(200);
    }

    public function test_optimize_images(): void
    {
        $this->markTestSkipped('File optimization requires real filesystem access');
        $this->actingAs($this->admin)->post('/optimize-image')->assertStatus(200);
    }

    public function test_optimize_images_attachment_not_found(): void
    {
        $this->actingAs($this->admin)
            ->post('/optimize-image', [
                'image' => \Illuminate\Http\UploadedFile::fake()->image('test.jpg'),
                'original_image' => '/storage/uploads/test.jpg',
                'attachment_id' => 99999,
            ])->assertStatus(404)
            ->assertJson(['error' => 'Attachment not found']);
    }

    public function test_optimize_images_file_not_found(): void
    {
        $this->markTestSkipped('File optimization requires real filesystem access');
        $attachment = Attachment::create([
            'path' => 'uploads/test.jpg',
            'file_name' => 'Test Image',
            'size' => 102400,
            'attachment_type' => 'image',
        ]);
        $this->actingAs($this->admin)
            ->post('/optimize-image', [
                'image' => \Illuminate\Http\UploadedFile::fake()->image('test.jpg'),
                'original_image' => '/storage/uploads/nonexistent.jpg',
                'attachment_id' => $attachment->id,
            ])->assertStatus(404);
    }
}

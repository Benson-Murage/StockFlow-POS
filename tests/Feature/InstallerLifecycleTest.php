<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InstallerLifecycleTest extends TestCase
{
    use DatabaseMigrations;

    public function test_an_empty_migrated_database_redirects_to_the_installer(): void
    {
        File::delete(storage_path('installed'));

        $this->get('/')
            ->assertRedirect(route('installer.welcome'));
    }

    public function test_the_completion_page_remains_available_after_installation(): void
    {
        File::put(storage_path('installed'), now()->toDateTimeString());

        $this->get(route('installer.complete'))
            ->assertOk()
            ->assertSee('Installation Complete');
    }
}

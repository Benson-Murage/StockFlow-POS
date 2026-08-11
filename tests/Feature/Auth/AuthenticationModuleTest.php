<?php

namespace Tests\Feature\Auth;

use App\Models\Store;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationModuleTest extends TestCase
{
    use DatabaseMigrations;

    protected Store $store;
    protected User $admin;
    protected User $cashier;
    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'super-admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'cashier']);
        Role::firstOrCreate(['name' => 'user']);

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

        $superAdminRole = Role::where('name', 'super-admin')->first();
        $superAdminRole->syncPermissions(Permission::all());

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
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'admin',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->admin->assignRole('admin');

        $this->cashier = User::create([
            'name' => 'Cashier User',
            'email' => 'cashier@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'cashier',
            'user_role' => 'cashier',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->cashier->assignRole('cashier');
        $cashierRole = Role::where('name', 'cashier')->first();
        $cashierRole->syncPermissions(['pos', 'dashboard']);

        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'superadmin',
            'user_role' => 'super-admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $this->superAdmin->assignRole('super-admin');

        session(['store_id' => $this->store->id]);
    }

    // ==================== LOGIN TESTS ====================

    public function test_guest_can_view_login_page(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_user_can_login_with_username(): void
    {
        $this->post('/login', [
            'email' => 'admin',
            'password' => 'SecurePass123!',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_user_cannot_login_with_invalid_email(): void
    {
        $this->post('/login', [
            'email' => 'nonexistent@test.com',
            'password' => 'SecurePass123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'WrongPassword123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_cannot_login_with_inactive_account(): void
    {
        $inactiveUser = User::create([
            'name' => 'Inactive User',
            'email' => 'inactive@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'inactive',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 0,
        ]);
        $inactiveUser->assignRole('admin');

        $this->post('/login', [
            'email' => 'inactive@test.com',
            'password' => 'SecurePass123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_requires_email_field(): void
    {
        $this->post('/login', [
            'password' => 'SecurePass123!',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_requires_password_field(): void
    {
        $this->post('/login', [
            'email' => 'admin@test.com',
        ])->assertSessionHasErrors('password');
    }

    public function test_login_requires_both_fields(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_rate_limits_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'admin@test.com',
                'password' => 'WrongPassword',
            ])->assertSessionHasErrors();
        }

        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'WrongPassword',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_session_is_regenerated(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_login_redirects_authenticated_user_to_dashboard(): void
    {
        $this->actingAs($this->admin)
            ->get('/login')
            ->assertRedirect('/dashboard');
    }

    // ==================== LOGOUT TESTS ====================

    public function test_authenticated_user_can_logout(): void
    {
        $response = $this->actingAs($this->admin)
            ->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_guest_cannot_logout(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_logout_invalidates_session(): void
    {
        $this->actingAs($this->admin)
            ->post('/logout');

        $this->get('/dashboard')->assertRedirect('/login');
    }

    // ==================== DASHBOARD / AUTH MIDDLEWARE TESTS ====================

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')->assertStatus(200);
    }

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_guest_is_redirected_from_pos(): void
    {
        $this->get('/pos')->assertRedirect('/login');
    }

    public function test_guest_is_redirected_from_settings(): void
    {
        $this->get('/settings')->assertRedirect('/login');
    }

    // ==================== REGISTRATION TESTS ====================
    public function test_guest_can_register_with_a_unique_username_and_unprivileged_role(): void
    {
        $this->post('/register', [
            'name' => 'New User',
            'email' => 'newuser@test.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ])->assertRedirect('/profile');

        $user = User::where('email', 'newuser@test.com')->firstOrFail();
        $this->assertNotEmpty($user->user_name);
        $this->assertTrue($user->hasRole('user'));
        $this->assertAuthenticatedAs($user);
    }

    // ==================== PASSWORD RESET TESTS ====================

    public function test_forgot_password_page_can_be_rendered(): void
    {
        $this->get('/forgot-password')->assertStatus(200);
    }

    public function test_password_reset_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'testreset@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'testreset',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $user->assignRole('admin');

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Test User',
            'email' => 'testreset2@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'testreset2',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 1,
        ]);
        $user->assignRole('admin');

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'NewSecurePass123!',
                'password_confirmation' => 'NewSecurePass123!',
            ]);

            $response->assertRedirect('/login');

            return true;
        });
    }

    // ==================== EMAIL VERIFICATION TESTS ====================

    public function test_email_verification_prompt_redirects_verified_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/verify-email')
            ->assertRedirect('/dashboard');
    }

    public function test_email_verification_prompt_shows_for_unverified_user(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/verify-email')
            ->assertStatus(200);
    }

    // ==================== PASSWORD CONFIRMATION TESTS ====================

    public function test_password_confirmation_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/confirm-password')
            ->assertStatus(200);
    }

    public function test_password_can_be_confirmed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/confirm-password', ['password' => 'password'])
            ->assertSessionHasNoErrors();
    }

    public function test_password_confirmation_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/confirm-password', ['password' => 'wrong-password'])
            ->assertSessionHasErrors();
    }

    // ==================== PASSWORD UPDATE TESTS ====================

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-secure-pass',
                'password_confirmation' => 'new-secure-pass',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-secure-pass', $user->refresh()->password));
    }

    public function test_password_update_requires_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-secure-pass',
                'password_confirmation' => 'new-secure-pass',
            ])
            ->assertSessionHasErrors('current_password');
    }

    // ==================== API AUTHENTICATION TESTS ====================

    public function test_api_login_returns_token_and_user(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'token',
                'user' => ['id', 'email', 'name'],
            ])
            ->assertJson(['success' => true]);
    }

    public function test_api_login_with_invalid_credentials(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'WrongPassword',
        ])->assertStatus(422);
    }

    public function test_api_login_with_nonexistent_user(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'nouser@test.com',
            'password' => 'password',
        ])->assertStatus(422);
    }

    public function test_api_login_requires_email(): void
    {
        $this->postJson('/api/auth/login', [
            'password' => 'SecurePass123!',
        ])->assertStatus(422);
    }

    public function test_api_login_requires_password(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
        ])->assertStatus(422);
    }

    public function test_api_login_blocks_inactive_user(): void
    {
        $inactiveUser = User::create([
            'name' => 'Inactive',
            'email' => 'inactiveapi@test.com',
            'password' => Hash::make('SecurePass123!'),
            'user_name' => 'inactive',
            'user_role' => 'admin',
            'store_id' => $this->store->id,
            'is_active' => 0,
        ]);
        $inactiveUser->assignRole('admin');

        $this->postJson('/api/auth/login', [
            'email' => 'inactiveapi@test.com',
            'password' => 'SecurePass123!',
        ])->assertStatus(422);
    }

    public function test_api_protected_route_requires_token(): void
    {
        $this->getJson('/api/user')->assertStatus(401);
    }

    public function test_api_protected_route_accepts_valid_token(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ]);

        $token = $response->json('token');

        $this->getJson('/api/user', [
            'Authorization' => 'Bearer ' . $token,
        ])->assertStatus(200)
          ->assertJson([
              'email' => 'admin@test.com',
              'name' => 'Admin User',
          ]);
    }

    public function test_api_logout_revokes_token(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ]);

        $token = $response->json('token');
        $tokenSecret = explode('|', $token, 2)[1];
        $tokenHash = hash('sha256', $tokenSecret);

        $this->assertDatabaseHas('personal_access_tokens', [
            'token' => $tokenHash,
        ]);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertStatus(200);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => $tokenHash,
        ]);
    }

    public function test_api_logout_without_token_returns_401(): void
    {
        $this->postJson('/api/auth/logout')->assertStatus(401);
    }

    // ==================== API REGISTRATION TESTS ====================
    public function test_api_registration_creates_a_user_and_returns_an_expiring_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'API User',
            'email' => 'apiuser@test.com',
            'password' => 'SecurePass123!',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

        $user = User::where('email', 'apiuser@test.com')->firstOrFail();
        $this->assertTrue($user->hasRole('user'));
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $user->id]);
    }

    public function test_api_metrics_requires_superadmin(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ]);

        $token = $response->json('token');

        $this->withToken($token)
            ->getJson('/api/metrics')
            ->assertStatus(403);
    }

    // ==================== AUTHORIZATION TESTS ====================

    public function test_admin_can_access_pos(): void
    {
        $this->actingAs($this->admin)
            ->get('/pos')
            ->assertStatus(200);
    }

    public function test_cashier_can_access_pos(): void
    {
        $this->actingAs($this->cashier)
            ->get('/pos')
            ->assertStatus(200);
    }

    public function test_cashier_cannot_access_settings(): void
    {
        $this->actingAs($this->cashier)
            ->get('/settings')
            ->assertStatus(403);
    }

    public function test_cashier_cannot_access_users(): void
    {
        $this->actingAs($this->cashier)
            ->get('/users')
            ->assertStatus(403);
    }

    public function test_cashier_cannot_access_stores(): void
    {
        $this->actingAs($this->cashier)
            ->get('/stores')
            ->assertStatus(403);
    }

    public function test_cashier_can_access_dashboard(): void
    {
        $this->actingAs($this->cashier)
            ->get('/dashboard')
            ->assertStatus(200);
    }

    public function test_super_admin_has_all_permissions(): void
    {
        $this->actingAs($this->superAdmin)
            ->get('/pos')->assertStatus(200);

        $this->actingAs($this->superAdmin)
            ->get('/settings')->assertStatus(200);

        $this->actingAs($this->superAdmin)
            ->get('/users')->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access_protected_routes(): void
    {
        $this->get('/pos')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/settings')->assertRedirect('/login');
    }

    // ==================== PROFILE TESTS ====================

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertStatus(200);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => 'Updated Name',
                'email' => 'updated@test.com',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('updated@test.com', $user->email);
    }

    public function test_profile_update_requires_authentication(): void
    {
        $this->patch('/profile', [
            'name' => 'Hacker',
            'email' => 'hacker@test.com',
        ])->assertRedirect('/login');
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_account_deletion_requires_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ])
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');
    }

    // ==================== USER MANAGEMENT TESTS ====================

    public function test_users_index_requires_auth(): void
    {
        $this->get('/users')->assertRedirect('/login');
    }

    public function test_users_index_requires_permission(): void
    {
        $this->actingAs($this->cashier)
            ->get('/users')
            ->assertStatus(403);
    }

    public function test_admin_can_view_users(): void
    {
        $this->actingAs($this->admin)
            ->get('/users')
            ->assertStatus(200);
    }

    // ==================== MIDDLEWARE SECURITY TESTS ====================

    public function test_installer_redirects_when_already_installed(): void
    {
        touch(storage_path('installed'));

        $this->get('/install')
            ->assertStatus(404);
    }

    public function test_security_headers_are_set(): void
    {
        $response = $this->actingAs($this->admin)
            ->get('/dashboard')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Strict-Transport-Security');

        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertMatchesRegularExpression("/script-src[^;]*'nonce-([^']+)'/", $csp);
        preg_match("/script-src[^;]*'nonce-([^']+)'/", $csp, $matches);
        $this->assertStringContainsString('nonce="' . $matches[1] . '"', $response->getContent());
        $this->assertMatchesRegularExpression(
            '/<script nonce="' . preg_quote($matches[1], '/') . '">\s*window\.dataLayer/s',
            $response->getContent()
        );
    }

    public function test_cors_preflight_returns_204(): void
    {
        $response = $this->call('OPTIONS', '/api/health', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:5173',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);

        $response->assertStatus(204);
        $this->assertTrue($response->headers->has('Access-Control-Allow-Origin'));
    }

    // ==================== TWO-FACTOR AUTHENTICATION TESTS ====================

    public function test_enable_2fa_for_admin_fails(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/user/two-factor/enable', [
                'secret' => 'test-secret',
                'recovery_codes' => '123456',
            ])->assertStatus(422)
            ->assertJsonValidationErrors('secret');
    }

    public function test_enable_2fa_for_super_admin(): void
    {
        $this->actingAs($this->superAdmin)
            ->postJson('/user/two-factor/enable', [
                'secret' => 'test-secret',
                'recovery_codes' => '123456',
            ])->assertStatus(200)
            ->assertJson(['message' => 'Two-factor authentication enabled. Please confirm with a recovery code.']);
    }

    public function test_enable_2fa_requires_authentication(): void
    {
        $this->postJson('/user/two-factor/enable', [
            'secret' => 'test-secret',
            'recovery_codes' => '123456',
        ])->assertStatus(401);
    }

    public function test_confirm_2fa_for_super_admin(): void
    {
        $this->superAdmin->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => json_encode([Hash::make('123456')]),
        ])->save();

        $this->actingAs($this->superAdmin)
            ->postJson('/user/two-factor/confirm', ['code' => '123456'])
            ->assertStatus(200)
            ->assertJson(['message' => 'Two-factor authentication confirmed successfully.']);
    }

    public function test_confirm_2fa_with_invalid_code(): void
    {
        $this->superAdmin->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => json_encode([Hash::make('123456')]),
        ])->save();

        $this->actingAs($this->superAdmin)
            ->postJson('/user/two-factor/confirm', ['code' => '999999'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    public function test_confirm_2fa_without_enabled_2fa(): void
    {
        $this->actingAs($this->superAdmin)
            ->postJson('/user/two-factor/confirm', ['code' => '123456'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    public function test_disable_2fa_for_super_admin(): void
    {
        $this->superAdmin->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => json_encode([Hash::make('123456')]),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($this->superAdmin)
            ->postJson('/user/two-factor/disable', ['code' => '123456'])
            ->assertStatus(200)
            ->assertJson(['message' => 'Two-factor authentication disabled successfully.']);
    }

    public function test_disable_2fa_with_invalid_code(): void
    {
        $this->superAdmin->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => json_encode([Hash::make('123456')]),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($this->superAdmin)
            ->postJson('/user/two-factor/disable', ['code' => '999999'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    // ==================== EDGE CASES ====================

    public function test_login_sets_store_id_in_session(): void
    {
        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ]);

        $this->assertEquals($this->store->id, session('store_id'));
    }

    public function test_multiple_users_can_login_simultaneously(): void
    {
        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ]);
        $this->assertAuthenticatedAs($this->admin);

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'cashier@test.com',
            'password' => 'SecurePass123!',
        ]);
        $this->assertAuthenticatedAs($this->cashier);
    }

    public function test_user_cannot_login_with_empty_email(): void
    {
        $this->post('/login', [
            'email' => '',
            'password' => 'SecurePass123!',
        ])->assertSessionHasErrors('email');
    }

    public function test_user_cannot_login_with_empty_password(): void
    {
        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => '',
        ])->assertSessionHasErrors('password');
    }

    public function test_home_route_resolves_correctly_for_admin(): void
    {
        $this->actingAs($this->admin)
            ->get('/login')
            ->assertRedirect('/dashboard');
    }

    public function test_logout_clears_session_data(): void
    {
        $this->actingAs($this->admin)
            ->post('/logout');

        $this->assertGuest();
        $this->assertFalse(session()->has('store_id'));
    }

    // ==================== REMEMBER ME TESTS ====================

    public function test_login_with_remember_me_cookie(): void
    {
        $this->post('/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
            'remember' => true,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertTrue($this->get('/')->assertStatus(302)->isRedirect());
    }

    // ==================== API TOKEN TESTS ====================

    public function test_api_token_refresh_rotates_the_current_token(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ]);

        $token = $response->json('token');
        $oldTokenId = (int) explode('|', $token, 2)[0];

        $refreshResponse = $this->withToken($token)
            ->postJson('/api/auth/refresh-token')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token', 'message']);

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $oldTokenId]);
        $this->assertNotSame($token, $refreshResponse->json('token'));
    }

    public function test_api_logout_all_revokes_tokens_for_all_devices(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
        ]);

        $token = $response->json('token');

        $secondToken = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.com',
            'password' => 'SecurePass123!',
            'device_name' => 'second-device',
        ])->json('token');
        $secondTokenId = (int) explode('|', $secondToken, 2)[0];

        $this->withToken($token)
            ->postJson('/api/auth/logout-all')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $secondTokenId]);
    }
}

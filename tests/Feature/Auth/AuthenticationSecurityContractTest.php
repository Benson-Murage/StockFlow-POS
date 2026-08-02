<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthenticationSecurityContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_duplicate_email_and_password_confirmation_mismatch(): void
    {
        User::factory()->create(['email' => 'existing@example.test']);

        $this->post('/register', [
            'name' => 'Duplicate',
            'email' => 'existing@example.test',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_api_registration_returns_structured_validation_errors_without_creating_a_user(): void
    {
        $this->postJson('/api/auth/register', [
            'email' => 'not-an-email',
            'password' => 'weak',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_api_login_errors_do_not_disclose_whether_an_account_is_disabled(): void
    {
        $disabled = User::factory()->create([
            'email' => 'disabled@example.test',
            'password' => Hash::make('SecurePass123!'),
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/auth/login', [
            'email' => $disabled->email,
            'password' => 'SecurePass123!',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'The provided credentials are incorrect.')
            ->assertJsonStructure(['errors' => ['email']]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_deactivated_user_with_an_existing_sanctum_token_is_denied(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        Sanctum::actingAs($user);
        $user->update(['is_active' => false]);

        $this->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_issued_api_tokens_have_the_configured_expiration(): void
    {
        $user = User::factory()->create([
            'email' => 'expires@example.test',
            'password' => Hash::make('SecurePass123!'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'SecurePass123!',
        ])->assertOk();

        $token = $user->tokens()->sole();
        $this->assertNotNull($token->expires_at);
        $this->assertTrue($token->expires_at->between(
            now()->addMinutes((int) config('sanctum.expiration') - 1),
            now()->addMinutes((int) config('sanctum.expiration') + 1),
        ));
    }
}

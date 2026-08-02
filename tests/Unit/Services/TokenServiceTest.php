<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\TokenService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class TokenServiceTest extends TestCase
{
    use DatabaseMigrations;

    protected User $user;

    protected TokenService $tokenService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->tokenService = new TokenService();
    }

    public function test_revoke_token_returns_false_for_nonexistent_token(): void
    {
        $this->assertFalse($this->tokenService->revokeToken(99999));
    }

    public function test_revoke_all_tokens_returns_zero_for_user_with_no_tokens(): void
    {
        $this->assertSame(0, $this->tokenService->revokeAllTokens($this->user));
    }

    public function test_handle_token_refresh_returns_string(): void
    {
        $request = request()->create('/api/user', 'GET');

        $token = $this->tokenService->handleTokenRefresh($this->user, $request);

        $this->assertIsString($token);
        $this->assertNotEmpty($token);
    }

    public function test_revoke_token_int_returns_bool(): void
    {
        $this->assertIsBool($this->tokenService->revokeToken(1));
    }

    public function test_revoke_token_string_returns_bool(): void
    {
        $this->assertIsBool($this->tokenService->revokeToken('abc123'));
    }

    public function test_get_active_tokens_returns_array(): void
    {
        $this->assertIsArray($this->tokenService->getActiveTokens($this->user));
    }
}

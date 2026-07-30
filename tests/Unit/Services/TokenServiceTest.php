<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Services\TokenService;
use Illuminate\Http\Request;

uses(Tests\TestCase::class);

test('revoke token returns false for nonexistent token', function () {
    $tokenService = new TokenService;

    expect($tokenService->revokeToken(99999))->toBeFalse();
});

test('revoke all tokens returns zero for user with no tokens', function () {
    $user = User::factory()->make();
    $tokenService = new TokenService;

    expect($tokenService->revokeAllTokens($user))->toBe(0);
});

test('handle token refresh returns string', function () {
    $user = User::factory()->create();
    $tokenService = new TokenService;

    $request = Request::create('/api/user', 'GET');
    $request->setLaravelSession(app('session'));

    $token = $tokenService->handleTokenRefresh($user, $request);

    expect($token)->toBeString()->not->toBeEmpty();
});

test('revoke token int returns bool', function () {
    $tokenService = new TokenService;

    expect($tokenService->revokeToken(1))->toBeBool();
});

test('revoke token string returns bool', function () {
    $tokenService = new TokenService;

    expect($tokenService->revokeToken('abc123'))->toBeBool();
});

test('get active tokens returns array', function () {
    $user = User::factory()->make();
    $tokenService = new TokenService;

    expect($tokenService->getActiveTokens($user))->toBeArray();
});

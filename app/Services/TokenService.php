<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Service responsible for issuing, refreshing and revoking Sanctum API tokens
 * for the StockFlow-POS mobile / API clients.
 */
class TokenService
{
    /**
     * Issue a Sanctum token with the configured lifetime.
     */
    public function issueToken(User $user, string $deviceName): string
    {
        return $user->createToken(
            $deviceName,
            ['*'],
            now()->addMinutes((int) config('sanctum.expiration', 480)),
        )->plainTextToken;
    }

    /**
     * Create a fresh token for the user, carrying over the device name from the
     * currently used token, then delete the old token and return the new
     * plain-text token.
     *
     * @param  User  $user  The authenticated user.
     * @param  Request  $request  The incoming request (used to read the current token).
     * @return string The new plain-text token.
     */
    public function handleTokenRefresh(User $user, Request $request): string
    {
        $currentToken = $request->bearerToken()
            ? PersonalAccessToken::findToken($request->bearerToken())
            : $user->currentAccessToken();

        $deviceName = $currentToken instanceof PersonalAccessToken
            ? $currentToken->name
            : 'infopos-mobile';

        $plainTextToken = $this->issueToken($user, $deviceName);

        $this->revokeTokenInstance($currentToken);

        Log::info('Sanctum token refreshed.', [
            'user_id' => $user->id,
            'device_name' => $deviceName,
            'ip' => $request->ip(),
        ]);

        return $plainTextToken;
    }

    /**
     * Revoke (delete) every API token belonging to the given user.
     *
     * @param  User  $user  The user whose tokens should be revoked.
     * @return int The number of tokens successfully deleted.
     */
    public function revokeAllTokens(User $user): int
    {
        $count = $user->tokens()->count();

        $deleted = $user->tokens()->delete();

        Log::info('All Sanctum tokens revoked.', [
            'user_id' => $user->id,
            'revoked' => $deleted,
        ]);

        return $deleted;
    }

    /**
     * Revoke a specific token by its primary key.
     *
     * @param  int|string  $tokenId  The primary key of the token to revoke.
     * @return bool True when the token was found and deleted, false otherwise.
     */
    public function revokeToken(int|string $tokenId): bool
    {
        /** @var PersonalAccessToken|null $token */
        $token = PersonalAccessToken::find($tokenId);

        if (! $token) {
            return false;
        }

        $deleted = (bool) $token->delete();

        Log::info('Sanctum token revoked.', [
            'token_id' => $tokenId,
            'user_id' => $token->tokenable_id ?? null,
        ]);

        return $deleted;
    }

    /**
     * Return a readable list of the user's active (non-expired) tokens with
     * their device name and last-used timestamp.
     *
     * @param  User  $user  The user whose tokens should be listed.
     * @return array<int, array<string, mixed>>
     */
    public function getActiveTokens(User $user): array
    {
        return $user->tokens()
            ->orderByDesc('last_used_at')
            ->get(['id', 'name', 'last_used_at', 'created_at', 'expires_at'])
            ->map(function (PersonalAccessToken $token) {
                return [
                    'id' => $token->id,
                    'device_name' => $token->name,
                    'last_used_at' => $token->last_used_at?->toIso8601String(),
                    'created_at' => $token->created_at?->toIso8601String(),
                    'expires_at' => $token->expires_at?->toIso8601String(),
                ];
            })
            ->all();
    }

    /**
     * Safely delete a token instance, swallowing failures so a broken delete
     * never crashes an otherwise successful request.
     *
     * @param  PersonalAccessToken|null  $token  The token instance to delete.
     */
    protected function revokeTokenInstance(?PersonalAccessToken $token): void
    {
        if (! $token) {
            return;
        }

        try {
            $token->delete();
        } catch (\Throwable $e) {
            Log::warning('Failed to delete old Sanctum token during refresh.', [
                'token_id' => $token->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}

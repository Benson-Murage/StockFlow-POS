<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class AuthController extends Controller
{
    /**
     * The token service used to issue, refresh and revoke Sanctum tokens.
     */
    protected TokenService $tokenService;

    /**
     * Create a new controller instance.
     *
     * @param  TokenService  $tokenService  Injected token service.
     * @return void
     */
    public function __construct(TokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }

    /**
     * Handle mobile / API login and issue Sanctum token.
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['sometimes', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $user = User::where('email', $request->input('email'))->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return $this->invalidCredentialsResponse();
        }

        if (! $user->is_active) {
            return $this->invalidCredentialsResponse();
        }

        $deviceName = $request->input('device_name') ?: 'infopos-mobile';

        $token = $this->tokenService->issueToken($user, $deviceName);

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
            ],
        ]);
    }

    /**
     * Handle mobile / API registration.
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'regex:/[A-Z]/', 'regex:/[a-z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/'],
            'device_name' => ['sometimes', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        [$user, $token] = DB::transaction(function () use ($request) {
            $email = $request->input('email');
            $user = User::create([
                'name' => $request->input('name') ?: $email,
                'email' => $email,
                'user_name' => $this->usernameFor($email),
                'user_role' => User::ROLE_USER,
                'password' => Hash::make($request->input('password')),
                'is_active' => true,
            ]);

            $user->assignRole(Role::findOrCreate(User::ROLE_USER));

            return [$user, $this->tokenService->issueToken(
                $user,
                $request->input('device_name') ?: 'infopos-mobile',
            )];
        });

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
            ],
        ], 201);
    }

    /**
     * Revoke the current token used for this request (logout).
     *
     * @param  Request  $request  The incoming request.
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'No authenticated user found.',
            ], 401);
        }

        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    /**
     * Refresh the current token: issue a new token carrying over the same
     * device name and revoke the previously used token.
     *
     * @param  Request  $request  The incoming request.
     * @return \Illuminate\Http\JsonResponse
     */
    public function refreshToken(Request $request)
    {
        $user = $request->user();

        if (! $user || ! $user->currentAccessToken()) {
            return response()->json([
                'success' => false,
                'message' => 'No authenticated token found.',
            ], 401);
        }

        $token = $this->tokenService->handleTokenRefresh($user, $request);

        return response()->json([
            'success' => true,
            'token' => $token,
            'message' => 'Token refreshed successfully.',
        ]);
    }

    /**
     * Revoke every token belonging to the authenticated user (logout from all
     * devices), not just the token used for this request.
     *
     * @param  Request  $request  The incoming request.
     * @return \Illuminate\Http\JsonResponse
     */
    public function logoutAll(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'No authenticated user found.',
            ], 401);
        }

        $this->tokenService->revokeAllTokens($user);

        return response()->json([
            'success' => true,
            'message' => 'Logged out from all devices successfully.',
        ]);
    }

    private function invalidCredentialsResponse()
    {
        return response()->json([
            'success' => false,
            'message' => 'The provided credentials are incorrect.',
            'errors' => ['email' => ['The provided credentials are incorrect.']],
        ], 422);
    }

    private function usernameFor(string $email): string
    {
        $base = (string) str($email)->before('@')->slug('_')->substr(0, 40);

        return $base.'_'.str()->lower(str()->random(12));
    }
}

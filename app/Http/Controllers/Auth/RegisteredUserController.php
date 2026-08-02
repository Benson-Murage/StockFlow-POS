<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'user_name' => $this->usernameFor($request->email),
                'user_role' => User::ROLE_USER,
                'password' => Hash::make($request->password),
                'is_active' => true,
            ]);

            $user->assignRole(Role::findOrCreate(User::ROLE_USER));

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('profile.edit');
    }

    private function usernameFor(string $email): string
    {
        $base = (string) str($email)->before('@')->slug('_')->substr(0, 40);

        return $base.'_'.str()->lower(str()->random(12));
    }
}

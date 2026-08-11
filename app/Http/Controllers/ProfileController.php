<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $supervisorSettings = $user->supervisor_settings ?? [
            'default_duration' => 5,
            'require_password' => false,
        ];

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'pageLabel' => 'Profile',
            'supervisorSettings' => $supervisorSettings,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    public function updateSupervisorSettings(Request $request)
    {
        $request->validate([
            'default_duration' => ['required', 'integer', 'min:5', 'max:60'],
            'require_password' => ['required', 'boolean'],
        ]);

        $request->user()->update([
            'supervisor_settings' => [
                'default_duration' => (int) $request->default_duration,
                'require_password' => (bool) $request->require_password,
            ],
        ]);

        return back()->with('success', 'Supervisor settings updated.');
    }

    public function revokeSessions(Request $request)
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $request->user()->update([
            'session_revoked_at' => now(),
        ]);

        return back()->with('success', 'All sessions have been revoked. You will need to log in again on all devices.');
    }
}

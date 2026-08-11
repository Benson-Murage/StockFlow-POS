<?php

namespace App\Http\Controllers;

use App\Models\PermissionRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;

class PermissionRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user->hasRole('super-admin')) {
            $requests = PermissionRequest::with(['user', 'approver'])
                ->latest()
                ->paginate(20);
        } else {
            $requests = PermissionRequest::where('user_id', $user->id)
                ->with(['approver'])
                ->latest()
                ->paginate(20);
        }

        $permissions = Permission::all(['name', 'guard_name'])->map(fn ($p) => [
            'name' => $p->name,
            'label' => ucwords(str_replace(['-', '_'], ' ', $p->name)),
        ]);

        return Inertia::render('Permissions/PermissionRequests', [
            'requests' => $requests,
            'availablePermissions' => $permissions,
            'isAdmin' => $user->hasRole('super-admin'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'permission_name' => ['required', 'string', 'max:255'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
        ]);

        $user = Auth::user();

        $existing = PermissionRequest::where('user_id', $user->id)
            ->where('permission_name', $request->permission_name)
            ->where('status', 'pending')
            ->orWhere(function ($q) use ($user, $request) {
                $q->where('user_id', $user->id)
                    ->where('permission_name', $request->permission_name)
                    ->where('status', 'approved')
                    ->where(function ($q2) {
                        $q2->whereNull('expires_at')->orWhere('expires_at', '>', now());
                    });
            })
            ->exists();

        if ($existing) {
            return back()->withErrors([
                'permission_name' => 'You already have a pending or active request for this permission.',
            ]);
        }

        $expiresAt = null;
        if ($request->duration_minutes) {
            $expiresAt = now()->addMinutes($request->duration_minutes);
        }

        $permissionRequest = PermissionRequest::create([
            'user_id' => $user->id,
            'permission_name' => $request->permission_name,
            'reason' => $request->reason,
            'expires_at' => $expiresAt,
        ]);

        $this->notifyAdmins($permissionRequest);

        return back()->with('success', 'Permission request submitted successfully.');
    }

    public function approve(Request $request, PermissionRequest $permissionRequest)
    {
        $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
            'duration_minutes' => ['nullable', 'integer', 'min:5', 'max:1440'],
        ]);

        $permissionRequest->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'admin_note' => $request->admin_note,
            'expires_at' => $request->duration_minutes ? now()->addMinutes($request->duration_minutes) : null,
        ]);

        return back()->with('success', 'Permission request approved.');
    }

    public function reject(Request $request, PermissionRequest $permissionRequest)
    {
        $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $permissionRequest->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'admin_note' => $request->admin_note,
        ]);

        return back()->with('success', 'Permission request rejected.');
    }

    public function revoke(PermissionRequest $permissionRequest)
    {
        $permissionRequest->update([
            'status' => 'rejected',
            'expires_at' => now(),
        ]);

        return back()->with('success', 'Permission revoked successfully.');
    }

    public function check(Request $request)
    {
        $user = Auth::user();
        $permission = $request->query('permission');

        if (!$permission) {
            return response()->json(['granted' => false]);
        }

        if ($user->hasRole('super-admin')) {
            return response()->json(['granted' => true, 'source' => 'role']);
        }

        if ($user->hasPermissionTo($permission)) {
            return response()->json(['granted' => true, 'source' => 'role']);
        }

        $activeRequest = PermissionRequest::where('user_id', $user->id)
            ->where('permission_name', $permission)
            ->approved()
            ->first();

        if ($activeRequest) {
            return response()->json([
                'granted' => true,
                'source' => 'temporary',
                'expires_at' => $activeRequest->expires_at,
            ]);
        }

        return response()->json(['granted' => false]);
    }

    private function notifyAdmins(PermissionRequest $permissionRequest): void
    {
        $admins = User::role('super-admin')->get();

        foreach ($admins as $admin) {
            \Illuminate\Support\Facades\Notification::send($admin, new \App\Notifications\PermissionRequestCreated($permissionRequest));
        }
    }
}

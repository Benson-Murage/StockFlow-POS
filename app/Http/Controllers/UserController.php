<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $stores = Store::select('id', 'name')->get();
        $roles = Role::orderBy('name')->get();
        $users = User::select('users.id', 'users.name', 'user_name', 'user_role', 'email', 'stores.name as store_name', 'users.created_at', 'store_id')
            ->leftJoin('stores', 'stores.id', '=', 'users.store_id')
            ->where('user_role', '!=', 'super-admin')
            ->where('is_active', true)
            ->when(! $this->isSuperAdmin(), fn ($query) => $query->where('users.store_id', Auth::user()->store_id))
            ->get();

        return Inertia::render('User/User', [
            'users' => $users,
            'stores' => $stores,
            'roles' => $roles,
            'pageLabel' => 'Users',
        ]);
    }

    public function userRole()
    {
        $this->ensureSuperAdmin();

        $roles = Role::with('permissions')->where('name', '!=', 'super-admin')->get()->map(function ($role) {
            // Map each role to include a comma-separated list of permissions
            $role->permissions_list = $role->permissions->pluck('name')->join(', ');

            return $role;
        });
        $permissions = Permission::select('id', 'name')->get();

        return Inertia::render('User/UserRole', [
            'roles' => $roles,
            'permissions' => $permissions,
            'pageLabel' => 'User Roles',
        ]);
    }

    public function storeRole(Request $request)
    {
        $this->ensureSuperAdmin();

        // Validation
        $validator = Validator::make($request->all(), [
            'user_role' => 'required|unique:roles,name',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $role = Role::create([
            'name' => $request->user_role,  // Set the role name from the request
        ]);

        $permissions = collect($request->permissions)->map(function ($permission) {
            return Permission::firstOrCreate(['name' => $permission]);
        });

        // Attach the permissions to the new role
        $role->syncPermissions($permissions);

        // Redirect back to the user roles page with success message
        return redirect()->route('user.role')
            ->with('success', 'Role and permissions assigned successfully!');
    }

    public function updateRole(Request $request, $roleId)
    {
        $this->ensureSuperAdmin();

        // Validation
        $validator = Validator::make($request->all(), [
            'user_role' => 'required|exists:roles,name',  // Ensure the role exists
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Find role by ID
        $role = Role::findOrFail($roleId);

        // Sync permissions to the role (replace the existing permissions with the new ones)
        $permissions = collect($request->permissions)->map(function ($permission) {
            return Permission::firstOrCreate(['name' => $permission]);
        });
        $role->syncPermissions($permissions);

        // Redirect back to the user roles page with success message
        return redirect()->route('user.role')
            ->with('success', 'Role and permissions updated successfully!');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'string', 'min:12', 'regex:/[A-Z]/', 'regex:/[a-z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/'],
            'user_name' => 'required|string|max:255|unique:users',
            'user_role' => 'required|string|exists:roles,name',
        ]);

        $this->ensureAssignableRole($request->user_role);
        $storeId = $this->resolvedStoreId($request->input('store_id'));

        DB::transaction(function () use ($request, $storeId) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'user_name' => $request->user_name,
                'user_role' => $request->user_role,
                'store_id' => $storeId,
            ]);

            $user->assignRole($request->user_role);
        });

        return Redirect::route('users.index');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $this->ensureManageableUser($user);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'password' => ['nullable', 'string', 'min:12', 'regex:/[A-Z]/', 'regex:/[a-z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/'],
            'user_name' => 'required|string|max:255|unique:users,user_name,'.$user->id,
            'user_role' => 'required|string|exists:roles,name',
        ]);

        $this->ensureAssignableRole($request->user_role);
        $storeId = $this->resolvedStoreId($request->input('store_id'));

        DB::transaction(function () use ($request, $user, $storeId) {
            $data = [
                'name' => $request->name,
                'email' => $request->email,
                'user_name' => $request->user_name,
                'user_role' => $request->user_role,
                'store_id' => $storeId,
            ];

            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }

            $user->update($data);
            $user->syncRoles($request->user_role);
        });

        return Redirect::route('users.index');
    }

    public function userDeactivate($id)
    {
        $user = User::findOrFail($id);
        $this->ensureManageableUser($user);

        if (Auth::user()->id === $user->id) {
            return response()->json([
                'message' => 'You cannot deactivate your own account.',
            ], 403);
        }

        $user->is_active = 0;
        $user->save();

        return response()->json(['message' => 'User deactivated successfully.']);
    }

    private function isSuperAdmin(): bool
    {
        return Auth::user()?->hasRole('super-admin') ?? false;
    }

    private function ensureSuperAdmin(): void
    {
        abort_unless($this->isSuperAdmin(), 403, 'Unauthorized. Super admin access required.');
    }

    private function ensureAssignableRole(string $role): void
    {
        abort_if($role === 'super-admin' && ! $this->isSuperAdmin(), 403, 'Unauthorized.');
    }

    private function ensureManageableUser(User $user): void
    {
        abort_if($user->hasRole('super-admin') && ! $this->isSuperAdmin(), 403, 'Unauthorized.');
        abort_if(! $this->isSuperAdmin() && $user->store_id !== Auth::user()?->store_id, 403, 'Unauthorized.');
    }

    private function resolvedStoreId(?int $requestedStoreId): ?int
    {
        return $this->isSuperAdmin() ? $requestedStoreId : Auth::user()?->store_id;
    }
}

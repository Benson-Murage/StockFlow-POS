<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentUserRepository implements UserRepositoryInterface
{
    /**
     * Get a paginated list of users applying the given filters.
     *
     * Supported filters: store_id, user_role, is_active, search, per_page, with_trashed.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator
    {
        $query = User::query()->with(['store', 'roles']);

        if (! empty($filters['store_id'])) {
            $query->where('store_id', $filters['store_id']);
        }

        if (! empty($filters['user_role'])) {
            $query->where('user_role', $filters['user_role']);
        }

        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('user_name', 'like', '%'.$search.'%');
            });
        }

        if (! empty($filters['with_trashed'])) {
            $query->withTrashed();
        }

        $perPage = ! empty($filters['per_page']) ? (int) $filters['per_page'] : 15;

        return $query->latest()->paginate($perPage);
    }

    /**
     * Find a user by its primary key.
     */
    public function find(int|string $id): ?User
    {
        return User::with(['store', 'roles'])->find($id);
    }

    /**
     * Find a user by its email address.
     */
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    /**
     * Create a new user.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        return User::create($data);
    }

    /**
     * Update an existing user.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?User
    {
        $user = $this->find($id);

        if (! $user) {
            return null;
        }

        $user->update($data);

        return $user->fresh();
    }

    /**
     * Delete (soft delete) a user.
     */
    public function delete(int|string $id): bool
    {
        $user = User::find($id);

        if (! $user) {
            return false;
        }

        return $user->delete();
    }

    /**
     * Deactivate (soft deactivate) a user.
     */
    public function deactivate(int|string $id): ?User
    {
        $user = $this->find($id);

        if (! $user) {
            return null;
        }

        $user->update(['is_active' => false]);

        return $user->fresh();
    }

    /**
     * Get all active users.
     *
     * @return Collection<int, User>
     */
    public function getActiveUsers(): Collection
    {
        return User::with(['store', 'roles'])
            ->where('is_active', true)
            ->get();
    }
}

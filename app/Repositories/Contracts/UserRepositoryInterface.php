<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    /**
     * Get a paginated list of users applying the given filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator;

    /**
     * Find a user by its primary key.
     */
    public function find(int|string $id): ?User;

    /**
     * Find a user by its email address.
     */
    public function findByEmail(string $email): ?User;

    /**
     * Create a new user.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User;

    /**
     * Update an existing user.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?User;

    /**
     * Delete (soft delete) a user.
     */
    public function delete(int|string $id): bool;

    /**
     * Deactivate (soft deactivate) a user.
     */
    public function deactivate(int|string $id): ?User;

    /**
     * Get all active users.
     *
     * @return Collection<int, User>
     */
    public function getActiveUsers(): Collection;
}

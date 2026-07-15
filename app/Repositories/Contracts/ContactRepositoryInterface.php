<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Contact;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ContactRepositoryInterface
{
    /**
     * Get a paginated list of contacts applying the given filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator;

    /**
     * Find a contact by its primary key.
     */
    public function find(int|string $id): ?Contact;

    /**
     * Create a new contact.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Contact;

    /**
     * Update an existing contact.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?Contact;

    /**
     * Delete (soft delete) a contact.
     */
    public function delete(int|string $id): bool;

    /**
     * Get all customer contacts.
     *
     * @return Collection<int, Contact>
     */
    public function customers(): Collection;

    /**
     * Get all vendor contacts.
     *
     * @return Collection<int, Contact>
     */
    public function vendors(): Collection;

    /**
     * Find a contact by its email address.
     */
    public function findByEmail(string $email): ?Contact;

    /**
     * Update (adjust) the balance of a contact by a given amount.
     */
    public function updateBalance(int|string $id, int|float $amount): ?Contact;
}

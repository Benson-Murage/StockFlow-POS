<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Contact;
use App\Repositories\Contracts\ContactRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentContactRepository implements ContactRepositoryInterface
{
    /**
     * Get a paginated list of contacts applying the given filters.
     *
     * Supported filters: type, store_id, search, per_page, with_trashed.
     *
     * @param  array<string, mixed>  $filters
     */
    public function all(array $filters = []): LengthAwarePaginator
    {
        $query = Contact::query();

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            });
        }

        if (! empty($filters['with_trashed'])) {
            $query->withTrashed();
        }

        $perPage = ! empty($filters['per_page']) ? (int) $filters['per_page'] : 15;

        return $query->latest()->paginate($perPage);
    }

    /**
     * Find a contact by its primary key.
     */
    public function find(int|string $id): ?Contact
    {
        return Contact::with(['sales', 'purchases', 'quotations', 'transactions'])
            ->find($id);
    }

    /**
     * Create a new contact.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Contact
    {
        return Contact::create($data);
    }

    /**
     * Update an existing contact.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(int|string $id, array $data): ?Contact
    {
        $contact = $this->find($id);

        if (! $contact) {
            return null;
        }

        $contact->update($data);

        return $contact->fresh();
    }

    /**
     * Delete (soft delete) a contact.
     */
    public function delete(int|string $id): bool
    {
        $contact = Contact::find($id);

        if (! $contact) {
            return false;
        }

        return $contact->delete();
    }

    /**
     * Get all customer contacts.
     *
     * @return Collection<int, Contact>
     */
    public function customers(): Collection
    {
        return Contact::customers()->get();
    }

    /**
     * Get all vendor contacts.
     *
     * @return Collection<int, Contact>
     */
    public function vendors(): Collection
    {
        return Contact::vendors()->get();
    }

    /**
     * Find a contact by its email address.
     */
    public function findByEmail(string $email): ?Contact
    {
        return Contact::where('email', $email)->first();
    }

    /**
     * Update (adjust) the balance of a contact by a given amount.
     */
    public function updateBalance(int|string $id, int|float $amount): ?Contact
    {
        $contact = Contact::find($id);

        if (! $contact) {
            return null;
        }

        $contact->increment('balance', $amount);

        return $contact->fresh();
    }
}

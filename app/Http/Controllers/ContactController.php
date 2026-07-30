<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class ContactController extends Controller
{
    public function getContacts($type, $filters)
    {
        // Fetch data from the Collection model
        $query = Contact::select('id', 'name', 'phone', 'email', 'address', 'balance', 'created_at', 'type', 'whatsapp')->where('id', '!=', '1');

        if (! empty($filters['search_query'])) {
            $searchTerm = $filters['search_query'];

            $query->where(function (Builder $query) use ($searchTerm) {
                $query->where('name', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('phone', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('email', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('address', 'LIKE', '%'.$searchTerm.'%');
            });
        }

        // Apply the scope based on the type
        if ($type === 'customer') {
            $query->customers();
        } elseif ($type === 'vendor') {
            $query->vendors(); // Assuming you have a vendors scope
        }
        $perPage = $filters['per_page'] ?? 100;
        $results = $query->paginate($perPage);
        $results->appends($filters);

        return $results;
    }

    public function index(Request $request, $type)
    {
        $filters = $request->only(['search_query', 'per_page']);

        $contacts = $this->getContacts($type, $filters);

        $stores = Store::select('id', 'name')->get();

        // Render the Inertia view with the collections data
        return Inertia::render('Contact/Contact', [
            'contacts' => $contacts,
            'stores' => $stores,
            'type' => $type,
            'pageLabel' => $type.'s',
        ]);
    }

    public function store(Request $request)
    {
        // Validate and create a new contact in one step
        $contact = Contact::create(array_merge(
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'nullable|email|max:255',
                'phone' => 'nullable|string|max:15',
                'whatsapp' => 'nullable|string|max:15',
                'address' => 'nullable|string|max:255',
                'type' => 'required|string|in:customer,vendor', // Only allow specific types
            ]),
            ['balance' => 0] // Append 'balance' manually with a default value of 0
        ));

        // Return a success response
        return response()->json([
            'status' => 'success',
            'message' => 'Contact created successfully',
            'data' => $contact,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $contact = Contact::findOrFail($id);

        $contact->update($request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:15',
            'whatsapp' => 'nullable|string|max:15',
            'address' => 'nullable|string|max:255',
            'type' => 'required|string|in:customer,vendor',
        ]));

        return response()->json([
            'status' => 'success',
            'message' => 'Contact updated successfully',
            'data' => $contact,
        ], 200);
    }

    public function loyaltyPoints(Request $request, $id)
    {
        $contact = Contact::findOrFail($id);

        $points = collect();
        if (Schema::hasTable('loyalty_point_transactions')) {
            $points = $contact->loyaltyPointTransactions()
                ->with('creator', 'store')
                ->latest()
                ->paginate(50);
        }

        $stores = Store::select('id', 'name')->get();

        return Inertia::render('Contact/Partial/LoyaltyPoints', [
            'contact' => $contact,
            'points' => $points,
            'stores' => $stores,
        ]);
    }

    public function addLoyaltyPoints(Request $request, $id)
    {
        $contact = Contact::findOrFail($id);

        $validated = $request->validate([
            'type' => 'required|string|in:earn,redeem,adjust,bonus,penalty',
            'points' => 'required|integer|min:1',
            'reference_type' => 'nullable|string|max:255',
            'reference_id' => 'nullable|integer',
            'notes' => 'nullable|string|max:1000',
            'value' => 'nullable|numeric',
            'store_id' => 'nullable|exists:stores,id',
        ]);

        if ($validated['type'] === 'redeem' && $contact->loyalty_points < $validated['points']) {
            return response()->json([
                'status' => 'error',
                'message' => 'Insufficient loyalty points',
            ], 422);
        }

        $transaction = $contact->addLoyaltyPoints(
            $validated['points'],
            $validated['type'],
            $validated['reference_type'] ?? null,
            $validated['reference_id'] ?? null,
            $validated['notes'] ?? null,
            $validated['value'] ?? null,
            $validated['store_id'] ?? null,
            auth()->id()
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Loyalty points updated successfully',
            'data' => $transaction,
            'new_balance' => $contact->fresh()->loyalty_points,
        ], 200);
    }
}

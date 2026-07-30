<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use App\Models\Store;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $storeId = session('store_id', $user->store_id);

        $query = Shift::query()
            ->with('store')
            ->when($user->user_role !== 'super-admin', fn ($q) => $q->forUser($user->id))
            ->forStore($storeId)
            ->latest();

        $shifts = $query->paginate(20);

        return Inertia::render('Shifts/Shifts', [
            'shifts' => $shifts,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'opening_cash' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $storeId = session('store_id', $request->user()->store_id);
        $openShift = Shift::open()->forStore($storeId)->first();

        if ($openShift) {
            return back()->withErrors(['open_shift' => 'A shift is already open. Close it before opening a new one.']);
        }

        $shift = Shift::create([
            'user_id' => $request->user()->id,
            'store_id' => $storeId,
            'opened_at' => now(),
            'opening_cash' => (float) ($data['opening_cash'] ?? 0),
            'status' => 'open',
        ]);

        return back()->with('success', 'Shift opened successfully.');
    }

    public function update(Request $request, Shift $shift)
    {
        if ($shift->status === 'closed') {
            return back()->withErrors(['closed' => 'This shift is already closed.']);
        }

        $data = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $shift->update([
            'closed_at' => now(),
            'closing_cash' => (float) $data['closing_cash'],
            'status' => 'closed',
        ]);

        return back()->with('success', 'Shift closed successfully.');
    }
}

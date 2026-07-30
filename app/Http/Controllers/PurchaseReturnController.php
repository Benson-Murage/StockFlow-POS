<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PurchaseReturnController extends Controller
{
    public function index(Request $request)
    {
        $storeId = session('store_id', $request->user()->store_id);

        $purchases = Purchase::query()
            ->with('vendor')
            ->forStore($storeId)
            ->latest('purchase_date')
            ->paginate(20);

        return Inertia::render('Purchase/Returns', [
            'purchases' => $purchases,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sale_id' => ['nullable', 'integer', 'exists:sales,id'],
            'purchase_id' => ['required', 'integer', 'exists:purchases,id'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'cartItems' => ['required', 'array', 'min:1'],
            'cartItems.*.id' => ['required', 'integer', 'exists:products,id'],
            'cartItems.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'cartItems.*.price' => ['required', 'numeric', 'min:0'],
            'cartItems.*.cost' => ['required', 'numeric', 'min:0'],
        ]);

        $purchase = Purchase::findOrFail($data['purchase_id']);

        if ($purchase->status !== 'completed') {
            return back()->withErrors(['purchase' => 'Only completed purchases can be returned.']);
        }

        $sale = Sale::create([
            'store_id' => session('store_id', $request->user()->store_id),
            'contact_id' => $purchase->contact_id,
            'sale_type' => 'return',
            'reference_id' => $purchase->id,
            'sale_date' => now()->toDateString(),
            'total_amount' => 0,
            'discount' => 0,
            'amount_received' => 0,
            'profit_amount' => 0,
            'status' => 'pending',
            'payment_status' => 'pending',
            'note' => $data['reason'],
        ]);

        foreach ($data['cartItems'] as $item) {
            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $item['id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['price'],
                'unit_cost' => $item['cost'],
                'discount' => 0,
                'sale_date' => $sale->sale_date,
            ]);
        }

        return back()->with('success', 'Purchase return created successfully.');
    }
}

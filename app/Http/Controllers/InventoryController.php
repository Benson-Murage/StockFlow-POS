<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\InventoryItemStore;
use App\Models\InventoryTransaction;
use App\Models\InventoryTransactionItem;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class InventoryController extends Controller
{
    public function index()
    {
        $stores = Store::select('id', 'name')->get();
        $inventory_items = InventoryItem::join('inventory_item_stores', 'inventory_items.id', '=', 'inventory_item_stores.inventory_item_id')
            ->select('inventory_items.*', 'inventory_item_stores.store_id', 'inventory_item_stores.quantity')
            ->paginate(100);

        return Inertia::render('Inventory/Inventory', [
            'inventory_items' => $inventory_items,
            'stores' => $stores,
            'pageLabel' => 'Inventory',
        ]);
    }

    public function store(Request $request)
    {

        DB::beginTransaction();
        try {
            $inventory_item = new InventoryItem;
            $inventory_item->fill($request->only($inventory_item->fillable));
            $inventory_item->save();

            InventoryItemStore::create([
                'inventory_item_id' => $inventory_item->id,
                'store_id' => $request->store_id,
                'quantity' => $request->quantity,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Inventory item added successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error adding inventory item',
            ], 500);
        }
    }

    public function update(Request $request)
    {
        DB::beginTransaction();
        try {
            $inventory_item = InventoryItem::find($request->id);
            if (! $inventory_item) {
                return response()->json([
                    'success' => false,
                    'message' => 'Inventory item not found',
                ], 404);
            }

            $inventory_item->fill($request->only($inventory_item->fillable));
            $inventory_item->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Inventory item updated successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'success' => false,
                'message' => 'Error updating inventory item',
            ], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $inventoryItem = InventoryItem::find($id);

            if (! $inventoryItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Inventory item not found',
                ], 404);
            }

            // Delete associated inventory transaction items
            InventoryTransactionItem::where('inventory_item_id', $id)->delete();

            // Delete associated inventory item stores
            InventoryItemStore::where('inventory_item_id', $id)->delete();

            // Delete the inventory item
            $inventoryItem->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Inventory item deleted successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error deleting inventory item',
            ], 500);
        }
    }

    public function inventorySingleTransactionStore(Request $request)
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'inventory_item_id' => 'required|exists:inventory_items,id',
                'store_id' => 'required|exists:stores,id',
                'transaction_type' => 'required|string|max:255',
                'reason' => 'nullable|string|max:255',
                'quantity' => 'required|numeric|not_in:0',
                'transaction_date' => 'required|date',
            ]);

            $inventoryItem = InventoryItem::findOrFail($request->inventory_item_id);

            $inventoryTransaction = InventoryTransaction::create([
                'store_id' => $request->store_id,
                'transaction_type' => $request->transaction_type,
                'reason' => $request->reason,
                'total' => 0,
                'transaction_date' => $request->transaction_date,
                'created_by' => auth()->id(),
            ]);

            $inventoryItemStore = InventoryItemStore::updateOrCreate(
                ['inventory_item_id' => $request->inventory_item_id, 'store_id' => $request->store_id],
                ['quantity' => DB::raw('COALESCE(quantity, 0) + '.(int) $request->quantity)],
            );

            InventoryTransactionItem::create([
                'inventory_transaction_id' => $inventoryTransaction->id,
                'inventory_item_id' => $request->inventory_item_id,
                'quantity' => $request->quantity,
                'cost' => $inventoryItem->cost ?? 0,
                'transaction_date' => $request->transaction_date,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Inventory item added successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'success' => false,
                'message' => 'Error adding inventory item',
            ], 500);
        }
    }

    public function inventoryPurchase()
    {
        $stores = Store::all();
        $inventoryItems = InventoryItem::all();

        return Inertia::render('Inventory/InventoryPurchase', [
            'stores' => $stores,
            'inventory_items' => $inventoryItems,
            'pageLabel' => 'Inventory Purchase',
        ]);
    }

    public function inventoryPurchaseStore(Request $request)
    {
        DB::beginTransaction();
        try {
            $request->validate([
                'store_id' => 'required|exists:stores,id',
                'items' => 'required|array|min:1',
                'items.*.item.id' => 'required|exists:inventory_items,id',
                'items.*.quantity' => 'required|numeric|not_in:0',
                'transaction_date' => 'required|date',
            ]);

            $items = json_decode($request->items, true);

            if (empty($items)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No items provided',
                ], 422);
            }

            $inventoryTransaction = InventoryTransaction::create([
                'store_id' => $request->store_id,
                'transaction_type' => 'purchase',
                'reason' => 'Purchase',
                'total' => $request->total ?? 0,
                'transaction_date' => $request->transaction_date,
                'created_by' => auth()->id(),
            ]);

            foreach ($items as $item) {
                $item_id = $item['item']['id'];
                $quantity = (int) $item['quantity'];
                $unitCost = (float) ($item['unitCost'] ?? 0);

                InventoryItemStore::updateOrCreate(
                    ['inventory_item_id' => $item_id, 'store_id' => $request->store_id],
                    ['quantity' => DB::raw('COALESCE(quantity, 0) + '.$quantity)],
                );

                InventoryTransactionItem::create([
                    'inventory_transaction_id' => $inventoryTransaction->id,
                    'inventory_item_id' => $item_id,
                    'quantity' => $quantity,
                    'cost' => $unitCost,
                    'transaction_date' => $request->transaction_date,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Inventory item added successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'success' => false,
                'message' => 'Error adding inventory item',
            ], 500);
        }
    }

    public function inventoryLogs(Request $request)
    {
        $stores = Store::all();
        $query = InventoryTransactionItem::join('inventory_items', 'inventory_transaction_items.inventory_item_id', '=', 'inventory_items.id')
            ->join('inventory_transactions', 'inventory_transaction_items.inventory_transaction_id', '=', 'inventory_transactions.id')
            ->select(
                'inventory_transaction_items.id',
                'inventory_transaction_items.quantity',
                'inventory_transaction_items.transaction_date',
                'inventory_transaction_items.created_at',
                'inventory_items.name',
                'inventory_items.unit_type',
                'inventory_transactions.reason'
            );

        // Apply search filter
        if ($request->has('search_query') && ! empty($request->search_query)) {
            $searchTerm = $request->search_query;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('inventory_items.name', 'like', "%{$searchTerm}%")
                    ->orWhere('inventory_transactions.reason', 'like', "%{$searchTerm}%");
            });
        }

        $perPage = $request->input('per_page', 50);
        $inventory_log = $query->latest('inventory_transaction_items.created_at')
            ->paginate($perPage)
            ->appends($request->query());

        return Inertia::render('Inventory/InventoryLog', [
            'stores' => $stores,
            'inventory_log' => $inventory_log,
            'pageLabel' => 'Inventory Logs',
        ]);
    }

    public function inventoryTransferPage()
    {
        $stores = Store::select('id', 'name')->get();
        $inventoryItems = InventoryItem::select('id', 'name', 'unit_type')->get();

        return Inertia::render('Inventory/InventoryTransfer', [
            'stores' => $stores,
            'inventory_items' => $inventoryItems,
            'pageLabel' => 'Stock Transfer',
        ]);
    }

    public function inventoryTransfer(\App\Http\Requests\InventoryTransferRequest $request)
    {
        $sourceStoreId = (int) $request->source_store_id;
        $destinationStoreId = (int) $request->destination_store_id;
        $quantity = (float) $request->quantity;
        $inventoryItemId = (int) $request->inventory_item_id;

        DB::beginTransaction();
        try {
            $sourceStock = InventoryItemStore::where('inventory_item_id', $inventoryItemId)
                ->where('store_id', $sourceStoreId)
                ->lockForUpdate()
                ->first();

            if (! $sourceStock || $sourceStock->quantity < $quantity) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient stock in source store',
                ], 422);
            }

            $destinationStock = InventoryItemStore::where('inventory_item_id', $inventoryItemId)
                ->where('store_id', $destinationStoreId)
                ->lockForUpdate()
                ->first();

            if ($destinationStock) {
                $destinationStock->quantity = (float) $destinationStock->quantity + $quantity;
                $destinationStock->save();
            } else {
                InventoryItemStore::create([
                    'inventory_item_id' => $inventoryItemId,
                    'store_id' => $destinationStoreId,
                    'quantity' => $quantity,
                ]);
            }

            $sourceStock->quantity -= $quantity;
            $sourceStock->save();

            $reason = $request->reason ?: 'Inter-store stock transfer';

            // Record each side separately so a store-level audit/report shows
            // the exact stock movement for that store.
            $sourceTransaction = InventoryTransaction::create([
                'store_id' => $sourceStoreId,
                'transaction_type' => 'transfer',
                'reason' => $reason.' (transfer out to store '.$destinationStoreId.')',
                'total' => 0,
                'transaction_date' => $request->transaction_date,
                'created_by' => auth()->id(),
            ]);

            InventoryTransactionItem::create([
                'inventory_transaction_id' => $sourceTransaction->id,
                'inventory_item_id' => $inventoryItemId,
                'quantity' => -$quantity,
                'cost' => 0,
                'transaction_date' => $request->transaction_date,
            ]);

            $destinationTransaction = InventoryTransaction::create([
                'store_id' => $destinationStoreId,
                'transaction_type' => 'transfer',
                'reason' => $reason.' (transfer in from store '.$sourceStoreId.')',
                'total' => 0,
                'transaction_date' => $request->transaction_date,
                'created_by' => auth()->id(),
            ]);

            InventoryTransactionItem::create([
                'inventory_transaction_id' => $destinationTransaction->id,
                'inventory_item_id' => $inventoryItemId,
                'quantity' => $quantity,
                'cost' => 0,
                'transaction_date' => $request->transaction_date,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Stock transferred successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);

            return response()->json([
                'success' => false,
                'message' => 'Error transferring stock',
            ], 500);
        }
    }
}

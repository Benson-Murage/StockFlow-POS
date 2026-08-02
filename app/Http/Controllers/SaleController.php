<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Notifications\SaleCreated;
use App\Notifications\SaleDeleted;
use App\Repositories\Contracts\SaleRepositoryInterface;
use App\Services\ReceiptDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

class SaleController extends Controller
{
    public function __construct(private SaleRepositoryInterface $saleRepository) {}

    public function index(Request $request)
    {
        $filters = $request->only(['contact_id', 'start_date', 'end_date', 'status', 'query', 'per_page']);
        $filters['store_id'] = $this->currentStoreId();
        $sales = $this->saleRepository->all($filters);
        $contacts = Contact::select('id', 'name', 'balance')->customers()->get();

        return Inertia::render('Sale/Sale', [
            'sales' => $sales,
            'contacts' => $contacts,
            'pageLabel' => 'Sales',
        ]);
    }

    public function receipt($id)
    {
        $this->findAccessibleSale($id);
        $receiptData = ReceiptDataService::getReceiptData($id);

        \Log::info('Receipt data for sale ID '.$id, $receiptData);

        if (! $receiptData['sale']) {
            abort(404);
        }

        return Inertia::render('Sale/Receipt', $receiptData);
    }

    public function soldItemSummary(Request $request)
    {
        $filters = $request->only(['start_date', 'end_date']);

        if (empty($filters['start_date']) && empty($filters['end_date'])) {
            $filters['start_date'] = date('Y-m-d');
            $filters['end_date'] = date('Y-m-d');
        }

        $soldItems = $this->saleRepository->getSoldItems($filters);
        $soldItems = $soldItems->map(function ($item) {
            return [
                'product_id' => $item->product_id,
                'total_quantity' => $item->total_quantity,
                'product' => [
                    'name' => $item->product->name ?? 'Unknown',
                ],
            ];
        });

        return Inertia::render('SoldItem/SoldItemSummary', [
            'sold_items' => $soldItems,
            'pageLabel' => 'Sold Items',
        ]);
    }

    public function solditems(Request $request)
    {
        $filters = $request->only(['contact_id', 'start_date', 'end_date', 'per_page', 'order_by', 'query', 'item_type', 'is_report']);
        $soldItems = $this->saleRepository->getSoldItems($filters);
        $contacts = Contact::select('id', 'name', 'balance')->customers()->get();

        return Inertia::render('SoldItem/SoldItem', [
            'sold_items' => $soldItems,
            'contacts' => $contacts,
            'pageLabel' => 'Sold Items',
        ]);
    }

    public function pendingSalesReceipt(Request $request, $contact_id)
    {
        $settings = \App\Models\Setting::all();
        $settingArray = $settings->pluck('meta_value', 'meta_key')->all();

        $sales = Sale::select(
            'sales.id',
            'sale_date',
            'total_amount',
            'discount',
            'amount_received',
            'status',
            'stores.address',
            'contacts.name',
            'contacts.whatsapp',
            'contacts.balance',
            'invoice_number',
            'stores.sale_prefix',
            'stores.contact_number',
            'sales.created_at'
        )
            ->where('sales.contact_id', $contact_id)
            ->when($this->currentStoreId(), fn ($query, $storeId) => $query->where('sales.store_id', $storeId))
            ->where('sales.status', 'pending')
            ->leftJoin('contacts', 'sales.contact_id', '=', 'contacts.id')
            ->join('stores', 'sales.store_id', '=', 'stores.id')
            ->get();

        $saleIds = $sales->pluck('id')->toArray();

        $completedSales = Sale::select(
            'sales.id',
            'sale_date',
            'total_amount',
            'discount',
            'amount_received',
            'status',
            'stores.address',
            'contacts.name',
            'contacts.whatsapp',
            'contacts.balance',
            'invoice_number',
            'stores.sale_prefix',
            'stores.contact_number',
            'sales.created_at'
        )
            ->where('sales.contact_id', $contact_id)
            ->when($this->currentStoreId(), fn ($query, $storeId) => $query->where('sales.store_id', $storeId))
            ->whereIn('sales.reference_id', $saleIds)
            ->leftJoin('contacts', 'sales.contact_id', '=', 'contacts.id')
            ->join('stores', 'sales.store_id', '=', 'stores.id')
            ->get();

        $sales = $sales->merge($completedSales);

        if ($sales->isEmpty()) {
            return Inertia::render('Sale/Receipt', [
                'sale' => '',
                'salesItems' => '',
                'settings' => $settingArray,
                'credit_sale' => true,
            ]);
        }

        $salesItems = \App\Models\SaleItem::select(
            'sale_items.quantity',
            'sale_items.unit_price',
            'sale_items.discount',
            'sale_items.flat_discount',
            'sale_items.free_quantity',
            'sale_items.charge_id',
            'sale_items.item_type',
            'sale_items.description',
            'sale_items.charge_type',
            'sale_items.rate_value',
            'sale_items.rate_type',
            'sale_items.sale_id',
        )
            ->whereIn('sale_items.sale_id', $saleIds)
            ->get();

        $receiptData = [
            'sale' => $sales->first(),
            'salesItems' => $salesItems,
            'settings' => $settingArray,
            'credit_sale' => true,
        ];

        return Inertia::render('Sale/Receipt', $receiptData);
    }

    public function destroy(Request $request, $id)
    {
        $sale = $this->findAccessibleSale($id, false);

        if (! $sale) {
            return response()->json(['error' => 'Sale not found'], 404);
        }

        if (! auth()->user()->hasAnyRole(['super-admin', 'admin'])) {
            return response()->json(['error' => 'Unauthorized action'], 403);
        }

        DB::beginTransaction();
        try {
            $saleItems = $sale->saleItems ?? collect();

            foreach ($saleItems as $item) {
                $product = Product::find($item->product_id);
                if ($product && $product->is_stock_managed) {
                    $stock = ProductStock::where('store_id', $sale->store_id)
                        ->where('batch_id', $item->batch_id)
                        ->first();
                    if ($stock) {
                        $restoreQty = $item->quantity + ($item->free_quantity ?? 0);
                        $stock->quantity += $restoreQty;
                        $stock->save();
                    }
                }
            }

            $this->saleRepository->delete($id);

            $user = Auth::user();
            Notification::send($user, new SaleDeleted($sale));

            DB::commit();

            return response()->json(['message' => 'Sale deleted successfully']);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getStatus(Request $request, $sale)
    {
        $sale = $this->findAccessibleSale($sale, false);

        if (! $sale) {
            return response()->json(['error' => 'Sale not found'], 404);
        }

        return response()->json([
            'status' => $sale->status,
            'payment_status' => $sale->payment_status,
            'amount_received' => $sale->amount_received,
            'total_amount' => $sale->total_amount,
        ]);
    }

    public function getReceipt(Request $request, $sale)
    {
        $this->findAccessibleSale($sale);
        $receiptData = ReceiptDataService::getReceiptData($sale);

        if (! $receiptData['sale']) {
            return response()->json(['error' => 'Sale not found'], 404);
        }

        return response()->json($receiptData);
    }

    public function sendNotification($id)
    {
        $sale = $this->findAccessibleSale($id, false);

        if (! $sale) {
            return response()->json(['error' => 'Sale not found'], 404);
        }

        $user = Auth::user();
        Notification::send($user, new SaleCreated($sale));

        return response()->json(['message' => 'Notification sent successfully']);
    }

    public function apiReceipt(Request $request, $id)
    {
        $this->findAccessibleSale($id);
        $receiptData = ReceiptDataService::getReceiptData($id);

        if (! $receiptData['sale']) {
            return response()->json(['error' => 'Sale not found'], 404);
        }

        return response()->json($receiptData);
    }

    public function getSalesExcluding(Request $request)
    {
        $excludeIds = $request->input('exclude_ids', []);
        $filters = $request->only(['start_date', 'end_date', 'status', 'per_page']);

        $sales = Sale::query()
            ->select('id', 'invoice_number', 'sale_date', 'total_amount', 'status', 'store_id')
            ->when($this->currentStoreId(), fn ($query, $storeId) => $query->where('store_id', $storeId))
            ->when(! empty($excludeIds), fn($q) => $q->whereNotIn('id', $excludeIds))
            ->when(isset($filters['start_date']) && isset($filters['end_date']), fn($q) => $q->whereBetween('sale_date', [$filters['start_date'], $filters['end_date']]))
            ->when(isset($filters['status']) && $filters['status'] !== 'all', fn($q) => $q->where('status', $filters['status']))
            ->paginate($filters['per_page'] ?? 25);

        return response()->json(['sales' => $sales]);
    }

    private function currentStoreId(): ?int
    {
        $user = Auth::user();

        return $user && ! $user->hasRole('super-admin') ? $user->store_id : null;
    }

    private function findAccessibleSale(int|string $id, bool $abortWhenMissing = true): ?Sale
    {
        $sale = Sale::query()
            ->when($this->currentStoreId(), fn ($query, $storeId) => $query->where('store_id', $storeId))
            ->find($id);

        if (! $sale && $abortWhenMissing) {
            abort(404);
        }

        return $sale;
    }
}

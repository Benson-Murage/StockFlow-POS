<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\Collection;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PosService
{
    public function getPosPageData(?int $saleId = null, bool $isReturn = false): array
    {
        $storeId = $saleId ? Sale::findOrFail($saleId)->store_id : (session('store_id') ?? Auth::user()->store_id ?? 1);
        $currentStore = Store::findOrFail($storeId);

        $contacts = Contact::select('id', 'name', 'balance')->customers()->get();
        $categories = Collection::where('collection_type', 'category')->get();
        $allCollections = Collection::all();
        $products = $this->getProducts($saleId, $isReturn);

        $miscSettings = Setting::where('meta_key', 'misc_settings')->first();
        $miscSettings = $miscSettings ? json_decode($miscSettings->meta_value, true) : [];
        $cartFirstFocus = $miscSettings['cart_first_focus'] ?? 'quantity';
        $mpesaEnabled = ($miscSettings['mpesa_enabled'] ?? 'off') === 'on';

        $defaultCharges = $this->getDefaultCharges($saleId);

        return [
            'products' => $products,
            'urlImage' => url('/storage/'),
            'customers' => $contacts,
            'currentStore' => $currentStore->name,
            'categories' => $categories,
            'all_collections' => $allCollections,
            'cart_first_focus' => $cartFirstFocus,
            'misc_settings' => $miscSettings,
            'default_charges' => $defaultCharges,
            'mpesa_enabled' => $mpesaEnabled && app(\App\Services\MpesaService::class)->isConfigured(),
            'mpesa_env_configured' => app(\App\Services\MpesaService::class)->isConfigured(),
        ];
    }

    public function getProducts(?int $saleId = null, bool $isReturn = false)
    {
        $query = Product::query();
        $query->select(
            'products.id',
            'products.image_url',
            'products.name',
            'products.is_stock_managed',
            \Illuminate\Support\Facades\DB::raw("COALESCE(pb.batch_number, 'N/A') AS batch_number"),
            \Illuminate\Support\Facades\DB::raw('COALESCE(product_stocks.quantity, 0) AS quantity'),
            \Illuminate\Support\Facades\DB::raw('COALESCE(product_stocks.quantity, 0) AS stock_quantity'),
            'pb.cost',
            'pb.price',
            'pb.id AS batch_id',
            'products.meta_data',
            'products.product_type',
            'products.alert_quantity',
            'pb.discount',
            'pb.discount_percentage'
        )
            ->leftJoin('product_batches AS pb', 'products.id', '=', 'pb.product_id')
            ->leftJoin('product_stocks', 'pb.id', '=', 'product_stocks.batch_id')
            ->where('product_stocks.store_id', session('store_id', Auth::user()->store_id ?? 1))
            ->where('pb.is_active', 1);

        if ($saleId && $isReturn) {
            $query->join('sale_items AS si', function ($join) use ($saleId) {
                $join->on('products.id', '=', 'si.product_id')
                    ->where('si.sale_id', '=', $saleId)
                    ->where(function ($q) {
                        $q->where('si.item_type', '!=', 'charge')
                            ->orWhereNull('si.item_type');
                    });
            })
            ->leftJoin('product_batches AS pb', 'products.id', '=', 'pb.product_id')
            ->leftJoin('product_stocks AS ps', 'pb.id', '=', 'si.batch_id')
            ->groupBy(
                'products.id',
                'products.image_url',
                'products.name',
                'si.discount',
                'products.is_stock_managed',
                \Illuminate\Support\Facades\DB::raw("COALESCE(pb.batch_number, 'N/A')"),
                'si.unit_cost',
                'si.unit_price',
                'si.batch_id',
                'si.quantity',
                'products.product_type',
                'products.meta_data'
            );
        } else {
            $query->groupBy(
                'products.id',
                'products.image_url',
                'products.name',
                'products.discount',
                'products.is_stock_managed',
                \Illuminate\Support\Facades\DB::raw("COALESCE(pb.batch_number, 'N/A')"),
                'pb.cost',
                'pb.price',
                'pb.id',
                'product_stocks.quantity',
                'products.product_type',
                'products.meta_data',
                'products.alert_quantity',
                'pb.discount',
                'pb.discount_percentage'
            );
        }

        $products = $query->get();

        return $products->map(function ($item) {
            if (! empty($item->image_url)) {
                $item->image_url = Storage::url($item->image_url);
            }

            return $item;
        });
    }

    private function getDefaultCharges(?int $saleId = null): array
    {
        if ($saleId) {
            return SaleItem::where('sale_id', $saleId)
                ->where('item_type', 'charge')
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->charge_id ?? $item->id ?? rand(100000, 999999),
                        'name' => $item->description ?? 'Charge',
                        'charge_type' => $item->charge_type ?? 'custom',
                        'rate_value' => $item->rate_value ?? 0,
                        'rate_type' => $item->rate_type ?? 'fixed',
                        'is_active' => true,
                    ];
                })
                ->values()
                ->toArray();
        }

        return Charge::where('is_active', true)
            ->where('is_default', true)
            ->get()
            ->map(function ($charge) {
                return [
                    'id' => $charge->id,
                    'name' => $charge->name,
                    'charge_type' => $charge->charge_type,
                    'rate_value' => $charge->rate_value,
                    'rate_type' => $charge->rate_type,
                    'is_active' => $charge->is_active,
                ];
            })
            ->toArray();
    }
}
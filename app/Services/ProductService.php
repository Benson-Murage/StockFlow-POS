<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Collection;
use App\Models\Contact;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Setting;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductService
{
    public function deleteProduct(int $productId): void
    {
        DB::transaction(function () use ($productId): void {
            $product = Product::findOrFail($productId);

            // Hide every currently sellable representation of the product,
            // while retaining rows referenced by completed sales and reports.
            ProductStock::where('product_id', $product->id)->delete();
            ProductBatch::where('product_id', $product->id)->delete();
            $product->delete();
        });
    }

    public function getProducts(array $filters)
    {
        $query = ProductBatch::query();
        $query->select(
            'products.id',
            'product_stocks.id as stock_id',
            'product_batches.is_featured',
            'product_batches.id AS batch_id',
            'products.image_url',
            'products.name',
            'products.barcode',
            \Illuminate\Support\Facades\DB::raw("COALESCE(products.sku, 'N/A') AS sku"),
            \Illuminate\Support\Facades\DB::raw("COALESCE(product_batches.batch_number, 'N/A') AS batch_number"),
            \Illuminate\Support\Facades\DB::raw("COALESCE(product_batches.expiry_date, 'N/A') AS expiry_date"),
            'product_batches.cost',
            'product_batches.price',
            'product_batches.is_active',
            \Illuminate\Support\Facades\DB::raw("COALESCE(product_stocks.quantity, '0') AS quantity"),
            'product_stocks.store_id',
            'products.alert_quantity',
            'product_batches.contact_id',
            'contacts.name as contact_name',
            'product_batches.discount',
            'product_batches.discount_percentage',
        )
            ->leftJoin('products', 'products.id', '=', 'product_batches.product_id')
            ->leftJoin('product_stocks', 'product_batches.id', '=', 'product_stocks.batch_id')
            ->leftJoin('contacts', 'product_batches.contact_id', '=', 'contacts.id');

        if (! empty($filters['alert_quantity'])) {
            $query->where('product_stocks.quantity', '<=', $filters['alert_quantity']);
        }

        if (isset($filters['store']) && ! empty($filters['store'] != 0)) {
            $query->where('product_stocks.store_id', $filters['store']);
        }

        if (isset($filters['contact_id'])) {
            $query->where('product_batches.contact_id', $filters['contact_id']);
        }

        if (isset($filters['status']) && $filters['status'] == 0) {
            $query->where('product_batches.is_active', 0);
        } elseif (isset($filters['status']) && $filters['status'] == 'alert') {
            $query->whereColumn('product_stocks.quantity', '<=', 'products.alert_quantity');
            $query->where('product_batches.is_active', 1);
        } elseif (isset($filters['status']) && $filters['status'] == 'out_of_stock') {
            $query->where('product_stocks.quantity', '<=', 0);
            $query->where('products.is_stock_managed', 1);
            $query->where('product_batches.is_active', 1);
        } else {
            $query->where('product_batches.is_active', 1);
        }

        if (! empty($filters['search_query'])) {
            $query->where(function ($query) use ($filters) {
                $query->where('products.barcode', 'LIKE', '%'.$filters['search_query'].'%')
                    ->orWhere('products.name', 'LIKE', '%'.$filters['search_query'].'%');
            });
        }

        $perPage = $filters['per_page'] ?? 100;
        $results = $query->orderBy('products.id', 'desc')->paginate($perPage);
        $results->appends($filters);

        $results->getCollection()->transform(function ($item) {
            if (! empty($item->image_url)) {
                $item->image_url = Storage::url($item->image_url);
            }

            return $item;
        });

        return $results;
    }

    public function getFormData()
    {
        $miscSettings = Setting::getMiscSettings();
        $incrementValue = Setting::where('meta_key', 'product_code_increment')->value('meta_value');
        $incrementValue = $incrementValue ? $incrementValue : 1000;

        $lastProduct = Product::latest('id')->first();
        $nextItemCode = $this->generateNextProductCode($lastProduct, $incrementValue);

        return [
            'product_code' => $nextItemCode,
            'collection' => Collection::select('id', 'name', 'collection_type')->get(),
            'contacts' => Contact::select('id', 'name')->vendors()->get(),
            'product_alert' => $miscSettings['product_alert'] ?? 3,
            'misc_setting' => $miscSettings,
        ];
    }

    public function getProductFormData(int $id)
    {
        $miscSettings = Setting::getMiscSettings();
        $collection = Collection::select('id', 'name', 'collection_type')->get();
        $product = Product::findOrFail($id);

        $metaData = $product->meta_data;
        if (in_array($product->product_type, ['reload', 'commission']) && isset($metaData['fixed_commission'])) {
            $product->fixed_commission = $metaData['fixed_commission'];
        }
        $product->meta_data = $metaData;

        if (! empty($product->image_url)) {
            $product->image_url = Storage::url($product->image_url);
        }

        $batches = ProductBatch::where('product_id', $id)
            ->select('id', 'product_id', 'batch_number', 'cost', 'price', 'discount', 'discount_percentage', 'expiry_date', 'is_active', 'is_featured', 'contact_id')
            ->with('contact:id,name')
            ->get();

        $product->batches = $batches;
        $product->collection_ids = $product->collections()->pluck('collections.id')->toArray();

        return [
            'product' => $product,
            'collection' => $collection,
            'misc_setting' => $miscSettings,
        ];
    }

    public function storeProduct(Request $request): Product
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sku' => 'nullable|string|unique:products',
            'barcode' => 'nullable|string|unique:products',
            'featured_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:10000',
            'unit' => 'nullable|string|max:100',
            'quantity' => 'required|numeric|min:0',
            'alert_quantity' => 'nullable|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'is_stock_managed' => 'boolean',
            'is_active' => 'boolean',
            'brand_id' => 'nullable|exists:collections,id',
            'category_id' => 'nullable|exists:collections,id',
            'discount' => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'collection_ids' => 'nullable|array',
            'collection_ids.*' => 'exists:collections,id',
        ]);

        $imageUrl = null;
        $attachment = null;
        if ($request->hasFile('featured_image')) {
            $folderPath = 'uploads/'.date('Y').'/'.date('m');
            $imageUrl = $request->file('featured_image')->store($folderPath, 'public');

            $attachment = Attachment::create([
                'path' => $imageUrl,
                'file_name' => $request->name,
                'size' => $request->file('featured_image')->getSize(),
                'attachment_type' => 'image',
                'alt_text' => $request->name,
                'title' => $request->name,
                'description' => $request->description ?? null,
            ]);
        }

        $metaData = $request->meta_data ?? [];
        if (in_array($request->product_type, ['reload', 'commission'])) {
            $metaData['fixed_commission'] = $request->fixed_commission ?? 0;
        }

        $product = Product::create([
            'name' => $request->name,
            'description' => $request->description,
            'sku' => $request->sku,
            'barcode' => $request->barcode,
            'image_url' => $imageUrl,
            'attachment_id' => $attachment ? $attachment->id : null,
            'unit' => $request->unit,
            'quantity' => $request->quantity,
            'alert_quantity' => $request->alert_quantity ?? 5,
            'is_stock_managed' => $request->is_stock_managed,
            'is_active' => 1,
            'brand_id' => $request->brand_id,
            'category_id' => $request->category_id,
            'product_type' => $request->product_type,
            'meta_data' => $metaData,
        ]);

        $productBatch = ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => $request->batch_number ?: 'DEFAULT',
            'expiry_date' => $request->expiry_date ? Carbon::parse($request->expiry_date)->format('Y-m-d') : null,
            'cost' => $request->cost,
            'price' => $request->price,
            'contact_id' => $request->contact_id,
            'discount' => $request->discount ?? 0,
            'discount_percentage' => $request->discount_percentage ?? 0,
        ]);

        ProductStock::create([
            'store_id' => 1,
            'batch_id' => $productBatch->id,
            'quantity' => $request->quantity,
            'product_id' => $product->id,
        ]);

        if ($request->has('collection_ids') && is_array($request->collection_ids)) {
            $product->collections()->sync($request->collection_ids);
        }

        return $product;
    }

    public function updateProduct(Request $request, int $id): Product
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sku' => 'nullable|string|unique:products,sku,' . $id,
            'barcode' => 'nullable|string|unique:products,barcode,' . $id,
            'unit' => 'nullable|string|max:100',
            'quantity' => 'required|numeric|min:0',
            'alert_quantity' => 'nullable|numeric|min:0',
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'is_stock_managed' => 'boolean',
            'is_active' => 'boolean',
            'brand_id' => 'nullable|exists:collections,id',
            'category_id' => 'nullable|exists:collections,id',
            'discount' => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'collection_ids' => 'nullable|array',
            'collection_ids.*' => 'exists:collections,id',
        ]);

        $imageUrl = $product->image_url;
        $attachmentId = $product->attachment_id;

        if ($request->hasFile('featured_image')) {
            $folderPath = 'uploads/'.date('Y').'/'.date('m');
            $imageUrl = $request->file('featured_image')->store($folderPath, 'public');

            if ($attachmentId) {
                $attachment = Attachment::find($attachmentId);
                if ($attachment) {
                    $attachment->update([
                        'path' => $imageUrl,
                        'file_name' => $request->name,
                        'size' => $request->file('featured_image')->getSize(),
                    ]);
                }
            } else {
                $attachment = Attachment::create([
                    'path' => $imageUrl,
                    'file_name' => $request->name,
                    'size' => $request->file('featured_image')->getSize(),
                    'attachment_type' => 'image',
                    'alt_text' => $request->name,
                    'title' => $request->name,
                    'description' => $request->description ?? null,
                ]);
                $attachmentId = $attachment->id;
            }
        }

        $metaData = $request->meta_data ?? [];
        if (in_array($request->product_type, ['reload', 'commission'])) {
            $metaData['fixed_commission'] = $request->fixed_commission ?? 0;
        }

        $product->update([
            'name' => $request->name,
            'description' => $request->description,
            'sku' => $request->sku,
            'barcode' => $request->barcode,
            'image_url' => $imageUrl,
            'attachment_id' => $attachmentId,
            'unit' => $request->unit,
            'quantity' => $request->quantity,
            'alert_quantity' => $request->alert_quantity ?? 5,
            'is_stock_managed' => $request->is_stock_managed,
            'is_active' => $request->is_active ?? 1,
            'brand_id' => $request->brand_id,
            'category_id' => $request->category_id,
            'product_type' => $request->product_type,
            'meta_data' => $metaData,
        ]);

        if ($request->has('collection_ids') && is_array($request->collection_ids)) {
            $product->collections()->sync($request->collection_ids);
        }

        return $product->fresh(['batches', 'stocks.store', 'attachment', 'collections']);
    }

    public function quickCreateByBarcode(Request $request): Product
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'barcode' => 'nullable|string|unique:products,barcode',
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'quantity' => 'nullable|numeric|min:0',
            'alert_quantity' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'product_type' => 'nullable|string|in:normal,reload,service',
            'store_id' => 'nullable|integer|exists:stores,id',
        ]);

        $product = Product::create([
            'name' => $validated['name'],
            'barcode' => $validated['barcode'],
            'cost' => $validated['cost'],
            'price' => $validated['price'],
            'quantity' => $validated['quantity'] ?? 0,
            'alert_quantity' => $validated['alert_quantity'] ?? 5,
            'unit' => $validated['unit'] ?? 'pcs',
            'product_type' => $validated['product_type'] ?? 'normal',
            'is_stock_managed' => true,
            'is_active' => true,
        ]);

        $batch = ProductBatch::create([
            'product_id' => $product->id,
            'batch_number' => 'DEFAULT',
            'cost' => $validated['cost'],
            'price' => $validated['price'],
            'is_active' => true,
        ]);

        $storeId = $validated['store_id'] ?? session('store_id') ?? auth()->user()->store_id ?? 1;
        ProductStock::create([
            'store_id' => $storeId,
            'batch_id' => $batch->id,
            'quantity' => $validated['quantity'] ?? 0,
            'product_id' => $product->id,
        ]);

        return $product->load('batches', 'stocks');
    }

    public function bulkUpdate(array $data): void
    {
        foreach ($data['products'] as $productData) {
            $product = Product::find($productData['id']);
            if ($product) {
                $product->update([
                    'is_active' => $productData['is_active'] ?? $product->is_active,
                    'discount' => $productData['discount'] ?? $product->discount,
                    'alert_quantity' => $productData['alert_quantity'] ?? $product->alert_quantity,
                ]);
            }
        }
    }

    public function storeNewBatch(Request $request): ProductBatch
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'batch_number' => 'required|string|max:255',
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|numeric|min:0',
            'expiry_date' => 'nullable|date',
            'is_active' => 'boolean',
            'discount' => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'contact_id' => 'nullable|exists:contacts,id',
        ]);

        return ProductBatch::create([
            'product_id' => $validated['product_id'],
            'batch_number' => $validated['batch_number'],
            'cost' => $validated['cost'],
            'price' => $validated['price'],
            'quantity' => $validated['quantity'],
            'expiry_date' => $validated['expiry_date'] ?? null,
            'is_active' => $validated['is_active'] ?? 1,
            'discount' => $validated['discount'] ?? 0,
            'discount_percentage' => $validated['discount_percentage'] ?? 0,
            'contact_id' => $validated['contact_id'] ?? null,
        ]);
    }

    public function deleteBatch(int $batchId): array
    {
        $batch = ProductBatch::with('stocks.product.sales')->find($batchId);

        if (! $batch) {
            return ['can_delete' => false, 'message' => 'Batch not found'];
        }

        if ($batch->stocks && $batch->stocks->sum('quantity') > 0) {
            return [
                'can_delete' => false,
                'message' => 'Batch has stock',
                'details' => 'Cannot delete batch with stock',
            ];
        }

        return ['can_delete' => true, 'message' => 'Batch can be deleted'];
    }

    private function generateNextProductCode(?Product $lastProduct, int $incrementValue): int
    {
        do {
            $nextItemCode = $lastProduct ? ((int) $lastProduct->id + (int) $incrementValue + 1) : (int) $incrementValue + 1;
            $lastProduct = Product::where('barcode', $nextItemCode)->first();
            $incrementValue++;
        } while ($lastProduct);

        return $nextItemCode;
    }
}

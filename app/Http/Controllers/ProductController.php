<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Setting;
use App\Repositories\Contracts\ProductRepositoryInterface;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function __construct(private ProductService $productService) {}

    public function index(Request $request)
    {
        $filters = $request->only(['store', 'search_query', 'status', 'alert_quantity', 'per_page', 'contact_id']);
        $products = $this->productService->getProducts($filters);

        $stores = \App\Models\Store::select('id', 'name')->get();
        $contacts = \App\Models\Contact::select('id', 'name', 'balance')->vendors()->get();

        return Inertia::render('Product/Product', [
            'products' => $products,
            'stores' => $stores,
            'pageLabel' => 'Products',
            'remember' => true,
            'contacts' => $contacts,
        ]);
    }

    public function create()
    {
        $data = $this->productService->getFormData();

        return Inertia::render('Product/ProductForm', [
            'collection' => $data['collection'],
            'product_code' => $data['product_code'],
            'pageLabel' => 'Product Details',
            'contacts' => $data['contacts'],
            'product_alert' => $data['product_alert'],
            'misc_setting' => $data['misc_setting'],
        ]);
    }

    public function find($id)
    {
        $data = $this->productService->getProductFormData($id);

        return Inertia::render('Product/ProductForm', [
            'collection' => $data['collection'],
            'product' => $data['product'],
            'pageLabel' => 'Product Details',
            'misc_setting' => $data['misc_setting'],
        ]);
    }

    public function store(Request $request)
    {
        $product = $this->productService->storeProduct($request);

        return redirect()->route('products.index')->with('success', 'Product created successfully!');
    }

    public function quickCreateByBarcode(Request $request)
    {
        $product = $this->productService->quickCreateByBarcode($request);

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully!',
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'barcode' => $product->barcode,
                'sku' => $product->sku,
                'image_url' => null,
                'is_stock_managed' => (int) $product->is_stock_managed,
                'batch_number' => $product->batches->first()->batch_number ?? 'DEFAULT',
                'batch_id' => $product->batches->first()->id ?? null,
                'cost' => (float) ($product->batches->first()->cost ?? 0),
                'price' => (float) ($product->batches->first()->price ?? 0),
                'quantity' => (float) ($product->stocks->first()->quantity ?? 0),
                'stock_quantity' => (float) ($product->stocks->first()->quantity ?? 0),
                'product_type' => $product->product_type,
                'alert_quantity' => (int) $product->alert_quantity,
                'discount' => 0,
                'discount_percentage' => 0,
                'meta_data' => $product->meta_data,
            ],
        ]);
    }

    public function update(Request $request, $id)
    {
        $this->productService->updateProduct($request, (int) $id);

        return redirect()->route('products.index')->with('success', 'Product updated successfully!');
    }

    public function destroy(int $id): JsonResponse
    {
        $this->productService->deleteProduct($id);

        return response()->json([
            'message' => 'Product deleted successfully.',
        ]);
    }

    public function searchProduct(Request $request)
    {
        $searchQuery = $request->input('search_query');
        $isPurchase = $request->input('is_purchase', 0);

        $products = Product::select(
            'products.id',
            'products.image_url',
            'products.name',
            'products.barcode',
            'products.is_stock_managed',
            \Illuminate\Support\Facades\DB::raw("COALESCE(product_batches.batch_number, 'N/A') AS batch_number"),
            'product_batches.cost',
            'product_batches.price',
            'product_batches.id AS batch_id',
            \Illuminate\Support\Facades\DB::raw('COALESCE(product_stocks.quantity, 0) AS quantity'),
            \Illuminate\Support\Facades\DB::raw('COALESCE(product_stocks.quantity, 0) AS stock_quantity'),
            'products.meta_data',
            'products.product_type',
            'products.alert_quantity',
            'product_batches.discount',
            'product_batches.discount_percentage',
        )
            ->leftJoin('product_batches', 'products.id', '=', 'product_batches.product_id')
            ->leftJoin('product_stocks', 'product_batches.id', '=', 'product_stocks.batch_id')
            ->leftJoin('collections', 'products.category_id', '=', 'collections.id')
            ->where('product_batches.is_active', 1)
            ->where(function ($query) use ($searchQuery) {
                $query->where('barcode', 'like', $searchQuery.'%')
                    ->orWhere('sku', 'like', '%'.$searchQuery.'%')
                    ->orWhere('products.name', 'like', '%'.$searchQuery.'%');
            });

        if ($isPurchase == 0) {
            $products = $products->where('product_stocks.store_id', session('store_id', Auth::user()->store_id));
        }

        $products = $products
            ->groupBy(
                'products.id',
                'product_batches.id',
                'product_batches.batch_number',
                'product_stocks.quantity',
                'products.image_url',
                'products.name',
                'products.discount',
                'products.is_stock_managed',
                'product_batches.cost',
                'product_batches.price',
                'products.barcode',
                'products.sku',
                'products.meta_data',
                'products.product_type',
                'products.alert_quantity',
                'product_batches.discount',
                'product_batches.discount_percentage',
            )
            ->limit(10)->get();

        $products = $products->map(function ($item) {
            if (! empty($item->image_url)) {
                $item->image_url = Storage::url($item->image_url);
            }

            return $item;
        });

        return response()->json([
            'products' => $products,
        ]);
    }

    public function storeNewBatch(Request $request)
    {
        $result = $this->productService->storeNewBatch($request);

        return response()->json([
            'message' => 'Batch created successfully',
            'batch_id' => $result->id,
            'batch' => $result,
        ]);
    }

    public function checkBatch(Request $request)
    {
        $cost = $request->input('cost');
        $batchNumber = $request->input('batch_number');
        $productId = $request->input('id');

        $batch = ProductBatch::where('product_id', $productId)
            ->where('batch_number', $batchNumber)
            ->first();

        $product = Product::find($productId);

        $status = 'new';
        $message = 'New batch created';
        $batchResponse = null;

        if ($batch && $product->product_type == 'simple') {
            if ($batch->cost == $cost) {
                $status = 'existing';
                $message = 'Batch found';
                $batchResponse = $batch;
            } else {
                $status = 'invalid';
                $message = 'Batch with different cost, please create a new batch';
                $batchResponse = null;
            }
        }

        return response()->json([
            'message' => $message,
            'status' => $status,
            'batch' => $batchResponse,
        ]);
    }

    public function updateBatch(Request $request, $id)
    {
        $batch = ProductBatch::findOrFail($id);

        $validatedData = $request->validate([
            'batch_number' => [
                'required',
                'string',
                'max:255',
                'unique:product_batches,batch_number,'.$id.',id,product_id,'.$batch->product_id,
            ],
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        $updateData = [
            'batch_number' => $validatedData['batch_number'],
            'cost' => $validatedData['cost'],
            'price' => $validatedData['price'],
            'is_active' => $request->is_active ?? 0,
            'is_featured' => $request->is_featured ?? 0,
            'contact_id' => $request->contact_id,
            'discount' => $validatedData['discount'] ?? 0,
            'discount_percentage' => $validatedData['discount_percentage'] ?? 0,
            'expiry_date' => $request->expiry_date ? \Carbon\Carbon::parse($request->expiry_date)->format('Y-m-d') : null,
        ];

        $batch->update($updateData);

        return response()->json([
            'message' => 'Batch updated successfully!',
            'batch' => $batch,
        ], 200);
    }

    public function toggleFeatured(Request $request, $batch_id)
    {
        $batch = ProductBatch::findOrFail($batch_id);

        $batch->update([
            'is_featured' => ! $batch->is_featured,
        ]);

        return response()->json([
            'success' => true,
            'is_featured' => (bool) $batch->is_featured,
            'message' => $batch->is_featured ? 'Product marked as featured' : 'Product removed from featured',
        ], 200);
    }

    public function deleteBatch($batch_id)
    {
        $result = $this->productService->deleteBatch($batch_id);

        if ($result['can_delete']) {
            ProductBatch::findOrFail($batch_id)->delete();

            return response()->json([
                'message' => 'Batch deleted successfully',
            ], 200);
        }

        return response()->json([
            'message' => $result['message'],
            'details' => $result['details'],
        ], 422);
    }

    public function getProductsResponse($store_id)
    {
        $filters = ['store' => $store_id];
        $products = $this->productService->getProducts($filters);

        return response()->json([
            'products' => $products,
        ], 200);
    }

    public function getBarcode($batch_id)
    {
        $product = ProductBatch::select('products.name', 'products.barcode', 'product_batches.price', 'product_batches.discount', 'product_batches.discount_percentage')
            ->join('products', 'product_batches.product_id', '=', 'products.id')
            ->where('product_batches.id', $batch_id)
            ->first();

        $settings = Setting::whereIn('meta_key', [
            'show_barcode_store',
            'show_barcode_product_price',
            'show_barcode_product_name',
            'barcode_settings',
            'shop_logo',
        ])->get();
        $settingArray = $settings->pluck('meta_value', 'meta_key')->all();
        if (! empty($settingArray['shop_logo'])) {
            $settingArray['shop_logo'] = Storage::url($settingArray['shop_logo']);
        }

        $templateName = 'barcode-template.html';
        $templatePath = storage_path("app/public/templates/{$templateName}");
        $content = File::exists($templatePath) ? File::get($templatePath) : '';

        $template = Setting::where('meta_key', 'barcode-template')->first();

        return Inertia::render('Product/Barcode', [
            'product' => $product,
            'barcode_settings' => $settingArray,
            'template' => $content,
        ]);
    }

    public function barcodeV2($batch_id)
    {
        $batch = ProductBatch::with('product')->find($batch_id);

        if (! $batch || ! $batch->product) {
            abort(404);
        }

        $product = $batch->product;
        $product->selling_price = $batch->price;
        $product->batch_number = $batch->batch_number;

        return Inertia::render('Product/BarcodeV2', [
            'product' => $product,
        ]);
    }

    public function getBatches($product_id)
    {
        $batches = ProductBatch::where('product_id', $product_id)
            ->select('id', 'product_id', 'batch_number', 'cost', 'price', 'discount', 'discount_percentage', 'expiry_date', 'is_active', 'is_featured', 'contact_id')
            ->with('contact:id,name')
            ->get();

        return response()->json([
            'batches' => $batches,
        ]);
    }

    public function bulkUpdate(Request $request)
    {
        $this->productService->bulkUpdate($request->all());

        return response()->json([
            'success' => true,
            'message' => count($request->product_ids).' products updated successfully',
        ], 200);
    }
}

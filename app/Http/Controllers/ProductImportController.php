<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductStock;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImportController extends Controller
{
    /**
     * The canonical CSV column order for both template and export/import.
     * Includes all product fields plus supplier information.
     */
    private const COLUMNS = [
        'name',
        'barcode',
        'sku',
        'category',
        'cost',
        'price',
        'quantity',
        'alert_quantity',
        'unit',
        'is_stock_managed',
        'supplier_name',
        'supplier_email',
        'supplier_phone',
        'supplier_tax_id',
        'supplier_contact',
        'supplier_reference',
        'supplier_notes',
    ];

    /**
     * Download a blank CSV template with headers and one example row.
     */
    public function template(): StreamedResponse
    {
        $filename = 'product-import-template.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::COLUMNS);
            fputcsv($out, [
                'Coca Cola 500ml', '5449000000996', 'CC-500', 'Drinks',
                '25', '40', '100', '10', 'pcs', '1',
                'Acme Corp', 'acme@example.com', '+1234567890', 'Tax123', 'Jane Doe', '', '',
            ]);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Export products (one row per batch) as a CSV in the import format,
     * so an exported file can be edited and re-imported.
     */
    public function export(Request $request): StreamedResponse
    {
        $storeId = $request->input('store_id') ?: session('store_id') ?: (Auth::user()->store_id ?? null);

        $filename = 'products-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($storeId) {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::COLUMNS);

            $query = ProductBatch::query()
                ->select(
                    'products.name',
                    'products.barcode',
                    'products.sku',
                    'products.unit',
                    'products.is_stock_managed',
                    'products.alert_quantity',
                    'products.category_id',
                    'products.supplier_reference',
                    'products.supplier_notes',
                    'product_batches.cost',
                    'product_batches.price',
                    DB::raw('COALESCE(product_stocks.quantity, 0) AS quantity'),
                    'collections.name AS category_name',
                    'contacts.name AS supplier_name',
                    'contacts.email AS supplier_email',
                    'contacts.phone AS supplier_phone',
                    DB::raw('NULL AS supplier_tax_id'),
                    DB::raw('NULL AS supplier_contact'),
                )
                ->leftJoin('products', 'products.id', '=', 'product_batches.product_id')
                ->leftJoin('product_stocks', function ($join) use ($storeId) {
                    $join->on('product_batches.id', '=', 'product_stocks.batch_id');
                    if ($storeId) {
                        $join->where('product_stocks.store_id', '=', $storeId);
                    }
                })
                ->leftJoin('collections', 'products.category_id', '=', 'collections.id')
                ->leftJoin('contacts', 'products.supplier_id', '=', 'contacts.id')
                ->orderBy('products.name');

            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->name,
                        $row->barcode,
                        $row->sku,
                        $row->category_name,
                        $row->cost,
                        $row->price,
                        $row->quantity,
                        $row->alert_quantity,
                        $row->unit,
                        (int) $row->is_stock_managed,
                        $row->supplier_name ?? '',
                        $row->supplier_email ?? '',
                        $row->supplier_phone ?? '',
                        $row->supplier_tax_id ?? '',
                        $row->supplier_contact ?? '',
                        $row->supplier_reference ?? '',
                        $row->supplier_notes ?? '',
                    ]);
                }
            });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Import products from an uploaded CSV.
     *
     * Behavior:
     *  - Matches existing products by barcode; existing rows are UPDATED, new ones CREATED.
     *  - Missing categories are auto-created.
     *  - Opening stock lands in the active store.
     *  - Each row is validated individually; bad rows are skipped and reported,
     *    so one bad row never fails the whole file.
     */
    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $storeId = session('store_id')
            ?? (Auth::user() ? Auth::user()->store_id : null)
            ?? optional(Store::first())->id;

        if (! $storeId) {
            return response()->json([
                'success' => false,
                'message' => 'No active store found. Please set up a store first.',
            ], 422);
        }

        $path = $request->file('csv_file')->getRealPath();
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return response()->json(['success' => false, 'message' => 'Could not read the uploaded file.'], 422);
        }

        // Read + normalize header row.
        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);

            return response()->json(['success' => false, 'message' => 'The file is empty.'], 422);
        }
        $header = array_map(fn ($h) => Str::of($h)->trim()->lower()->replace(' ', '_')->__toString(), $header);
        // Strip a UTF-8 BOM if present on the first header.
        if (isset($header[0])) {
            $header[0] = preg_replace('/^\x{FEFF}/u', '', $header[0]);
        }

        if (! in_array('name', $header, true) || ! in_array('price', $header, true)) {
            fclose($handle);

            return response()->json([
                'success' => false,
                'message' => 'Invalid CSV. Required columns include at least "name" and "price". Download the template for the correct format.',
            ], 422);
        }

        $created = 0;
        $updated = 0;
        $errors = [];
        $rowNumber = 1; // header was row 1

        // Cache categories by lowercase name to avoid repeated lookups.
        $categoryCache = [];

        while (($data = fgetcsv($handle)) !== false) {
            $rowNumber++;

            // Skip fully blank lines.
            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $row = $this->mapRow($header, $data);

            $name = trim((string) ($row['name'] ?? ''));
            $barcode = trim((string) ($row['barcode'] ?? ''));
            $price = $row['price'] ?? null;
            $cost = $row['cost'] ?? 0;

            // Per-row validation.
            if ($name === '') {
                $errors[] = ['row' => $rowNumber, 'error' => 'Missing name'];

                continue;
            }
            if (! is_numeric($price)) {
                $errors[] = ['row' => $rowNumber, 'error' => 'Invalid or missing price'];

                continue;
            }
            if ($cost !== '' && $cost !== null && ! is_numeric($cost)) {
                $errors[] = ['row' => $rowNumber, 'error' => 'Invalid cost'];

                continue;
            }

            $quantity = is_numeric($row['quantity'] ?? null) ? (float) $row['quantity'] : 0;
            $alertQty = is_numeric($row['alert_quantity'] ?? null) ? (float) $row['alert_quantity'] : 5;
            $isStockManaged = $this->parseBool($row['is_stock_managed'] ?? '1');
            $unit = trim((string) ($row['unit'] ?? '')) ?: null;

            try {
                DB::transaction(function () use (
                    $row, $name, $barcode, $cost, $price, $quantity, $alertQty,
                    $isStockManaged, $unit, $storeId, &$categoryCache, &$created, &$updated
                ) {
                    // Resolve / auto-create category.
                    $categoryId = null;
                    $categoryName = trim((string) ($row['category'] ?? ''));
                    if ($categoryName !== '') {
                        $key = Str::lower($categoryName);
                        if (! isset($categoryCache[$key])) {
                            $categoryCache[$key] = Collection::firstOrCreate(
                                ['name' => $categoryName, 'collection_type' => 'category'],
                                ['slug' => Str::slug($categoryName)]
                            )->id;
                        }
                        $categoryId = $categoryCache[$key];
                    }

                    // Find existing product by barcode (only when a barcode is supplied).
                    $product = $barcode !== ''
                        ? Product::where('barcode', $barcode)->first()
                        : null;

                    if ($product) {
                        // UPDATE existing product.
                        $supplierId = $this->findOrCreateSupplier($row);
                        $product->update([
                            'name' => $name,
                            'unit' => $unit ?? $product->unit,
                            'alert_quantity' => $alertQty,
                            'is_stock_managed' => $isStockManaged,
                            'category_id' => $categoryId ?? $product->category_id,
                            'supplier_id' => $supplierId ?? $product->supplier_id,
                            'supplier_reference' => trim((string) ($row['supplier_reference'] ?? '')) ?: $product->supplier_reference,
                            'supplier_notes' => trim((string) ($row['supplier_notes'] ?? '')) ?: $product->supplier_notes,
                        ]);

                        $batch = ProductBatch::where('product_id', $product->id)
                            ->orderBy('id')
                            ->first();

                        if ($batch) {
                            $batch->update(['cost' => $cost === '' ? $batch->cost : $cost, 'price' => $price]);
                        } else {
                            $batch = ProductBatch::create([
                                'product_id' => $product->id,
                                'batch_number' => 'DEFAULT',
                                'cost' => $cost === '' ? 0 : $cost,
                                'price' => $price,
                                'is_active' => 1,
                            ]);
                        }

                        // Set stock to the given quantity for the active store.
                        $stock = ProductStock::where('batch_id', $batch->id)
                            ->where('store_id', $storeId)
                            ->lockForUpdate()
                            ->first();
                        if ($stock) {
                            $stock->update(['quantity' => $quantity]);
                        } else {
                            ProductStock::create([
                                'store_id' => $storeId,
                                'batch_id' => $batch->id,
                                'product_id' => $product->id,
                                'quantity' => $quantity,
                            ]);
                        }

                        $updated++;
                    } else {
                    // CREATE new product + batch + stock.
                    $supplierId = $this->findOrCreateSupplier($row);
                    $product = Product::create([
                        'name' => $name,
                        'barcode' => $barcode !== '' ? $barcode : null,
                        'sku' => trim((string) ($row['sku'] ?? '')) ?: null,
                        'unit' => $unit,
                        'quantity' => $quantity,
                        'alert_quantity' => $alertQty,
                        'is_stock_managed' => $isStockManaged,
                        'is_active' => 1,
                        'category_id' => $categoryId,
                        'product_type' => 'normal',
                        'meta_data' => [],
                        'supplier_id' => $supplierId,
                        'supplier_reference' => trim((string) ($row['supplier_reference'] ?? '')) ?: null,
                        'supplier_notes' => trim((string) ($row['supplier_notes'] ?? '')) ?: null,
                    ]);

                    $batch = ProductBatch::create([
                        'product_id' => $product->id,
                        'batch_number' => 'DEFAULT',
                        'cost' => $cost === '' ? 0 : $cost,
                        'price' => $price,
                        'is_active' => 1,
                    ]);

                    ProductStock::create([
                        'store_id' => $storeId,
                        'batch_id' => $batch->id,
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                    ]);

                    if ($categoryId) {
                        $product->collections()->syncWithoutDetaching([$categoryId]);
                    }

                    $created++;
                    }
                });
            } catch (\Throwable $e) {
                $errors[] = ['row' => $rowNumber, 'error' => $e->getMessage()];
            }
        }

        fclose($handle);

        return response()->json([
            'success' => true,
            'created' => $created,
            'updated' => $updated,
            'failed' => count($errors),
            'errors' => array_slice($errors, 0, 50), // cap the payload
            'message' => "Import complete: {$created} created, {$updated} updated, ".count($errors).' failed.',
        ]);
    }

    /**
     * Find or create a vendor contact based on CSV row data.
     */
    private function findOrCreateSupplier(array $row): ?int
    {
        $supplierName = trim((string) ($row['supplier_name'] ?? ''));
        if ($supplierName === '') {
            return null;
        }

        $vendor = Contact::where('name', $supplierName)->where('type', 'vendor')->first();
        if ($vendor) {
            return $vendor->id;
        }

        $vendor = Contact::create([
            'name' => $supplierName,
            'email' => trim((string) ($row['supplier_email'] ?? '')) ?: null,
            'phone' => trim((string) ($row['supplier_phone'] ?? '')) ?: null,
            'address' => trim((string) ($row['supplier_address'] ?? '')) ?: null,
            'type' => 'vendor',
            'balance' => is_numeric($row['supplier_balance'] ?? null) ? (float) $row['supplier_balance'] : 0,
        ]);

        return $vendor->id;
    }

    /**
     * Map a data row to an associative array keyed by header names.
     */
    private function mapRow(array $header, array $data): array
    {
        $row = [];
        foreach ($header as $i => $key) {
            $row[$key] = $data[$i] ?? null;
        }

        return $row;
    }

    /**
     * Parse a loose boolean from CSV ("1", "yes", "true", "y").
     */
    private function parseBool($value): bool
    {
        $v = Str::lower(trim((string) $value));

        return in_array($v, ['1', 'yes', 'true', 'y', 'on'], true) || $v === '';
    }
}

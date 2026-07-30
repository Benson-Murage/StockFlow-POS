<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class ReceiptService
{
    public function getReceiptData(int $saleId): array
    {
        $sale = Sale::find($saleId);

        if (! $sale) {
            return ['sale' => null, 'salesItems' => [], 'settings' => []];
        }

        $settings = Setting::all();
        $settingArray = $settings->pluck('meta_value', 'meta_key')->all();

        if (! empty($settingArray['shop_logo'])) {
            $settingArray['shop_logo'] = Storage::url($settingArray['shop_logo']);
        }

        $salesItems = $sale->saleItems()->get();

        return [
            'sale' => $sale,
            'salesItems' => $salesItems,
            'settings' => $settingArray,
        ];
    }

    public function formatQuantity(float $quantity): string
    {
        if (fmod($quantity, 1) !== 0.0) {
            return number_format($quantity, 2);
        }

        return (string) (int) $quantity;
    }
}
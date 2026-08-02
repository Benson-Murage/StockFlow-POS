<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Setting;
use App\Models\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class SettingService
{
    public function getAllSettings(): array
    {
        $settings = Setting::all();
        $settingArray = $settings->pluck('meta_value', 'meta_key')->all();

        if (! empty($settingArray['shop_logo'])) {
            $settingArray['shop_logo'] = Storage::url($settingArray['shop_logo']);
        }
        if (! empty($settingArray['app_icon'])) {
            $settingArray['app_icon'] = Storage::url($settingArray['app_icon']);
        }
        $settingArray['tinymce'] = asset('tinymce/tinymce.min.js');

        return $settingArray;
    }

    public function getMiscSettings(): array
    {
        $settings = Setting::whereIn('meta_key', [
            'product_alert',
            'low_stock_alert',
            'expiry_alert_days',
            'barcode_type',
            'receipt_type',
            'receipt_width',
            'receipt_font_size',
            'currency',
            'currency_position',
            'date_format',
            'time_format',
            'app_icon',
            'shop_logo',
        ])->get();

        return $settings->pluck('meta_value', 'meta_key')->all();
    }

    public function getQuoteTemplateData(): array
    {
        $id = 2;
        $settingArray = $this->getAllSettings();

        $sale = Sale::select(
            'sales.id',
            'contact_id',
            'sale_date',
            'total_amount',
            'discount',
            'amount_received',
            'profit_amount',
            'status',
            'stores.address',
            'contacts.name',
            'sales.created_by',
            'invoice_number',
            'stores.sale_prefix',
            'stores.contact_number',
            'sales.created_at'
        )
            ->leftJoin('contacts', 'sales.contact_id', '=', 'contacts.id')
            ->join('stores', 'sales.store_id', '=', 'stores.id')
            ->where('sales.id', $id)
            ->first();

        $user = \App\Models\User::find($sale ? $sale->created_by : null);

        $salesItems = \App\Models\SaleItem::select(
            'sale_items.quantity',
            'sale_items.unit_price',
            'sale_items.discount',
            'products.name',
        )
            ->leftJoin('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sale_items.sale_id', $id)
            ->get();

        $templateName = 'quote-template.html';
        $templatePath = storage_path("app/public/templates/{$templateName}");
        $content = File::exists($templatePath) ? File::get($templatePath) : '';

        return [
            'template' => $content,
            'sale' => $sale,
            'salesItems' => $salesItems,
            'settings' => $settingArray,
            'user_name' => $user ? $user->name : '',
            'template_name' => $templateName,
        ];
    }

    public function getReceiptTemplateData(): array
    {
        $id = 2;
        $settingArray = $this->getAllSettings();

        $sale = Sale::select(
            'sales.id',
            'contact_id',
            'sale_date',
            'total_amount',
            'discount',
            'amount_received',
            'profit_amount',
            'status',
            'stores.address',
            'contacts.name',
            'sales.created_by',
            'invoice_number',
            'stores.sale_prefix',
            'stores.contact_number',
            'sales.created_at'
        )
            ->leftJoin('contacts', 'sales.contact_id', '=', 'contacts.id')
            ->join('stores', 'sales.store_id', '=', 'stores.id')
            ->where('sales.id', $id)
            ->first();

        $user = \App\Models\User::find($sale ? $sale->created_by : null);

        $salesItems = \App\Models\SaleItem::select(
            'sale_items.quantity',
            'sale_items.unit_price',
            'sale_items.discount',
            'products.name',
        )
            ->leftJoin('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sale_items.sale_id', $id)
            ->get();

        $templateName = 'receipt-template.html';
        $templatePath = storage_path("app/public/templates/{$templateName}");
        $content = File::exists($templatePath) ? File::get($templatePath) : '';

        return [
            'template' => $content,
            'sale' => $sale,
            'salesItems' => $salesItems,
            'settings' => $settingArray,
            'user_name' => $user ? $user->name : '',
            'template_name' => $templateName,
        ];
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all();
        $settingArray = $settings->pluck('meta_value', 'meta_key')->all();

        if (! empty($settingArray['shop_logo'])) {
            $settingArray['shop_logo'] = \Illuminate\Support\Facades\Storage::url($settingArray['shop_logo']);
        }
        if (! empty($settingArray['app_icon'])) {
            $settingArray['app_icon'] = \Illuminate\Support\Facades\Storage::url($settingArray['app_icon']);
        }
        $settingArray['tinymce'] = asset('tinymce/tinymce.min.js');

        // Render the 'Settings' component with data
        return Inertia::render('Settings/Settings', [
            'settings' => $settingArray,
            'pageLabel' => 'Settings',
        ]);
    }

    public function quoteTemplate()
    {
        $id = 2;

        $settings = Setting::all();
        $settingArray = $settings->pluck('meta_value', 'meta_key')->all();
        if (! empty($settingArray['shop_logo'])) {
            $settingArray['shop_logo'] = \Illuminate\Support\Facades\Storage::url($settingArray['shop_logo']);
        }
        if (! empty($settingArray['app_icon'])) {
            $settingArray['app_icon'] = \Illuminate\Support\Facades\Storage::url($settingArray['app_icon']);
        }
        $sale = \App\Models\Sale::select(
            'sales.id',
            'contact_id',            // Customer ID
            'sale_date',              // Sale date
            'total_amount',           // Total amount (Total amount after discount [net_total - discount])
            'discount',                // Discount
            'amount_received',         // Amount received
            'profit_amount',          // Profit amount
            'status',                  // Sale status
            'stores.address',
            'contacts.name', // Customer name from contacts
            'sales.created_by',
            'invoice_number',
            'stores.sale_prefix',
            'stores.contact_number',
            'sales.created_at'
        )
            ->leftJoin('contacts', 'sales.contact_id', '=', 'contacts.id') // Join with contacts table using customer_id
            ->join('stores', 'sales.store_id', '=', 'stores.id')
            ->where('sales.id', $id)
            ->first();

        $user = \App\Models\User::find($sale->created_by);

        $salesItems = \App\Models\SaleItem::select(
            'sale_items.quantity',
            'sale_items.unit_price',
            'sale_items.discount',
            'products.name',
        )
            ->leftJoin('products', 'sale_items.product_id', '=', 'products.id') // Join with contacts table using customer_id
            ->where('sale_items.sale_id', $id)
            ->get();

        $templateName = 'quote-template.html'; // or get this from the request
        $templatePath = storage_path("app/public/templates/{$templateName}");
        $content = File::exists($templatePath) ? File::get($templatePath) : '';

        // $templatePath = resource_path('views/templates/quote-template.html');
        // $content = File::exists($templatePath) ? File::get($templatePath) : '';

        return Inertia::render('Settings/QuoteTemplate', [
            'pageLabel' => 'Quote Template',
            'template' => $content,
            'sale' => $sale,
            'salesItems' => $salesItems,
            'settings' => $settingArray,
            'user_name' => $user->name,
            'template_name' => $templateName,
        ]);
    }

    public function receiptTemplate()
    {
        $id = 2;

        $settings = Setting::all();
        $settingArray = $settings->pluck('meta_value', 'meta_key')->all();
        if (! empty($settingArray['shop_logo'])) {
            $settingArray['shop_logo'] = \Illuminate\Support\Facades\Storage::url($settingArray['shop_logo']);
        }
        if (! empty($settingArray['app_icon'])) {
            $settingArray['app_icon'] = \Illuminate\Support\Facades\Storage::url($settingArray['app_icon']);
        }
        $sale = \App\Models\Sale::select(
            'sales.id',
            'contact_id',            // Customer ID
            'sale_date',              // Sale date
            'total_amount',           // Total amount (Total amount after discount [net_total - discount])
            'discount',                // Discount
            'amount_received',         // Amount received
            'profit_amount',          // Profit amount
            'status',                  // Sale status
            'stores.address',
            'contacts.name', // Customer name from contacts
            'sales.created_by',
            'invoice_number',
            'stores.sale_prefix',
            'stores.contact_number',
            'sales.created_at'
        )
            ->leftJoin('contacts', 'sales.contact_id', '=', 'contacts.id') // Join with contacts table using customer_id
            ->join('stores', 'sales.store_id', '=', 'stores.id')
            ->where('sales.id', $id)
            ->first();

        $user = \App\Models\User::find($sale->created_by);

        $salesItems = \App\Models\SaleItem::select(
            'sale_items.quantity',
            'sale_items.unit_price',
            'sale_items.discount',
            'products.name',
        )
            ->leftJoin('products', 'sale_items.product_id', '=', 'products.id') // Join with contacts table using customer_id
            ->where('sale_items.sale_id', $id)
            ->get();

        $templateName = 'receipt-template.html'; // or get this from the request
        $templatePath = storage_path("app/public/templates/{$templateName}");
        $content = File::exists($templatePath) ? File::get($templatePath) : '';

        // $templatePath = resource_path('views/templates/quote-template.html');
        // $content = File::exists($templatePath) ? File::get($templatePath) : '';

        return Inertia::render('Settings/QuoteTemplate', [
            'pageLabel' => 'Receipt Template',
            'template' => $content,
            'sale' => $sale,
            'salesItems' => $salesItems,
            'settings' => $settingArray,
            'user_name' => $user->name,
            'template_name' => $templateName,
        ]);
    }

    public function barcodeTemplate()
    {
        $settings = Setting::whereIn('meta_key', [
            'show_barcode_store',
            'show_barcode_product_price',
            'show_barcode_product_name',
            'barcode_settings',
            'shop_logo',
        ])->get();
        $settingArray = $settings->pluck('meta_value', 'meta_key')->all();
        if (! empty($settingArray['shop_logo'])) {
            $settingArray['shop_logo'] = \Illuminate\Support\Facades\Storage::url($settingArray['shop_logo']);
        }
        if (! empty($settingArray['app_icon'])) {
            $settingArray['app_icon'] = \Illuminate\Support\Facades\Storage::url($settingArray['app_icon']);
        }

        $templateName = 'barcode-template.html'; // or get this from the request
        $templatePath = storage_path("app/public/templates/{$templateName}");
        $content = File::exists($templatePath) ? File::get($templatePath) : '';

        $product = [
            'name' => 'ABC Product - XML',       // Product name
            'barcode' => '8718719850268',    // Product barcode
            'price' => 1000,           // Price from the product batch
        ];

        // $templatePath = resource_path('views/templates/quote-template.html');
        // $content = File::exists($templatePath) ? File::get($templatePath) : '';

        return Inertia::render('Settings/BarcodeTemplate', [
            'pageLabel' => 'Barcode Template',
            'template' => $content,
            'barcode_settings' => $settingArray,
            'product' => $product,
            'template_name' => $templateName,
        ]);
    }

    public function customCSS()
    {
        $templatePath = public_path('css/custom.css');
        $content = File::exists($templatePath) ? File::get($templatePath) : '';

        // $templatePath = resource_path('views/templates/quote-template.html');
        // $content = File::exists($templatePath) ? File::get($templatePath) : '';

        return Inertia::render('Settings/CustomCSS', [
            'pageLabel' => 'Custom CSS',
            'customCSS' => $content,
        ]);
    }

    public function updateCustomCSS(Request $request)
    {
        $validated = $request->validate([
            'template' => 'required|string',
        ]);

        $filePath = public_path('css/custom.css');
        file_put_contents($filePath, $request->template);

        return response()->json(['message' => 'Template updated successfully!'], 200);
    }

    public function updateTemplate(Request $request)
    {
        $validated = $request->validate([
            'template' => 'required|string',
            'template_name' => 'required|alpha_dash|max:255',
        ]);

        $templateName = $validated['template_name'];
        $allowedTemplates = ['quote-template.html', 'receipt-template.html', 'barcode-template.html'];

        if (! in_array($templateName, $allowedTemplates)) {
            return response()->json(['message' => 'Invalid template name'], 422);
        }

        $templatePath = storage_path("app/public/templates/{$templateName}");
        File::put($templatePath, $validated['template']);

        return response()->json(['message' => 'Template updated successfully!'], 200);
    }

    public function update(Request $request)
    {
        $setting_type = $request->setting_type;
        $settingsData = $request->only(['sale_receipt_note', 'shop_name', 'sale_print_padding_right', 'sale_print_padding_left', 'sale_print_font', 'show_barcode_store', 'show_barcode_product_price', 'show_barcode_product_name', 'show_receipt_shop_name', 'sale_receipt_second_note', 'auto_open_print_dialog']);

        if ($setting_type == 'shop_information') {
            $request->validate([
                'shop_name' => 'required|string',
                'shop_logo' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);
        } elseif ($setting_type == 'currency') {
            $currencySettings = [
                'currency_symbol' => $request->input('currency_symbol'),
                'currency_code' => $request->input('currency_code'),
                'symbol_position' => $request->input('symbol_position'),
                'decimal_separator' => $request->input('decimal_separator'),
                'thousands_separator' => $request->input('thousands_separator'),
                'decimal_places' => $request->input('decimal_places'),
                'negative_format' => $request->input('negative_format'),
                'show_currency_code' => $request->input('show_currency_code'),
            ];
            $settingsData['currency_settings'] = json_encode($currencySettings);
        } elseif ($setting_type == 'receipt') {

        } elseif ($setting_type == 'barcode') {
            $settingsData['show_barcode_store'] = $request->has('show_barcode_store') ? 'on' : 'off';
            $settingsData['show_barcode_product_price'] = $request->has('show_barcode_product_price') ? 'on' : 'off';
            $settingsData['show_barcode_product_name'] = $request->has('show_barcode_product_name') ? 'on' : 'off';

            // Add barcode settings JSON string to settingsData if it exists
            if ($request->has('barcodeSettings')) {
                $settingsData['barcode_settings'] = $request->input('barcodeSettings');
            }
        } elseif ($setting_type == 'misc_settings') {
            $miscSettings = [
                'optimize_image_size' => $request->input('optimize_image_size'),
                'optimize_image_width' => $request->input('optimize_image_width'),
                'cheque_alert' => $request->input('cheque_alert'),
                'product_alert' => $request->input('product_alert'),
                'cart_first_focus' => $request->input('cart_first_focus'),
                'enable_unit_discount' => $request->input('enable_unit_discount'),
                'enable_flat_item_discount' => $request->input('enable_flat_item_discount'),
                'mpesa_enabled' => $request->input('mpesa_enabled', 'off'),
                'scan_mode' => $request->input('scan_mode', 'off'),
                'ticker_message' => $request->input('ticker_message'),
            ];
            $settingsData['misc_settings'] = json_encode($miscSettings);
        } elseif ($setting_type == 'modules') {
            $settingsData['modules'] = $request->input('modules');
        } elseif ($setting_type == 'mail_settings') {
            $miscSettings['mail_host'] = $request->input('mail_host');
            $miscSettings['mail_port'] = $request->input('mail_port');
            $miscSettings['mail_username'] = $request->input('mail_username');
            $miscSettings['mail_password'] = $request->input('mail_password');
            $miscSettings['mail_encryption'] = $request->input('mail_encryption');
            $miscSettings['mail_from_address'] = $request->input('mail_from_address');
            $miscSettings['mail_from_name'] = $request->input('mail_from_name');
            $miscSettings['admin_email'] = $request->input('admin_email');
            $settingsData['mail_settings'] = json_encode($miscSettings);
        } elseif ($setting_type == 'telegram_settings') {
            $miscSettings['token'] = $request->input('token');
            $miscSettings['chat_id'] = $request->input('chat_id');
            $settingsData['telegram_settings'] = json_encode($miscSettings);
        } elseif ($setting_type == 'loyalty_points_settings') {
            $loyaltyPointsSettings = [
                'amount_per_point' => $request->input('amount_per_point'),
                'max_points_per_purchase' => $request->input('max_points_per_purchase'),
                'points_expiration_days' => $request->input('points_expiration_days'),
                'min_points_for_redeem' => $request->input('min_points_for_redeem'),
            ];
            $settingsData['loyalty_points_settings'] = json_encode($loyaltyPointsSettings);
        } elseif ($setting_type == 'theme_settings') {
            $themeSettings = [
                'primary_color' => $request->input('primary_color'),
                'secondary_color' => $request->input('secondary_color'),
                'accent_color' => $request->input('accent_color'),
                'font_family' => $request->input('font_family'),
                'dark_mode' => $request->input('dark_mode'),
                'logo_url' => $request->input('logo_url'),
                'layout_density' => $request->input('layout_density'),
            ];
            $settingsData['theme_settings'] = json_encode($themeSettings);
        } elseif ($setting_type == 'keyboard_shortcuts') {
            $shortcuts = $request->input('shortcuts', []);
            $settingsData['keyboard_shortcuts'] = json_encode($shortcuts);
        } elseif ($setting_type == 'pos_layout') {
            $posLayout = [
                'product_grid_columns' => $request->input('product_grid_columns'),
                'cart_position' => $request->input('cart_position'),
                'button_size' => $request->input('button_size'),
                'show_customer_panel' => $request->input('show_customer_panel'),
                'show_search_bar' => $request->input('show_search_bar'),
                'show_product_images' => $request->input('show_product_images'),
                'show_category_filters' => $request->input('show_category_filters'),
                'cart_view_mode' => $request->input('cart_view_mode'),
                'large_text_mode' => $request->input('large_text_mode'),
            ];
            $settingsData['pos_layout'] = json_encode($posLayout);
        } elseif ($setting_type == 'custom_fields') {
            $customFields = $request->input('custom_fields', []);
            $settingsData['custom_fields'] = json_encode($customFields);
        } elseif ($setting_type == 'bulk_editor') {
            $bulkSettings = [
                'default_price_increment' => $request->input('default_price_increment'),
                'default_margin_percentage' => $request->input('default_margin_percentage'),
            ];
            $settingsData['bulk_editor'] = json_encode($bulkSettings);
        } elseif ($setting_type == 'multi_currency') {
            $multiCurrencySettings = [
                'base_currency' => $request->input('base_currency'),
                'base_currency_code' => $request->input('base_currency_code'),
                'base_currency_symbol' => $request->input('base_currency_symbol'),
                'exchange_rate_source' => $request->input('exchange_rate_source'),
                'auto_update_rates' => $request->input('auto_update_rates'),
                'show_original_price' => $request->input('show_original_price'),
            ];
            $settingsData['multi_currency'] = json_encode($multiCurrencySettings);
        } elseif ($setting_type == 'timezone') {
            $timezoneSettings = [
                'app_timezone' => $request->input('app_timezone'),
                'user_timezone' => $request->input('user_timezone'),
                'auto_detect_timezone' => $request->input('auto_detect_timezone'),
            ];
            $settingsData['timezone'] = json_encode($timezoneSettings);
        }

        foreach ($settingsData as $metaKey => $metaValue) {
            if ($metaValue !== null) { // Ensure the value is not null before updating
                Setting::updateOrCreate(
                    ['meta_key' => $metaKey],
                    ['meta_value' => $metaValue]
                );
            }
        }

        // Handle image upload if a file is present
        if ($request->hasFile('shop_logo')) {
            $image = $request->file('shop_logo');

            // Retrieve the current shop logo path from the database
            $currentImage = Setting::where('meta_key', 'shop_logo')->first();

            if ($currentImage && $currentImage->meta_value) {
                $currentImagePath = storage_path('app/public/'.$currentImage->meta_value);

                // Check if the file exists and delete it
                if (file_exists($currentImagePath)) {
                    unlink($currentImagePath);
                }
            }

            $folderPath = 'uploads/'.date('Y').'/'.date('m');
            $imageUrl = $image->store($folderPath, 'public');

            // Update the 'shop_logo' setting in the database with the image path
            Setting::updateOrCreate(
                ['meta_key' => 'shop_logo'],
                ['meta_value' => $imageUrl]
            );
        }

        // Handle image upload if a file is present for app_icon
        if ($request->hasFile('app_icon')) {
            $image = $request->file('app_icon');

            // Retrieve the current app icon path from the database
            $currentImage = Setting::where('meta_key', 'app_icon')->first();

            if ($currentImage && $currentImage->meta_value) {
                $currentImagePath = storage_path('app/public/'.$currentImage->meta_value);

                // Check if the file exists and delete it
                if (file_exists($currentImagePath)) {
                    unlink($currentImagePath);
                }
            }

            $folderPath = 'uploads/'.date('Y').'/'.date('m');
            $imageUrl = $image->store($folderPath, 'public');

            // Update the 'app_icon' setting in the database with the image path
            Setting::updateOrCreate(
                ['meta_key' => 'app_icon'],
                ['meta_value' => $imageUrl]
            );
        }

        return response()->json(['message' => 'Setting has been updated successfully!'], 200);
    }

    public function updateModule($action, Request $request)
    {
        $module = $request->input('module');
        $setting = Setting::where('meta_key', 'modules')->first();
        $modules = $setting ? explode(',', $setting->meta_value) : [];

        if ($action == 'activate') {
            if (! in_array($module, $modules)) {
                $modules[] = $module;
            }
        } elseif ($action == 'deactivate') {
            if (($key = array_search($module, $modules)) !== false) {
                unset($modules[$key]);
            }
        }

        $modules = implode(',', array_filter($modules));

        Setting::updateOrCreate(
            ['meta_key' => 'modules'],
            ['meta_value' => $modules]
        );

        return response()->json(['message' => 'Modules have been updated successfully!'], 200);
    }

    public function getTemplate(Request $request)
    {
        $templateName = $request->template_name;
        $setting = Setting::where('meta_key', $templateName)->first();
        $template = $setting && $setting->meta_value ? $setting->meta_value : '';

        return response()->json(['template' => $template], 200);
    }

    public function saveTemplate(Request $request)
    {
        $templateName = $request->template_name;
        $template = $request->template;
        Setting::updateOrCreate(
            ['meta_key' => $templateName],
            ['meta_value' => $template]
        );

        return response()->json(['message' => 'Template updated successfully!'], 200);
    }

    public function getBarcodeTemplate()
    {
        $template = Setting::where('meta_key', 'barcode_template')->first();
        $settings = Setting::where('meta_key', 'barcode_settings')->first();

        $templateContent = $template && $template->meta_value ? $template->meta_value : '';
        $barcodeSettings = $settings && $settings->meta_value ? json_decode($settings->meta_value, true) : [
            'format' => 'CODE128',
            'width' => 2,
            'height' => 35,
            'fontSize' => 14,
        ];

        return response()->json([
            'template' => $templateContent,
            'barcode_settings' => $barcodeSettings,
            'message' => 'Barcode template retrieved successfully!',
        ], 200);
    }

    public function saveBarcodeTemplate(Request $request)
    {
        $request->validate([
            'template' => 'required|string',
            'barcode_settings' => 'required|string',
        ]);

        $templateBase64 = $request->input('template');
        $barcodeSettingsJson = $request->input('barcode_settings');

        // Decode Base64 template
        $template = base64_decode($templateBase64, true);
        if ($template === false) {
            return response()->json([
                'message' => 'Invalid template encoding',
                'errors' => ['template must be valid Base64'],
            ], 422);
        }

        // Parse JSON string from FormData
        $barcodeSettings = json_decode($barcodeSettingsJson, true);

        if (! is_array($barcodeSettings)) {
            return response()->json([
                'message' => 'Invalid barcode settings format',
                'errors' => ['barcode_settings must be valid JSON'],
            ], 422);
        }

        // Validate template content
        $validation = $this->validateBarcodeTemplate($template);
        if (! $validation['valid']) {
            return response()->json([
                'message' => 'Invalid template',
                'errors' => $validation['errors'],
            ], 422);
        }

        Setting::updateOrCreate(
            ['meta_key' => 'barcode_template'],
            ['meta_value' => $template]
        );

        Setting::updateOrCreate(
            ['meta_key' => 'barcode_settings'],
            ['meta_value' => json_encode($barcodeSettings)]
        );

        return response()->json([
            'message' => 'Barcode template updated successfully!',
            'template' => $template,
            'barcode_settings' => $barcodeSettings,
        ], 200);
    }

    private function validateBarcodeTemplate($template)
    {
        $errors = [];

        // Check for script tags
        if (preg_match('/<script\b[^>]*>(.*?)<\/script>/is', $template)) {
            $errors[] = 'Template cannot contain <script> tags';
        }

        // Whitelist of allowed variables
        $allowedVariables = [
            'product_name',
            'price',
            'barcode_code',
            'store_name',
            'date',
        ];

        // Find all {{variable}} placeholders
        preg_match_all('/\{\{(\w+)\}\}/', $template, $matches);
        $usedVariables = $matches[1];

        // Check if any used variable is not in the whitelist
        $invalidVariables = array_diff($usedVariables, $allowedVariables);
        if (! empty($invalidVariables)) {
            $errors[] = 'Invalid template variables used: '.implode(', ', $invalidVariables).'. Allowed: '.implode(', ', $allowedVariables);
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'allowed_variables' => $allowedVariables,
        ];
    }

    public function renderBarcodeTemplatePreview(Request $request)
    {
        $request->validate([
            'template' => 'required|string',
            'sample_data' => 'required|string',
        ]);

        $templateBase64 = $request->input('template');
        $sampleDataJson = $request->input('sample_data');

        // Decode Base64 template
        $template = base64_decode($templateBase64, true);
        if ($template === false) {
            return response()->json([
                'message' => 'Invalid template encoding',
                'errors' => ['template must be valid Base64'],
            ], 422);
        }

        // Parse JSON string from FormData
        $sampleData = is_string($sampleDataJson) ? json_decode($sampleDataJson, true) : $sampleDataJson;

        if (! is_array($sampleData)) {
            return response()->json([
                'message' => 'Invalid sample data',
                'errors' => ['sample_data must be a valid array'],
            ], 422);
        }

        // Validate template
        $validation = $this->validateBarcodeTemplate($template);
        if (! $validation['valid']) {
            return response()->json([
                'message' => 'Invalid template',
                'errors' => $validation['errors'],
            ], 422);
        }

        // Simple variable replacement with safety checks
        $rendered = $template;
        foreach ($sampleData as $key => $value) {
            if (in_array($key, $validation['allowed_variables'])) {
                $rendered = str_replace('{{'.$key.'}}', htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'), $rendered);
            }
        }

        // Replace any unused variables with empty strings
        $rendered = preg_replace('/\{\{(\w+)\}\}/', '', $rendered);

        return response()->json([
            'rendered' => $rendered,
            'message' => 'Preview rendered successfully!',
        ], 200);
    }
}

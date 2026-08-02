<?php

namespace App\Http\Controllers;

use App\Services\SettingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function __construct(private SettingService $settingService) {}

    public function index()
    {
        $settings = $this->settingService->getAllSettings();

        return Inertia::render('Settings/Settings', [
            'settings' => $settings,
            'pageLabel' => 'Settings',
        ]);
    }

    public function quoteTemplate()
    {
        $data = $this->settingService->getQuoteTemplateData();

        return Inertia::render('Settings/QuoteTemplate', [
            'pageLabel' => 'Quote Template',
            'template' => $data['template'],
            'sale' => $data['sale'],
            'salesItems' => $data['salesItems'],
            'settings' => $data['settings'],
            'user_name' => $data['user_name'],
            'template_name' => $data['template_name'],
        ]);
    }

    public function receiptTemplate()
    {
        $data = $this->settingService->getReceiptTemplateData();

        return Inertia::render('Settings/QuoteTemplate', [
            'pageLabel' => 'Receipt Template',
            'template' => $data['template'],
            'sale' => $data['sale'],
            'salesItems' => $data['salesItems'],
            'settings' => $data['settings'],
            'user_name' => $data['user_name'],
            'template_name' => $data['template_name'],
        ]);
    }

    public function barcodeTemplate()
    {
        $settings = \App\Models\Setting::whereIn('meta_key', [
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

        $templateName = 'barcode-template.html';
        $templatePath = storage_path("app/public/templates/{$templateName}");
        $content = File::exists($templatePath) ? File::get($templatePath) : '';

        $product = [
            'name' => 'ABC Product - XML',
            'barcode' => '8718719850268',
            'price' => 1000,
        ];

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
            'template_name' => 'required|string|max:255',
        ]);

        $templateName = $validated['template_name'];
        $allowedTemplates = ['quote-template.html', 'receipt-template.html', 'barcode-template.html'];

        if (! in_array($templateName, $allowedTemplates)) {
            return response()->json(['message' => 'Invalid template name'], 422);
        }

        $templatePath = storage_path("app/public/templates/{$templateName}");
        $templateDir = dirname($templatePath);
        if (! File::isDirectory($templateDir)) {
            File::makeDirectory($templateDir, 0755, true);
        }
        File::put($templatePath, $validated['template']);

        return response()->json(['message' => 'Template updated successfully!'], 200);
    }

    public function update(Request $request)
    {
        $settingType = $request->setting_type;
        $settingsData = $request->only([
            'sale_receipt_note',
            'shop_name',
            'sale_print_padding_right',
            'sale_print_padding_left',
            'sale_print_font',
            'show_barcode_store',
            'show_barcode_product_price',
            'show_barcode_product_name',
            'show_receipt_shop_name',
            'sale_receipt_second_note',
            'auto_open_print_dialog',
        ]);

        if ($settingType == 'shop_information') {
            $request->validate([
                'shop_name' => 'required|string',
                'shop_logo' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);
        } elseif ($settingType == 'currency') {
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
        } elseif ($settingType == 'barcode') {
            $settingsData['show_barcode_store'] = $request->has('show_barcode_store') ? 'on' : 'off';
            $settingsData['show_barcode_product_price'] = $request->has('show_barcode_product_price') ? 'on' : 'off';
            $settingsData['show_barcode_product_name'] = $request->has('show_barcode_product_name') ? 'on' : 'off';

            if ($request->has('barcodeSettings')) {
                $barcodeSettings = $request->input('barcodeSettings');
                $settingsData['barcode_settings'] = is_array($barcodeSettings) ? json_encode($barcodeSettings) : $barcodeSettings;
            }
        } elseif ($settingType == 'misc_settings') {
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
        } elseif ($settingType == 'modules') {
            $settingsData['modules'] = $request->input('modules');
        } elseif ($settingType == 'mail_settings') {
            $mailSettings = [
                'mail_host' => $request->input('mail_host'),
                'mail_port' => $request->input('mail_port'),
                'mail_username' => $request->input('mail_username'),
                'mail_password' => $request->input('mail_password'),
                'mail_encryption' => $request->input('mail_encryption'),
                'mail_from_address' => $request->input('mail_from_address'),
                'mail_from_name' => $request->input('mail_from_name'),
                'admin_email' => $request->input('admin_email'),
            ];
            $settingsData['mail_settings'] = json_encode($mailSettings);
        } elseif ($settingType == 'telegram_settings') {
            $telegramSettings = [
                'token' => $request->input('token'),
                'chat_id' => $request->input('chat_id'),
            ];
            $settingsData['telegram_settings'] = json_encode($telegramSettings);
        } elseif ($settingType == 'loyalty_points_settings') {
            $loyaltyPointsSettings = [
                'amount_per_point' => $request->input('amount_per_point'),
                'max_points_per_purchase' => $request->input('max_points_per_purchase'),
                'points_expiration_days' => $request->input('points_expiration_days'),
                'min_points_for_redeem' => $request->input('min_points_for_redeem'),
            ];
            $settingsData['loyalty_points_settings'] = json_encode($loyaltyPointsSettings);
        } elseif ($settingType == 'theme_settings') {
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
        } elseif ($settingType == 'keyboard_shortcuts') {
            $shortcuts = $request->input('shortcuts', []);
            $settingsData['keyboard_shortcuts'] = json_encode($shortcuts);
        } elseif ($settingType == 'pos_layout') {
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
        } elseif ($settingType == 'custom_fields') {
            $customFields = $request->input('custom_fields', []);
            $settingsData['custom_fields'] = json_encode($customFields);
        } elseif ($settingType == 'bulk_editor') {
            $bulkSettings = [
                'default_price_increment' => $request->input('default_price_increment'),
                'default_margin_percentage' => $request->input('default_margin_percentage'),
            ];
            $settingsData['bulk_editor'] = json_encode($bulkSettings);
        } elseif ($settingType == 'multi_currency') {
            $multiCurrencySettings = [
                'base_currency' => $request->input('base_currency'),
                'base_currency_code' => $request->input('base_currency_code'),
                'base_currency_symbol' => $request->input('base_currency_symbol'),
                'exchange_rate_source' => $request->input('exchange_rate_source'),
                'auto_update_rates' => $request->input('auto_update_rates'),
                'show_original_price' => $request->input('show_original_price'),
            ];
            $settingsData['multi_currency'] = json_encode($multiCurrencySettings);
        } elseif ($settingType == 'timezone') {
            $timezoneSettings = [
                'app_timezone' => $request->input('app_timezone'),
                'user_timezone' => $request->input('user_timezone'),
                'auto_detect_timezone' => $request->input('auto_detect_timezone'),
            ];
            $settingsData['timezone'] = json_encode($timezoneSettings);
        }

        foreach ($settingsData as $metaKey => $metaValue) {
            if ($metaValue !== null) {
                \App\Models\Setting::updateOrCreate(
                    ['meta_key' => $metaKey],
                    ['meta_value' => $metaValue]
                );
            }
        }

        if ($request->hasFile('shop_logo')) {
            $image = $request->file('shop_logo');
            $currentImage = \App\Models\Setting::where('meta_key', 'shop_logo')->first();

            if ($currentImage && $currentImage->meta_value) {
                $currentImagePath = storage_path('app/public/'.$currentImage->meta_value);
                if (file_exists($currentImagePath)) {
                    unlink($currentImagePath);
                }
            }

            $folderPath = 'uploads/'.date('Y').'/'.date('m');
            $imageUrl = $image->store($folderPath, 'public');

            \App\Models\Setting::updateOrCreate(
                ['meta_key' => 'shop_logo'],
                ['meta_value' => $imageUrl]
            );
        }

        if ($request->hasFile('app_icon')) {
            $image = $request->file('app_icon');
            $currentImage = \App\Models\Setting::where('meta_key', 'app_icon')->first();

            if ($currentImage && $currentImage->meta_value) {
                $currentImagePath = storage_path('app/public/'.$currentImage->meta_value);
                if (file_exists($currentImagePath)) {
                    unlink($currentImagePath);
                }
            }

            $folderPath = 'uploads/'.date('Y').'/'.date('m');
            $imageUrl = $image->store($folderPath, 'public');

            \App\Models\Setting::updateOrCreate(
                ['meta_key' => 'app_icon'],
                ['meta_value' => $imageUrl]
            );
        }

        return response()->json(['message' => 'Setting has been updated successfully!'], 200);
    }

    public function updateModule($action, Request $request)
    {
        $module = $request->input('module');
        $setting = \App\Models\Setting::where('meta_key', 'modules')->first();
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

        \App\Models\Setting::updateOrCreate(
            ['meta_key' => 'modules'],
            ['meta_value' => $modules]
        );

        return response()->json(['message' => 'Modules have been updated successfully!'], 200);
    }

    public function getTemplate(Request $request)
    {
        $templateName = $request->template_name;
        $setting = \App\Models\Setting::where('meta_key', $templateName)->first();
        $template = $setting && $setting->meta_value ? $setting->meta_value : '';

        return response()->json(['template' => $template], 200);
    }

    public function saveTemplate(Request $request)
    {
        $templateName = $request->template_name;
        $template = $request->template;
        \App\Models\Setting::updateOrCreate(
            ['meta_key' => $templateName],
            ['meta_value' => $template]
        );

        return response()->json(['message' => 'Template updated successfully!'], 200);
    }

    public function getBarcodeTemplate()
    {
        $template = \App\Models\Setting::where('meta_key', 'barcode_template')->first();
        $settings = \App\Models\Setting::where('meta_key', 'barcode_settings')->first();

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

        $template = base64_decode($templateBase64, true);
        if ($template === false) {
            return response()->json([
                'message' => 'Invalid template encoding',
                'errors' => ['template must be valid Base64'],
            ], 422);
        }

        $barcodeSettings = json_decode($barcodeSettingsJson, true);

        if (! is_array($barcodeSettings)) {
            return response()->json([
                'message' => 'Invalid barcode settings format',
                'errors' => ['barcode_settings must be valid JSON'],
            ], 422);
        }

        $validation = $this->validateBarcodeTemplate($template);
        if (! $validation['valid']) {
            return response()->json([
                'message' => 'Invalid template',
                'errors' => $validation['errors'],
            ], 422);
        }

        \App\Models\Setting::updateOrCreate(
            ['meta_key' => 'barcode_template'],
            ['meta_value' => $template]
        );

        \App\Models\Setting::updateOrCreate(
            ['meta_key' => 'barcode_settings'],
            ['meta_value' => json_encode($barcodeSettings)]
        );

        return response()->json([
            'message' => 'Barcode template updated successfully!',
            'template' => $template,
            'barcode_settings' => $barcodeSettings,
        ], 200);
    }

    public function renderBarcodeTemplatePreview(Request $request)
    {
        $request->validate([
            'template' => 'required|string',
            'sample_data' => 'required|string',
        ]);

        $templateBase64 = $request->input('template');
        $sampleDataJson = $request->input('sample_data');

        $template = base64_decode($templateBase64, true);
        if ($template === false) {
            return response()->json([
                'message' => 'Invalid template encoding',
                'errors' => ['template must be valid Base64'],
            ], 422);
        }

        $sampleData = is_string($sampleDataJson) ? json_decode($sampleDataJson, true) : $sampleDataJson;

        if (! is_array($sampleData)) {
            return response()->json([
                'message' => 'Invalid sample data',
                'errors' => ['sample_data must be a valid array'],
            ], 422);
        }

        $validation = $this->validateBarcodeTemplate($template);
        if (! $validation['valid']) {
            return response()->json([
                'message' => 'Invalid template',
                'errors' => $validation['errors'],
            ], 422);
        }

        $rendered = $template;
        foreach ($sampleData as $key => $value) {
            if (in_array($key, $validation['allowed_variables'])) {
                $rendered = str_replace('{{'.$key.'}}', htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8'), $rendered);
            }
        }

        $rendered = preg_replace('/\{\{(\w+)\}\}/', '', $rendered);

        return response()->json([
            'rendered' => $rendered,
            'message' => 'Preview rendered successfully!',
        ], 200);
    }

    private function validateBarcodeTemplate($template)
    {
        $errors = [];

        if (preg_match('/<script\b[^>]*>(.*?)<\/script>/is', $template)) {
            $errors[] = 'Template cannot contain <script> tags';
        }

        $allowedVariables = [
            'product_name',
            'price',
            'barcode_code',
            'store_name',
            'date',
        ];

        preg_match_all('/\{\{(\w+)\}\}/', $template, $matches);
        $usedVariables = $matches[1];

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
}
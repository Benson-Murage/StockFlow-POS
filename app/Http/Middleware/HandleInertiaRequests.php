<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Spatie\Permission\Models\Role;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $permissions = collect();
        if ($request->user()) {
            $user = $request->user();
            $role = $user->user_role ? Role::where('name', $user->user_role)->first() : null;
            $permissions = $role ? $role->permissions : collect();
        }

        try {
            $shopNameMeta = Setting::where('meta_key', 'shop_name')->first();
            $currencySettingsMeta = Setting::where('meta_key', 'currency_settings')->first();
            $themeSettingsMeta = Setting::where('meta_key', 'theme_settings')->first();
            $keyboardShortcutsMeta = Setting::where('meta_key', 'keyboard_shortcuts')->first();
            $posLayoutMeta = Setting::where('meta_key', 'pos_layout')->first();

            // Parse currency settings JSON or use defaults
            $currencySettings = [];
            if ($currencySettingsMeta) {
                try {
                    $currencySettings = json_decode($currencySettingsMeta->meta_value, true) ?? [];
                } catch (\Exception $e) {
                    $currencySettings = [];
                }
            }

            // Parse theme settings
            $themeSettings = [];
            if ($themeSettingsMeta) {
                try {
                    $themeSettings = json_decode($themeSettingsMeta->meta_value, true) ?? [];
                } catch (\Exception $e) {
                    $themeSettings = [];
                }
            }

            // Parse keyboard shortcuts
            $keyboardShortcuts = [];
            if ($keyboardShortcutsMeta) {
                try {
                    $keyboardShortcuts = json_decode($keyboardShortcutsMeta->meta_value, true) ?? [];
                } catch (\Exception $e) {
                    $keyboardShortcuts = [];
                }
            }

            // Parse POS layout
            $posLayout = [];
            if ($posLayoutMeta) {
                try {
                    $posLayout = json_decode($posLayoutMeta->meta_value, true) ?? [];
                } catch (\Exception $e) {
                    $posLayout = [];
                }
            }

            $modules = Setting::getModules();
            $shopName = $shopNameMeta->meta_value ?? 'StockFlowPOS';
        } catch (\Exception $e) {
            // If settings table doesn't exist, use defaults
            $currencySettings = [];
            $themeSettings = [];
            $keyboardShortcuts = [];
            $posLayout = [];
            $modules = [];
            $shopName = 'StockFlowPOS';
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'settings' => [
                'shop_name' => $shopName ?? 'StockFlowPOS',
                'currency_settings' => $currencySettings,
                'theme_settings' => $themeSettings,
                'keyboard_shortcuts' => $keyboardShortcuts,
                'pos_layout' => $posLayout,
            ],
            'modules' => $modules ?? [],
            'userPermissions' => $permissions->pluck('name'),
        ];
    }
}

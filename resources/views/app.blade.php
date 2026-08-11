<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <!-- <link rel="icon" type="image/x-icon" href="{{asset('stockflowpos-icon.png')}}"> -->
        @php
            $appIcon = \App\Models\Setting::where('meta_key', 'app_icon')->value('meta_value');
        @endphp
        <link rel="icon" type="image/x-icon" href="{{ $appIcon ? \Illuminate\Support\Facades\Storage::url($appIcon) : asset('stockflowpos-icon.png') }}">
        <title inertia>{{ config('app.name', 'StockFlowPOS') }}</title>
        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-8R5WFKSK8N"></script>
        <script nonce="{{ Vite::cspNonce() }}">
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', 'G-8R5WFKSK8N');
        </script>
        @routes(null, Vite::cspNonce())
        @viteReactRefresh
        @vite(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        @inertiaHead

        <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
    </head>
    <body class="font-sans antialiased">
        <div id="splash" style="display: flex; align-items: center; justify-content: center; height: 100vh; background: #f3f4f6; margin: 0;">
            <div style="text-align: center;">
                <h1 style="font-size: 2rem; font-weight: bold; color: #1f2937; margin: 0;">Starting StockFlowPOS</h1>
                <p style="color: #6b7280; margin-top: 0.5rem;">Please wait while the application loads...</p>
            </div>
        </div>
        @inertia
        <script src="https://cdn.jsdelivr.net/npm/dayjs@1/dayjs.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/numeral.js/1.0.3/numeral.min.js"></script>
    </body>
</html>

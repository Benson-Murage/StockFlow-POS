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
        @init
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        @inertiaHead

        <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
    </head>
    <body class="font-sans antialiased">
        @inertia
        <script src="https://cdn.jsdelivr.net/npm/dayjs@1/dayjs.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/numeral.js/1.0.3/numeral.min.js"></script>
    </body>
</html>

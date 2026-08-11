<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>StockFlowPOS Installer - @yield('title')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="{{ asset('vendor/alpinejs/cdn.min.js') }}"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .step-enter { animation: stepIn 0.3s ease-out; }
        @keyframes stepIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .pulse-dot { animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: .5; }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-brand-50 to-white min-h-screen">
    <div class="min-h-screen flex flex-col">
        <!-- Header -->
        <header class="bg-white/80 backdrop-blur-sm border-b border-gray-200 sticky top-0 z-50">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-brand-600 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                        <h1 class="text-lg font-bold text-gray-900">StockFlowPOS Setup</h1>
                    </div>
                    <span class="text-sm text-gray-500 font-medium">Step @yield('step') of 8</span>
                </div>
            </div>
        </header>

        <!-- Step Progress Dots -->
        <div class="bg-white border-b border-gray-200">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4">
                <div class="flex items-center justify-between">
                    @php $step = (int) View::yieldContent('step'); @endphp
                    @foreach(config('installer.steps', []) as $key => $label)
                        @php $stepNum = $loop->iteration; @endphp
                        <div class="flex items-center {{ $loop->first ? '' : 'ml-2' }}">
                            <div class="flex items-center">
                                <div class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold transition-all duration-300
                                    {{ $stepNum < $step ? 'bg-brand-600 text-white' : ($stepNum == $step ? 'bg-brand-600 text-white ring-4 ring-brand-100' : 'bg-gray-200 text-gray-500') }}">
                                    @if($stepNum < $step)
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    @else
                                        {{ $stepNum }}
                                    @endif
                                </div>
                                <span class="ml-2 text-xs font-medium {{ $stepNum == $step ? 'text-brand-700' : 'text-gray-500' }} hidden sm:block">{{ $label }}</span>
                            </div>
                            @if(!$loop->last)
                                <div class="w-8 h-0.5 bg-gray-200 mx-2 {{ $stepNum < $step ? 'bg-brand-600' : '' }}"></div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <main class="flex-1 py-8">
            <div class="max-w-3xl mx-auto px-4 sm:px-6">
                @if (session('error'))
                    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 step-enter" role="alert">
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span class="font-medium">{{ session('error') }}</span>
                        </div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 step-enter" role="alert">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span class="font-medium">Please fix the following:</span>
                        </div>
                        <ul class="mt-2 space-y-1 pl-7 list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>

        <!-- Footer -->
        <footer class="bg-white border-t border-gray-200 py-4">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 text-center text-sm text-gray-400">
                <p>&copy; {{ date('Y') }} StockFlow Technologies. All rights reserved.</p>
            </div>
        </footer>
    </div>

    @yield('scripts')
</body>
</html>

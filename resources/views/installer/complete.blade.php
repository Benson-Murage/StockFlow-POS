@extends('installer.layout')

@section('title', 'Installation Complete')
@section('step', '8')

@section('content')
<div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-10 text-center step-enter">
    <div class="mb-2">
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-brand-100 text-brand-800">
            Updated Installer
        </span>
    </div>

    <div class="mb-8">
        <div class="w-20 h-20 bg-green-600 rounded-2xl flex items-center justify-center mx-auto mb-5 shadow-lg shadow-green-200">
            <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
        </div>
        <h2 class="text-3xl font-bold text-gray-900 mb-2">Installation Complete!</h2>
        <p class="text-gray-600 max-w-md mx-auto">StockFlowPOS has been successfully installed and configured. You're ready to start selling!</p>
    </div>

    <div class="bg-green-50 border border-green-200 rounded-xl p-6 mb-8 text-left">
        <h3 class="text-base font-semibold text-green-900 mb-3">What's Next?</h3>
        <ul class="space-y-3 text-sm text-green-800">
            <li class="flex items-start gap-3">
                <div class="w-6 h-6 bg-green-200 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="text-xs font-bold text-green-800">1</span>
                </div>
                <span>Log in with your admin credentials at the login page</span>
            </li>
            <li class="flex items-start gap-3">
                <div class="w-6 h-6 bg-green-200 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="text-xs font-bold text-green-800">2</span>
                </div>
                <span>Configure your store settings, products, and categories</span>
            </li>
            <li class="flex items-start gap-3">
                <div class="w-6 h-6 bg-green-200 rounded-full flex items-center justify-center flex-shrink-0 mt-0.5">
                    <span class="text-xs font-bold text-green-800">3</span>
                </div>
                <span>Create cashier accounts and start selling!</span>
            </li>
        </ul>
    </div>

    <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-8 text-left">
        <div class="flex items-start gap-3">
            <div class="flex-shrink-0 mt-0.5">
                <svg class="h-5 w-5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-medium text-amber-800">Security Tip</h3>
                <p class="mt-1 text-sm text-amber-700">You can re-run the installer anytime by deleting the <code class="bg-amber-100 px-1.5 py-0.5 rounded text-xs font-mono">storage/installed</code> file.</p>
            </div>
        </div>
    </div>

    <a href="/login" class="inline-flex items-center gap-2 px-8 py-3.5 border border-transparent text-lg font-medium rounded-xl text-white bg-brand-600 hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 transition shadow-lg shadow-brand-200">
        Go to Login
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
        </svg>
    </a>

    <p class="mt-8 text-sm text-gray-400">
        Thank you for choosing StockFlowPOS!
    </p>
</div>
@endsection

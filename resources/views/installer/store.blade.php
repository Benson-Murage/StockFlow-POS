@extends('installer.layout')

@section('title', 'Store & Currency')
@section('step', '5')

@section('content')
<div x-data="storeData()" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-10 step-enter">
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Store & Currency</h2>
        <p class="text-gray-600">Tell us about your store and local currency.</p>
    </div>

    <form @submit.prevent="submitForm()" class="space-y-8">
        <div>
            <h3 class="text-base font-semibold text-gray-900 mb-4 flex items-center gap-2">
                <div class="w-6 h-6 bg-brand-100 rounded flex items-center justify-center">
                    <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                </div>
                Store Information
            </h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Store Name</label>
                    <input type="text" x-model="store_name" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="My Store">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Store Address</label>
                    <textarea x-model="store_address" required rows="3" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="123 Main Street, City"></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Contact Number</label>
                        <input type="text" x-model="store_contact" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="+254 700 000000">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Sale Prefix</label>
                        <input type="text" x-model="sale_prefix" required maxlength="10" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="INV">
                        <p class="mt-1 text-xs text-gray-500">Invoice numbers: INV-0001, INV-0002...</p>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <h3 class="text-base font-semibold text-gray-900 mb-4 flex items-center gap-2">
                <div class="w-6 h-6 bg-green-100 rounded flex items-center justify-center">
                    <svg class="w-4 h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                Currency Settings
            </h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Currency Symbol</label>
                    <input type="text" x-model="currency_symbol" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="KSh">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Currency Code</label>
                    <input type="text" x-model="currency_code" required maxlength="10" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="KES">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Symbol Position</label>
                    <select x-model="symbol_position" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition">
                        <option value="before" x-text="'Before (' + currency_symbol + '100)'"></option>
                        <option value="after" x-text="'After (100' + currency_symbol + ')'"></option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Decimal Places</label>
                    <select x-model="decimal_places" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition">
                        <option value="0">0 (100)</option>
                        <option value="2">2 (100.00)</option>
                        <option value="3">3 (100.000)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Decimal Separator</label>
                    <select x-model="decimal_separator" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition">
                        <option value=".">Dot (100.00)</option>
                        <option value=",">Comma (100,00)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Thousands Separator</label>
                    <select x-model="thousands_separator" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition">
                        <option value=",">Comma (1,000)</option>
                        <option value=".">Dot (1.000)</option>
                        <option value=" ">Space (1 000)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Negative Format</label>
                    <select x-model="negative_format" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition">
                        <option value="minus">Minus (-100)</option>
                        <option value="parentheses">Parentheses ((100))</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Show Currency Code</label>
                    <select x-model="show_currency_code" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition">
                        <option value="no">No (KSh 100)</option>
                        <option value="yes">Yes (KSh 100 KES)</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="flex justify-between pt-4">
            <a href="{{ route('installer.settings') }}" class="inline-flex items-center gap-2 px-5 py-2.5 border border-gray-300 text-sm font-medium rounded-xl text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"></path>
                </svg>
                Back
            </a>

            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 border border-transparent text-sm font-medium rounded-xl text-white bg-brand-600 hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 transition shadow-sm">
                Next
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                </svg>
            </button>
        </div>
    </form>
</div>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
function storeData() {
    const defaultCurrency = @json($defaultCurrency);

    return {
        store_name: 'My Store',
        store_address: '',
        store_contact: '',
        sale_prefix: 'INV',
        currency_symbol: defaultCurrency.currency_symbol,
        currency_code: defaultCurrency.currency_code,
        symbol_position: defaultCurrency.symbol_position,
        decimal_separator: defaultCurrency.decimal_separator,
        thousands_separator: defaultCurrency.thousands_separator,
        decimal_places: defaultCurrency.decimal_places,
        negative_format: defaultCurrency.negative_format,
        show_currency_code: defaultCurrency.show_currency_code,

        init() {
            this.store_name = sessionStorage.getItem('store_name') || 'My Store';
            this.store_address = sessionStorage.getItem('store_address') || '';
            this.store_contact = sessionStorage.getItem('store_contact') || '';
            this.sale_prefix = sessionStorage.getItem('sale_prefix') || 'INV';
            this.currency_symbol = sessionStorage.getItem('currency_symbol') || defaultCurrency.currency_symbol;
            this.currency_code = sessionStorage.getItem('currency_code') || defaultCurrency.currency_code;
            this.symbol_position = sessionStorage.getItem('symbol_position') || defaultCurrency.symbol_position;
            this.decimal_separator = sessionStorage.getItem('decimal_separator') || defaultCurrency.decimal_separator;
            this.thousands_separator = sessionStorage.getItem('thousands_separator') || defaultCurrency.thousands_separator;
            this.decimal_places = sessionStorage.getItem('decimal_places') || defaultCurrency.decimal_places;
            this.negative_format = sessionStorage.getItem('negative_format') || defaultCurrency.negative_format;
            this.show_currency_code = sessionStorage.getItem('show_currency_code') || defaultCurrency.show_currency_code;
        },

        submitForm() {
            sessionStorage.setItem('store_name', this.store_name);
            sessionStorage.setItem('store_address', this.store_address);
            sessionStorage.setItem('store_contact', this.store_contact);
            sessionStorage.setItem('sale_prefix', this.sale_prefix);
            sessionStorage.setItem('currency_symbol', this.currency_symbol);
            sessionStorage.setItem('currency_code', this.currency_code);
            sessionStorage.setItem('symbol_position', this.symbol_position);
            sessionStorage.setItem('decimal_separator', this.decimal_separator);
            sessionStorage.setItem('thousands_separator', this.thousands_separator);
            sessionStorage.setItem('decimal_places', this.decimal_places);
            sessionStorage.setItem('negative_format', this.negative_format);
            sessionStorage.setItem('show_currency_code', this.show_currency_code);
            window.location.href = '{{ route('installer.admin') }}';
        }
    }
}
</script>
@endsection

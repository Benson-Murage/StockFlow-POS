@extends('installer.layout')

@section('title', 'Application Settings')
@section('step', '4')

@section('content')
<div x-data="settingsData()" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-10 step-enter">
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Application Settings</h2>
        <p class="text-gray-600">Configure your application basics. Most fields are pre-filled with sensible defaults.</p>
    </div>

    <form @submit.prevent="submitForm()" class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Application Name</label>
                <input type="text" x-model="app_name" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="My Store">
                <p class="mt-1 text-sm text-gray-500">This appears in the browser tab and emails</p>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Application URL</label>
                <input type="url" x-model="app_url" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="https://mystore.com">
                <p class="mt-1 text-sm text-gray-500">The URL where cashiers will access the system</p>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Environment</label>
                <select x-model="app_env" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition">
                    <option value="production">Production (Live)</option>
                    <option value="local">Local / Development</option>
                </select>
                <p class="mt-1 text-sm text-gray-500">Choose Production for live use</p>
            </div>

            <div class="relative">
                <label class="block text-sm font-medium text-gray-700 mb-2">Timezone</label>
                <div class="relative">
                    <input
                        type="text"
                        x-model="timezoneSearch"
                        @focus="open = true"
                        @input="open = true"
                        placeholder="Search timezone..."
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition"
                        autocomplete="off"
                    >
                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                        <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </div>
                </div>

                <div x-show="app_timezone && !open" class="mt-2 text-sm text-gray-600">
                    Selected: <span class="font-medium text-gray-900" x-text="app_timezone"></span>
                </div>

                <div
                    x-show="open"
                    x-cloak
                    class="absolute z-10 mt-1 w-full bg-white border border-gray-300 rounded-xl shadow-lg max-h-60 overflow-auto"
                    @click.away="open = false"
                >
                    <template x-if="getFilteredTimezones().length === 0">
                        <div class="px-4 py-3 text-sm text-gray-500">No timezones found</div>
                    </template>
                    <template x-for="timezone in getFilteredTimezones()" :key="timezone">
                        <div
                            @click="selectTimezone(timezone)"
                            :class="app_timezone === timezone ? 'bg-brand-50 text-brand-700' : 'text-gray-900 hover:bg-gray-100'"
                            class="px-4 py-2 cursor-pointer text-sm"
                            x-text="timezone"
                        ></div>
                    </template>
                </div>

                <p class="mt-1 text-sm text-gray-500">Search and select your local timezone</p>
            </div>
        </div>

        <div class="flex justify-between pt-4">
            <a href="{{ route('installer.database') }}" class="inline-flex items-center gap-2 px-5 py-2.5 border border-gray-300 text-sm font-medium rounded-xl text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 transition">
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
function settingsData() {
    return {
        app_name: 'StockFlowPOS',
        app_url: window.location.origin,
        app_env: 'production',
        app_timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC',
        timezoneSearch: '',
        open: false,
        timezones: @json($timezones),

        init() {
            this.app_name = sessionStorage.getItem('app_name') || 'StockFlowPOS';
            this.app_url = sessionStorage.getItem('app_url') || window.location.origin;
            this.app_env = sessionStorage.getItem('app_env') || 'production';
            this.app_timezone = sessionStorage.getItem('app_timezone') || (Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC');
        },

        getFilteredTimezones() {
            if (!this.timezoneSearch) return this.timezones;
            return this.timezones.filter(tz =>
                tz.toLowerCase().includes(this.timezoneSearch.toLowerCase())
            );
        },

        selectTimezone(timezone) {
            this.app_timezone = timezone;
            this.timezoneSearch = '';
            this.open = false;
        },

        submitForm() {
            sessionStorage.setItem('app_name', this.app_name);
            sessionStorage.setItem('app_url', this.app_url);
            sessionStorage.setItem('app_env', this.app_env);
            sessionStorage.setItem('app_timezone', this.app_timezone);
            window.location.href = '{{ route('installer.store') }}';
        }
    }
}
</script>
@endsection

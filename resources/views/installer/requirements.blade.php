@extends('installer.layout')

@section('title', 'Server Requirements')
@section('step', '2')

@section('content')
<div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-10 step-enter">
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Server Requirements</h2>
        <p class="text-gray-600">We checked your server and here's what we found.</p>
    </div>

    <!-- PHP Version -->
    <div class="mb-6">
        <div class="flex items-center gap-2 mb-3">
            <div class="w-6 h-6 bg-brand-100 rounded flex items-center justify-center">
                <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path>
                </svg>
            </div>
            <h3 class="font-semibold text-gray-900">PHP Version</h3>
        </div>
        <div class="bg-gray-50 rounded-xl p-4 flex items-center justify-between">
            <div>
                <p class="font-medium text-gray-900">{{ $requirements['php']['name'] }}</p>
                <p class="text-sm text-gray-500">Required: {{ $requirements['php']['required'] }}</p>
                <p class="text-sm text-gray-500">Current: {{ $requirements['php']['current'] }}</p>
            </div>
            @if($requirements['php']['status'])
                <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
            @else
                <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </div>
            @endif
        </div>
    </div>

    <!-- PHP Extensions -->
    <div class="mb-6">
        <div class="flex items-center gap-2 mb-3">
            <div class="w-6 h-6 bg-purple-100 rounded flex items-center justify-center">
                <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
            </div>
            <h3 class="font-semibold text-gray-900">PHP Extensions</h3>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            @foreach($requirements['extensions'] as $extension => $data)
                <div class="bg-gray-50 rounded-lg p-3 flex items-center justify-between">
                    <span class="text-sm font-medium text-gray-700">{{ $data['name'] }}</span>
                    @if($data['status'])
                        <div class="w-6 h-6 bg-green-100 rounded-full flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                    @else
                        <div class="w-6 h-6 bg-red-100 rounded-full flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <!-- Folder Permissions -->
    <div class="mb-8">
        <div class="flex items-center gap-2 mb-3">
            <div class="w-6 h-6 bg-amber-100 rounded flex items-center justify-center">
                <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                </svg>
            </div>
            <h3 class="font-semibold text-gray-900">Folder Permissions</h3>
        </div>
        <div class="space-y-2">
            @foreach($requirements['permissions'] as $folder => $data)
                <div class="bg-gray-50 rounded-lg p-3 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 bg-gray-200 rounded-lg flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ $data['name'] }}</p>
                            <p class="text-xs text-gray-500">Required: {{ $data['required'] }}</p>
                        </div>
                    </div>
                    @if($data['status'])
                        <div class="w-6 h-6 bg-green-100 rounded-full flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </div>
                    @else
                        <div class="w-6 h-6 bg-red-100 rounded-full flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @php
        $allRequirementsMet = $requirements['php']['status'] &&
            collect($requirements['extensions'])->every(fn($ext) => $ext['status']) &&
            collect($requirements['permissions'])->every(fn($perm) => $perm['status']);
    @endphp

    @if(!$allRequirementsMet)
        <div class="bg-red-50 border border-red-200 rounded-xl p-4 mb-6">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0 mt-0.5">
                    <svg class="h-5 w-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-medium text-red-800">Requirements Not Met</h3>
                    <p class="mt-1 text-sm text-red-700">Please fix the issues above before proceeding.</p>
                </div>
            </div>
        </div>
    @else
        <div class="bg-green-50 border border-green-200 rounded-xl p-4 mb-6">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0 mt-0.5">
                    <svg class="h-5 w-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-medium text-green-800">All Requirements Met</h3>
                    <p class="mt-1 text-sm text-green-700">Your server is ready for installation.</p>
                </div>
            </div>
        </div>
    @endif

    <div class="flex justify-between">
        <a href="{{ route('installer.welcome') }}" class="inline-flex items-center gap-2 px-5 py-2.5 border border-gray-300 text-sm font-medium rounded-xl text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"></path>
            </svg>
            Back
        </a>

        @if($allRequirementsMet)
            <a href="{{ route('installer.database') }}" class="inline-flex items-center gap-2 px-5 py-2.5 border border-transparent text-sm font-medium rounded-xl text-white bg-brand-600 hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 transition shadow-sm">
                Next
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                </svg>
            </a>
        @else
            <button disabled class="inline-flex items-center gap-2 px-5 py-2.5 border border-transparent text-sm font-medium rounded-xl text-white bg-gray-300 cursor-not-allowed">
                Next
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                </svg>
            </button>
        @endif
    </div>
</div>
@endsection

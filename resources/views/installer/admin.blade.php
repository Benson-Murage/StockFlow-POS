@extends('installer.layout')

@section('title', 'Admin Account')
@section('step', '6')

@section('content')
<div x-data="{
    admin_name: '',
    admin_username: '',
    admin_email: '',
    admin_password: '',
    admin_password_confirmation: '',
    showPassword: false,
    passwordStrength: 0,
    generatePassword() {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
        const password = Array.from({length: 16}, () => chars[Math.floor(Math.random() * chars.length)]).join('');
        this.admin_password = password;
        this.admin_password_confirmation = password;
        this.calculateStrength();
    },
    calculateStrength() {
        let strength = 0;
        if (this.admin_password.length >= 12) strength++;
        if (this.admin_password.match(/[a-z]/)) strength++;
        if (this.admin_password.match(/[A-Z]/)) strength++;
        if (this.admin_password.match(/[0-9]/)) strength++;
        if (this.admin_password.match(/[^A-Za-z0-9]/)) strength++;
        this.passwordStrength = strength;
    }
}" x-init="
    admin_name = sessionStorage.getItem('admin_name') || '';
    admin_username = sessionStorage.getItem('admin_username') || '';
    admin_email = sessionStorage.getItem('admin_email') || '';
    admin_password = sessionStorage.getItem('admin_password') || '';
    admin_password_confirmation = sessionStorage.getItem('admin_password_confirmation') || '';
" class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 sm:p-10 step-enter">
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">Create Admin Account</h2>
        <p class="text-gray-600">This account will have full access. Keep these credentials safe.</p>
    </div>

    <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 mb-6">
        <div class="flex items-start gap-3">
            <div class="flex-shrink-0 mt-0.5">
                <svg class="h-5 w-5 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                </svg>
            </div>
            <div>
                <h3 class="text-sm font-medium text-blue-800">Administrator Credentials</h3>
                <p class="mt-1 text-sm text-blue-700">Use these credentials to log in after installation.</p>
            </div>
        </div>
    </div>

    <form @submit.prevent="
        if (admin_password !== admin_password_confirmation) {
            alert('Passwords do not match!');
            return;
        }
        sessionStorage.setItem('admin_name', admin_name);
        sessionStorage.setItem('admin_username', admin_username);
        sessionStorage.setItem('admin_email', admin_email);
        sessionStorage.setItem('admin_password', admin_password);
        sessionStorage.setItem('admin_password_confirmation', admin_password_confirmation);
        window.location.href = '{{ route('installer.install') }}';
    " class="space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Full Name</label>
                <input type="text" x-model="admin_name" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="John Doe">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Username</label>
                <input type="text" x-model="admin_username" required pattern="[a-zA-Z0-9_-]+" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="admin">
                <p class="mt-1 text-xs text-gray-500">Letters, numbers, hyphens, underscores only</p>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Email Address</label>
                <input type="email" x-model="admin_email" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="admin@example.com">
            </div>

            <div class="sm:col-span-2">
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-sm font-medium text-gray-700">Password</label>
                    <button type="button" @click="generatePassword()" class="text-xs text-brand-600 hover:text-brand-700 font-medium flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        Generate Strong Password
                    </button>
                </div>
                <div class="relative">
                    <input :type="showPassword ? 'text' : 'password'" x-model="admin_password" @input="calculateStrength()" required minlength="12" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{12,}" title="Use at least 12 characters with uppercase, lowercase, a number, and a symbol." class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition pr-12" placeholder="Enter a strong password">
                    <button type="button" @click="showPassword = !showPassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600">
                        <svg x-show="!showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        <svg x-show="showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                        </svg>
                    </button>
                </div>

                <!-- Password Strength -->
                <div x-show="admin_password" x-cloak class="mt-2">
                    <div class="flex gap-1 mb-1">
                        <div class="h-1.5 flex-1 rounded-full" :class="passwordStrength >= 1 ? 'bg-red-400' : 'bg-gray-200'"></div>
                        <div class="h-1.5 flex-1 rounded-full" :class="passwordStrength >= 2 ? 'bg-orange-400' : 'bg-gray-200'"></div>
                        <div class="h-1.5 flex-1 rounded-full" :class="passwordStrength >= 3 ? 'bg-yellow-400' : 'bg-gray-200'"></div>
                        <div class="h-1.5 flex-1 rounded-full" :class="passwordStrength >= 4 ? 'bg-green-400' : 'bg-gray-200'"></div>
                        <div class="h-1.5 flex-1 rounded-full" :class="passwordStrength >= 5 ? 'bg-green-600' : 'bg-gray-200'"></div>
                    </div>
                    <p class="text-xs text-gray-500" x-text="['Very Weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'][passwordStrength] || ''"></p>
                </div>

                <p class="mt-1 text-xs text-gray-500">12+ characters with uppercase, lowercase, number, and symbol</p>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Confirm Password</label>
                <input :type="showPassword ? 'text' : 'password'" x-model="admin_password_confirmation" required minlength="12" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-brand-500 focus:border-brand-500 transition" placeholder="Re-enter password">
                <div x-show="admin_password && admin_password_confirmation && admin_password !== admin_password_confirmation" class="mt-2 bg-red-50 border border-red-200 rounded-lg p-3">
                    <p class="text-sm text-red-700">Passwords do not match</p>
                </div>
                <div x-show="admin_password && admin_password_confirmation && admin_password === admin_password_confirmation" class="mt-2 bg-green-50 border border-green-200 rounded-lg p-3">
                    <p class="text-sm text-green-700">Passwords match</p>
                </div>
            </div>
        </div>

        <div class="flex justify-between pt-4">
            <a href="{{ route('installer.store') }}" class="inline-flex items-center gap-2 px-5 py-2.5 border border-gray-300 text-sm font-medium rounded-xl text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"></path>
                </svg>
                Back
            </a>

            <button type="submit" :disabled="!admin_password || !admin_password_confirmation || admin_password !== admin_password_confirmation" class="inline-flex items-center gap-2 px-5 py-2.5 border border-transparent text-sm font-medium rounded-xl text-white bg-brand-600 hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 transition disabled:opacity-50 disabled:cursor-not-allowed shadow-sm">
                Next
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                </svg>
            </button>
        </div>
    </form>
</div>
@endsection

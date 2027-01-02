@extends('layouts.admin')

@section('content')
    @php
        $map = $settingsMap ?? $settings->flatten()->pluck('value', 'key');
        $cleanUrl = static function (?string $value): string {
            $trimmed = trim((string) $value);
            return $trimmed === '#' ? '' : $trimmed;
        };
    @endphp

    <div class="max-w-5xl mx-auto space-y-8 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="app-title text-3xl font-bold tracking-tight">{{ __('Platform Settings') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Manage contact information and platform behavior.') }}</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <p class="font-bold mb-1">{{ __('Please review the highlighted fields before saving.') }}</p>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-8">
            @csrf @method('PATCH')

            <!-- Support Settings -->
            <div class="space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-indigo-100 text-indigo-600 rounded-lg dark:bg-indigo-500/15 dark:text-indigo-300">
                        <i data-lucide="headphones" class="w-5 h-5"></i>
                    </div>
                    <h2 class="app-title text-xl font-bold">{{ __('Support & Contact Info') }}</h2>
                </div>

                <div class="premium-card p-6 sm:p-8 grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8">
                    <!-- Phone -->
                    <div>
                        <label for="setting_support_phone" class="block text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">{{ __('Support Phone') }}</label>
                        <input id="setting_support_phone" type="tel" dir="ltr" name="settings[support_phone]"
                            value="{{ old('settings.support_phone', $map->get('support_phone', '')) }}"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 dark:bg-slate-800/60 dark:border-slate-700 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 transition-premium">
                        @error('settings.support_phone')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- WhatsApp -->
                    <div>
                        <label for="setting_support_whatsapp" class="block text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">{{ __('WhatsApp Number (International format)') }}</label>
                        <input id="setting_support_whatsapp" type="tel" dir="ltr" name="settings[support_whatsapp]"
                            value="{{ old('settings.support_whatsapp', $map->get('support_whatsapp', '')) }}"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 dark:bg-slate-800/60 dark:border-slate-700 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 transition-premium"
                            placeholder="e.g. 201067855817">
                        @error('settings.support_whatsapp')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email -->
                    <div>
                        <label for="setting_support_email" class="block text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">{{ __('Support Email') }}</label>
                        <input id="setting_support_email" type="email" dir="ltr" name="settings[support_email]"
                            value="{{ old('settings.support_email', $map->get('support_email', '')) }}"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 dark:bg-slate-800/60 dark:border-slate-700 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 transition-premium">
                        @error('settings.support_email')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Facebook -->
                    <div>
                        <label for="setting_support_facebook" class="block text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">{{ __('Facebook Page Link') }}</label>
                        <input id="setting_support_facebook" type="url" dir="ltr" name="settings[support_facebook]"
                            value="{{ old('settings.support_facebook', $cleanUrl($map->get('support_facebook'))) }}"
                            placeholder="https://facebook.com/..."
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 dark:bg-slate-800/60 dark:border-slate-700 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 transition-premium">
                        @error('settings.support_facebook')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Instagram -->
                    <div class="md:col-span-2">
                        <label for="setting_support_instagram" class="block text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">{{ __('Instagram Profile Link') }}</label>
                        <input id="setting_support_instagram" type="url" dir="ltr" name="settings[support_instagram]"
                            value="{{ old('settings.support_instagram', $cleanUrl($map->get('support_instagram'))) }}"
                            placeholder="https://instagram.com/..."
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 dark:bg-slate-800/60 dark:border-slate-700 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 transition-premium">
                        @error('settings.support_instagram')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Manual Payment Settings -->
            <div class="space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-purple-100 text-purple-600 rounded-lg dark:bg-purple-500/15 dark:text-purple-300">
                        <i data-lucide="wallet" class="w-5 h-5"></i>
                    </div>
                    <h2 class="app-title text-xl font-bold">{{ __('Manual Transfer Accounts (InstaPay & Vodafone Cash)') }}</h2>
                </div>

                <div class="premium-card p-6 sm:p-8 grid grid-cols-1 md:grid-cols-2 gap-6 sm:gap-8">
                    <div>
                        <label for="setting_instapay_address" class="block text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">{{ __('InstaPay Address / Handle') }}</label>
                        <input id="setting_instapay_address" type="text" name="settings[instapay_address]" dir="ltr"
                            value="{{ old('settings.instapay_address', $map->get('instapay_address', '')) }}"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 dark:bg-slate-800/60 dark:border-slate-700 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 transition-premium"
                            placeholder="e.g. username@instapay or 010xxxxxxxx">
                        @error('settings.instapay_address')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="setting_vodafone_cash_number" class="block text-sm font-bold text-slate-700 dark:text-slate-200 mb-2">{{ __('Vodafone Cash Number') }}</label>
                        <input id="setting_vodafone_cash_number" type="tel" name="settings[vodafone_cash_number]" dir="ltr"
                            value="{{ old('settings.vodafone_cash_number', $map->get('vodafone_cash_number', '')) }}"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 dark:bg-slate-800/60 dark:border-slate-700 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 transition-premium"
                            placeholder="e.g. 010xxxxxxxx">
                        @error('settings.vodafone_cash_number')
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Platform Settings -->
            <div class="space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-emerald-100 text-emerald-600 rounded-lg dark:bg-emerald-500/15 dark:text-emerald-300">
                        <i data-lucide="settings" class="w-5 h-5"></i>
                    </div>
                    <h2 class="app-title text-xl font-bold">{{ __('System Behavior') }}</h2>
                </div>

                <div class="premium-card p-6 sm:p-8 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <label for="setting_video_system_active" class="block text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('Video System Active') }}</label>
                            <p class="app-muted text-xs mt-1">{{ __('Enable or disable the custom video player across the platform.') }}</p>
                        </div>
                        <select id="setting_video_system_active" name="settings[video_system_active]"
                            style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;"
                            class="bg-slate-50 border border-slate-200 rounded-xl text-slate-900 dark:bg-slate-800/60 dark:border-slate-700 dark:text-slate-100 focus:ring-2 focus:ring-indigo-500 transition-premium">
                            <option value="1" @selected((string) old('settings.video_system_active', $map->get('video_system_active', '1')) === '1')>{{ __('Active') }}</option>
                            <option value="0" @selected((string) old('settings.video_system_active', $map->get('video_system_active', '1')) === '0')>{{ __('Disabled') }}</option>
                        </select>
                    </div>
                    @error('settings.video_system_active')
                        <p class="text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end pt-6">
                <button type="submit" class="px-10 sm:px-12 py-4 bg-indigo-600 text-white rounded-2xl font-bold shadow-xl shadow-indigo-500/20 hover:bg-indigo-700 transition-premium">
                    {{ __('Save All Settings') }}
                </button>
            </div>
        </form>
    </div>
@endsection

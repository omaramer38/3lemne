@extends('layouts.admin')

@section('content')
    <div class="max-w-5xl mx-auto space-y-8 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Platform Settings') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Manage contact information and platform behavior.') }}</p>
            </div>
        </div>

        <form action="{{ route('admin.settings.update') }}" method="POST" class="space-y-8">
            @csrf @method('PATCH')

            <!-- Support Settings -->
            <div class="space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-indigo-100 text-indigo-600 rounded-lg">
                        <i data-lucide="headphones" class="w-5 h-5"></i>
                    </div>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Support & Contact Info') }}</h2>
                </div>

                <div class="premium-card p-8 bg-white grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Phone -->
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('Support Phone') }}</label>
                        <input type="text" name="settings[support_phone]" value="{{ $settings['support']->where('key', 'support_phone')->first()->value ?? '' }}" 
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium">
                    </div>

                    <!-- WhatsApp -->
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('WhatsApp Number (International format)') }}</label>
                        <input type="text" name="settings[support_whatsapp]" value="{{ $settings['support']->where('key', 'support_whatsapp')->first()->value ?? '' }}" 
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium"
                            placeholder="e.g. 201067855817">
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('Support Email') }}</label>
                        <input type="email" name="settings[support_email]" value="{{ $settings['support']->where('key', 'support_email')->first()->value ?? '' }}" 
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium">
                    </div>

                    <!-- Facebook -->
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('Facebook Page Link') }}</label>
                        <input type="text" name="settings[support_facebook]" value="{{ $settings['support']->where('key', 'support_facebook')->first()->value ?? '' }}" 
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium">
                    </div>

                    <!-- Instagram -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('Instagram Profile Link') }}</label>
                        <input type="text" name="settings[support_instagram]" value="{{ $settings['support']->where('key', 'support_instagram')->first()->value ?? '' }}" 
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium">
                    </div>
                </div>
            </div>

            <!-- Manual Payment Settings -->
            <div class="space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-purple-100 text-purple-600 rounded-lg">
                        <i data-lucide="wallet" class="w-5 h-5"></i>
                    </div>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('Manual Transfer Accounts (InstaPay & Vodafone Cash)') }}</h2>
                </div>

                <div class="premium-card p-8 bg-white grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('InstaPay Address / Handle') }}</label>
                        <input type="text" name="settings[instapay_address]" dir="ltr" value="{{ $settings['payment']->where('key', 'instapay_address')->first()->value ?? '' }}"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium"
                            placeholder="e.g. username@instapay or 010xxxxxxxx">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">{{ __('Vodafone Cash Number') }}</label>
                        <input type="text" name="settings[vodafone_cash_number]" dir="ltr" value="{{ $settings['payment']->where('key', 'vodafone_cash_number')->first()->value ?? '' }}"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium"
                            placeholder="e.g. 010xxxxxxxx">
                    </div>
                </div>
            </div>

            <!-- Platform Settings -->
            <div class="space-y-6">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-emerald-100 text-emerald-600 rounded-lg">
                        <i data-lucide="settings" class="w-5 h-5"></i>
                    </div>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('System Behavior') }}</h2>
                </div>

                <div class="premium-card p-8 bg-white space-y-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-bold text-slate-700">{{ __('Video System Active') }}</p>
                            <p class="text-xs text-slate-500">{{ __('Enable or disable the custom video player across the platform.') }}</p>
                        </div>
                        <select name="settings[video_system_active]" class="px-4 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500 transition-premium">
                            <option value="1" @selected(($settings['video']->where('key', 'video_system_active')->first()->value ?? '1') == '1')>{{ __('Active') }}</option>
                            <option value="0" @selected(($settings['video']->where('key', 'video_system_active')->first()->value ?? '1') == '0')>{{ __('Disabled') }}</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-6">
                <button type="submit" class="px-12 py-4 bg-indigo-600 text-white rounded-2xl font-bold shadow-xl shadow-indigo-500/20 hover:bg-indigo-700 transition-premium">
                    {{ __('Save All Settings') }}
                </button>
            </div>
        </form>
    </div>
@endsection

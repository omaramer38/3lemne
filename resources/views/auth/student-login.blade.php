<x-guest-layout>
    {{-- Student Login Page --}}
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-6 text-center">
        <div class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-2xl font-extrabold text-white shadow-lg shadow-emerald-500/30 mb-3">
            <i data-lucide="graduation-cap" class="h-7 w-7"></i>
        </div>
        <h2 class="app-title text-xl font-extrabold">{{ __('مرحباً بك يا طالب') }}</h2>
        <p class="app-muted text-sm mt-1">{{ __('ادخل برقم تليفونك وكلمة السر') }}</p>
    </div>

    <form method="POST" action="{{ route('student.login') }}">
        @csrf

        {{-- Phone --}}
        <div>
            <x-input-label for="phone" :value="__('رقم التليفون')" />
            <x-text-input
                id="phone"
                class="block mt-1 w-full"
                type="tel"
                name="phone"
                :value="old('phone')"
                required
                autofocus
                autocomplete="tel"
                placeholder="01xxxxxxxxx"
                dir="ltr"
            />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        {{-- Password with show/hide toggle --}}
        <div class="mt-4" x-data="{ show: false }">
            <x-input-label for="password" :value="__('كلمة السر')" />
            <div class="relative mt-1">
                <x-text-input
                    id="password"
                    class="block w-full pe-11"
                    x-bind:type="show ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                />
                <button
                    type="button"
                    @click="show = !show"
                    :aria-label="show ? '{{ __('إخفاء كلمة السر') }}' : '{{ __('إظهار كلمة السر') }}'"
                    class="absolute inset-y-0 end-0 flex items-center px-3 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition"
                >
                    <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        {{-- Remember Me --}}
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center gap-2">
                <input
                    id="remember_me"
                    type="checkbox"
                    class="rounded-lg border-slate-300 text-emerald-600 shadow-sm focus:ring-emerald-500"
                    name="remember"
                >
                <span class="text-sm text-gray-600 dark:text-gray-400">{{ __('تذكرني') }}</span>
            </label>
        </div>

        <div class="mt-5">
            <x-primary-button class="w-full justify-center py-3 text-base">
                {{ __('دخول') }}
            </x-primary-button>
        </div>

        <p class="text-center text-xs text-gray-500 dark:text-gray-400 mt-4">
            {{ __('في حالة نسيان كلمة السر أو وجود مشكلة في الدخول، تواصل مع الدعم أو مدرسك.') }}
        </p>
    </form>
</x-guest-layout>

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

        {{-- Password --}}
        <div class="mt-4">
            <x-input-label for="password" :value="__('كلمة السر')" />
            <x-text-input
                id="password"
                class="block mt-1 w-full"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            />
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
            {{ __('كلمة السر الافتراضية هي') }}: <span class="font-bold font-mono" dir="ltr">123456</span>
        </p>
    </form>
</x-guest-layout>

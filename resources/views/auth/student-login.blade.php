<x-guest-layout>
    <x-slot name="badge">
        {{ app()->getLocale() === 'ar' ? 'بوابة الطالب التعليمية' : __('Student Portal') }}
    </x-slot>
    <x-slot name="headline">
        {{ app()->getLocale() === 'ar'
            ? 'دروسك، واجباتك، واختباراتك في مكان واحد.'
            : __('Your lessons, assignments, and quizzes in one place.') }}
    </x-slot>
    <x-slot name="description">
        {{ app()->getLocale() === 'ar'
            ? 'تابع تقدمك الدراسي بسهولة، سلّم واجباتك، وحل اختباراتك وشاهد نتائجك وشهاداتك في أي وقت من موبايلك أو الكمبيوتر.'
            : __('Track your progress easily, submit assignments, take quizzes, and view your results and certificates anytime.') }}
    </x-slot>

    {{-- Student Login Page --}}
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <div class="mb-6 text-center">
        <div class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-600 text-2xl font-extrabold text-white shadow-lg shadow-indigo-500/30 mb-3">
            <i data-lucide="graduation-cap" class="h-7 w-7"></i>
        </div>
        <h2 class="app-title text-xl font-extrabold">{{ __('مرحباً بك يا طالب') }}</h2>
        <p class="app-muted text-sm mt-1">{{ __('ادخل برقم تليفونك المسجّل وكلمة السر') }}</p>
    </div>

    <form method="POST"
          action="{{ route('student.login') }}"
          onsubmit="const btn = this.querySelector('button[type=submit]'); if (btn) { btn.disabled = true; btn.classList.add('opacity-70', 'cursor-wait'); }">
        @csrf

        {{-- Phone --}}
        <div>
            <x-input-label for="student_phone" :value="__('رقم التليفون')" />
            <x-text-input
                id="student_phone"
                class="block mt-1 w-full text-left"
                type="tel"
                name="phone"
                :value="old('phone')"
                required
                autofocus
                inputmode="numeric"
                maxlength="30"
                autocomplete="tel-national"
                placeholder="01xxxxxxxxx"
                dir="ltr"
            />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        {{-- Password with show/hide toggle --}}
        <div class="mt-4" x-data="{ show: false }">
            <x-input-label for="student_password" :value="__('كلمة السر')" />
            <div class="relative mt-1" dir="ltr">
                <x-text-input
                    id="student_password"
                    class="block w-full pr-11 text-left"
                    x-bind:type="show ? 'text' : 'password'"
                    name="password"
                    maxlength="255"
                    required
                    autocomplete="current-password"
                    dir="ltr"
                />
                <button
                    type="button"
                    @click="show = !show"
                    :aria-label="show ? '{{ __('إخفاء كلمة السر') }}' : '{{ __('إظهار كلمة السر') }}'"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-300 transition"
                >
                    <svg x-show="!show" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg x-show="show" x-cloak xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        {{-- Remember Me --}}
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                <input
                    id="remember_me"
                    type="checkbox"
                    class="rounded-md border-slate-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                    name="remember"
                >
                <span class="text-sm text-slate-700 dark:text-slate-300">{{ __('تذكرني') }}</span>
            </label>
        </div>

        <div class="mt-5">
            <button type="submit"
                    class="w-full inline-flex items-center justify-center rounded-xl bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 px-4 py-3 text-base font-bold text-white shadow-sm shadow-indigo-500/25 transition focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                {{ __('دخول') }}
            </button>
        </div>

        <p class="text-center text-xs leading-relaxed text-slate-600 dark:text-slate-300 mt-4">
            {{ __('في حالة نسيان كلمة السر أو وجود مشكلة في الدخول، تواصل مع الدعم أو مدرسك.') }}
        </p>

        <div class="mt-5 pt-4 border-t border-slate-200/80 dark:border-slate-700/70 text-center">
            <a href="{{ route('login') }}"
               class="inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 transition">
                <span>{{ app()->getLocale() === 'ar' ? 'هل أنت معلم؟ دخول المعلمين' : __('Are you a teacher? Teacher Login') }}</span>
            </a>
        </div>
    </form>
</x-guest-layout>

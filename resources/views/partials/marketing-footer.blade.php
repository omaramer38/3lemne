@php
    $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
    $fb = null;
    $ig = null;
    $email = null;

    try {
        $fb = \App\Models\Setting::get('support_facebook');
        $ig = \App\Models\Setting::get('support_instagram');
        $email = \App\Models\Setting::get('support_email');
    } catch (\Throwable) {
        // Fallback when settings table is unavailable.
    }
@endphp

<footer class="border-t border-slate-100 bg-white py-12 dark:border-slate-800 dark:bg-slate-950">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col items-center justify-between gap-8 md:flex-row">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/3lemne-icon-light.jpg') }}" alt="3lemne" class="h-10 w-10 shrink-0 rounded-xl object-cover border border-slate-200/80 shadow-sm dark:hidden">
                <img src="{{ asset('images/3lemne-icon.jpg') }}" alt="3lemne" class="hidden h-10 w-10 shrink-0 rounded-xl object-cover shadow-lg dark:block">
                <span class="text-xl font-black tracking-tight text-slate-900 dark:text-white">3lemne</span>
            </a>

            <nav aria-label="{{ $t('Footer Navigation', 'روابط التذييل') }}" class="flex flex-wrap items-center justify-center gap-6 text-sm font-semibold text-slate-600 dark:text-slate-300">
                <a href="{{ route('about') }}" class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">
                    {{ $t('About Us', 'من نحن') }}
                </a>
                <a href="{{ route('contact') }}" class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">
                    {{ $t('Contact Us', 'تواصل معنا') }}
                </a>
                <a href="{{ route('privacy') }}" class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">
                    {{ $t('Privacy Policy', 'سياسة الخصوصية') }}
                </a>
                <a href="{{ route('terms') }}" class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400">
                    {{ $t('Terms of Service', 'الشروط والأحكام') }}
                </a>
            </nav>

            <div class="flex items-center gap-5">
                @if($fb && $fb !== '#')
                    <a href="{{ $fb }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="text-slate-400 transition-colors hover:text-indigo-600">
                        <i data-lucide="facebook" class="h-5 w-5"></i>
                    </a>
                @endif

                @if($ig && $ig !== '#')
                    <a href="{{ $ig }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram" class="text-slate-400 transition-colors hover:text-indigo-600">
                        <i data-lucide="instagram" class="h-5 w-5"></i>
                    </a>
                @endif

                @if($email)
                    <a href="mailto:{{ $email }}" aria-label="Email" class="text-slate-400 transition-colors hover:text-indigo-600">
                        <i data-lucide="mail" class="h-5 w-5"></i>
                    </a>
                @endif
            </div>
        </div>

        <div class="mt-8 border-t border-slate-100 pt-6 text-center text-sm text-slate-400 dark:border-slate-800">
            &copy; {{ date('Y') }} 3lemne. {{ $t('All rights reserved.', 'جميع الحقوق محفوظة.') }}
        </div>
    </div>
</footer>

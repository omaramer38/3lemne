@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $theme = session('theme', optional(auth()->user() ?? auth('student')->user())->theme ?? 'light');
    $isDark = $theme === 'dark';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="{{ $isDark ? 'dark' : '' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('partials.seo')

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script src="https://unpkg.com/lucide@latest"></script>
    </head>
    <body class="auth-shell antialiased">
        <div class="relative flex min-h-screen flex-col overflow-hidden px-4 pt-6 pb-32 sm:px-6">
            <div class="mx-auto flex w-full max-w-5xl items-center justify-between pb-6">
                <a href="{{ route('landing') }}" class="locale-aware-row">
                    <img src="{{ asset('images/3lemne-icon-light.jpg') }}" alt="3lemne" class="h-12 w-12 shrink-0 rounded-2xl object-cover border border-slate-200/80 shadow-sm dark:hidden">
                    <img src="{{ asset('images/3lemne-icon.jpg') }}" alt="3lemne" class="hidden h-12 w-12 shrink-0 rounded-2xl object-cover shadow-lg shadow-indigo-500/20 dark:block">
                    <div>
                        <p class="app-title text-lg font-extrabold tracking-tight">3lemne</p>
                        <p class="app-muted text-xs font-semibold">{{ __('Learning Platform') }}</p>
                    </div>
                </a>

                <div class="locale-controls locale-aware-row rounded-2xl p-1">
                    <form method="POST" action="{{ route('set-theme', $isDark ? 'light' : 'dark') }}" class="inline">
                        @csrf
                        <button type="submit" aria-label="{{ $isDark ? __('Light mode') : __('Dark mode') }}" class="header-control inline-flex h-10 w-10 items-center justify-center rounded-xl {{ $isDark ? 'bg-slate-900/90 text-amber-400 dark:bg-slate-800' : 'bg-white text-indigo-600 dark:bg-slate-900' }}">
                            <i data-lucide="{{ $isDark ? 'moon-star' : 'sun-medium' }}" class="h-4 w-4"></i>
                        </button>
                    </form>
                    <form method="POST" action="{{ route('set-locale', $isRtl ? 'en' : 'ar') }}" class="inline">
                        @csrf
                        <button type="submit" class="header-control inline-flex h-10 min-w-12 items-center justify-center rounded-xl px-3 text-xs font-extrabold uppercase">
                            {{ $isRtl ? 'EN' : 'AR' }}
                        </button>
                    </form>
                </div>
            </div>

            <div class="relative z-10 mx-auto flex w-full max-w-5xl flex-1 items-center justify-center">
                <div class="grid w-full items-center gap-8 lg:grid-cols-[1.1fr_0.9fr]">
                    <div class="hidden lg:block">
                        <div class="max-w-xl">
                            <div class="inline-flex rounded-full border border-indigo-200/70 bg-indigo-50/90 px-4 py-2 text-xs font-bold text-indigo-700 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-indigo-300">
                                {{ $badge ?? __('Arabic and English ready') }}
                            </div>
                            <h1 class="app-title mt-6 text-4xl font-black leading-tight">{{ $headline ?? __('A cleaner dashboard experience in light and dark mode.') }}</h1>
                            <p class="app-muted mt-4 text-base leading-8">{{ $description ?? __('Move between your pages with clearer colors, calmer backgrounds, and typography that works naturally in both Arabic and English.') }}</p>
                        </div>
                    </div>

                    <div class="auth-card rounded-[2rem] p-6 sm:p-8">
                        {{ $slot }}
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            });
        </script>
        @stack('scripts')
    </body>
</html>

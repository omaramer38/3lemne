@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $theme = session('theme', optional(auth()->user())->theme ?? 'dark');
    $isDark = $theme === 'dark';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="{{ $isDark ? 'dark' : '' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page_title', $title ?? __('Quiz Portal'))</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/3lemne-icon-light.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/3lemne-icon-light.jpg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js" defer></script>
    <style>
        .public-shell {
            background: radial-gradient(circle at top right, #eef2ff, #f8fafc 45%, #f1f5f9);
            color: #0f172a;
        }
        html.dark .public-shell {
            background: radial-gradient(circle at top right, #1e1b4b, #0f172a, #020617);
            color: #f8fafc;
        }
    </style>
</head>
<body class="public-shell min-h-screen antialiased">
    <main class="min-h-screen px-3 pt-4 pb-16 sm:px-6 sm:pt-8 sm:pb-24">
        <div class="mx-auto mb-6 sm:mb-8 flex max-w-5xl items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-3">
                <img src="{{ asset('images/3lemne-icon-light.jpg') }}" alt="3lemne" class="h-11 w-11 shrink-0 rounded-2xl object-cover border border-slate-200/80 shadow-sm dark:hidden">
                <img src="{{ asset('images/3lemne-icon.jpg') }}" alt="3lemne" class="hidden h-11 w-11 shrink-0 rounded-2xl object-cover shadow-lg shadow-indigo-500/20 dark:block">
                <div class="min-w-0">
                    <p class="text-xs sm:text-sm font-black uppercase tracking-[0.2em] text-indigo-600 dark:text-sky-300">@yield('portal_label', __('Quiz Portal'))</p>
                    <h1 class="mt-0.5 text-xl sm:text-2xl font-black text-slate-900 dark:text-white">3lemne</h1>
                </div>
            </div>

            <div class="locale-controls locale-aware-row shrink-0 rounded-2xl p-1">
                <form method="POST" action="{{ route('set-theme', $isDark ? 'light' : 'dark') }}" class="inline">
                    @csrf
                    <button type="submit" aria-label="{{ $isDark ? __('Light mode') : __('Dark mode') }}" class="header-control inline-flex h-10 w-10 items-center justify-center rounded-xl {{ $isDark ? 'bg-slate-900/90 text-amber-400 dark:bg-slate-800' : 'bg-white text-indigo-600 shadow-sm dark:bg-slate-900' }}">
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

        <div class="mx-auto max-w-5xl">
            @yield('content')
        </div>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
</body>
</html>

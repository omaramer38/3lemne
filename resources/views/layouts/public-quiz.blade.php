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

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="public-shell min-h-screen antialiased">
    <main class="min-h-screen px-4 pt-6 pb-32 sm:px-6 sm:pt-10 sm:pb-32">
        <div class="mx-auto mb-8 flex max-w-5xl items-center justify-between">
            <div>
                <p class="text-sm font-black uppercase tracking-[0.25em] text-sky-300">@yield('portal_label', __('Quiz Portal'))</p>
                <h1 class="mt-2 text-2xl font-black text-white">3lemne</h1>
            </div>

            <div class="locale-controls locale-aware-row rounded-2xl p-1 text-white">
                <a href="{{ route('set-theme', $isDark ? 'light' : 'dark') }}" class="header-control inline-flex h-10 w-10 items-center justify-center rounded-xl {{ $isDark ? 'bg-slate-900/90 text-amber-400 dark:bg-slate-800' : 'bg-white text-indigo-600 dark:bg-slate-900' }}">
                    <i data-lucide="{{ $isDark ? 'moon-star' : 'sun-medium' }}" class="h-4 w-4"></i>
                </a>
                <a href="{{ route('set-locale', $isRtl ? 'en' : 'ar') }}" class="header-control inline-flex min-w-12 items-center justify-center rounded-xl px-3 text-xs font-extrabold uppercase">
                    {{ $isRtl ? 'EN' : 'AR' }}
                </a>
            </div>
        </div>

        <div class="mx-auto max-w-5xl">
            @yield('content')
        </div>
    </main>
</body>
</html>

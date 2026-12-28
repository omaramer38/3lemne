@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $theme = session('theme', optional(auth()->user())->theme ?? 'light');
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
<body class="app-shell-bg antialiased">
    <div class="min-h-screen">
        <header class="mx-auto w-full max-w-7xl px-4 py-4 sm:px-6 sm:py-5 lg:px-8">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('landing') }}" class="locale-aware-row min-w-0 shrink-0">
                    <img src="{{ asset('images/3lemne-icon-light.jpg') }}" alt="3lemne" class="h-10 w-10 shrink-0 rounded-xl object-cover border border-slate-200/80 shadow-sm dark:hidden sm:h-12 sm:w-12 sm:rounded-2xl">
                    <img src="{{ asset('images/3lemne-icon.jpg') }}" alt="3lemne" class="hidden h-10 w-10 shrink-0 rounded-xl object-cover shadow-lg shadow-indigo-500/20 dark:block sm:h-12 sm:w-12 sm:rounded-2xl">
                    <div class="min-w-0">
                        <p class="app-title whitespace-nowrap text-base font-extrabold tracking-tight sm:text-lg">3lemne</p>
                        <p class="app-muted hidden whitespace-nowrap text-xs font-semibold sm:block">{{ __('Teacher Growth Platform') }}</p>
                    </div>
                </a>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <div class="locale-controls flex items-center gap-1 rounded-xl p-1 sm:rounded-2xl">
                        <form method="POST" action="{{ route('set-theme', $isDark ? 'light' : 'dark') }}" class="inline">
                            @csrf
                            <button type="submit" aria-label="{{ $isDark ? __('Light mode') : __('Dark mode') }}" class="header-control inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg sm:h-10 sm:w-10 sm:rounded-xl {{ $isDark ? 'bg-slate-900/90 text-amber-400 dark:bg-slate-800' : 'bg-white text-indigo-600 dark:bg-slate-900' }}">
                                <i data-lucide="{{ $isDark ? 'moon-star' : 'sun-medium' }}" class="h-4 w-4"></i>
                            </button>
                        </form>
                        <form method="POST" action="{{ route('set-locale', $isRtl ? 'en' : 'ar') }}" class="inline">
                            @csrf
                            <button type="submit" class="header-control inline-flex h-8 min-w-10 shrink-0 items-center justify-center whitespace-nowrap rounded-lg px-2.5 text-xs font-extrabold uppercase sm:h-10 sm:min-w-12 sm:rounded-xl sm:px-3">
                                {{ $isRtl ? 'EN' : 'AR' }}
                            </button>
                        </form>
                    </div>

                    @auth
                        <a href="{{ route('dashboard') }}" class="hidden items-center whitespace-nowrap rounded-2xl bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-700 sm:inline-flex">
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <div class="hidden items-center gap-3 sm:flex">
                            <a href="{{ route('login') }}" class="inline-flex items-center whitespace-nowrap rounded-2xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-emerald-500/30 transition hover:bg-emerald-700">
                                {{ __('Log in') }}
                            </a>
                            <a href="#plans" class="inline-flex items-center whitespace-nowrap rounded-2xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-500/30 transition hover:bg-indigo-700">
                                {{ __('Start Now') }}
                            </a>
                        </div>
                    @endauth
                </div>
            </div>

            @auth
                <div class="mt-3 sm:hidden">
                    <a href="{{ route('dashboard') }}" class="inline-flex w-full items-center justify-center whitespace-nowrap rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-700">
                        {{ __('Dashboard') }}
                    </a>
                </div>
            @else
                <div class="mt-3 grid grid-cols-2 gap-2.5 sm:hidden">
                    <a href="{{ route('login') }}" class="inline-flex items-center justify-center whitespace-nowrap rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-emerald-500/20 transition hover:bg-emerald-700">
                        {{ __('Log in') }}
                    </a>
                    <a href="#plans" class="inline-flex items-center justify-center whitespace-nowrap rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-indigo-500/20 transition hover:bg-indigo-700">
                        {{ __('Start Now') }}
                    </a>
                </div>
            @endauth
        </header>

        @if (session('error'))
            <div class="mx-auto mb-6 max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-3xl border border-rose-200/70 bg-rose-50 px-5 py-4 text-sm font-semibold text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                    {{ session('error') }}
                </div>
            </div>
        @endif

        @yield('content')
    </div>

    <form hidden toolname="view_3lemne_plans" tooldescription="Browse 3lemne subscription plans for teachers" action="{{ url('/#plans') }}" method="GET"></form>

    <script>
        (() => {
            const tools = [
                {
                    name: 'get_platform_info',
                    description: 'Get an overview of 3lemne, its features for teachers, and key public pages.',
                    inputSchema: { type: 'object', properties: {}, additionalProperties: false },
                    annotations: { readOnlyHint: true },
                    execute: async () => ({
                        content: [{
                            type: 'text',
                            text: JSON.stringify({
                                name: '3lemne',
                                url: 'https://3lemne.com',
                                languages: ['ar', 'en'],
                                features: [
                                    'Student & group management',
                                    'Videos, playlists & study materials',
                                    'Timed quizzes, question banks & assignments',
                                    'InstaPay & Vodafone Cash manual checkout with receipt upload'
                                ],
                                pages: {
                                    home: 'https://3lemne.com/',
                                    about: 'https://3lemne.com/about',
                                    contact: 'https://3lemne.com/contact',
                                    privacy: 'https://3lemne.com/privacy-policy',
                                    terms: 'https://3lemne.com/terms-of-service'
                                }
                            })
                        }]
                    })
                },
                {
                    name: 'get_support_contact',
                    description: 'Get official customer support contact details for 3lemne.',
                    inputSchema: { type: 'object', properties: {}, additionalProperties: false },
                    annotations: { readOnlyHint: true },
                    execute: async () => ({
                        content: [{
                            type: 'text',
                            text: JSON.stringify({
                                contactPage: 'https://3lemne.com/contact',
                                llmsTxt: 'https://3lemne.com/llms.txt'
                            })
                        }]
                    })
                }
            ];

            if (typeof document !== 'undefined' && document.modelContext && typeof document.modelContext.registerTool === 'function') {
                tools.forEach((tool) => {
                    try {
                        Promise.resolve(document.modelContext.registerTool(tool)).catch(() => {});
                    } catch (_) {}
                });
            } else if (typeof navigator !== 'undefined' && navigator.modelContext && typeof navigator.modelContext.registerTool === 'function') {
                tools.forEach((tool) => {
                    try {
                        Promise.resolve(navigator.modelContext.registerTool(tool)).catch(() => {});
                    } catch (_) {}
                });
            }
        })();
    </script>
</body>
</html>

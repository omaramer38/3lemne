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
        <header class="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-5 sm:px-6 lg:px-8">
            <a href="{{ route('landing') }}" class="locale-aware-row">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-600 to-sky-500 text-lg font-extrabold text-white shadow-lg shadow-indigo-500/30">3</div>
                <div>
                    <p class="app-title text-lg font-extrabold tracking-tight">3lemne</p>
                    <p class="app-muted text-xs font-semibold">{{ __('Teacher Growth Platform') }}</p>
                </div>
            </a>

            <div class="locale-aware-row">
                <div class="locale-controls locale-aware-row rounded-2xl p-1">
                    <a href="{{ route('set-theme', $isDark ? 'light' : 'dark') }}" class="header-control inline-flex h-10 w-10 items-center justify-center rounded-xl {{ $isDark ? 'bg-slate-900/90 text-amber-400 dark:bg-slate-800' : 'bg-white text-indigo-600 dark:bg-slate-900' }}">
                        <i data-lucide="{{ $isDark ? 'moon-star' : 'sun-medium' }}" class="h-4 w-4"></i>
                    </a>
                    <a href="{{ route('set-locale', $isRtl ? 'en' : 'ar') }}" class="header-control inline-flex min-w-12 items-center justify-center rounded-xl px-3 text-xs font-extrabold uppercase">
                        {{ $isRtl ? 'EN' : 'AR' }}
                    </a>
                </div>

                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-2xl bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-700">
                        {{ __('Dashboard') }}
                    </a>
                @else
                    <div class="locale-aware-row gap-4">
                        <a href="{{ route('login') }}" class="inline-flex items-center rounded-2xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-emerald-500/30 transition hover:bg-emerald-700">
                            {{ __('Log in') }}
                        </a>
                        <a href="#plans" class="inline-flex items-center rounded-2xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-500/30 transition hover:bg-indigo-700">
                            {{ __('Start Now') }}
                        </a>
                    </div>
                @endauth
            </div>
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
                                    'Paymob subscription checkout & coupons'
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

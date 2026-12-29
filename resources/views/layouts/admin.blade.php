@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $theme = session('theme', optional(auth()->user())->theme ?? 'light');
    $isDark = $theme === 'dark';
    $sidebarHiddenClass = $isRtl ? 'translate-x-full lg:translate-x-0' : '-translate-x-full lg:translate-x-0';
    $sidebarEdgeClass = $isRtl ? 'right-0 lg:right-auto' : 'left-0 lg:left-auto';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="{{ $isDark ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('3Lemne Admin') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/3lemne-icon-light.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/3lemne-icon-light.jpg') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
</head>
<body class="overflow-hidden antialiased">
    <div class="flex h-screen app-shell-bg">
        <div id="admin-overlay" class="fixed inset-0 z-40 hidden bg-slate-950/45 backdrop-blur-[2px] lg:hidden" onclick="toggleSidebar(false)"></div>

        <aside id="sidebar" class="fixed inset-y-0 {{ $sidebarEdgeClass }} z-50 w-72 h-screen overflow-y-auto pb-16 {{ $sidebarHiddenClass }} border shadow-2xl transition-transform duration-300 ease-in-out lg:static lg:inset-auto lg:flex lg:translate-x-0 shell-sidebar flex-col">
            <div class="border-b border-slate-200/70 px-6 py-6 dark:border-slate-800/80">
                <div class="locale-aware-row justify-between">
                    <a href="{{ route('landing') }}" class="locale-aware-row no-underline">
                        <img src="{{ asset('images/3lemne-icon-light.jpg') }}" alt="3lemne" class="h-11 w-11 shrink-0 rounded-2xl object-cover border border-slate-200/80 shadow-sm dark:hidden">
                        <img src="{{ asset('images/3lemne-icon.jpg') }}" alt="3lemne" class="hidden h-11 w-11 shrink-0 rounded-2xl object-cover shadow-lg shadow-indigo-500/20 dark:block">
                        <div>
                            <p class="app-title text-lg font-extrabold tracking-tight">3Lemne</p>
                            <p class="app-muted text-xs font-semibold">{{ __('Control Center') }}</p>
                        </div>
                    </a>
                    <button type="button" onclick="toggleSidebar(false)" class="header-control inline-flex h-10 w-10 items-center justify-center rounded-xl lg:hidden">
                        <i data-lucide="x" class="h-5 w-5"></i>
                    </button>
                </div>
            </div>

            <nav class="flex-1 min-h-0 space-y-2 overflow-y-auto px-4 py-5">
                @php
                    $pendingSubscriptionsCount = $pendingSubscriptionsCount ?? 0;
                    $adminSystemStatus = $adminSystemStatus ?? \App\Services\SystemLoadMonitor::STATUS_NORMAL;
                    $adminQuizzesPaused = $adminQuizzesPaused ?? false;

                    $navGroups = [
                        [
                            'label' => __('Monitoring & Overview'),
                            'items' => [
                                ['route' => 'admin.dashboard', 'icon' => 'layout-dashboard', 'label' => __('Dashboard')],
                                ['route' => 'admin.system-health', 'icon' => 'activity', 'label' => __('System Health')],
                                ['route' => 'admin.system-incidents.index', 'icon' => 'shield-alert', 'label' => __('Incidents')],
                                ['route' => 'admin.analytics.teachers', 'icon' => 'bar-chart-3', 'label' => __('Performance')],
                            ],
                        ],
                        [
                            'label' => __('Tenants & Content'),
                            'items' => [
                                ['route' => 'admin.teachers.index', 'icon' => 'user-check', 'label' => __('Teachers'), 'pattern' => 'admin.teachers.*'],
                                ['route' => 'admin.platform.students', 'icon' => 'users', 'label' => __('Students')],
                                ['route' => 'admin.platform.materials', 'icon' => 'folder-open', 'label' => __('Materials')],
                                ['route' => 'admin.platform.playlists.index', 'icon' => 'layers', 'label' => __('Playlists')],
                                ['route' => 'admin.bunny.index', 'icon' => 'shield-check', 'label' => __('الفيديو المحمي')],
                                ['route' => 'admin.platform.quizzes', 'icon' => 'clipboard-check', 'label' => __('Quizzes')],
                                ['route' => 'admin.platform.assignments', 'icon' => 'file-text', 'label' => __('Assignments')],
                            ],
                        ],
                        [
                            'label' => __('Billing & Plans'),
                            'items' => [
                                ['route' => 'admin.platform.subscriptions', 'icon' => 'credit-card', 'label' => __('Financials'), 'badge' => $pendingSubscriptionsCount],
                                ['route' => 'admin.plans.index', 'icon' => 'shield-check', 'label' => __('Plans')],
                                ['route' => 'admin.coupons.index', 'icon' => 'ticket-percent', 'label' => __('Coupons')],
                            ],
                        ],
                        [
                            'label' => __('Operations & Settings'),
                            'items' => [
                                ['route' => 'admin.announcements.index', 'icon' => 'megaphone', 'label' => __('Broadcast')],
                                ['route' => 'admin.tutorials.index', 'icon' => 'video', 'label' => __('Tutorials')],
                                ['route' => 'profile.edit', 'icon' => 'user-circle', 'label' => __('Profile')],
                                ['route' => 'admin.settings.index', 'icon' => 'settings', 'label' => __('Settings')],
                            ],
                        ],
                    ];
                @endphp

                @foreach ($navGroups as $groupIndex => $group)
                    <div class="{{ $groupIndex > 0 ? 'pt-3 mt-3 border-t border-slate-200/60 dark:border-slate-800/70' : '' }} space-y-1">
                        <p class="app-soft px-4 pb-1 text-[10px] font-bold uppercase tracking-wider">{{ $group['label'] }}</p>
                        @foreach ($group['items'] as $item)
                            @php $active = request()->routeIs($item['pattern'] ?? ($item['route'] . '*')); @endphp
                            <a href="{{ route($item['route']) }}" class="shell-nav-link {{ $active ? 'is-active' : '' }} locale-aware-row justify-between rounded-2xl px-4 py-2.5 text-sm font-semibold transition-premium">
                                <span class="locale-aware-row">
                                    <i data-lucide="{{ $item['icon'] }}" class="h-4 w-4 {{ $active ? 'text-white' : 'text-slate-400' }}"></i>
                                    <span>{{ $item['label'] }}</span>
                                </span>
                                @if (!empty($item['badge']))
                                    <span class="inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-black {{ $active ? 'bg-white text-indigo-700' : 'bg-amber-500 text-white' }}">
                                        {{ $item['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach

                <div class="mt-6 border-t border-slate-200/70 pt-6 dark:border-slate-800/80">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="locale-aware-row w-full rounded-2xl border border-rose-200/70 bg-rose-50 px-4 py-3 text-sm font-bold text-rose-600 transition-premium hover:bg-rose-100 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                            <i data-lucide="log-out" class="h-4 w-4"></i>
                            <span>{{ __('Logout') }}</span>
                        </button>
                    </form>
                </div>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            <header class="px-4 pb-0 pt-4 md:px-6 md:pt-6">
                <div class="shell-topbar locale-aware-row justify-between rounded-[1.75rem] px-4 py-3 md:px-6">
                    <div class="locale-aware-row">
                        <button type="button" onclick="toggleSidebar(true)" class="header-control inline-flex h-11 w-11 items-center justify-center rounded-2xl lg:hidden">
                            <i data-lucide="menu" class="h-5 w-5"></i>
                        </button>
                        @php
                            $statusChipClass = match (true) {
                                $adminQuizzesPaused => 'warning',
                                $adminSystemStatus === \App\Services\SystemLoadMonitor::STATUS_CRITICAL => 'danger',
                                $adminSystemStatus === \App\Services\SystemLoadMonitor::STATUS_HIGH => 'warning',
                                default => 'success',
                            };
                            $statusChipLabel = match (true) {
                                $adminQuizzesPaused => __('Quizzes Paused'),
                                $adminSystemStatus === \App\Services\SystemLoadMonitor::STATUS_CRITICAL => __('Critical Load'),
                                $adminSystemStatus === \App\Services\SystemLoadMonitor::STATUS_HIGH => __('High Load'),
                                default => __('System Live'),
                            };
                        @endphp
                        <div class="status-chip {{ $statusChipClass }} hidden sm:inline-flex">{{ $statusChipLabel }}</div>
                    </div>

                    <div class="locale-aware-row gap-3">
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

                        <a href="{{ route('profile.edit') }}" class="locale-aware-row group no-underline transition-all hover:opacity-80">
                            <div class="{{ $isRtl ? 'text-left' : 'text-right' }} hidden md:block px-3">
                                <p class="app-title text-sm font-bold leading-none group-hover:text-indigo-600 transition-colors">{{ auth()->user()->name }}</p>
                                <p class="app-muted mt-1 text-xs font-medium">{{ __('Administrator') }}</p>
                            </div>

                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-600 text-sm font-extrabold text-white shadow-lg shadow-indigo-500/25 group-hover:scale-105 transition-transform">
                                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </div>
                        </a>
                    </div>
                </div>
            </header>

            <main class="min-h-0 flex-1 overflow-y-auto px-4 pb-6 pt-5 md:px-6 md:pb-8 md:pt-6">
                @if (session('success'))
                    <div class="mb-6 rounded-3xl border border-emerald-200/70 bg-emerald-50/90 px-5 py-4 text-sm font-semibold text-emerald-700 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <div class="locale-aware-row">
                            <i data-lucide="check-circle-2" class="h-5 w-5"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-6 rounded-3xl border border-rose-200/70 bg-rose-50/90 px-5 py-4 text-sm font-semibold text-rose-700 shadow-sm dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                        <div class="locale-aware-row">
                            <i data-lucide="alert-circle" class="h-5 w-5"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                    </div>
                @endif

                <div class="mx-auto max-w-[1600px] pb-32">
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <script>
        function toggleSidebar(show) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('admin-overlay');
            const hiddenClass = document.documentElement.dir === 'rtl' ? 'translate-x-full' : '-translate-x-full';

            if (show) {
                sidebar.classList.remove(hiddenClass);
                overlay.classList.remove('hidden');
                return;
            }

            sidebar.classList.add(hiddenClass);
            overlay.classList.add('hidden');
        }
    </script>
</body>
</html>

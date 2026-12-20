@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $webUser = auth('web')->user();
    $studentUser = auth('student')->user();
    $isStudentGuard = !$webUser && (bool) $studentUser;
    $activeUser = $webUser ?? $studentUser;
    $theme = session('theme', $activeUser?->theme ?? 'light');
    $isDark = $theme === 'dark';
    $sidebarHiddenClass = $isRtl ? 'translate-x-full md:translate-x-0' : '-translate-x-full md:translate-x-0';
    $sidebarEdgeClass = $isRtl ? 'right-0 md:right-auto' : 'left-0 md:left-auto';
    $isTeacher = $webUser?->role === 'teacher';
    $studentQuizBadge = 0;
    if ($isStudentGuard && $studentUser) {
        try {
            $studentQuizBadge = \App\Services\StudentPortalCache::quizNotificationSummary($studentUser)['count'] ?? 0;
        } catch (\Throwable) {
            $studentQuizBadge = 0;
        }
    }
    $navItems = $isTeacher
        ? [
            ['route' => 'subjects.index', 'icon' => 'book-open', 'label' => __('Subjects')],
            ['route' => 'sessions.index', 'icon' => 'calendar-clock', 'label' => __('Sessions')],
            ['route' => 'schedule.weekly', 'icon' => 'calendar-days', 'label' => __('Weekly Schedule')],
            ['route' => 'certificates.index', 'icon' => 'award', 'label' => __('الشهادات')],
            ['route' => 'storage.index', 'icon' => 'hard-drive', 'label' => __('إدارة المساحة')],
            ['route' => 'tutorials.index', 'icon' => 'monitor-play', 'label' => __('System Tutorials')],
        ]
        : [
            ['route' => 'student.dashboard', 'icon' => 'layout-dashboard', 'label' => __('Dashboard'), 'badge' => $studentQuizBadge],
            ['route' => 'student.profile',   'icon' => 'user-circle',      'label' => __('بروفايلي والتقرير')],
        ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="{{ $isDark ? 'dark' : '' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.seo')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        [x-cloak] { display: none !important; }
        /* Premium Radio & Checkbox Styles - Injected for instant updates */
        .premium-radio, .premium-checkbox, .premium-radio-blue, .premium-checkbox-blue {
            appearance: none !important;
            -webkit-appearance: none !important;
            background-color: var(--surface-secondary) !important;
            margin: 0 !important;
            width: 18px !important;
            height: 18px !important;
            min-width: 18px !important;
            min-height: 18px !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 50% !important;
            cursor: pointer !important;
            flex-shrink: 0 !important;
            display: inline-block !important;
            vertical-align: middle !important;
            transition: all 0.2s ease !important;
            background-repeat: no-repeat !important;
            background-position: center !important;
            background-size: 0% 0% !important;
        }

        .premium-checkbox, .premium-checkbox-blue { border-radius: 4px !important; }

        .premium-radio:checked, .premium-checkbox:checked {
            border-color: #10b981 !important;
            background-color: #ecfdf5 !important;
            background-size: 70% 70% !important;
        }

        .premium-radio:checked {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%2310b981'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3C/svg%3E") !important;
        }

        .premium-checkbox:checked {
            background-color: #10b981 !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='white' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='20 6 9 17 4 12'%3E%3C/polyline%3E%3C/svg%3E") !important;
        }

        .premium-radio-blue:checked, .premium-checkbox-blue:checked {
            border-color: #3b82f6 !important;
            background-color: #eff6ff !important;
            background-size: 70% 70% !important;
        }

        .premium-radio-blue:checked {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%233b82f6'%3E%3Ccircle cx='12' cy='12' r='10'/%3E%3C/svg%3E") !important;
        }

        .premium-checkbox-blue:checked {
            background-color: #3b82f6 !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='white' stroke='white' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='20 6 9 17 4 12'%3E%3C/polyline%3E%3C/svg%3E") !important;
        }

        .option-item:has(input:checked), label:has(input:checked) {
            border-color: #10b981 !important;
            background-color: rgba(16, 185, 129, 0.05) !important;
        }

        @media (max-width: 640px) {
            .premium-radio, .premium-checkbox, .premium-radio-blue, .premium-checkbox-blue {
                width: 20px !important;
                height: 20px !important;
                min-width: 20px !important;
                min-height: 20px !important;
            }
        }
    </style>
</head>
<body class="overflow-hidden antialiased">
    <div class="flex h-screen h-[100dvh] app-shell-bg">
        <div id="app-overlay" class="fixed inset-0 z-20 hidden bg-slate-950/40 backdrop-blur-[2px] md:hidden" onclick="toggleSidebar(false)"></div>

        <aside id="sidebar" class="fixed top-0 {{ $sidebarEdgeClass }} z-30 flex h-screen w-72 {{ $sidebarHiddenClass }} shell-sidebar border shadow-2xl transition-transform duration-300 md:static md:translate-x-0">
            <div class="flex h-full w-full flex-col">
                <div class="border-b border-slate-200/70 px-5 py-5 dark:border-slate-800/80">
                    <div class="locale-aware-row justify-between">
                        <a href="{{ route('landing') }}" class="locale-aware-row transition-premium hover:opacity-80">
                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 text-lg font-extrabold text-white shadow-lg shadow-indigo-500/25">
                                3
                            </div>
                            <div>
                                <p class="app-title text-xl font-extrabold tracking-tight">3lemne</p>
                                <p class="app-muted text-xs font-semibold">{{ $isTeacher ? __('Teacher Workspace') : __('Student Workspace') }}</p>
                            </div>
                        </a>

                        <button type="button" onclick="toggleSidebar(false)" class="header-control inline-flex h-10 w-10 items-center justify-center rounded-xl md:hidden">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </div>
                </div>

                <nav class="flex-1 min-h-0 space-y-2 overflow-y-auto px-4 py-5">
                    @foreach ($navItems as $item)
                        @php $active = request()->routeIs($item['route'] . '*'); @endphp
                        <a href="{{ route($item['route']) }}" class="shell-nav-link {{ $active ? 'is-active' : '' }} locale-aware-row justify-between rounded-2xl px-4 py-3 text-sm font-semibold transition-premium">
                            <span class="locale-aware-row">
                                <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5 {{ $active ? 'text-white' : 'text-slate-400' }}"></i>
                                <span>{{ $item['label'] }}</span>
                            </span>
                            @if (!empty($item['badge']))
                                <span class="inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] font-black {{ $active ? 'bg-white text-indigo-700' : 'bg-rose-500 text-white' }}">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach

                    @if ($isTeacher)
                        <a href="{{ route('profile.edit') }}" class="shell-nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }} locale-aware-row rounded-2xl px-4 py-3 text-sm font-semibold transition-premium">
                            <i data-lucide="settings-2" class="h-5 w-5 {{ request()->routeIs('profile.*') ? 'text-white' : 'text-slate-400' }}"></i>
                            <span>{{ __('Profile Settings') }}</span>
                        </a>
                    @endif

                    <div class="mt-6 rounded-2xl bg-indigo-50/50 p-4 dark:bg-indigo-500/5 border border-indigo-100 dark:border-indigo-500/10">
                        <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">{{ __('Support & Help') }}</p>
                        <a href="https://wa.me/{{ \App\Models\Setting::get('support_whatsapp', '201067855817') }}" target="_blank" class="mt-3 flex items-center gap-3 text-sm font-bold text-slate-700 dark:text-slate-200 hover:text-indigo-600 transition-colors">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-500 text-white shadow-sm">
                                <i data-lucide="phone" class="h-4 w-4"></i>
                            </div>
                            <span>{{ \App\Models\Setting::get('support_phone', '01067855817') }}</span>
                        </a>
                        <p class="mt-2 text-[10px] text-slate-500 leading-relaxed">{{ __('Contact us for support or alternative payment methods.') }}</p>
                    </div>
                    <div class="mt-6 border-t border-slate-200/70 pt-6 dark:border-slate-800/80">
                        <form method="POST" action="{{ $isStudentGuard ? route('student.logout') : route('logout') }}">
                            @csrf
                            <button type="submit" class="locale-aware-row w-full rounded-2xl border border-rose-200/70 bg-rose-50 px-4 py-3 text-sm font-bold text-rose-600 transition-premium hover:bg-rose-100 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                                <i data-lucide="log-out" class="h-5 w-5"></i>
                                <span>{{ __('Logout') }}</span>
                            </button>
                        </form>
                    </div>
                </nav>

            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            <div class="px-4 pb-0 pt-4 md:px-6 md:pt-6">
                <div class="shell-topbar locale-aware-row justify-between rounded-[1.75rem] px-4 py-3 md:px-6">
                    <div class="locale-aware-row">
                        <button type="button" onclick="toggleSidebar(true)" class="header-control inline-flex h-11 w-11 items-center justify-center rounded-2xl md:hidden">
                            <i data-lucide="menu" class="h-5 w-5"></i>
                        </button>

                        @php
                            $activeAnnouncement = null;
                            $isDismissed = true;
                            if ($webUser) {
                                $activeAnnouncement = \Illuminate\Support\Facades\Cache::remember(
                                    'active_announcement_user_' . $webUser->id,
                                    60,
                                    function () use ($webUser) {
                                        return \App\Models\Announcement::where('is_active', true)
                                            ->where(function($q) use ($webUser) {
                                                $q->where('target_type', 'all')
                                                  ->orWhere(function($sq) use ($webUser) {
                                                      $sq->where('target_type', 'plan')->where('target_plan_id', $webUser->plan_id);
                                                  })
                                                  ->orWhere(function($sq) use ($webUser) {
                                                      $sq->where('target_type', 'manual')->whereHas('users', fn($uq) => $uq->where('users.id', $webUser->id));
                                                  })
                                                  ->orWhere('target_user_id', $webUser->id);
                                            })
                                            ->latest()
                                            ->first();
                                    }
                                );
                                $isDismissed = $activeAnnouncement && $webUser->dismissed_announcement_id == $activeAnnouncement->id;
                            }
                        @endphp

                        @if ($activeAnnouncement && ! $isDismissed)
                            <div class="hidden sm:flex items-center gap-2 rounded-full border border-indigo-200/70 bg-indigo-50/90 px-3 py-1.5 text-xs font-semibold text-indigo-700 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-indigo-300">
                                <i data-lucide="megaphone" class="h-3.5 w-3.5"></i>
                                <span>{{ __('Announcement from administration') }}</span>
                            </div>
                        @else
                            <div class="hidden sm:flex items-center gap-2 rounded-full border border-emerald-200/70 bg-emerald-50/90 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                <span>{{ __('Workspace Ready') }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="locale-aware-row">
                        <div class="locale-controls locale-aware-row rounded-2xl p-1">
                            <a href="{{ route('set-theme', $isDark ? 'light' : 'dark') }}" class="header-control inline-flex h-10 w-10 items-center justify-center rounded-xl {{ $isDark ? 'bg-slate-900/90 text-amber-400 dark:bg-slate-800' : 'bg-white text-indigo-600 dark:bg-slate-900' }}">
                                <i data-lucide="{{ $isDark ? 'moon-star' : 'sun-medium' }}" class="h-4 w-4"></i>
                            </a>
                            <a href="{{ route('set-locale', $isRtl ? 'en' : 'ar') }}" class="header-control inline-flex min-w-12 items-center justify-center rounded-xl px-3 text-xs font-extrabold uppercase">
                                {{ $isRtl ? 'EN' : 'AR' }}
                            </a>
                        </div>

                        <div class="{{ $isRtl ? 'text-left' : 'text-right' }} hidden sm:block">
                            <p class="app-title text-sm font-bold leading-none">{{ $activeUser?->name }}</p>
                            <p class="app-muted mt-1 text-xs">{{ $isTeacher ? __('Teacher') : __('Student') }}</p>
                        </div>

                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 text-sm font-extrabold text-white shadow-lg shadow-indigo-500/25">
                            {{ mb_strtoupper(mb_substr($activeUser?->name ?? '?', 0, 1)) }}
                        </div>
                    </div>
                </div>
            </div>

            <main class="flex-1 overflow-y-auto px-4 pb-6 pt-5 md:px-6 md:pb-8 md:pt-6">
                @if ($activeAnnouncement && ! $isDismissed)
                    <div class="mb-6 overflow-hidden rounded-[1.75rem] border border-indigo-200/70 bg-gradient-to-r from-indigo-500 to-violet-600 px-5 py-5 text-white shadow-lg shadow-indigo-500/20">
                        <div class="locale-aware-row items-start justify-between">
                            <div>
                                <p class="text-xs font-black uppercase tracking-wider text-indigo-100">{{ __('Announcement from administration') }}</p>
                                <div class="mt-2 text-sm font-medium leading-7 text-white/95">{{ $activeAnnouncement->message }}</div>
                            </div>

                            <form action="{{ route('announcements.dismiss') }}" method="POST">
                                @csrf
                                <input type="hidden" name="announcement_id" value="{{ $activeAnnouncement->id }}">
                                <button type="submit" class="rounded-xl bg-white/12 p-2 transition hover:bg-white/20" title="{{ __('Dismiss announcement') }}">
                                    <i data-lucide="x" class="h-5 w-5"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                @if (session('success') && !session('issued_certificates_summary'))
                    <div class="mb-5 mx-auto max-w-[1600px] flex items-center gap-3 rounded-2xl border border-emerald-200/80 bg-emerald-50/90 px-4 py-3 text-sm font-bold text-emerald-800 shadow-sm dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200">
                        <i data-lucide="check-circle-2" class="h-5 w-5 shrink-0 text-emerald-600"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-5 mx-auto max-w-[1600px] flex items-center gap-3 rounded-2xl border border-rose-200/80 bg-rose-50/90 px-4 py-3 text-sm font-bold text-rose-800 shadow-sm dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
                        <i data-lucide="alert-circle" class="h-5 w-5 shrink-0 text-rose-600"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                <div class="mx-auto max-w-[1600px] pb-60 md:pb-32">
                    @yield('content')
                </div>
                <!-- Mobile Spacer -->
                <div class="h-40 md:hidden"></div>
            </main>
        </div>
    </div>

    <script>
        function toggleSidebar(show) {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('app-overlay');
            const hiddenClass = document.documentElement.dir === 'rtl' ? 'translate-x-full' : '-translate-x-full';

            if (show) {
                sidebar.classList.remove(hiddenClass);
                overlay.classList.remove('hidden');
                return;
            }

            sidebar.classList.add(hiddenClass);
            overlay.classList.add('hidden');
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        });
    </script>
    @stack('scripts')
</body>
</html>

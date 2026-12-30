@extends('layouts.admin')

@section('content')
    @php
        $baseQuery = request()->except(['page']);
        $kpiUrl = fn (array $overrides) => route('admin.platform.quizzes', array_filter(
            array_merge($baseQuery, $overrides),
            fn ($v) => $v !== null && $v !== ''
        ));
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Quiz Repository') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Global assessment monitoring and performance tracking.') }}</p>
            </div>
        </div>

        <!-- KPI Strip (preserves other active filters) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @php
                $isAllActive = !request()->filled('status') && !request()->filled('date_filter');
                $isActiveSelected = request('status') === 'active' && !request()->filled('date_filter');
                $isLiveSelected = request('date_filter') === 'active_now';
                $isInactiveSelected = request('status') === 'inactive';
            @endphp

            <a href="{{ $kpiUrl(['status' => null, 'date_filter' => null]) }}"
                class="premium-card p-4 block no-underline transition-premium hover:opacity-90"
                style="{{ $isAllActive ? 'border-color: var(--brand-primary); box-shadow: 0 0 0 1px var(--brand-primary);' : '' }}">
                <p class="app-soft text-[11px] font-bold">{{ __('Total Quizzes') }}</p>
                <p class="app-title text-2xl font-black mt-1">{{ number_format($overview['total_count'] ?? 0) }}</p>
            </a>

            <a href="{{ $kpiUrl(['status' => 'active', 'date_filter' => null]) }}"
                class="premium-card p-4 block no-underline transition-premium hover:opacity-90"
                style="{{ $isActiveSelected ? 'border-color: #10b981; box-shadow: 0 0 0 1px #10b981;' : '' }}">
                <p class="app-soft text-[11px] font-bold">{{ __('Active') }}</p>
                <p class="text-2xl font-black mt-1 text-emerald-600 dark:text-emerald-400">{{ number_format($overview['active_count'] ?? 0) }}</p>
            </a>

            <a href="{{ $kpiUrl(['status' => 'active', 'date_filter' => 'active_now']) }}"
                class="premium-card p-4 block no-underline transition-premium hover:opacity-90"
                style="{{ $isLiveSelected ? 'border-color: #6366f1; box-shadow: 0 0 0 1px #6366f1;' : '' }}">
                <p class="app-soft text-[11px] font-bold">{{ __('Live Now') }}</p>
                <p class="text-2xl font-black mt-1 text-indigo-600 dark:text-indigo-400">{{ number_format($overview['live_now_count'] ?? 0) }}</p>
            </a>

            <a href="{{ $kpiUrl(['status' => 'inactive', 'date_filter' => null]) }}"
                class="premium-card p-4 block no-underline transition-premium hover:opacity-90"
                style="{{ $isInactiveSelected ? 'border-color: #f43f5e; box-shadow: 0 0 0 1px #f43f5e;' : '' }}">
                <p class="app-soft text-[11px] font-bold">{{ __('Inactive') }}</p>
                <p class="text-2xl font-black mt-1 {{ ($overview['inactive_count'] ?? 0) > 0 ? 'text-rose-600 dark:text-rose-400' : 'app-title' }}">{{ number_format($overview['inactive_count'] ?? 0) }}</p>
            </a>
        </div>

        <!-- Filters -->
        <div class="premium-card p-4 sm:p-5">
            <form action="{{ route('admin.platform.quizzes') }}" method="GET" class="space-y-4">
                <!-- Row 1: Single Smart Search (title + teacher autocomplete) + Actions -->
                <div class="flex flex-col sm:flex-row sm:items-end gap-3">
                    <div class="flex-1 min-w-0 relative" id="smart-quiz-search"
                        data-endpoint="{{ \Illuminate\Support\Facades\Route::has('admin.platform.quizzes.teachers-search') ? route('admin.platform.quizzes.teachers-search') : url('/admin/quizzes/teachers-search') }}"
                        data-teacher-label="{{ __('Teacher') }}: "
                        data-loading-text="{{ __('Loading...') }}">
                        <label for="quiz-search" class="app-soft text-[11px] font-bold block mb-1.5">{{ __('Search Assessments') }}</label>
                        <input type="hidden" name="teacher_id" id="teacher-id-input" value="{{ $selectedTeacher?->id }}">
                        <div class="relative">
                            <div class="pointer-events-none app-soft"
                                style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; display: flex; align-items: center;">
                                <i data-lucide="search" class="w-4 h-4"></i>
                            </div>
                            <input id="quiz-search" type="text" name="search" autocomplete="off"
                                value="{{ request('search') }}" maxlength="255"
                                class="w-full rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                                style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding-top: 0.5rem !important; padding-bottom: 0.5rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important;"
                                placeholder="{{ __('Search title or teacher name...') }}">
                        </div>
                        <ul id="teacher-results-list"
                            class="hidden absolute z-30 mt-1 w-full rounded-xl shadow-xl overflow-y-auto"
                            style="background: var(--surface-card, #ffffff); border: 1px solid var(--border-primary); max-height: 220px;">
                        </ul>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 rounded-xl px-6 text-sm font-bold text-white shadow-md transition-premium hover:opacity-95 cursor-pointer whitespace-nowrap"
                            style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 44px;">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                            <span>{{ __('Filter') }}</span>
                        </button>
                        @if($hasFilters)
                            <a href="{{ route('admin.platform.quizzes') }}"
                                title="{{ __('Clear Filters') }}"
                                aria-label="{{ __('Clear Filters') }}"
                                class="inline-flex items-center justify-center rounded-xl transition-premium hover:opacity-90 shrink-0"
                                style="background: var(--danger-soft); border: 1px solid color-mix(in srgb, #f43f5e 25%, transparent); color: #e11d48; width: 44px; height: 44px;">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            </a>
                        @endif
                    </div>
                </div>

                @if($selectedTeacher)
                    <div class="flex flex-wrap items-center gap-2" id="selected-teacher-chip">
                        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
                            <span>{{ __('Teacher') }}: {{ $selectedTeacher->name }}</span>
                            <button type="button" id="teacher-clear-btn"
                                aria-label="{{ __('Clear teacher') }}"
                                title="{{ __('Clear teacher') }}"
                                class="hover:text-rose-600 cursor-pointer inline-flex items-center justify-center">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                        </span>
                    </div>
                @endif

                <!-- Row 2: Status + Schedule + Sort -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="quiz-status" class="app-soft text-[11px] font-bold block mb-1.5">{{ __('Status') }}</label>
                        <select id="quiz-status" name="status"
                            class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                            <option value="">{{ __('All Statuses') }}</option>
                            <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="quiz-date-filter" class="app-soft text-[11px] font-bold block mb-1.5">{{ __('Schedule') }}</label>
                        <select id="quiz-date-filter" name="date_filter"
                            class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                            <option value="">{{ __('All Dates') }}</option>
                            <option value="active_now" @selected(request('date_filter') === 'active_now')>{{ __('Active Now') }}</option>
                            <option value="upcoming" @selected(request('date_filter') === 'upcoming')>{{ __('Upcoming') }}</option>
                            <option value="started" @selected(request('date_filter') === 'started')>{{ __('Started / Finished') }}</option>
                            <option value="ended" @selected(request('date_filter') === 'ended')>{{ __('Ended') }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="quiz-sort" class="app-soft text-[11px] font-bold block mb-1.5">{{ __('Sort By') }}</label>
                        <select id="quiz-sort" name="sort"
                            class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                            <option value="latest" @selected($sort === 'latest')>{{ __('Latest') }}</option>
                            <option value="most_engaged" @selected($sort === 'most_engaged')>{{ __('Most Engaged') }}</option>
                            <option value="most_questions" @selected($sort === 'most_questions')>{{ __('Most Questions') }}</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>

        <!-- Quizzes List -->
        <div class="space-y-4">
            <!-- Mobile Cards (Visible on Mobile Only) -->
            <div class="grid grid-cols-1 gap-4 md:hidden">
                @forelse($quizzes as $quiz)
                    @php
                        $isLiveNow = (bool) $quiz->is_live_now;
                        $isEnded = (bool) $quiz->is_schedule_ended;
                    @endphp
                    <div class="premium-card p-5 space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 shrink-0 rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                    <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="app-title font-black leading-tight truncate">{{ $quiz->title }}</h3>
                                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                        @if($quiz->subject)
                                            <span class="app-soft text-[11px] font-bold">{{ $quiz->subject->name }}</span>
                                        @endif
                                        @if($quiz->groups_count > 0)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                                {{ __('Custom Groups') }} ({{ $quiz->groups_count }})
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if($quiz->is_active)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                    {{ __('Active') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                    {{ __('Inactive') }}
                                </span>
                            @endif

                            @if($isLiveNow)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">
                                    {{ __('Live Now') }}
                                </span>
                            @elseif($isEnded)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400">
                                    {{ __('Ended') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                    {{ __('Upcoming') }}
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-100 dark:border-slate-800">
                            <div class="col-span-2">
                                <span class="app-soft text-[10px] font-bold block mb-0.5">{{ __('Instructor') }}</span>
                                <span class="app-title text-xs font-black">{{ $quiz->user->name ?? 'N/A' }}</span>
                            </div>
                            <div>
                                <span class="app-soft text-[10px] font-bold block mb-0.5">{{ __('Items') }}</span>
                                <span class="app-title text-xs font-black">{{ number_format($quiz->questions_count) }}</span>
                            </div>
                            <div>
                                <span class="app-soft text-[10px] font-bold block mb-0.5">{{ __('Engagement') }}</span>
                                <span class="text-xs font-black text-emerald-600 dark:text-emerald-400">{{ number_format($quiz->attempts_count) }}</span>
                                @if($quiz->live_attempts_count > 0)
                                    <span class="block text-[10px] font-bold text-indigo-600 dark:text-indigo-400 mt-0.5">
                                        {{ number_format($quiz->live_attempts_count) }} {{ __('taking now') }}
                                    </span>
                                @endif
                            </div>
                            <div class="col-span-2">
                                <span class="app-soft text-[10px] font-bold block mb-0.5">{{ __('Date') }}</span>
                                <span class="app-muted text-xs font-bold">{{ $quiz->created_at?->translatedFormat('d M Y') }} · {{ $quiz->duration_minutes }} {{ __('min') }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <a href="{{ route('admin.platform.quizzes.show', $quiz) }}"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl text-xs font-bold no-underline text-indigo-600 bg-indigo-50 dark:bg-indigo-500/10">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                                <span>{{ __('View') }}</span>
                            </a>
                            <a href="{{ route('admin.platform.quizzes.analysis', $quiz) }}"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl text-xs font-bold no-underline text-slate-700 dark:text-slate-200"
                                style="background: var(--surface-muted);">
                                <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                                <span>{{ __('Question Analysis') }}</span>
                            </a>
                            <form action="{{ route('admin.platform.quizzes.toggle', $quiz) }}" method="POST"
                                class="{{ $quiz->is_active ? 'js-confirm-action' : '' }} flex-1"
                                @if($quiz->is_active) data-confirm-message="{{ __('Are you sure you want to disable this quiz and immediately end all active student attempts?') }}" @endif>
                                @csrf @method('PATCH')
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-xl text-xs font-bold cursor-pointer {{ $quiz->is_active ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' }}">
                                    <i data-lucide="{{ $quiz->is_active ? 'pause-circle' : 'play-circle' }}" class="w-4 h-4"></i>
                                    <span>{{ $quiz->is_active ? __('Disable Quiz') : __('Enable Quiz') }}</span>
                                </button>
                            </form>
                            <form action="{{ route('admin.platform.quizzes.destroy', $quiz) }}" method="POST"
                                class="js-confirm-action"
                                data-confirm-message="{{ __('Are you sure you want to permanently delete this quiz and all its attempts?') }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-2 text-rose-600 bg-rose-50 dark:bg-rose-500/10 rounded-xl cursor-pointer" title="{{ __('Delete') }}">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center">
                        <p class="app-soft text-sm font-bold">{{ __('No assessments found.') }}</p>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table (Visible on Desktop Only) -->
            <div class="hidden md:block premium-card overflow-hidden">
                <div class="overflow-x-auto w-full">
                    <table class="min-w-[980px] w-full text-start border-collapse">
                        <thead style="background: var(--surface-muted); border-bottom: 1px solid var(--border-primary);">
                            <tr>
                                <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-start">{{ __('Assessment Title') }}</th>
                                <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-start">{{ __('Instructor') }}</th>
                                <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-center">{{ __('Status & Schedule') }}</th>
                                <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Items') }}</th>
                                <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-center">{{ __('Engagement') }}</th>
                                <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-center">{{ __('Date') }}</th>
                                <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($quizzes as $quiz)
                                @php
                                    $isLiveNow = (bool) $quiz->is_live_now;
                                    $isEnded = (bool) $quiz->is_schedule_ended;
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-premium">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 shrink-0 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shadow-sm">
                                                <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                                            </div>
                                            <div>
                                                <p class="app-title text-sm font-bold leading-tight">{{ $quiz->title }}</p>
                                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                    @if($quiz->subject)
                                                        <span class="app-soft text-[11px] font-bold">{{ $quiz->subject->name }}</span>
                                                    @endif
                                                    @if($quiz->groups_count > 0)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                                            {{ __('Custom Groups') }} ({{ $quiz->groups_count }})
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="app-title text-xs font-bold leading-none">{{ $quiz->user->name ?? 'N/A' }}</p>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <div class="inline-flex flex-col items-center gap-1">
                                            @if($quiz->is_active)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                                    {{ __('Active') }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                                    {{ __('Inactive') }}
                                                </span>
                                            @endif

                                            @if($isLiveNow)
                                                <span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400">{{ __('Live Now') }}</span>
                                            @elseif($isEnded)
                                                <span class="text-[10px] font-bold text-rose-500 dark:text-rose-400">{{ __('Ended') }}</span>
                                            @else
                                                <span class="text-[10px] font-bold text-amber-600 dark:text-amber-400">{{ __('Upcoming') }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="app-title px-4 py-4 text-center font-black">{{ number_format($quiz->questions_count) }}</td>
                                    <td class="px-5 py-4 text-center">
                                        <div class="inline-flex flex-col items-center gap-1">
                                            <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 rounded-lg border border-emerald-100 dark:border-emerald-500/20">
                                                <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                                <span class="text-xs font-bold">{{ number_format($quiz->attempts_count) }}</span>
                                            </div>
                                            @if($quiz->live_attempts_count > 0)
                                                <span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 whitespace-nowrap">
                                                    {{ number_format($quiz->live_attempts_count) }} {{ __('taking now') }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-center whitespace-nowrap">
                                        <p class="app-muted font-bold text-xs">{{ $quiz->created_at?->translatedFormat('d M Y') }}</p>
                                        <p class="app-soft text-[10px] mt-0.5">{{ $quiz->duration_minutes }} {{ __('min') }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.platform.quizzes.show', $quiz) }}"
                                                class="p-2 app-soft hover:text-indigo-600 transition-premium rounded-lg"
                                                style="background: var(--surface-muted);"
                                                title="{{ __('View') }}" aria-label="{{ __('View') }}">
                                                <i data-lucide="eye" class="w-4 h-4"></i>
                                            </a>
                                            <a href="{{ route('admin.platform.quizzes.analysis', $quiz) }}"
                                                class="p-2 app-soft hover:text-indigo-600 transition-premium rounded-lg"
                                                style="background: var(--surface-muted);"
                                                title="{{ __('Question Analysis') }}" aria-label="{{ __('Question Analysis') }}">
                                                <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                                            </a>
                                            <form action="{{ route('admin.platform.quizzes.toggle', $quiz) }}" method="POST"
                                                class="{{ $quiz->is_active ? 'js-confirm-action' : '' }}"
                                                @if($quiz->is_active) data-confirm-message="{{ __('Are you sure you want to disable this quiz and immediately end all active student attempts?') }}" @endif>
                                                @csrf @method('PATCH')
                                                <button type="submit"
                                                    class="p-2 cursor-pointer rounded-lg transition-premium {{ $quiz->is_active ? 'text-amber-600 bg-amber-50 dark:bg-amber-500/10 dark:text-amber-400' : 'text-emerald-600 bg-emerald-50 dark:bg-emerald-500/10 dark:text-emerald-400' }}"
                                                    title="{{ $quiz->is_active ? __('Disable Quiz') : __('Enable Quiz') }}"
                                                    aria-label="{{ $quiz->is_active ? __('Disable Quiz') : __('Enable Quiz') }}">
                                                    <i data-lucide="{{ $quiz->is_active ? 'pause-circle' : 'play-circle' }}" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.platform.quizzes.destroy', $quiz) }}" method="POST"
                                                class="js-confirm-action"
                                                data-confirm-message="{{ __('Are you sure you want to permanently delete this quiz and all its attempts?') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="p-2 app-soft hover:text-rose-600 transition-premium rounded-lg cursor-pointer"
                                                    style="background: var(--surface-muted);"
                                                    title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="app-soft px-6 py-12 text-center text-sm font-bold">
                                        {{ __('No assessments found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            @if($quizzes->hasPages())
                <div class="premium-card px-6 py-4">
                    {{ $quizzes->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        document.querySelectorAll('.js-confirm-action').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.dataset.confirmMessage || '')) {
                    event.preventDefault();
                }
            });
        });

        (function () {
            const container = document.getElementById('smart-quiz-search');
            if (!container) return;

            const endpoint = container.dataset.endpoint;
            const teacherLabel = container.dataset.teacherLabel || 'Teacher: ';
            const loadingText = container.dataset.loadingText || 'Loading...';
            const input = document.getElementById('quiz-search');
            const hiddenId = document.getElementById('teacher-id-input');
            const clearBtn = document.getElementById('teacher-clear-btn');
            const list = document.getElementById('teacher-results-list');
            const form = container.closest('form');

            let debounceTimer = null;
            let activeRequest = 0;
            let abortController = null;

            function cancelPending() {
                clearTimeout(debounceTimer);
                if (abortController) {
                    abortController.abort();
                    abortController = null;
                }
            }

            function hideList() {
                list.classList.add('hidden');
                list.replaceChildren();
            }

            function renderMessage(text) {
                list.replaceChildren();
                const li = document.createElement('li');
                li.className = 'px-4 py-2.5 text-xs font-bold app-soft';
                li.textContent = text;
                list.appendChild(li);
                list.classList.remove('hidden');
            }

            function renderTeachers(items) {
                list.replaceChildren();
                if (!Array.isArray(items) || items.length === 0) {
                    hideList();
                    return;
                }

                items.forEach((teacher) => {
                    const li = document.createElement('li');
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full text-start px-4 py-2.5 text-xs sm:text-sm font-semibold app-title hover:bg-indigo-50 dark:hover:bg-slate-800 cursor-pointer transition-premium';
                    btn.textContent = teacherLabel + teacher.name;
                    btn.addEventListener('click', () => {
                        cancelPending();
                        hiddenId.value = String(teacher.id);
                        input.value = '';
                        hideList();
                        if (form) form.submit();
                    });
                    li.appendChild(btn);
                    list.appendChild(li);
                });

                list.classList.remove('hidden');
            }

            async function fetchTeachers(query) {
                cancelPending();
                abortController = new AbortController();
                const requestId = ++activeRequest;
                renderMessage(loadingText);
                try {
                    const url = new URL(endpoint, window.location.origin);
                    url.searchParams.set('q', query);
                    const response = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json' },
                        signal: abortController.signal,
                    });
                    if (!response.ok || requestId !== activeRequest) return;
                    const payload = await response.json();
                    if (requestId !== activeRequest) return;
                    renderTeachers(payload.data || []);
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                    if (requestId === activeRequest) hideList();
                }
            }

            input.addEventListener('input', () => {
                // Immediately cancel in-flight requests and clear stale suggestions during the 250ms debounce.
                cancelPending();
                activeRequest++;
                hideList();

                const q = input.value.trim();
                if (q.length < 2) return;

                debounceTimer = setTimeout(() => {
                    fetchTeachers(q);
                }, 250);
            });

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    cancelPending();
                    hideList();
                }
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', () => {
                    hiddenId.value = '';
                    if (form) form.submit();
                });
            }

            document.addEventListener('click', (event) => {
                if (!container.contains(event.target)) {
                    cancelPending();
                    hideList();
                }
            });
        })();
    </script>
@endsection

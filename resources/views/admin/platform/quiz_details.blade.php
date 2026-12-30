@extends('layouts.admin')

@section('content')
    @php
        $teacher = $quiz->subject?->user ?? $quiz->user;
        $statusLabels = [
            'submitted' => ['label' => __('Submitted'), 'class' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'],
            'timed_out' => ['label' => __('Timed Out'), 'class' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'],
            'started' => ['label' => __('In Progress'), 'class' => 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300'],
            'absent' => ['label' => __('Absent'), 'class' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400'],
        ];
        $formattedMaxScore = $maxScore > 0 ? rtrim(rtrim(number_format($maxScore, 2, '.', ''), '0'), '.') : '—';
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-start gap-3.5 min-w-0">
                <a href="{{ route('admin.platform.quizzes') }}"
                    class="p-3 rounded-2xl app-soft hover:text-indigo-600 transition-premium shrink-0"
                    style="background: var(--surface-card, #ffffff); border: 1px solid var(--border-primary);"
                    title="{{ __('Back') }}" aria-label="{{ __('Back') }}">
                    <i data-lucide="arrow-right" class="w-5 h-5"></i>
                </a>
                <div class="min-w-0">
                    <h1 class="app-title text-2xl sm:text-3xl font-black tracking-tight truncate">{{ $quiz->title }}</h1>
                    <div class="flex flex-wrap items-center gap-2 mt-1 text-xs sm:text-sm app-muted font-medium">
                        <span>{{ __('By Teacher:') }}</span>
                        @if($teacher)
                            <a href="{{ route('admin.teachers.show', $teacher) }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                {{ $teacher->name }}
                            </a>
                        @else
                            <span class="font-bold">N/A</span>
                        @endif
                        <span>·</span>
                        <span>{{ __('Subject:') }} <strong class="app-title">{{ $quiz->subject?->name ?? '—' }}</strong></span>
                        <span>·</span>
                        <span>{{ $quiz->duration_minutes }} {{ __('min') }}</span>
                        <span>·</span>
                        <span>{{ $quiz->questions_count }} {{ __('Question') }}</span>
                        @if($quiz->groups_count > 0)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                {{ __('Custom Groups') }} ({{ $quiz->groups_count }})
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <form action="{{ route('admin.platform.quizzes.toggle', $quiz) }}" method="POST"
                    class="{{ $quiz->is_active ? 'js-confirm-action' : '' }}"
                    @if($quiz->is_active) data-confirm-message="{{ __('Are you sure you want to disable this quiz and immediately end all active student attempts?') }}" @endif>
                    @csrf @method('PATCH')
                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm shadow-md transition-premium flex items-center gap-2 cursor-pointer text-white {{ $quiz->is_active ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                        <i data-lucide="{{ $quiz->is_active ? 'pause' : 'play' }}" class="w-4 h-4"></i>
                        <span>{{ $quiz->is_active ? __('Disable Student Access') : __('Enable Student Access') }}</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex justify-center">
            <nav class="flex gap-1 p-1.5 rounded-2xl premium-card">
                <a href="{{ route('admin.platform.quizzes.show', $quiz) }}"
                    class="px-5 py-2 rounded-xl text-xs sm:text-sm font-bold transition-premium no-underline {{ Route::is('admin.platform.quizzes.show') ? 'bg-indigo-600 text-white shadow-md' : 'app-soft hover:opacity-80' }}">
                    {{ __('Student Results') }}
                </a>
                <a href="{{ route('admin.platform.quizzes.analysis', $quiz) }}"
                    class="px-5 py-2 rounded-xl text-xs sm:text-sm font-bold transition-premium no-underline {{ Route::is('admin.platform.quizzes.analysis') ? 'bg-indigo-600 text-white shadow-md' : 'app-soft hover:opacity-80' }}">
                    {{ __('Question Analysis') }}
                </a>
            </nav>
        </div>

        <!-- SaaS Admin KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Total Attempts') }}</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <span class="app-title text-2xl font-black">{{ number_format($stats['total']) }}</span>
                    <span class="app-soft text-xs font-bold">{{ __('Attempt') }}</span>
                </div>
            </div>

            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Unique Students') }}</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <span class="app-title text-2xl font-black">{{ number_format($stats['unique_students']) }}</span>
                    <span class="app-soft text-xs font-bold">{{ __('Student') }}</span>
                </div>
            </div>

            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Live Now') }}</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <span class="text-2xl font-black text-indigo-600 dark:text-indigo-400">{{ number_format($stats['live_now']) }}</span>
                    <span class="app-soft text-xs font-bold">{{ __('Student') }}</span>
                </div>
            </div>

            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Completed') }}</p>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ number_format($stats['completed']) }}</span>
                    <span class="app-soft text-xs font-bold">{{ __('Attempt') }}</span>
                </div>
            </div>

            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Average Score') }}</p>
                <div class="flex items-baseline gap-1 mt-1" dir="ltr">
                    <span class="text-2xl font-black text-blue-600 dark:text-blue-400">{{ $stats['avg_score'] !== null ? number_format($stats['avg_score'], 1) : '—' }}</span>
                    <span class="app-soft text-xs font-bold">/ {{ $formattedMaxScore }}</span>
                </div>
            </div>
        </div>

        <!-- Attempts Table Card -->
        <div class="premium-card overflow-hidden">
            <div class="p-4 sm:p-6 space-y-4" style="border-bottom: 1px solid var(--border-primary);">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <h2 class="app-title text-lg font-black">{{ __('Student Participation Log') }}</h2>
                    <form action="{{ route('admin.platform.quizzes.reset', $quiz) }}" method="POST"
                        class="js-confirm-action"
                        data-confirm-message="{{ __('Are you sure you want to reset all attempts for this quiz? This cannot be undone.') }}">
                        @csrf
                        <button type="submit" class="text-amber-600 dark:text-amber-400 text-xs sm:text-sm font-bold hover:underline cursor-pointer">
                            {{ __('Reset all attempts') }}
                        </button>
                    </form>
                </div>

                <!-- Server-side Search & Status Filter -->
                <form action="{{ route('admin.platform.quizzes.show', $quiz) }}" method="GET"
                    style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                    <div style="position: relative; flex: 1 1 260px; min-width: 220px;">
                        <div class="pointer-events-none app-soft"
                            style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; display: flex; align-items: center;">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}" maxlength="255"
                            aria-label="{{ __('Search student name or phone...') }}"
                            class="w-full rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="width: 100%; background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important;"
                            placeholder="{{ __('Search student name or phone...') }}">
                    </div>

                    <select name="status" aria-label="{{ __('Status') }}"
                        class="rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="flex: 0 1 210px; min-width: 170px; background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="submitted" @selected(request('status') === 'submitted')>{{ __('Submitted') }}</option>
                        <option value="timed_out" @selected(request('status') === 'timed_out')>{{ __('Timed Out') }}</option>
                        <option value="started" @selected(request('status') === 'started')>{{ __('In Progress') }}</option>
                        <option value="absent" @selected(request('status') === 'absent')>{{ __('Absent') }} ({{ number_format($stats['absent_count']) }})</option>
                    </select>

                    <div style="display: flex; align-items: center; gap: 0.5rem; flex: 0 0 auto;">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-5 text-sm font-bold text-white shadow-md transition-premium hover:opacity-95 cursor-pointer whitespace-nowrap"
                            style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 46px; padding-inline: 1.25rem;">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                            <span>{{ __('Filter') }}</span>
                        </button>
                        @if($hasFilters)
                            <a href="{{ route('admin.platform.quizzes.show', $quiz) }}"
                                title="{{ __('Clear Filters') }}" aria-label="{{ __('Clear Filters') }}"
                                class="inline-flex items-center justify-center rounded-xl transition-premium hover:opacity-90 shrink-0"
                                style="background: var(--danger-soft); border: 1px solid color-mix(in srgb, #f43f5e 25%, transparent); color: #e11d48; width: 44px; height: 44px;">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto w-full">
                <table class="min-w-[780px] w-full text-start border-collapse">
                    <thead style="background: var(--surface-muted); border-bottom: 1px solid var(--border-primary);">
                        <tr>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-start">{{ __('Student') }}</th>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-start">{{ __('Mobile') }}</th>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-center">{{ __('Score') }}</th>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-center">{{ __('Status') }}</th>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-center">{{ __('Entry Date') }}</th>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-center">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($attempts as $attempt)
                            @php
                                $statusMeta = $statusLabels[$attempt->status] ?? ['label' => $attempt->status, 'class' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'];
                                $isPassed = $maxScore > 0 && $attempt->score !== null && (float) $attempt->score >= ($maxScore / 2);
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-premium">
                                <td class="px-6 py-4">
                                    <div class="app-title text-sm font-bold">{{ $attempt->student?->full_name ?? __('Deleted Student') }}</div>
                                </td>
                                <td class="px-6 py-4 font-mono text-xs app-muted" dir="ltr">{{ $attempt->student?->phone ?? '—' }}</td>
                                <td class="px-6 py-4 text-center" dir="ltr">
                                    @if($attempt->is_completed && in_array($attempt->status, ['submitted', 'timed_out'], true))
                                        @if($attempt->score === null)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300">
                                                {{ __('Pending Grading') }}
                                            </span>
                                        @else
                                            <span class="text-base font-black {{ $isPassed ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                                {{ number_format((float) $attempt->score, 2) }}
                                            </span>
                                            <span class="text-xs app-soft font-bold">/ {{ $formattedMaxScore }}</span>
                                        @endif
                                    @elseif($attempt->status === 'absent')
                                        <span class="text-xs font-bold text-rose-500">—</span>
                                    @else
                                        <span class="app-soft font-bold italic text-xs">{{ __('Solving...') }}</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $statusMeta['class'] }}">
                                        {{ $statusMeta['label'] }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-center text-xs app-muted font-bold whitespace-nowrap">
                                    {{ $attempt->started_at?->translatedFormat('d M Y · H:i') ?? '—' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    @if($attempt->is_completed && $attempt->status !== 'absent')
                                        <a href="{{ route('admin.platform.quizzes.attempts.show', [$quiz, $attempt]) }}"
                                            class="p-2 bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 rounded-xl hover:opacity-85 transition-premium inline-flex items-center justify-center"
                                            title="{{ __('View Answers') }}" aria-label="{{ __('View Answers') }}">
                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                        </a>
                                    @else
                                        <span class="app-soft">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="app-soft px-6 py-12 text-center text-sm font-bold">
                                    {{ __('No attempts found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($attempts->hasPages())
                <div class="px-6 py-4" style="border-top: 1px solid var(--border-primary);">
                    {{ $attempts->links() }}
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
    </script>
@endsection

@extends('layouts.admin')

@section('content')
    <div class="space-y-6 animate-in fade-in duration-500">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Quiz Repository') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Global assessment monitoring and performance tracking.') }}</p>
            </div>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <a href="{{ route('admin.platform.quizzes') }}" class="premium-card p-4 block no-underline transition-premium hover:opacity-90">
                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Total Quizzes') }}</p>
                <p class="app-title text-xl font-black mt-1">{{ number_format($overview['total_count']) }}</p>
            </a>
            <a href="{{ route('admin.platform.quizzes', ['status' => 'active']) }}" class="premium-card p-4 block no-underline transition-premium hover:opacity-90">
                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Active') }}</p>
                <p class="text-xl font-black mt-1 text-emerald-600 dark:text-emerald-400">{{ number_format($overview['active_count']) }}</p>
            </a>
            <a href="{{ route('admin.platform.quizzes', ['date_filter' => 'active_now']) }}" class="premium-card p-4 block no-underline transition-premium hover:opacity-90">
                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Live Now') }}</p>
                <p class="text-xl font-black mt-1 text-indigo-600 dark:text-indigo-400">{{ number_format($overview['live_now_count']) }}</p>
            </a>
        </div>

        <!-- Filters -->
        <div class="premium-card p-4 sm:p-5">
            <form action="{{ route('admin.platform.quizzes') }}" method="GET" class="space-y-3">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none app-soft" style="inset-inline-start: 0.875rem;">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </div>
                        <input id="quiz-search" type="text" name="search" value="{{ request('search') }}" maxlength="255"
                            aria-label="{{ __('Search Assessments') }}"
                            class="w-full rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding-top: 0.5rem; padding-bottom: 0.5rem; padding-inline-start: 2.6rem; padding-inline-end: 1rem;"
                            placeholder="{{ __('Search title or instructor...') }}">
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

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <select id="quiz-teacher" name="teacher_id" aria-label="{{ __('Teacher') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding: 0.5rem 0.875rem;">
                        <option value="">{{ __('All Teachers') }}</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) request('teacher_id') === (string) $teacher->id)>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>

                    <select id="quiz-status" name="status" aria-label="{{ __('Status') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding: 0.5rem 0.875rem;">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
                    </select>

                    <select id="quiz-date-filter" name="date_filter" aria-label="{{ __('Schedule Filter') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding: 0.5rem 0.875rem;">
                        <option value="">{{ __('All Dates') }}</option>
                        <option value="active_now" @selected(request('date_filter') === 'active_now')>{{ __('Active Now') }}</option>
                        <option value="upcoming" @selected(request('date_filter') === 'upcoming')>{{ __('Upcoming') }}</option>
                        <option value="started" @selected(request('date_filter') === 'started')>{{ __('Started / Finished') }}</option>
                        <option value="ended" @selected(request('date_filter') === 'ended')>{{ __('Ended') }}</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Quizzes List -->
        <div class="space-y-4">
            <!-- Mobile Cards (Visible on Mobile Only) -->
            <div class="grid grid-cols-1 gap-4 md:hidden">
                @forelse($quizzes as $quiz)
                    <div class="premium-card p-5 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-12 h-12 shrink-0 rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-lg">
                                    <i data-lucide="clipboard-list" class="w-6 h-6"></i>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="app-title font-black leading-tight truncate">{{ $quiz->title }}</h3>
                                    @if($quiz->subject)
                                        <span class="app-soft text-[11px] font-bold mt-1 inline-block truncate max-w-full">{{ $quiz->subject->name }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <a href="{{ route('admin.platform.quizzes.show', $quiz) }}" class="p-2 text-indigo-600 bg-indigo-50 dark:bg-indigo-500/10 rounded-lg" title="{{ __('View') }}">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                                <form action="{{ route('admin.platform.quizzes.destroy', $quiz) }}" method="POST"
                                    class="js-confirm-delete" data-confirm-message="{{ __('Are you sure you want to permanently delete this quiz and all its attempts?') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 text-rose-600 bg-rose-50 dark:bg-rose-500/10 rounded-lg cursor-pointer" title="{{ __('Delete') }}">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-100 dark:border-slate-800">
                            <div class="col-span-2 pb-1">
                                <span class="app-soft text-[10px] font-bold uppercase tracking-widest block mb-1">{{ __('Instructor') }}</span>
                                <span class="app-title text-xs font-black">{{ $quiz->user->name ?? 'N/A' }}</span>
                                <p class="app-soft text-[10px]">{{ $quiz->user->email ?? '' }}</p>
                            </div>
                            <div>
                                <span class="app-soft text-[10px] font-bold uppercase tracking-widest block mb-1">{{ __('Items') }}</span>
                                <span class="app-title text-xs font-black">{{ number_format($quiz->questions_count) }}</span>
                            </div>
                            <div>
                                <span class="app-soft text-[10px] font-bold uppercase tracking-widest block mb-1">{{ __('Engagement') }}</span>
                                <span class="text-xs font-black text-emerald-600 dark:text-emerald-400">{{ number_format($quiz->attempts_count) }}</span>
                            </div>
                            <div class="col-span-2">
                                <span class="app-soft text-[10px] font-bold uppercase tracking-widest block mb-1">{{ __('Date') }}</span>
                                <span class="app-muted text-xs font-bold">{{ $quiz->created_at?->translatedFormat('d M Y') }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <form action="{{ route('admin.platform.quizzes.toggle', $quiz) }}" method="POST" class="w-full">
                                @csrf @method('PATCH')
                                <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 cursor-pointer {{ $quiz->is_active ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }} rounded-xl text-[11px] font-black uppercase tracking-wider transition-premium">
                                    <i data-lucide="{{ $quiz->is_active ? 'check-circle' : 'circle' }}" class="w-4 h-4"></i>
                                    {{ $quiz->is_active ? __('Active Assessment') : __('Inactive Assessment') }}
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
                    <table class="min-w-[960px] w-full text-start border-collapse">
                        <thead style="background: var(--surface-muted); border-bottom: 1px solid var(--border-primary);">
                            <tr>
                                <th class="app-soft px-6 py-3.5 text-[10px] font-bold uppercase tracking-wider text-start">{{ __('Assessment Title') }}</th>
                                <th class="app-soft px-6 py-3.5 text-[10px] font-bold uppercase tracking-wider text-start">{{ __('Instructor') }}</th>
                                <th class="app-soft px-6 py-3.5 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Items') }}</th>
                                <th class="app-soft px-6 py-3.5 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Engagement') }}</th>
                                <th class="app-soft px-6 py-3.5 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Date') }}</th>
                                <th class="app-soft px-6 py-3.5 text-[10px] font-bold uppercase tracking-wider text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($quizzes as $quiz)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-premium">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 shrink-0 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shadow-sm">
                                                <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                                            </div>
                                            <div>
                                                <p class="app-title text-sm font-bold leading-tight">{{ $quiz->title }}</p>
                                                @if($quiz->subject)
                                                    <span class="app-soft text-[11px] font-bold mt-0.5 inline-block">{{ $quiz->subject->name }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-col">
                                            <p class="app-title text-xs font-bold leading-none">{{ $quiz->user->name ?? 'N/A' }}</p>
                                            <p class="app-soft text-[10px] mt-1">{{ $quiz->user->email ?? '' }}</p>
                                        </div>
                                    </td>
                                    <td class="app-title px-6 py-4 text-center font-black">{{ number_format($quiz->questions_count) }}</td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 rounded-lg border border-emerald-100 dark:border-emerald-500/20">
                                            <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                            <span class="text-xs font-bold">{{ number_format($quiz->attempts_count) }}</span>
                                        </div>
                                    </td>
                                    <td class="app-muted px-6 py-4 text-center font-bold text-xs whitespace-nowrap">
                                        {{ $quiz->created_at?->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.platform.quizzes.show', $quiz) }}" class="p-2 app-soft hover:text-indigo-600 transition-premium rounded-lg" style="background: var(--surface-muted);" title="{{ __('View') }}">
                                                <i data-lucide="eye" class="w-4 h-4"></i>
                                            </a>
                                            <form action="{{ route('admin.platform.quizzes.toggle', $quiz) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="p-2 cursor-pointer {{ $quiz->is_active ? 'text-emerald-500 bg-emerald-50 dark:bg-emerald-500/10' : 'app-soft' }} rounded-lg transition-premium" style="{{ $quiz->is_active ? '' : 'background: var(--surface-muted);' }}" title="{{ $quiz->is_active ? __('Active Assessment') : __('Inactive Assessment') }}">
                                                    <i data-lucide="{{ $quiz->is_active ? 'check-circle' : 'circle' }}" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.platform.quizzes.destroy', $quiz) }}" method="POST"
                                                class="js-confirm-delete" data-confirm-message="{{ __('Are you sure you want to permanently delete this quiz and all its attempts?') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="p-2 app-soft hover:text-rose-600 transition-premium rounded-lg cursor-pointer" style="background: var(--surface-muted);" title="{{ __('Delete') }}">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="app-soft px-6 py-12 text-center text-sm font-bold">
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
        document.querySelectorAll('.js-confirm-delete').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.dataset.confirmMessage || '')) {
                    event.preventDefault();
                }
            });
        });
    </script>
@endsection

@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Quiz Repository') }}</h1>
                <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">{{ __('Global assessment monitoring and performance tracking.') }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <div class="premium-card px-5 py-3 flex flex-col items-center border-s-4 border-slate-400 bg-white dark:bg-slate-900">
                    <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Quizzes') }}</span>
                    <span class="text-xl font-bold text-slate-900 dark:text-white">{{ number_format($overview['total_count']) }}</span>
                </div>
                <div class="premium-card px-5 py-3 flex flex-col items-center border-s-4 border-emerald-500 bg-white dark:bg-slate-900">
                    <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Active') }}</span>
                    <span class="text-xl font-bold text-emerald-600 dark:text-emerald-400">{{ number_format($overview['active_count']) }}</span>
                </div>
                <div class="premium-card px-5 py-3 flex flex-col items-center border-s-4 border-indigo-500 bg-white dark:bg-slate-900">
                    <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Live Now') }}</span>
                    <span class="text-xl font-bold text-indigo-600 dark:text-indigo-400">{{ number_format($overview['live_now_count']) }}</span>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-6 md:p-8 bg-white dark:bg-slate-900">
            <form action="{{ route('admin.platform.quizzes') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 items-end gap-4">
                <div class="md:col-span-4 w-full">
                    <label for="quiz-search" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">{{ __('Search Assessments') }}</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 start-0 ps-4 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-premium"></i>
                        </div>
                        <input id="quiz-search" type="text" name="search" value="{{ request('search') }}" maxlength="255"
                            class="w-full ps-12 pe-4 py-3.5 bg-slate-50 dark:bg-slate-800 border-none rounded-2xl text-sm font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-4 focus:ring-indigo-500/10 transition-premium"
                            placeholder="{{ __('Search title or instructor...') }}">
                    </div>
                </div>

                <div class="md:col-span-2 w-full">
                    <label for="quiz-teacher" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">{{ __('Teacher') }}</label>
                    <select id="quiz-teacher" name="teacher_id"
                        class="w-full px-4 h-[52px] bg-slate-50 dark:bg-slate-800 border-none rounded-2xl text-sm font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium text-slate-900 dark:text-white">
                        <option value="">{{ __('All Teachers') }}</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) request('teacher_id') === (string) $teacher->id)>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2 w-full">
                    <label for="quiz-status" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">{{ __('Status') }}</label>
                    <select id="quiz-status" name="status"
                        class="w-full px-4 h-[52px] bg-slate-50 dark:bg-slate-800 border-none rounded-2xl text-sm font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium text-slate-900 dark:text-white">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>{{ __('Inactive') }}</option>
                    </select>
                </div>

                <div class="md:col-span-2 w-full">
                    <label for="quiz-date-filter" class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-2 block">{{ __('Schedule Filter') }}</label>
                    <select id="quiz-date-filter" name="date_filter"
                        class="w-full px-4 h-[52px] bg-slate-50 dark:bg-slate-800 border-none rounded-2xl text-sm font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium text-slate-900 dark:text-white">
                        <option value="">{{ __('All Dates') }}</option>
                        <option value="active_now" @selected(request('date_filter') === 'active_now')>{{ __('Active Now') }}</option>
                        <option value="upcoming" @selected(request('date_filter') === 'upcoming')>{{ __('Upcoming') }}</option>
                        <option value="started" @selected(request('date_filter') === 'started')>{{ __('Started / Finished') }}</option>
                        <option value="ended" @selected(request('date_filter') === 'ended')>{{ __('Ended') }}</option>
                    </select>
                </div>

                <div class="md:col-span-2 flex gap-2 w-full">
                    <button type="submit" class="flex-1 px-6 h-[52px] bg-slate-900 dark:bg-indigo-600 text-white rounded-2xl font-black text-xs uppercase tracking-wider hover:bg-indigo-600 dark:hover:bg-indigo-500 shadow-lg shadow-slate-200 dark:shadow-none transition-premium">
                        {{ __('Filter') }}
                    </button>
                    @if($hasFilters)
                        <a href="{{ route('admin.platform.quizzes') }}" class="flex-shrink-0 inline-flex items-center justify-center h-[52px] w-[52px] bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-300 rounded-2xl hover:bg-rose-50 hover:text-rose-600 transition-premium shadow-sm" title="{{ __('Reset') }}">
                            <i data-lucide="rotate-ccw" class="w-5 h-5"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Quizzes List -->
        <div class="space-y-4">
            <!-- Mobile Cards (Visible on Mobile Only) -->
            <div class="grid grid-cols-1 gap-4 md:hidden">
                @forelse($quizzes as $quiz)
                    <div class="premium-card p-5 space-y-4 bg-white dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-12 h-12 shrink-0 rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-lg">
                                    <i data-lucide="clipboard-list" class="w-6 h-6"></i>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-black text-slate-900 dark:text-white leading-tight truncate">{{ $quiz->title }}</h3>
                                    @if($quiz->subject)
                                        <span class="text-[10px] font-bold text-slate-400 mt-1 inline-block truncate max-w-full">{{ $quiz->subject->name }}</span>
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
                                    <button type="submit" class="p-2 text-rose-600 bg-rose-50 dark:bg-rose-500/10 rounded-lg" title="{{ __('Delete') }}">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-100 dark:border-slate-800">
                            <div class="col-span-2 pb-2">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Instructor') }}</span>
                                <span class="text-xs font-black text-slate-900 dark:text-white">{{ $quiz->user->name ?? 'N/A' }}</span>
                                <p class="text-[10px] text-slate-400">{{ $quiz->user->email ?? '' }}</p>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Items') }}</span>
                                <span class="text-xs font-black text-slate-900 dark:text-white">{{ number_format($quiz->questions_count) }}</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Engagement') }}</span>
                                <span class="text-xs font-black text-emerald-600 dark:text-emerald-400">{{ number_format($quiz->attempts_count) }}</span>
                            </div>
                            <div class="col-span-2">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Date') }}</span>
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ $quiz->created_at?->translatedFormat('d M Y') }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <form action="{{ route('admin.platform.quizzes.toggle', $quiz) }}" method="POST" class="w-full">
                                @csrf @method('PATCH')
                                <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 {{ $quiz->is_active ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }} rounded-xl text-[10px] font-black uppercase tracking-wider transition-premium">
                                    <i data-lucide="{{ $quiz->is_active ? 'check-circle' : 'circle' }}" class="w-4 h-4"></i>
                                    {{ $quiz->is_active ? __('Active Assessment') : __('Inactive Assessment') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center bg-white dark:bg-slate-900">
                        <p class="text-slate-400 text-sm font-bold">{{ __('No assessments found.') }}</p>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table (Visible on Desktop Only) -->
            <div class="hidden md:block premium-card overflow-hidden bg-white dark:bg-slate-900">
                <div class="overflow-x-auto w-full">
                    <table class="min-w-[960px] w-full text-start border-collapse">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-500 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800">
                            <tr>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-start">{{ __('Assessment Title') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-start">{{ __('Instructor') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Items') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Engagement') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Date') }}</th>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                            @forelse($quizzes as $quiz)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-premium">
                                    <td class="px-8 py-5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 shrink-0 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shadow-sm">
                                                <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-slate-900 dark:text-white leading-tight">{{ $quiz->title }}</p>
                                                @if($quiz->subject)
                                                    <span class="text-[10px] font-bold text-slate-400 mt-1 inline-block">{{ $quiz->subject->name }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="flex flex-col">
                                            <p class="text-xs font-bold text-slate-700 dark:text-slate-200 leading-none">{{ $quiz->user->name ?? 'N/A' }}</p>
                                            <p class="text-[10px] text-slate-400 mt-1">{{ $quiz->user->email ?? '' }}</p>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center font-black text-slate-900 dark:text-white">{{ number_format($quiz->questions_count) }}</td>
                                    <td class="px-6 py-5 text-center">
                                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 rounded-lg border border-emerald-100 dark:border-emerald-500/20">
                                            <i data-lucide="users" class="w-3 h-3"></i>
                                            <span class="text-xs font-bold">{{ number_format($quiz->attempts_count) }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center font-bold text-slate-900 dark:text-slate-200 text-xs whitespace-nowrap">
                                        {{ $quiz->created_at?->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-8 py-5 text-end">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.platform.quizzes.show', $quiz) }}" class="p-2 text-slate-400 hover:text-indigo-600 transition-premium bg-slate-50 dark:bg-slate-800 rounded-lg" title="{{ __('View') }}">
                                                <i data-lucide="eye" class="w-4 h-4"></i>
                                            </a>
                                            <form action="{{ route('admin.platform.quizzes.toggle', $quiz) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="p-2 {{ $quiz->is_active ? 'text-emerald-500 bg-emerald-50 dark:bg-emerald-500/10' : 'text-slate-300 bg-slate-50 dark:bg-slate-800' }} rounded-lg transition-premium" title="{{ $quiz->is_active ? __('Active Assessment') : __('Inactive Assessment') }}">
                                                    <i data-lucide="{{ $quiz->is_active ? 'check-circle' : 'circle' }}" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.platform.quizzes.destroy', $quiz) }}" method="POST"
                                                class="js-confirm-delete" data-confirm-message="{{ __('Are you sure you want to permanently delete this quiz and all its attempts?') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 transition-premium bg-slate-50 dark:bg-slate-800 rounded-lg" title="{{ __('Delete') }}">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-8 py-12 text-center text-slate-400 text-sm font-bold">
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
                <div class="bg-white dark:bg-slate-900 px-8 py-4 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800">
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

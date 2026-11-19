@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Quiz Repository') }}</h1>
                <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">{{ __('Global assessment monitoring and performance tracking.') }}</p>
            </div>
            <div class="flex gap-3">
                <div class="premium-card px-6 py-3 flex flex-col items-center border-l-4 border-indigo-500 bg-white">
                    <span class="text-[9px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Live') }}</span>
                    <span class="text-xl font-bold text-slate-900 dark:text-white">{{ $quizzes->total() }}</span>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-8 bg-white">
            <form action="{{ route('admin.platform.quizzes') }}" method="GET" class="flex flex-col md:flex-row items-end gap-4">
                <div class="flex-[2] w-full">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Search Assessments') }}</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-premium"></i>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}"
                            class="w-full pl-12 pr-6 py-4 bg-slate-50 border-none rounded-2xl text-base font-medium placeholder:text-slate-400 focus:ring-4 focus:ring-indigo-500/10 transition-premium"
                            placeholder="{{ __('Search title or instructor...') }}">
                    </div>
                </div>

                <div class="flex-1 w-full">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Schedule Filter') }}</label>
                    <select name="date_filter" class="w-full px-4 h-[56px] bg-slate-50 border-none rounded-2xl text-base font-medium focus:ring-4 focus:ring-indigo-500/10 transition-premium text-slate-900 appearance-none">
                        <option value="">{{ __('All Dates') }}</option>
                        <option value="active_now" @selected(request('date_filter') == 'active_now')>{{ __('Active Now') }}</option>
                        <option value="upcoming" @selected(request('date_filter') == 'upcoming')>{{ __('Upcoming') }}</option>
                        <option value="started" @selected(request('date_filter') == 'started')>{{ __('Started / Finished') }}</option>
                    </select>
                </div>

                <div class="flex gap-3 w-full md:w-auto">
                    <button type="submit" class="flex-1 md:flex-none px-10 h-14 bg-slate-900 text-white rounded-2xl font-black text-xs uppercase tracking-[0.2em] hover:bg-indigo-600 shadow-xl shadow-slate-200 transition-premium">
                        {{ __('Filter') }}
                    </button>
                    @if(request()->anyFilled(['search', 'date_filter']))
                        <a href="{{ route('admin.platform.quizzes') }}" class="flex-shrink-0 inline-flex items-center justify-center h-14 w-14 bg-slate-100 text-slate-500 rounded-2xl hover:bg-rose-50 hover:text-rose-600 transition-premium shadow-sm">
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
                    <div class="premium-card p-5 space-y-4 bg-white">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-black text-lg">
                                    <i data-lucide="clipboard-list" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <h3 class="font-black text-slate-900 leading-tight">{{ $quiz->title }}</h3>
                                    <span class="text-[9px] font-bold uppercase tracking-widest text-slate-400 mt-1 inline-block">{{ $quiz->type }}</span>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <a href="{{ route('admin.platform.quizzes.show', $quiz) }}" class="p-2 text-indigo-600 bg-indigo-50 rounded-lg">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                </a>
                                <form action="{{ route('admin.platform.quizzes.destroy', $quiz) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure?') }}')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 text-rose-600 bg-rose-50 rounded-lg">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-50">
                            <div class="col-span-2 pb-2">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Instructor') }}</span>
                                <span class="text-xs font-black text-slate-900">{{ $quiz->user->name ?? 'N/A' }}</span>
                                <p class="text-[9px] text-slate-400">{{ $quiz->user->email ?? '' }}</p>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Items') }}</span>
                                <span class="text-xs font-black text-slate-900">{{ $quiz->questions_count }}</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Engagement') }}</span>
                                <span class="text-xs font-black text-emerald-600">{{ number_format($quiz->attempts_count) }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <form action="{{ route('admin.platform.quizzes.toggle', $quiz) }}" method="POST" class="w-full">
                                @csrf @method('PATCH')
                                <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 {{ $quiz->is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-50 text-slate-400' }} rounded-xl text-[10px] font-black uppercase tracking-wider transition-premium">
                                    <i data-lucide="{{ $quiz->is_active ? 'check-circle' : 'circle' }}" class="w-4 h-4"></i>
                                    {{ $quiz->is_active ? __('Active Assessment') : __('Inactive Assessment') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center bg-white">
                        <p class="text-slate-400 text-sm font-bold">{{ __('No assessments found.') }}</p>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table (Visible on Desktop Only) -->
            <div class="hidden md:block premium-card overflow-hidden bg-white">
                <div class="overflow-x-auto w-full">
                    <table class="min-w-[1000px] w-full text-left border-collapse">
                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Assessment Title') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Instructor') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Items') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Engagement') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Date') }}</th>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($quizzes as $quiz)
                                <tr class="hover:bg-slate-50 transition-premium">
                                    <td class="px-8 py-5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shadow-sm">
                                                <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-slate-900 leading-tight">{{ $quiz->title }}</p>
                                                <span class="text-[9px] font-bold uppercase tracking-widest text-slate-400 mt-1 inline-block">{{ $quiz->type }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="flex flex-col">
                                            <p class="text-xs font-bold text-slate-700 leading-none">{{ $quiz->user->name ?? 'N/A' }}</p>
                                            <p class="text-[9px] text-slate-400 mt-1 uppercase tracking-tighter">{{ $quiz->user->email ?? '' }}</p>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center font-black text-slate-900">{{ $quiz->questions_count }}</td>
                                    <td class="px-6 py-5 text-center">
                                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-50 text-emerald-600 rounded-lg border border-emerald-100">
                                            <i data-lucide="users" class="w-3 h-3"></i>
                                            <span class="text-xs font-bold">{{ number_format($quiz->attempts_count) }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center font-bold text-slate-900 text-xs">{{ $quiz->created_at->format('M d, Y') }}</td>
                                    <td class="px-8 py-5 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('admin.platform.quizzes.show', $quiz) }}" class="p-2 text-slate-400 hover:text-indigo-600 transition-premium bg-slate-50 rounded-lg">
                                                <i data-lucide="eye" class="w-4 h-4"></i>
                                            </a>
                                            <form action="{{ route('admin.platform.quizzes.toggle', $quiz) }}" method="POST">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="p-2 {{ $quiz->is_active ? 'text-emerald-500 bg-emerald-50' : 'text-slate-300 bg-slate-50' }} rounded-lg transition-premium">
                                                    <i data-lucide="{{ $quiz->is_active ? 'check-circle' : 'circle' }}" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.platform.quizzes.destroy', $quiz) }}" method="POST" onsubmit="return confirm('{{ __('Are you sure?') }}')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 transition-premium bg-slate-50 rounded-lg">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div class="bg-white px-8 py-4 rounded-2xl shadow-sm border border-slate-100">
                {{ $quizzes->links() }}
            </div>
        </div>
    </div>
@endsection

@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Subject Core') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Global academic registry and curriculum oversight.') }}</p>
            </div>
            <div class="premium-card px-6 py-3 flex flex-col items-center border-l-4 border-indigo-500 bg-white">
                <span class="text-[9px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Active') }}</span>
                <span class="text-xl font-bold text-slate-900 dark:text-white">{{ $subjects->total() }}</span>
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-8 bg-white">
            <form action="{{ route('admin.platform.subjects') }}" method="GET" class="flex flex-col md:flex-row items-end gap-4">
                <div class="flex-1 w-full">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-3 block">{{ __('Search Subjects') }}</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-premium"></i>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}"
                            class="w-full pl-12 pr-6 py-4 bg-slate-50 border-none rounded-2xl text-base font-medium placeholder:text-slate-400 focus:ring-4 focus:ring-indigo-500/10 transition-premium"
                            placeholder="{{ __('Search subject or instructor...') }}">
                    </div>
                </div>

                <div class="flex gap-3 w-full md:w-auto">
                    <button type="submit" class="flex-1 md:flex-none px-10 h-14 bg-slate-900 text-white rounded-2xl font-black text-xs uppercase tracking-[0.2em] hover:bg-indigo-600 shadow-xl shadow-slate-200 transition-premium">
                        {{ __('Apply Filter') }}
                    </button>
                    @if(request()->anyFilled(['search']))
                        <a href="{{ route('admin.platform.subjects') }}" class="flex-shrink-0 inline-flex items-center justify-center h-14 w-14 bg-slate-100 text-slate-500 rounded-2xl hover:bg-rose-50 hover:text-rose-600 transition-premium shadow-sm">
                            <i data-lucide="rotate-ccw" class="w-5 h-5"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Subjects List -->
        <div class="space-y-4">
            <!-- Mobile Cards (Visible on Mobile Only) -->
            <div class="grid grid-cols-1 gap-4 md:hidden">
                @forelse($subjects as $subject)
                    <div class="premium-card p-5 space-y-4 bg-white">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-black text-lg">
                                    <i data-lucide="book" class="w-6 h-6"></i>
                                </div>
                                <div>
                                    <h3 class="font-black text-slate-900 leading-tight">{{ $subject->name }}</h3>
                                    <p class="text-[10px] font-bold text-slate-400 mt-1">ID: #{{ $subject->id }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-50">
                            <div class="col-span-2 pb-2">
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Instructor') }}</span>
                                <span class="text-xs font-black text-slate-900">{{ $subject->user->name ?? 'N/A' }}</span>
                                <p class="text-[9px] text-slate-400">{{ $subject->user->email ?? '' }}</p>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Students') }}</span>
                                <span class="text-xs font-black text-emerald-600">{{ $subject->students_count }}</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Revenue') }}</span>
                                <span class="text-xs font-black text-amber-600">{{ number_format($subject->total_revenue ?? 0) }} EGP</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between pt-1">
                            <span class="text-[10px] font-bold text-slate-400">{{ $subject->created_at->format('M d, Y H:i') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center bg-white">
                        <p class="text-slate-400 text-sm font-bold">{{ __('No subjects found.') }}</p>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table (Visible on Desktop Only) -->
            <div class="hidden md:block premium-card overflow-hidden bg-white">
                <div class="overflow-x-auto w-full">
                    <table class="min-w-[1000px] w-full text-left border-collapse">
                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Subject Detail') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Lead Instructor') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Population') }}</th>
                                <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Revenue') }}</th>
                                <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">{{ __('Registry Date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            @foreach($subjects as $subject)
                                <tr class="hover:bg-slate-50 transition-premium">
                                    <td class="px-8 py-5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shadow-sm">
                                                <i data-lucide="book" class="w-5 h-5"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-slate-900 leading-tight">{{ $subject->name }}</p>
                                                <p class="text-[10px] text-slate-400 mt-1">ID: #{{ $subject->id }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="flex flex-col">
                                            <p class="text-xs font-bold text-slate-700 leading-none">{{ $subject->user->name ?? 'N/A' }}</p>
                                            <p class="text-[9px] text-slate-400 mt-1.5 uppercase tracking-tighter font-medium">{{ $subject->user->email ?? '' }}</p>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-emerald-50 text-emerald-600 rounded-lg border border-emerald-100">
                                            <i data-lucide="users" class="w-3 h-3"></i>
                                            <span class="text-xs font-bold">{{ $subject->students_count }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <span class="text-sm font-black text-amber-600">{{ number_format($subject->total_revenue ?? 0, 0) }} <span class="text-[9px]">EGP</span></span>
                                    </td>
                                    <td class="px-8 py-5 text-right">
                                        <div class="flex flex-col items-end">
                                            <span class="text-sm font-bold text-slate-900">{{ $subject->created_at->format('M d, Y') }}</span>
                                            <span class="text-[9px] text-slate-400 mt-1 uppercase font-medium">{{ $subject->created_at->format('H:i') }}</span>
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
                {{ $subjects->links() }}
            </div>
        </div>
    </div>
@endsection

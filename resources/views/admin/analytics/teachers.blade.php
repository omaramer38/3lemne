@extends('layouts.admin')

@section('content')
    <div class="space-y-8 animate-in fade-in duration-500">
        
        <!-- Refined Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Performance Analytics') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Comparative analysis of instructor performance and fiscal growth.') }}</p>
            </div>
            <div class="flex items-center gap-3 px-6 py-3 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-xl shadow-sm">
                <i data-lucide="calendar" class="w-4 h-4 text-indigo-500"></i>
                <span class="text-sm font-bold text-slate-700 dark:text-slate-300">{{ now()->translatedFormat('F Y') }}</span>
            </div>
        </div>

        <!-- Filter Lab -->
        <div class="premium-card p-4">
            <form action="{{ route('admin.analytics.teachers') }}" method="GET" class="max-w-md relative group">
                <div class="absolute inset-y-0 left-3 flex items-center text-slate-500">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input type="text" name="search" value="{{ request('search') }}"
                    class="w-full pl-10 pr-4 py-2.5 bg-slate-50 dark:bg-slate-800 border-none rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium placeholder-slate-500 text-slate-900 dark:text-white"
                    placeholder="{{ __('Search by instructor name...') }}">
            </form>
        </div>

        <!-- Intel Table -->
        <div class="premium-card overflow-hidden">
            <div class="responsive-table-container">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider">{{ __('Instructor') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Active Users') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Growth') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Previous') }}</th>
                            <th class="px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Current Revenue') }}</th>
                            <th class="px-8 py-4 text-[10px] font-bold uppercase tracking-wider text-right">{{ __('Performance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                        @foreach($teachers as $teacher)
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-premium">
                                <td class="px-8 py-5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 flex items-center justify-center font-bold text-sm">
                                            {{ strtoupper(substr($teacher->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-slate-900 dark:text-white leading-tight">{{ $teacher->name }}</p>
                                            <p class="text-[11px] text-slate-400">{{ $teacher->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <span class="text-lg font-bold text-slate-900 dark:text-white">{{ number_format($teacher->students_count) }}</span>
                                    <p class="text-[9px] font-bold text-slate-400 uppercase mt-1">{{ __('Students') }}</p>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="flex items-center gap-1.5 text-xs font-bold {{ $teacher->new_students_current >= $teacher->new_students_last ? 'text-emerald-500' : 'text-rose-500' }}">
                                            <i data-lucide="{{ $teacher->new_students_current >= $teacher->new_students_last ? 'trending-up' : 'trending-down' }}" class="w-3.5 h-3.5"></i>
                                            +{{ $teacher->new_students_current }}
                                        </div>
                                        <span class="text-[9px] font-bold text-slate-300 dark:text-slate-500 mt-1 uppercase">{{ abs(round($teacher->student_change)) }}%</span>
                                    </div>
                                </td>
                                <td class="px-6 py-5 text-center text-sm font-medium text-slate-400">
                                    {{ number_format($teacher->last_revenue) }} <span class="text-[9px]">EGP</span>
                                </td>
                                <td class="px-6 py-5 text-center">
                                    <div class="inline-flex flex-col items-center p-3 bg-indigo-50 dark:bg-indigo-500/10 rounded-xl border border-indigo-100 dark:border-indigo-500/20">
                                        <span class="text-lg font-bold text-indigo-600 dark:text-indigo-400 leading-none">{{ number_format($teacher->current_revenue) }}</span>
                                        <span class="text-[9px] font-bold text-indigo-400 uppercase tracking-wider mt-1">EGP</span>
                                    </div>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    @php
                                        $delta = round($teacher->revenue_change);
                                        $isUp = $delta >= 0;
                                    @endphp
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg {{ $isUp ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400' }}">
                                        <i data-lucide="{{ $isUp ? 'arrow-up-right' : 'arrow-down-right' }}" class="w-3 h-3"></i>
                                        <span class="text-[10px] font-bold uppercase">{{ abs($delta) }}% {{ $isUp ? __('UP') : __('DOWN') }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

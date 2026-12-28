@extends('layouts.admin')

@section('content')
    @php
        $isRtl = app()->getLocale() === 'ar';
        $textStart = $isRtl ? 'text-right' : 'text-left';
        $textEnd = $isRtl ? 'text-left' : 'text-right';
    @endphp
    <div class="space-y-8 animate-in fade-in duration-500">

        <!-- Refined Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Performance Analytics') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Comparative analysis of instructor performance and fiscal growth.') }}</p>
            </div>
            <div class="flex flex-col items-start md:items-end gap-1 px-5 py-3 bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 rounded-xl shadow-sm shrink-0">
                <div class="flex items-center gap-2">
                    <i data-lucide="calendar" class="w-4 h-4 text-indigo-500"></i>
                    <span class="text-sm font-bold text-slate-700 dark:text-slate-300">{{ $periodLabel }}</span>
                </div>
                <span class="text-[11px] font-medium text-slate-400">{{ __('Compared to:') }} {{ $lastPeriodLabel }}</span>
            </div>
        </div>

        <!-- Filter Lab -->
        <div class="premium-card p-4">
            <form action="{{ route('admin.analytics.teachers') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-[220px] max-w-md group">
                    <div class="absolute inset-y-0 {{ $isRtl ? 'right-3' : 'left-3' }} flex items-center text-slate-500 pointer-events-none">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                    <input type="text" name="search" value="{{ $search }}" maxlength="100"
                        aria-label="{{ __('Search by instructor name...') }}"
                        class="w-full {{ $isRtl ? 'pr-10 pl-4' : 'pl-10 pr-4' }} py-2.5 bg-slate-50 dark:bg-slate-800 border-none rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium placeholder-slate-500 text-slate-900 dark:text-white"
                        placeholder="{{ __('Search by instructor name...') }}">
                </div>
                @if($search !== '')
                    <a href="{{ route('admin.analytics.teachers') }}" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 transition-premium">
                        {{ __('Reset Filters') }}
                    </a>
                @endif
            </form>
        </div>

        <!-- Intel Table -->
        <div class="premium-card overflow-hidden">
            <div class="responsive-table-container overflow-x-auto">
                <table class="w-full {{ $textStart }}">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 border-b border-slate-100 dark:border-slate-800">
                        <tr>
                            <th class="px-4 sm:px-8 py-4 text-[10px] font-bold uppercase tracking-wider {{ $textStart }}">{{ __('Instructor') }}</th>
                            <th class="px-4 sm:px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Total Students') }}</th>
                            <th class="px-4 sm:px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Growth') }}</th>
                            <th class="px-4 sm:px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Previous') }}</th>
                            <th class="px-4 sm:px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Current Revenue') }}</th>
                            <th class="px-4 sm:px-8 py-4 text-[10px] font-bold uppercase tracking-wider {{ $textEnd }}">{{ __('Performance') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                        @forelse($teachers as $teacher)
                            @php
                                $studentDelta = $teacher->student_change;
                                $studentState = match (true) {
                                    $studentDelta === null => 'new',
                                    $teacher->new_students_current > $teacher->new_students_last => 'up',
                                    $teacher->new_students_current < $teacher->new_students_last => 'down',
                                    default => 'flat',
                                };
                                $studentColor = match ($studentState) {
                                    'up', 'new' => 'text-emerald-600 dark:text-emerald-400',
                                    'down' => 'text-rose-500 dark:text-rose-400',
                                    default => 'text-slate-400',
                                };
                                $studentIcon = match ($studentState) {
                                    'up', 'new' => 'trending-up',
                                    'down' => 'trending-down',
                                    default => 'minus',
                                };

                                $revDelta = $teacher->revenue_change;
                                $revState = match (true) {
                                    $revDelta === null => 'new',
                                    round($revDelta) > 0 => 'up',
                                    round($revDelta) < 0 => 'down',
                                    default => 'flat',
                                };
                                $revBadgeClass = match ($revState) {
                                    'up', 'new' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
                                    'down' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
                                    default => 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
                                };
                                $revIcon = match ($revState) {
                                    'up', 'new' => 'arrow-up-right',
                                    'down' => 'arrow-down-right',
                                    default => 'minus',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-premium">
                                <td class="px-4 sm:px-8 py-5">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-10 h-10 shrink-0 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 flex items-center justify-center font-bold text-sm">
                                            {{ mb_strtoupper(mb_substr($teacher->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-slate-900 dark:text-white leading-tight truncate">{{ $teacher->name }}</p>
                                            <p class="text-[11px] text-slate-400 truncate">{{ $teacher->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 sm:px-6 py-5 text-center">
                                    <span class="text-lg font-bold text-slate-900 dark:text-white">{{ number_format($teacher->students_count) }}</span>
                                    <p class="text-[9px] font-bold text-slate-400 uppercase mt-1">{{ __('Students') }}</p>
                                </td>
                                <td class="px-4 sm:px-6 py-5 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="flex items-center gap-1.5 text-xs font-bold {{ $studentColor }}">
                                            <i data-lucide="{{ $studentIcon }}" class="w-3.5 h-3.5"></i>
                                            <span dir="ltr" class="inline-block">+{{ number_format($teacher->new_students_current) }}</span>
                                        </div>
                                        <span class="text-[9px] font-bold text-slate-400 dark:text-slate-500 mt-1 uppercase">
                                            @if($studentState === 'new')
                                                {{ __('New') }}
                                            @elseif($studentState === 'flat')
                                                0%
                                            @else
                                                <span dir="ltr" class="inline-block">{{ abs(round($studentDelta)) }}%</span>
                                            @endif
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 sm:px-6 py-5 text-center text-sm font-medium text-slate-400 whitespace-nowrap">
                                    {{ number_format($teacher->last_revenue) }} <span class="text-[9px]">{{ __('EGP') }}</span>
                                </td>
                                <td class="px-4 sm:px-6 py-5 text-center">
                                    <div class="inline-flex flex-col items-center p-3 bg-indigo-50 dark:bg-indigo-500/10 rounded-xl border border-indigo-100 dark:border-indigo-500/20">
                                        <span class="text-lg font-bold text-indigo-600 dark:text-indigo-400 leading-none">{{ number_format($teacher->current_revenue) }}</span>
                                        <span class="text-[9px] font-bold text-indigo-400 uppercase tracking-wider mt-1">{{ __('EGP') }}</span>
                                    </div>
                                </td>
                                <td class="px-4 sm:px-8 py-5 {{ $textEnd }}">
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg whitespace-nowrap {{ $revBadgeClass }}">
                                        <i data-lucide="{{ $revIcon }}" class="w-3 h-3"></i>
                                        <span class="text-[10px] font-bold uppercase">
                                            @if($revState === 'new')
                                                {{ __('New') }}
                                            @elseif($revState === 'flat')
                                                0%
                                            @else
                                                <span dir="ltr" class="inline-block">{{ abs(round($revDelta)) }}%</span> {{ $revState === 'up' ? __('UP') : __('DOWN') }}
                                            @endif
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-8 py-12 text-center text-sm font-medium text-slate-500 dark:text-slate-400">
                                    {{ __('No teachers found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($teachers->hasPages())
            <div class="mt-4">
                {{ $teachers->links() }}
            </div>
        @endif
    </div>
@endsection

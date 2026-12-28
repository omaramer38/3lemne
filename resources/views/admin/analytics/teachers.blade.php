@extends('layouts.admin')

@section('content')
    @php
        $isRtl = app()->getLocale() === 'ar';
        $textStart = $isRtl ? 'text-right' : 'text-left';
        $textEnd = $isRtl ? 'text-left' : 'text-right';

        $ovDelta = $overview['revenue_delta_pct'];
        $ovDiff = $overview['revenue_diff'];
        $ovState = match (true) {
            $ovDelta === null => 'new',
            $ovDelta > 0 => 'up',
            $ovDelta < 0 => 'down',
            default => 'flat',
        };
        $ovColor = match ($ovState) {
            'up', 'new' => 'text-emerald-600 dark:text-emerald-400',
            'down' => 'text-rose-600 dark:text-rose-400',
            default => 'text-slate-500 dark:text-slate-400',
        };

        $maxTrendRev = max(1, (float) collect($trendSeries)->max('revenue'));
        $maxTrendStudents = max(1, (int) collect($trendSeries)->max('students'));
    @endphp
    <div class="space-y-6 animate-in fade-in duration-500">

        <!-- Refined Header + Period Switcher -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Performance Analytics') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Revenue includes both subject payments and playlist payments.') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <!-- Period Selector -->
                <div class="inline-flex items-center rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-1 shadow-sm">
                    @foreach (['1m' => __('1 Month'), '3m' => __('3 Months'), '6m' => __('6 Months')] as $pKey => $pLabel)
                        <a href="{{ route('admin.analytics.teachers', array_filter(['period' => $pKey, 'search' => $search ?: null, 'sort' => $sort, 'filter' => $filter])) }}"
                           class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all {{ $period === $pKey ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            {{ $pLabel }}
                        </a>
                    @endforeach
                </div>

                <div class="flex flex-col items-start lg:items-end gap-0.5 px-4 py-2 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl shadow-sm shrink-0">
                    <div class="flex items-center gap-2">
                        <i data-lucide="calendar" class="w-4 h-4 text-indigo-500"></i>
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300">{{ $periodLabel }}</span>
                    </div>
                    <span class="text-[11px] font-medium text-slate-400">{{ __('Compared to:') }} {{ $lastPeriodLabel }}</span>
                </div>
            </div>
        </div>

        <!-- 4 Summary KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="premium-card p-5 bg-white">
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Period Revenue') }}</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white mt-2">
                    {{ number_format($overview['total_current_revenue']) }} <span class="text-xs font-bold text-slate-400">{{ __('EGP') }}</span>
                </p>
                <p class="text-[11px] text-slate-400 mt-1">{{ __('Previous:') }} {{ number_format($overview['total_last_revenue']) }} {{ __('EGP') }}</p>
            </div>

            <div class="premium-card p-5 bg-white">
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Revenue Difference') }}</p>
                <p class="text-2xl font-bold mt-2 {{ $ovColor }}">
                    <span dir="ltr" class="inline-block">{{ $ovDiff > 0 ? '+' : '' }}{{ number_format($ovDiff) }}</span>
                    <span class="text-xs font-bold">{{ __('EGP') }}</span>
                </p>
                <p class="text-[11px] font-bold mt-1 {{ $ovColor }}">
                    @if($ovState === 'new')
                        {{ __('New') }}
                    @elseif($ovState === 'flat')
                        0%
                    @else
                        <span dir="ltr" class="inline-block">{{ $ovState === 'up' ? '+' : '' }}{{ $ovDelta }}%</span>
                    @endif
                </p>
            </div>

            <div class="premium-card p-5 bg-white">
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Teachers with Revenue') }}</p>
                <p class="text-2xl font-bold text-indigo-600 dark:text-indigo-400 mt-2">{{ number_format($overview['teachers_with_revenue']) }}</p>
                <p class="text-[11px] text-slate-400 mt-1">{{ __('Generated income this period') }}</p>
            </div>

            <div class="premium-card p-5 bg-white">
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('New Students') }}</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-2">{{ number_format($overview['total_new_students']) }}</p>
                <p class="text-[11px] text-slate-400 mt-1">{{ __('New student accounts created in period') }}</p>
            </div>
        </div>

        <!-- Monthly Trend Chart (only shown for multi-month views 3m / 6m) -->
        @if(count($trendSeries) > 1)
            <div class="premium-card p-5 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                    <h2 class="text-sm font-bold text-slate-900 dark:text-white">{{ __('Monthly Revenue & New Students Trend') }}</h2>
                    <div class="flex items-center gap-4 text-[11px] font-bold">
                        <span class="flex items-center gap-1.5 text-indigo-600 dark:text-indigo-400">
                            <span class="w-2.5 h-2.5 rounded-sm bg-indigo-500 inline-block"></span>
                            {{ __('Revenue') }}
                        </span>
                        <span class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                            <span class="w-2.5 h-2.5 rounded-sm bg-emerald-500 inline-block"></span>
                            {{ __('New Students') }}
                        </span>
                    </div>
                </div>

                <div class="grid gap-3 items-end" style="grid-template-columns: repeat({{ count($trendSeries) }}, minmax(0, 1fr));">
                    @foreach($trendSeries as $bucket)
                        @php
                            $revPct = $bucket['revenue'] > 0 ? max(8, round(($bucket['revenue'] / $maxTrendRev) * 100)) : 2;
                            $stuPct = $bucket['students'] > 0 ? max(8, round(($bucket['students'] / $maxTrendStudents) * 100)) : 2;
                        @endphp
                        <div class="flex flex-col items-center gap-2">
                            <div class="flex items-end justify-center gap-1.5 w-full" style="height: 110px;">
                                <div title="{{ number_format($bucket['revenue']) }} {{ __('EGP') }}"
                                     class="w-4 sm:w-6 rounded-t-md bg-indigo-500 transition-all duration-300"
                                     style="height: {{ $revPct }}%;"></div>
                                <div title="{{ number_format($bucket['students']) }} {{ __('Students') }}"
                                     class="w-4 sm:w-6 rounded-t-md bg-emerald-500 transition-all duration-300"
                                     style="height: {{ $stuPct }}%;"></div>
                            </div>
                            <div class="text-center leading-tight">
                                <p class="text-[10px] font-bold text-slate-600 dark:text-slate-300">{{ $bucket['label'] }}</p>
                                <p class="text-[9px] text-indigo-600 dark:text-indigo-400 font-semibold">{{ number_format($bucket['revenue']) }}</p>
                                <p class="text-[9px] text-emerald-600 dark:text-emerald-400 font-semibold">+{{ number_format($bucket['students']) }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Filter & Sort Lab -->
        <div class="premium-card p-4">
            <form action="{{ route('admin.analytics.teachers') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <input type="hidden" name="period" value="{{ $period }}">

                <div class="relative flex-1 min-w-[200px] max-w-md group">
                    <div class="absolute inset-y-0 {{ $isRtl ? 'right-3' : 'left-3' }} flex items-center text-slate-500 pointer-events-none">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                    <input type="text" name="search" value="{{ $search }}" maxlength="100"
                        aria-label="{{ __('Search by instructor name...') }}"
                        class="w-full {{ $isRtl ? 'pr-10 pl-4' : 'pl-10 pr-4' }} py-2.5 bg-slate-50 dark:bg-slate-800 border-none rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium placeholder-slate-500 text-slate-900 dark:text-white"
                        placeholder="{{ __('Search by instructor name...') }}">
                </div>

                <select name="filter" onchange="this.form.submit()" aria-label="{{ __('Filter') }}"
                    class="py-2.5 px-3 bg-slate-50 dark:bg-slate-800 border-none rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-indigo-500">
                    <option value="all" @selected($filter === 'all')>{{ __('All Teachers') }}</option>
                    <option value="with_revenue" @selected($filter === 'with_revenue')>{{ __('With Revenue') }}</option>
                    <option value="no_revenue" @selected($filter === 'no_revenue')>{{ __('No Revenue') }}</option>
                </select>

                <select name="sort" onchange="this.form.submit()" aria-label="{{ __('Sort') }}"
                    class="py-2.5 px-3 bg-slate-50 dark:bg-slate-800 border-none rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-indigo-500">
                    <option value="revenue_desc" @selected($sort === 'revenue_desc')>{{ __('Highest Revenue') }}</option>
                    <option value="revenue_asc" @selected($sort === 'revenue_asc')>{{ __('Lowest Revenue') }}</option>
                    <option value="students_desc" @selected($sort === 'students_desc')>{{ __('Most New Students') }}</option>
                    <option value="name_asc" @selected($sort === 'name_asc')>{{ __('Name') }}</option>
                </select>

                <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-indigo-600 text-white hover:bg-indigo-700 transition-premium">
                    {{ __('Apply') }}
                </button>

                @if($search !== '' || $filter !== 'all' || $sort !== 'revenue_desc')
                    <a href="{{ route('admin.analytics.teachers', ['period' => $period]) }}" class="px-4 py-2.5 rounded-xl text-xs font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 transition-premium">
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
                            <th class="px-4 sm:px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('New Students') }}</th>
                            <th class="px-4 sm:px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Previous') }}</th>
                            <th class="px-4 sm:px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-center">{{ __('Current Revenue') }}</th>
                            <th class="px-4 sm:px-8 py-4 text-[10px] font-bold uppercase tracking-wider {{ $textEnd }}">{{ __('Revenue Change') }}</th>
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
                                    <a href="{{ route('admin.teachers.edit', $teacher) }}" class="flex items-center gap-3 min-w-0 group no-underline">
                                        <div class="w-10 h-10 shrink-0 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition-premium flex items-center justify-center font-bold text-sm">
                                            {{ mb_strtoupper(mb_substr($teacher->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 transition-premium leading-tight truncate">{{ $teacher->name }}</p>
                                            <p class="text-[11px] text-slate-400 truncate">{{ $teacher->email }}</p>
                                        </div>
                                    </a>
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

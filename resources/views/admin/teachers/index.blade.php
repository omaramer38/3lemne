@extends('layouts.admin')

@section('content')
    @php
        $isRtl = app()->getLocale() === 'ar';
        $textStart = $isRtl ? 'text-right' : 'text-left';
        $textEnd = $isRtl ? 'text-left' : 'text-right';
        $now = \Carbon\Carbon::now();
    @endphp
    <div class="space-y-6 animate-in fade-in duration-500">

        <!-- Refined Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Teachers Directory') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Manage and monitor platform instructor accounts.') }}</p>
            </div>
            <a href="{{ route('admin.teachers.create') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-indigo-600 text-white rounded-xl text-sm font-semibold shadow-lg shadow-indigo-500/20 hover:bg-indigo-700 transition-premium shrink-0">
                <i data-lucide="user-plus" class="w-4 h-4"></i>
                {{ __('New Teacher') }}
            </a>
        </div>

        <!-- 4 Summary KPI Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="premium-card p-5 bg-white dark:bg-slate-900">
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Teachers') }}</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-white mt-2">{{ number_format($overview['total']) }}</p>
            </div>
            <div class="premium-card p-5 bg-white dark:bg-slate-900">
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Active Teachers') }}</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-2">{{ number_format($overview['active']) }}</p>
            </div>
            <div class="premium-card p-5 bg-white dark:bg-slate-900">
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Expiring Soon (7d)') }}</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-2">{{ number_format($overview['expiring_soon']) }}</p>
            </div>
            <div class="premium-card p-5 bg-white dark:bg-slate-900">
                <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Suspended') }}</p>
                <p class="text-2xl font-bold text-rose-600 dark:text-rose-400 mt-2">{{ number_format($overview['suspended']) }}</p>
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-4 sm:p-5 bg-white dark:bg-slate-900">
            <form action="{{ route('admin.teachers.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3 sm:gap-4">
                <div class="relative">
                    <div class="absolute inset-y-0 {{ $isRtl ? 'right-3' : 'left-3' }} flex items-center text-slate-500 pointer-events-none">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                    <input type="text" name="search" value="{{ $search }}" maxlength="100"
                        aria-label="{{ __('Search Name/Email...') }}"
                        class="w-full {{ $isRtl ? 'pr-10 pl-4' : 'pl-10 pr-4' }} py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium placeholder-slate-400 text-slate-900 dark:text-white"
                        placeholder="{{ __('Search Name/Email...') }}">
                </div>

                <select name="plan_id" class="w-full px-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium text-slate-900 dark:text-white">
                    <option value="">{{ __('All Plans') }}</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" @selected((string) $planId === (string) $plan->id)>{{ $plan->name }}</option>
                    @endforeach
                </select>

                <select name="status" class="w-full px-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold focus:ring-2 focus:ring-indigo-500 transition-premium text-slate-900 dark:text-white">
                    <option value="">{{ __('All Statuses') }}</option>
                    <option value="active" @selected($status === 'active')>{{ __('Active') }}</option>
                    <option value="expiring_soon" @selected($status === 'expiring_soon')>{{ __('Expiring Soon') }}</option>
                    <option value="expired" @selected($status === 'expired')>{{ __('Expired') }}</option>
                    <option value="inactive" @selected($status === 'inactive')>{{ __('Inactive') }}</option>
                    <option value="incomplete" @selected($status === 'incomplete')>{{ __('Incomplete (No Payment)') }}</option>
                    <option value="suspended" @selected($status === 'suspended')>{{ __('Suspended') }}</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-indigo-600 text-white rounded-xl font-bold text-xs py-2.5 hover:bg-indigo-700 transition-premium shadow-md">
                        {{ __('Apply Filter') }}
                    </button>
                    @if($search !== '' || $planId || $status)
                        <a href="{{ route('admin.teachers.index') }}" title="{{ __('Reset Filters') }}" class="inline-flex items-center justify-center p-2.5 bg-white dark:bg-slate-800 border border-rose-200 dark:border-rose-500/30 text-rose-600 dark:text-rose-400 rounded-xl hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-premium">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Teachers List -->
        <div class="space-y-4">
            <!-- Mobile Cards -->
            <div class="grid grid-cols-1 gap-4 md:hidden">
                @forelse($teachers as $teacher)
                    @php
                        $statusClasses = match($teacher->status) {
                            'active' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                            'inactive' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                            'suspended' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                            default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'
                        };

                        $expiry = $teacher->subscription_expires_at ? \Carbon\Carbon::parse($teacher->subscription_expires_at) : null;
                        $expiryClass = match (true) {
                            ! $expiry => 'text-slate-400',
                            $expiry->lt($now) => 'text-rose-600 dark:text-rose-400',
                            $expiry->lte($now->copy()->addDays(7)) => 'text-amber-600 dark:text-amber-400',
                            default => 'text-slate-900 dark:text-white',
                        };

                        $phoneDigits = $teacher->phone ? preg_replace('/\D+/', '', $teacher->phone) : '';
                        if (str_starts_with($phoneDigits, '01') && strlen($phoneDigits) === 11) {
                            $phoneDigits = '2' . $phoneDigits;
                        }
                    @endphp
                    <div class="premium-card p-5 space-y-4 bg-white dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-12 h-12 shrink-0 rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-lg">
                                    {{ mb_strtoupper(mb_substr($teacher->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-black text-slate-900 dark:text-white leading-tight truncate">
                                        <a href="{{ route('admin.teachers.show', $teacher) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">{{ $teacher->name }}</a>
                                    </h3>
                                    <p class="text-[10px] font-bold text-slate-400 mt-1 truncate">{{ $teacher->email }}</p>
                                </div>
                            </div>
                            <span class="shrink-0 px-2.5 py-1 rounded-full text-[10px] font-bold {{ $statusClasses }}">
                                {{ __(ucfirst($teacher->status)) }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-100 dark:border-slate-800">
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Plan') }}</span>
                                <span class="text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $teacher->plan->name ?? '—' }}</span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Revenue') }}</span>
                                <span class="text-xs font-black text-emerald-600 dark:text-emerald-400">
                                    <span dir="ltr" class="inline-block">{{ number_format($teacher->current_month_revenue ?? 0) }}</span> {{ __('EGP') }}
                                </span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Students') }}</span>
                                <span dir="ltr" class="inline-block text-xs font-black text-slate-900 dark:text-white">
                                    {{ number_format($teacher->total_students_count ?? 0) }}@if($teacher->student_limit > 0) / {{ number_format($teacher->student_limit) }}@endif
                                </span>
                            </div>
                            <div>
                                <span class="text-[9px] font-bold text-slate-400 uppercase tracking-widest block mb-1">{{ __('Expiry') }}</span>
                                <span dir="ltr" class="inline-block text-xs font-black {{ $expiryClass }}">
                                    {{ $expiry ? $expiry->format('Y-m-d') : '—' }}
                                </span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            @if($phoneDigits)
                                <a href="https://wa.me/{{ $phoneDigits }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 rounded-xl text-[10px] font-bold">
                                    <i data-lucide="message-circle" class="w-3.5 h-3.5"></i>
                                    {{ __('WhatsApp') }}
                                </a>
                            @endif
                            <form method="POST" action="{{ route('admin.teachers.toggleStatus', $teacher) }}" class="inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3 py-2 {{ $teacher->status === 'active' ? 'bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' }} rounded-xl text-[10px] font-bold">
                                    <i data-lucide="{{ $teacher->status === 'active' ? 'pause-circle' : 'play-circle' }}" class="w-3.5 h-3.5"></i>
                                    {{ $teacher->status === 'active' ? __('Suspend') : __('Activate') }}
                                </button>
                            </form>
                            <a href="{{ route('admin.teachers.edit', $teacher) }}" class="flex-1 flex items-center justify-center gap-1.5 py-2 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 rounded-xl text-[10px] font-bold">
                                <i data-lucide="edit-2" class="w-3 h-3"></i>
                                {{ __('Edit') }}
                            </a>
                            <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" class="flex-1" data-confirm="{{ __('Are you sure?') }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="w-full flex items-center justify-center gap-1.5 py-2 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 rounded-xl text-[10px] font-bold">
                                    <i data-lucide="trash-2" class="w-3 h-3"></i>
                                    {{ __('Delete') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center bg-white dark:bg-slate-900">
                        <p class="text-slate-400 text-sm font-bold">{{ __('No teachers found.') }}</p>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block premium-card overflow-hidden bg-white dark:bg-slate-900">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px] {{ $textStart }}">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800">
                                <th class="px-6 py-4 {{ $textStart }} text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Instructor') }}</th>
                                <th class="px-5 py-4 {{ $textStart }} text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Status') }}</th>
                                <th class="px-5 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Plan') }}</th>
                                <th class="px-5 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Students') }}</th>
                                <th class="px-5 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Playlists') }}</th>
                                <th class="px-5 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Expiry') }}</th>
                                <th class="px-5 py-4 text-center text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Revenue') }}</th>
                                <th class="px-6 py-4 {{ $textEnd }} text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                            @forelse($teachers as $teacher)
                                @php
                                    $statusClasses = match($teacher->status) {
                                        'active' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                                        'inactive' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
                                        'suspended' => 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                                        default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'
                                    };

                                    $expiry = $teacher->subscription_expires_at ? \Carbon\Carbon::parse($teacher->subscription_expires_at) : null;
                                    $expiryClass = match (true) {
                                        ! $expiry => 'text-slate-400',
                                        $expiry->lt($now) => 'text-rose-600 dark:text-rose-400',
                                        $expiry->lte($now->copy()->addDays(7)) => 'text-amber-600 dark:text-amber-400',
                                        default => 'text-slate-900 dark:text-white',
                                    };

                                    $phoneDigits = $teacher->phone ? preg_replace('/\D+/', '', $teacher->phone) : '';
                                    if (str_starts_with($phoneDigits, '01') && strlen($phoneDigits) === 11) {
                                        $phoneDigits = '2' . $phoneDigits;
                                    }

                                    $nearLimit = $teacher->student_limit > 0 && $teacher->total_students_count >= ($teacher->student_limit * 0.85);
                                @endphp
                                <tr class="hover:bg-indigo-50/30 dark:hover:bg-slate-800/40 transition-premium group">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 font-black text-sm shadow-sm">
                                                {{ mb_strtoupper(mb_substr($teacher->name, 0, 1)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-black text-slate-900 dark:text-white leading-tight">
                                                    <a href="{{ route('admin.teachers.show', $teacher) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">{{ $teacher->name }}</a>
                                                </p>
                                                <p class="mt-1 text-[10px] font-bold text-slate-500 dark:text-slate-400 truncate">{{ $teacher->email }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold whitespace-nowrap {{ $statusClasses }}">
                                            {{ __(ucfirst($teacher->status)) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <span class="inline-flex px-3 py-1 bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 rounded-xl text-[10px] font-black uppercase tracking-wider border border-indigo-100 dark:border-indigo-500/20">
                                            {{ $teacher->plan->name ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <span dir="ltr" class="inline-block font-black {{ $nearLimit ? 'text-amber-600 dark:text-amber-400' : 'text-slate-900 dark:text-white' }}">
                                            {{ number_format($teacher->total_students_count ?? 0) }}@if($teacher->student_limit > 0)<span class="text-xs font-semibold text-slate-400"> / {{ number_format($teacher->student_limit) }}</span>@endif
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center font-black text-slate-900 dark:text-white">{{ number_format($teacher->total_playlists_count ?? 0) }}</td>
                                    <td class="px-5 py-4 text-center whitespace-nowrap">
                                        <span dir="ltr" class="inline-block text-xs font-black {{ $expiryClass }}">
                                            {{ $expiry ? $expiry->format('Y-m-d') : '—' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center whitespace-nowrap">
                                        <span class="text-sm font-black text-emerald-600 dark:text-emerald-400">
                                            <span dir="ltr" class="inline-block">{{ number_format($teacher->current_month_revenue ?? 0) }}</span> <span class="text-[9px]">{{ __('EGP') }}</span>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center {{ $isRtl ? 'justify-end' : 'justify-end' }} gap-1.5">
                                            <a href="{{ route('admin.teachers.show', $teacher) }}" title="{{ __('View details') }}" aria-label="{{ __('View details') }}" class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-50 dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-600 hover:text-white transition-premium">
                                                <i data-lucide="eye" class="h-4 w-4"></i>
                                            </a>
                                            @if($phoneDigits)
                                                <a href="https://wa.me/{{ $phoneDigits }}" target="_blank" rel="noopener noreferrer" title="{{ __('WhatsApp') }}" class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-50 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400 hover:bg-emerald-600 hover:text-white transition-premium">
                                                    <i data-lucide="message-circle" class="h-4 w-4"></i>
                                                </a>
                                            @endif
                                            <form method="POST" action="{{ route('admin.teachers.toggleStatus', $teacher) }}" class="inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" title="{{ $teacher->status === 'active' ? __('Suspend') : __('Activate') }}" class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-50 dark:bg-slate-800 {{ $teacher->status === 'active' ? 'text-amber-500 hover:bg-amber-500' : 'text-emerald-500 hover:bg-emerald-600' }} hover:text-white transition-premium">
                                                    <i data-lucide="{{ $teacher->status === 'active' ? 'pause-circle' : 'play-circle' }}" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.teachers.edit', $teacher) }}" title="{{ __('Edit') }}" class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-300 hover:bg-indigo-600 hover:text-white transition-premium">
                                                <i data-lucide="edit-2" class="h-4 w-4"></i>
                                            </a>
                                            <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" class="inline" data-confirm="{{ __('Are you sure?') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" title="{{ __('Delete') }}" class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-300 hover:bg-rose-600 hover:text-white transition-premium">
                                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-8 py-12 text-center text-sm font-bold text-slate-400">
                                        {{ __('No teachers found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($teachers->hasPages())
                <div class="bg-white dark:bg-slate-900 px-6 py-4 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800">
                    {{ $teachers->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('form[data-confirm]').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!window.confirm(form.dataset.confirm)) {
                        event.preventDefault();
                    }
                });
            });
        });
    </script>
@endsection

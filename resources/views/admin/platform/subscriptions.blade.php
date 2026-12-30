@extends('layouts.admin')

@section('content')
    @php
        $statusMeta = [
            'paid' => ['label' => __('Paid'), 'class' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'],
            'pending' => ['label' => __('Pending Review'), 'class' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300'],
            'failed' => ['label' => __('Failed'), 'class' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400'],
        ];
        $methodLabels = [
            'instapay' => 'InstaPay',
            'vodafone_cash' => 'Vodafone Cash',
            'cash' => 'Cash',
            'card' => 'Card',
            'transfer' => 'Transfer',
            'manual' => 'Manual',
            'others' => 'Other',
        ];
        $baseQuery = request()->except(['page']);
        $kpiUrl = fn (array $overrides) => route('admin.platform.subscriptions', array_filter(
            array_merge($baseQuery, $overrides),
            fn ($v) => $v !== null && $v !== ''
        ));
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Billing Ledger') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Financial oversight of platform licensing agreements.') }}</p>
            </div>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ $hasFilters ? __('Filtered Revenue') : __('Total Revenue') }}</p>
                <p class="app-title text-2xl font-black mt-1" dir="ltr">
                    {{ number_format($hasFilters ? $filteredRevenue : $totalRevenue, 0) }}
                    <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">EGP</span>
                </p>
                @if($hasFilters)
                    <p class="app-soft text-[10px] mt-0.5">{{ __('Total Revenue') }}: {{ number_format($totalRevenue, 0) }} EGP</p>
                @endif
            </div>

            <a href="{{ $kpiUrl(['status' => 'paid']) }}" class="premium-card p-4 block no-underline transition-premium hover:opacity-90"
                style="{{ request('status') === 'paid' ? 'border-color: #10b981; box-shadow: 0 0 0 1px #10b981;' : '' }}">
                <p class="app-soft text-[11px] font-bold">{{ __('Paid') }}</p>
                <p class="text-2xl font-black mt-1 text-emerald-600 dark:text-emerald-400">{{ number_format($overview['paid_count'] ?? 0) }}</p>
            </a>

            <a href="{{ $kpiUrl(['status' => 'pending']) }}" class="premium-card p-4 block no-underline transition-premium hover:opacity-90"
                style="{{ request('status') === 'pending' ? 'border-color: #f59e0b; box-shadow: 0 0 0 1px #f59e0b;' : '' }}">
                <p class="app-soft text-[11px] font-bold">{{ __('Pending Review') }}</p>
                <p class="text-2xl font-black mt-1 text-amber-600 dark:text-amber-400">{{ number_format($overview['pending_count'] ?? 0) }}</p>
            </a>

            <a href="{{ $kpiUrl(['status' => 'failed']) }}" class="premium-card p-4 block no-underline transition-premium hover:opacity-90"
                style="{{ request('status') === 'failed' ? 'border-color: #f43f5e; box-shadow: 0 0 0 1px #f43f5e;' : '' }}">
                <p class="app-soft text-[11px] font-bold">{{ __('Failed') }}</p>
                <p class="text-2xl font-black mt-1 text-rose-600 dark:text-rose-400">{{ number_format($overview['failed_count'] ?? 0) }}</p>
            </a>
        </div>

        <!-- Filters -->
        <div class="premium-card p-4 sm:p-5">
            <form action="{{ route('admin.platform.subscriptions') }}" method="GET" class="space-y-3">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem;">
                    <div style="position: relative; flex: 1 1 260px; min-width: 220px;">
                        <div class="pointer-events-none app-soft"
                            style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; display: flex; align-items: center;">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}" maxlength="255"
                            aria-label="{{ __('Teacher name, email, or reference...') }}"
                            class="w-full rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="width: 100%; background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important;"
                            placeholder="{{ __('Teacher name, email, or reference...') }}">
                    </div>

                    <div style="display: flex; align-items: center; gap: 0.5rem; flex: 0 0 auto;">
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl px-5 text-sm font-bold text-white shadow-md transition-premium hover:opacity-95 cursor-pointer whitespace-nowrap"
                            style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 46px; padding-inline: 1.25rem;">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                            <span>{{ __('Filter') }}</span>
                        </button>
                        @if($hasFilters)
                            <a href="{{ route('admin.platform.subscriptions') }}"
                                title="{{ __('Clear Filters') }}" aria-label="{{ __('Clear Filters') }}"
                                class="inline-flex items-center justify-center rounded-xl transition-premium hover:opacity-90 shrink-0"
                                style="background: var(--danger-soft); border: 1px solid color-mix(in srgb, #f43f5e 25%, transparent); color: #e11d48; width: 46px; height: 46px;">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <select name="plan_id" aria-label="{{ __('All Plans') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                        <option value="">{{ __('All Plans') }}</option>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" @selected((string) request('plan_id') === (string) $plan->id)>{{ $plan->name }}</option>
                        @endforeach
                    </select>

                    <select name="status" aria-label="{{ __('All Statuses') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                        <option value="">{{ __('All Statuses') }}</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ $statusMeta[$status]['label'] ?? ucfirst($status) }}</option>
                        @endforeach
                    </select>

                    <select name="method" aria-label="{{ __('All Methods') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                        <option value="">{{ __('All Methods') }}</option>
                        @foreach($methods as $method)
                            <option value="{{ $method }}" @selected(request('method') === $method)>{{ $methodLabels[$method] ?? ucfirst($method) }}</option>
                        @endforeach
                    </select>

                    <input type="date" name="date_from" value="{{ request('date_from') }}"
                        aria-label="{{ __('From Date') }}" title="{{ __('From Date') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding: 0.45rem 0.875rem !important;">

                    <input type="date" name="date_to" value="{{ request('date_to') }}"
                        aria-label="{{ __('To Date') }}" title="{{ __('To Date') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 46px; line-height: 1.5 !important; padding: 0.45rem 0.875rem !important;">
                </div>
            </form>
        </div>

        <!-- Subscriptions List -->
        <div class="space-y-4">
            <!-- Mobile Cards -->
            <div class="grid grid-cols-1 gap-4 md:hidden">
                @forelse($subscriptions as $sub)
                    @php
                        $sMeta = $statusMeta[$sub->status] ?? ['label' => $sub->status, 'class' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'];
                    @endphp
                    <div class="premium-card p-5 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 shrink-0 rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-base">
                                    {{ mb_substr($sub->user?->name ?? '?', 0, 1) }}
                                </div>
                                <div class="min-w-0">
                                    <h3 class="app-title font-black text-sm truncate">{{ $sub->user?->name ?? '—' }}</h3>
                                    <p class="app-soft text-[10px] font-bold truncate">{{ $sub->user?->email ?? '' }}</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold shrink-0 {{ $sMeta['class'] }}">
                                {{ $sMeta['label'] }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-100 dark:border-slate-800">
                            <div>
                                <span class="app-soft text-[10px] font-bold block mb-0.5">{{ __('Plan') }}</span>
                                <span class="text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $sub->plan?->name ?? '—' }}</span>
                            </div>
                            <div>
                                <span class="app-soft text-[10px] font-bold block mb-0.5">{{ __('Amount') }}</span>
                                <span class="text-xs font-black text-emerald-600 dark:text-emerald-400" dir="ltr">{{ number_format((float) $sub->amount, 0) }} EGP</span>
                            </div>
                            <div>
                                <span class="app-soft text-[10px] font-bold block mb-0.5">{{ __('Method') }}</span>
                                <span class="app-title text-xs font-bold">{{ $methodLabels[$sub->method] ?? $sub->method }}</span>
                                @if($sub->sender_reference)
                                    <span class="block app-soft text-[10px] font-mono mt-0.5" dir="ltr">{{ $sub->sender_reference }}</span>
                                @endif
                            </div>
                            <div>
                                <span class="app-soft text-[10px] font-bold block mb-0.5">{{ __('Validity') }}</span>
                                @php
                                    $expiryClass = match(true) {
                                        !$sub->ended_at => 'app-soft',
                                        $sub->ended_at->isPast() => 'text-rose-600 dark:text-rose-400',
                                        $sub->ended_at->lte(\Carbon\Carbon::now()->addDays(7)) => 'text-amber-600 dark:text-amber-400',
                                        default => 'text-emerald-600 dark:text-emerald-400',
                                    };
                                @endphp
                                <span class="text-xs font-black {{ $expiryClass }}" dir="ltr">{{ $sub->ended_at?->format('d/m/Y') ?? '—' }}</span>
                            </div>
                        </div>

                        @if($sub->admin_note)
                            <p class="text-[11px] app-muted rounded-lg px-3 py-2" style="background: var(--surface-muted);">{{ $sub->admin_note }}</p>
                        @endif

                        @if($sub->receipt_path || $sub->status === 'pending')
                            <div class="flex flex-wrap gap-2">
                                @if($sub->receipt_path)
                                    <a href="{{ route('admin.platform.subscriptions.receipt', $sub) }}" target="_blank" rel="noopener noreferrer"
                                        class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold no-underline app-title"
                                        style="background: var(--surface-muted);">
                                        <i data-lucide="image" class="w-3.5 h-3.5"></i>
                                        <span>{{ __('Receipt') }}</span>
                                    </a>
                                @endif
                                @if($sub->status === 'pending')
                                    <form action="{{ route('admin.platform.subscriptions.approve', $sub) }}" method="POST" class="flex-1 js-confirm-action"
                                        data-confirm-message="{{ __('Activate this teacher account?') }}">
                                        @csrf
                                        <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700 cursor-pointer">
                                            <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                            <span>{{ __('Activate') }}</span>
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.platform.subscriptions.reject', $sub) }}" method="POST" class="flex-1 js-confirm-action"
                                        data-confirm-message="{{ __('Reject this subscription?') }}">
                                        @csrf
                                        <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-3 py-2 text-xs font-bold text-white hover:bg-rose-700 cursor-pointer">
                                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                            <span>{{ __('Reject') }}</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif

                        <div class="flex items-center justify-between pt-1 app-soft text-[10px] font-bold">
                            <span>#{{ $sub->id }}</span>
                            <span>{{ $sub->created_at?->translatedFormat('d M Y · H:i') }}</span>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center">
                        <p class="app-soft text-sm font-bold">{{ __('No transactions found.') }}</p>
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table -->
            <div class="hidden md:block premium-card overflow-hidden">
                <div class="overflow-x-auto w-full">
                    <table class="min-w-[1040px] w-full text-start border-collapse">
                        <thead style="background: var(--surface-muted); border-bottom: 1px solid var(--border-primary);">
                            <tr>
                                <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-start">{{ __('Instructor') }}</th>
                                <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-start">{{ __('Plan') }}</th>
                                <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Amount') }}</th>
                                <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Status') }}</th>
                                <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Method') }}</th>
                                <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-center">{{ __('Receipt / Action') }}</th>
                                <th class="app-soft px-4 py-3.5 text-[11px] font-bold text-center">{{ __('Validity') }}</th>
                                <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-end">{{ __('Date') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($subscriptions as $sub)
                                @php
                                    $sMeta = $statusMeta[$sub->status] ?? ['label' => $sub->status, 'class' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'];
                                @endphp
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-premium">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 shrink-0 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">
                                                {{ mb_substr($sub->user?->name ?? '?', 0, 1) }}
                                            </div>
                                            <div>
                                                <p class="app-title text-sm font-bold leading-tight">{{ $sub->user?->name ?? '—' }}</p>
                                                <p class="app-soft text-[11px] mt-0.5">{{ $sub->user?->email ?? '' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex flex-col">
                                            <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400">{{ $sub->plan?->name ?? '—' }}</span>
                                            <span class="app-soft text-[10px] mt-0.5 font-mono">#{{ $sub->id }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center" dir="ltr">
                                        <span class="app-title text-sm font-black">{{ number_format((float) $sub->amount, 0) }} <span class="text-[10px] app-soft font-bold">EGP</span></span>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $sMeta['class'] }}">
                                            {{ $sMeta['label'] }}
                                        </span>
                                        @if($sub->admin_note)
                                            <p class="app-soft text-[10px] mt-1 max-w-[160px] mx-auto truncate" title="{{ $sub->admin_note }}">{{ $sub->admin_note }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-bold app-muted" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                                            {{ $methodLabels[$sub->method] ?? $sub->method }}
                                        </span>
                                        @if($sub->sender_reference)
                                            <p class="app-soft text-[10px] mt-1 font-mono" dir="ltr">{{ $sub->sender_reference }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <div class="flex flex-wrap items-center justify-center gap-1.5">
                                            @if($sub->receipt_path)
                                                <a href="{{ route('admin.platform.subscriptions.receipt', $sub) }}" target="_blank" rel="noopener noreferrer"
                                                    class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-[11px] font-bold app-title no-underline hover:opacity-85"
                                                    style="background: var(--surface-muted);">
                                                    <i data-lucide="image" class="w-3.5 h-3.5"></i>
                                                    <span>{{ __('View') }}</span>
                                                </a>
                                            @endif
                                            @if($sub->status === 'pending')
                                                <form action="{{ route('admin.platform.subscriptions.approve', $sub) }}" method="POST"
                                                    class="js-confirm-action" data-confirm-message="{{ __('Activate this teacher account?') }}">
                                                    @csrf
                                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-700 cursor-pointer">
                                                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                                                        <span>{{ __('Activate') }}</span>
                                                    </button>
                                                </form>
                                                <form action="{{ route('admin.platform.subscriptions.reject', $sub) }}" method="POST"
                                                    class="js-confirm-action" data-confirm-message="{{ __('Reject this subscription?') }}">
                                                    @csrf
                                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-rose-700 cursor-pointer">
                                                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                                                        <span>{{ __('Reject') }}</span>
                                                    </button>
                                                </form>
                                            @elseif(!$sub->receipt_path)
                                                <span class="app-soft text-xs">—</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center whitespace-nowrap">
                                        @if($sub->ended_at)
                                            @php
                                                $expiryBadgeClass = match(true) {
                                                    $sub->ended_at->isPast() => 'text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/10',
                                                    $sub->ended_at->lte(\Carbon\Carbon::now()->addDays(7)) => 'text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-500/10',
                                                    default => 'text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-500/10',
                                                };
                                            @endphp
                                            <span class="text-[11px] font-black px-2.5 py-1 rounded-lg {{ $expiryBadgeClass }}" dir="ltr">
                                                {{ $sub->ended_at->format('d/m/Y') }}
                                            </span>
                                        @else
                                            <span class="app-soft text-xs">—</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-end whitespace-nowrap">
                                        <p class="app-title text-xs font-bold">{{ $sub->created_at?->translatedFormat('d M Y') }}</p>
                                        <p class="app-soft text-[10px] mt-0.5 font-mono" dir="ltr">{{ $sub->created_at?->format('H:i') }}</p>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="app-soft px-6 py-12 text-center text-sm font-bold">
                                        {{ __('No transactions found.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            @if($subscriptions->hasPages())
                <div class="premium-card px-6 py-4">
                    {{ $subscriptions->links() }}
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

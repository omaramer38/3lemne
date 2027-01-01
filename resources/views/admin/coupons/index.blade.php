@extends('layouts.admin')

@section('content')
    @php
        $hasFilters = ($search ?? '') !== '' || ($statusFilter ?? 'all') !== 'all';
        $statusMeta = [
            'active' => [
                'label' => __('Active'),
                'class' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
            ],
            'inactive' => [
                'label' => __('Inactive'),
                'class' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
            ],
            'expired' => [
                'label' => __('Expired'),
                'class' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400',
            ],
            'exhausted' => [
                'label' => __('Exhausted'),
                'class' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
            ],
        ];
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500 mb-20">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Coupons') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Create discount codes for teacher subscriptions with one-use-per-teacher protection and total redemption limits.') }}</p>
            </div>
            <a href="{{ route('admin.coupons.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm transition-premium shadow-md no-underline whitespace-nowrap shrink-0"
                style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 46px; padding-inline: 1.25rem;">
                <i data-lucide="ticket-plus" class="w-4 h-4" style="color: #fff !important;"></i>
                <span style="color: #fff !important;">{{ __('Add Coupon') }}</span>
            </a>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Total Coupons') }}</p>
                <p class="app-title text-2xl font-black mt-1">{{ number_format($stats['total_coupons'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Active Coupons') }}</p>
                <p class="text-2xl font-black mt-1 text-emerald-600 dark:text-emerald-400">{{ number_format($stats['active_coupons'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Total Redemptions') }}</p>
                <p class="text-2xl font-black mt-1 text-indigo-600 dark:text-indigo-400">{{ number_format($stats['total_redemptions'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Total Discounts') }}</p>
                <p class="text-2xl font-black mt-1 text-amber-600 dark:text-amber-400" dir="ltr">{{ number_format($stats['total_discount'] ?? 0, 0) }} EGP</p>
            </div>
        </div>

        <!-- Search & Filter Bar -->
        <form method="GET" action="{{ route('admin.coupons.index') }}" class="premium-card p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative" style="flex: 1 1 260px; min-width: 220px;">
                    <i data-lucide="search" class="w-4 h-4 app-soft"
                        style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; pointer-events: none;"></i>
                    <input type="text"
                        name="q"
                        value="{{ $search ?? '' }}"
                        placeholder="{{ __('Search by coupon code or name...') }}"
                        class="w-full rounded-xl text-sm"
                        style="height: 46px; min-height: 46px; padding-top: 0.5rem !important; padding-bottom: 0.5rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important;">
                </div>

                <div style="flex: 0 1 200px; min-width: 160px;">
                    <select name="status"
                        class="w-full rounded-xl text-sm font-semibold"
                        style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important;">
                        <option value="all" @selected(($statusFilter ?? 'all') === 'all')>{{ __('All Statuses') }}</option>
                        <option value="active" @selected(($statusFilter ?? 'all') === 'active')>{{ __('Active') }}</option>
                        <option value="inactive" @selected(($statusFilter ?? 'all') === 'inactive')>{{ __('Inactive') }}</option>
                        <option value="expired" @selected(($statusFilter ?? 'all') === 'expired')>{{ __('Expired') }}</option>
                        <option value="exhausted" @selected(($statusFilter ?? 'all') === 'exhausted')>{{ __('Exhausted') }}</option>
                    </select>
                </div>

                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm text-white shrink-0"
                    style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 46px; padding-inline: 1.25rem;">
                    <i data-lucide="filter" class="w-4 h-4"></i>
                    <span>{{ __('Filter') }}</span>
                </button>

                @if ($hasFilters)
                    <a href="{{ route('admin.coupons.index') }}"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl font-bold text-xs sm:text-sm no-underline shrink-0"
                        style="min-height: 46px; padding-inline: 1rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        <span>{{ __('Reset Filters') }}</span>
                    </a>
                @endif
            </div>
        </form>

        @if ($coupons->isEmpty())
            <!-- Empty State -->
            <div class="premium-card p-12 sm:p-16 text-center">
                <div class="flex flex-col items-center gap-3 max-w-md mx-auto">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl"
                        style="background: var(--surface-muted); color: var(--brand-primary);">
                        <i data-lucide="ticket" class="w-8 h-8"></i>
                    </div>
                    <h2 class="app-title text-lg font-bold mt-1">
                        {{ $hasFilters ? __('No coupons match your search or filter.') : __('No coupons created yet.') }}
                    </h2>
                    <p class="app-muted text-sm">
                        {{ __('Create a discount code to offer promotions for teacher subscriptions.') }}
                    </p>
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-3">
                        @if ($hasFilters)
                            <a href="{{ route('admin.coupons.index') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm no-underline"
                                style="min-height: 44px; padding-inline: 1.25rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                <span>{{ __('Reset Filters') }}</span>
                            </a>
                        @endif
                        <a href="{{ route('admin.coupons.create') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm shadow-md no-underline"
                            style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 44px; padding-inline: 1.25rem;">
                            <i data-lucide="ticket-plus" class="w-4 h-4" style="color: #fff !important;"></i>
                            <span style="color: #fff !important;">{{ __('Create First Coupon') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        @else
            <!-- Desktop Table -->
            <div class="premium-card overflow-hidden hidden md:block">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead style="background: var(--surface-muted); border-bottom: 1px solid var(--border-primary);">
                            <tr>
                                <th class="px-6 py-4 text-xs font-bold app-soft text-start">{{ __('Coupon') }}</th>
                                <th class="px-4 py-4 text-xs font-bold app-soft text-center">{{ __('Discount') }}</th>
                                <th class="px-4 py-4 text-xs font-bold app-soft text-center">{{ __('Usage') }}</th>
                                <th class="px-4 py-4 text-xs font-bold app-soft text-center">{{ __('Expiry') }}</th>
                                <th class="px-4 py-4 text-xs font-bold app-soft text-center">{{ __('Status') }}</th>
                                <th class="px-6 py-4 text-xs font-bold app-soft text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody style="border-color: var(--border-primary);">
                            @foreach ($coupons as $coupon)
                                @php
                                    $usedCount = $coupon->successfulRedemptionsCount();
                                    $pendingCount = $coupon->pendingRedemptionsCount();
                                    $maxRedemptions = max(1, (int) $coupon->max_redemptions);
                                    $usagePercent = min(100, (int) round(($usedCount / $maxRedemptions) * 100));
                                    $computed = $coupon->computedStatus();
                                    $meta = $statusMeta[$computed] ?? $statusMeta['inactive'];
                                    $isManuallyActive = $coupon->status === 'active';
                                @endphp
                                <tr class="transition-premium" style="border-bottom: 1px solid var(--border-primary);">
                                    <td class="px-6 py-4 text-start">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                                <i data-lucide="ticket" class="h-5 w-5"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold app-title truncate">{{ $coupon->name }}</p>
                                                <div class="mt-1 flex items-center gap-2">
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-black uppercase tracking-wider"
                                                        style="background: var(--surface-muted); color: var(--brand-primary);"
                                                        dir="ltr">{{ $coupon->code }}</span>
                                                    <button type="button"
                                                        class="js-copy-code inline-flex items-center gap-1 text-[11px] font-semibold app-soft hover:text-indigo-600 transition-colors"
                                                        data-code="{{ $coupon->code }}"
                                                        data-copied-label="{{ __('Copied!') }}"
                                                        title="{{ __('Copy Code') }}">
                                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-black text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400" dir="ltr">
                                            {{ rtrim(rtrim(number_format((float) $coupon->discount_percentage, 2, '.', ''), '0'), '.') }}%
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center" style="min-width: 150px;">
                                        <div class="text-sm font-black app-title" dir="ltr">{{ $usedCount }} / {{ $coupon->max_redemptions }}</div>
                                        <div class="mt-1.5 h-1.5 w-full rounded-full overflow-hidden" style="background: var(--surface-muted);">
                                            <div class="h-full rounded-full"
                                                style="width: {{ $usagePercent }}%; background: {{ $usagePercent >= 100 ? '#d97706' : 'var(--brand-primary)' }};"></div>
                                        </div>
                                        @if ($pendingCount > 0)
                                            <div class="mt-1 text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                                                {{ $pendingCount }} {{ __('Pending') }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="text-sm font-semibold app-title whitespace-nowrap">
                                            {{ $coupon->expires_at?->translatedFormat('M d, Y') ?? __('No expiry') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex px-3 py-1 rounded-full text-[11px] font-bold whitespace-nowrap {{ $meta['class'] }}">
                                            {{ $meta['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <form method="POST" action="{{ route('admin.coupons.toggle', $coupon) }}"
                                                class="{{ $isManuallyActive ? 'js-confirm-action' : '' }}"
                                                data-confirm-message="{{ __('Deactivate this coupon? Teachers will no longer be able to apply it.') }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="p-2 rounded-lg transition-colors {{ $isManuallyActive ? 'text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-500/10' : 'app-soft hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                                    title="{{ $isManuallyActive ? __('Deactivate') : __('Activate') }}">
                                                    <i data-lucide="{{ $isManuallyActive ? 'toggle-right' : 'toggle-left' }}" class="h-4 w-4"></i>
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.coupons.edit', $coupon) }}"
                                                class="p-2 rounded-lg app-soft hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-500/10 transition-colors"
                                                title="{{ __('Edit Coupon') }}">
                                                <i data-lucide="edit-3" class="h-4 w-4"></i>
                                            </a>
                                            <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}"
                                                class="js-confirm-action"
                                                data-confirm-message="{{ __('Are you sure you want to delete this coupon? Historical subscription records will be preserved.') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="p-2 rounded-lg app-soft hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors"
                                                    title="{{ __('Delete Coupon') }}">
                                                    <i data-lucide="trash-2" class="h-4 w-4"></i>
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

            <!-- Mobile Cards -->
            <div class="space-y-3 md:hidden">
                @foreach ($coupons as $coupon)
                    @php
                        $usedCount = $coupon->successfulRedemptionsCount();
                        $pendingCount = $coupon->pendingRedemptionsCount();
                        $maxRedemptions = max(1, (int) $coupon->max_redemptions);
                        $usagePercent = min(100, (int) round(($usedCount / $maxRedemptions) * 100));
                        $computed = $coupon->computedStatus();
                        $meta = $statusMeta[$computed] ?? $statusMeta['inactive'];
                        $isManuallyActive = $coupon->status === 'active';
                    @endphp
                    <div class="premium-card p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold app-title truncate">{{ $coupon->name }}</p>
                                <div class="mt-1 flex items-center gap-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-black uppercase tracking-wider"
                                        style="background: var(--surface-muted); color: var(--brand-primary);"
                                        dir="ltr">{{ $coupon->code }}</span>
                                    <button type="button"
                                        class="js-copy-code inline-flex items-center text-[11px] app-soft"
                                        data-code="{{ $coupon->code }}"
                                        data-copied-label="{{ __('Copied!') }}"
                                        title="{{ __('Copy Code') }}">
                                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </div>
                            <span class="shrink-0 inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold {{ $meta['class'] }}">
                                {{ $meta['label'] }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 rounded-xl p-3" style="background: var(--surface-muted);">
                            <div>
                                <p class="text-[11px] app-soft font-bold">{{ __('Discount') }}</p>
                                <p class="text-sm font-black text-emerald-600 dark:text-emerald-400 mt-0.5" dir="ltr">
                                    {{ rtrim(rtrim(number_format((float) $coupon->discount_percentage, 2, '.', ''), '0'), '.') }}%
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] app-soft font-bold">{{ __('Expiry') }}</p>
                                <p class="text-xs font-bold app-title mt-0.5">
                                    {{ $coupon->expires_at?->translatedFormat('M d, Y') ?? __('No expiry') }}
                                </p>
                            </div>
                            <div class="col-span-2">
                                <div class="flex items-center justify-between text-[11px] font-bold">
                                    <span class="app-soft">{{ __('Usage') }}</span>
                                    <span class="app-title" dir="ltr">{{ $usedCount }} / {{ $coupon->max_redemptions }}</span>
                                </div>
                                <div class="mt-1 h-1.5 w-full rounded-full overflow-hidden" style="background: var(--border-primary);">
                                    <div class="h-full rounded-full"
                                        style="width: {{ $usagePercent }}%; background: {{ $usagePercent >= 100 ? '#d97706' : 'var(--brand-primary)' }};"></div>
                                </div>
                                @if ($pendingCount > 0)
                                    <p class="mt-1 text-[11px] font-semibold text-amber-600 dark:text-amber-400">{{ $pendingCount }} {{ __('Pending') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <form method="POST" action="{{ route('admin.coupons.toggle', $coupon) }}"
                                class="flex-1 {{ $isManuallyActive ? 'js-confirm-action' : '' }}"
                                data-confirm-message="{{ __('Deactivate this coupon? Teachers will no longer be able to apply it.') }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl py-2 text-xs font-bold"
                                    style="background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                                    <i data-lucide="{{ $isManuallyActive ? 'toggle-right' : 'toggle-left' }}" class="w-4 h-4"></i>
                                    <span>{{ $isManuallyActive ? __('Deactivate') : __('Activate') }}</span>
                                </button>
                            </form>
                            <a href="{{ route('admin.coupons.edit', $coupon) }}"
                                class="inline-flex items-center justify-center rounded-xl p-2 no-underline"
                                style="background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);"
                                title="{{ __('Edit Coupon') }}">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}"
                                class="js-confirm-action"
                                data-confirm-message="{{ __('Are you sure you want to delete this coupon? Historical subscription records will be preserved.') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center justify-center rounded-xl p-2 text-rose-600 dark:text-rose-400"
                                    style="background: var(--surface-muted); border: 1px solid var(--border-primary);"
                                    title="{{ __('Delete Coupon') }}">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($coupons->hasPages())
                <div class="premium-card px-6 py-4">
                    {{ $coupons->links() }}
                </div>
            @endif
        @endif
    </div>

    <script>
        document.querySelectorAll('.js-confirm-action').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const message = form.dataset.confirmMessage;
                if (message && !window.confirm(message)) {
                    event.preventDefault();
                }
            });
        });

        document.querySelectorAll('.js-copy-code').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const code = btn.dataset.code || '';
                if (!code || !navigator.clipboard) {
                    return;
                }
                try {
                    await navigator.clipboard.writeText(code);
                    const originalTitle = btn.getAttribute('title') || '';
                    btn.setAttribute('title', btn.dataset.copiedLabel || 'Copied!');
                    btn.classList.add('text-emerald-600');
                    setTimeout(() => {
                        btn.setAttribute('title', originalTitle);
                        btn.classList.remove('text-emerald-600');
                    }, 1500);
                } catch (_) {
                    // Ignore clipboard permission errors.
                }
            });
        });
    </script>
@endsection

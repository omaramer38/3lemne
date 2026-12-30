@extends('layouts.admin')

@section('content')
    <div class="space-y-6 animate-in fade-in duration-500 mb-20">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Licensing Plans') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Configure teacher-platform subscription tiers and limitations.') }}</p>
            </div>
            <a href="{{ route('admin.plans.create') }}"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-white rounded-xl font-bold text-xs sm:text-sm transition-premium shadow-md no-underline whitespace-nowrap shrink-0"
                style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 46px; padding-inline: 1.25rem;">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>{{ __('Add New Plan') }}</span>
            </a>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Total Plans') }}</p>
                <p class="app-title text-2xl font-black mt-1">{{ number_format($stats['total_plans'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Active Plans') }}</p>
                <p class="text-2xl font-black mt-1 text-emerald-600 dark:text-emerald-400">{{ number_format($stats['active_plans'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Subscribed Teachers') }}</p>
                <p class="text-2xl font-black mt-1 text-indigo-600 dark:text-indigo-400">{{ number_format($stats['assigned_teachers'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Video Plans') }}</p>
                <p class="text-2xl font-black mt-1 text-amber-600 dark:text-amber-400">{{ number_format($stats['video_plans'] ?? 0) }}</p>
            </div>
        </div>

        <!-- Executive SaaS Plan Cards -->
        @if($plans->isEmpty())
            <div class="premium-card p-16 text-center">
                <div class="flex flex-col items-center gap-3 app-soft">
                    <i data-lucide="package-x" class="w-10 h-10 opacity-30"></i>
                    <p class="text-sm font-bold">{{ __('No licensing plans configured.') }}</p>
                    <a href="{{ route('admin.plans.create') }}"
                        class="mt-2 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold text-white no-underline"
                        style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%);">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                        <span>{{ __('Add New Plan') }}</span>
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($plans as $plan)
                    @php
                        $isActive = $plan->status === 'active';
                        $isProtectedFromDelete = ($plan->users_count ?? 0) > 0 || ($plan->subscriptions_count ?? 0) > 0;
                        $hasDiscount = (float) ($plan->discount_percentage ?? 0) > 0;
                        $finalPrice = $plan->final_price;
                    @endphp
                    <div class="premium-card p-6 flex flex-col justify-between gap-5 transition-premium"
                        style="{{ $isActive ? '' : 'opacity: 0.78;' }}">
                        <!-- Top Identity & Status -->
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-11 h-11 shrink-0 rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                        <i data-lucide="package" class="w-5 h-5"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h2 class="app-title text-lg font-black leading-tight truncate">{{ $plan->name }}</h2>
                                        <p class="app-soft text-[11px] font-bold mt-0.5">
                                            {{ number_format($plan->users_count ?? 0) }} {{ __('Teachers on plan') }} · {{ number_format($plan->subscriptions_count ?? 0) }} {{ __('Subscriptions') }}
                                        </p>
                                    </div>
                                </div>
                                <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $isActive ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                    {{ $isActive ? __('Active') : __('Inactive') }}
                                </span>
                            </div>

                            @if($plan->description)
                                <p class="app-muted text-xs leading-relaxed">{{ $plan->description }}</p>
                            @endif

                            <!-- Price Block -->
                            <div class="rounded-2xl p-4 flex items-end justify-between gap-3"
                                style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                                <div>
                                    @if($hasDiscount)
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="app-soft text-xs font-bold line-through" dir="ltr">{{ number_format((float) $plan->price, 0) }} EGP</span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400" dir="ltr">
                                                -{{ rtrim(rtrim(number_format((float) $plan->discount_percentage, 2, '.', ''), '0'), '.') }}%
                                            </span>
                                        </div>
                                    @endif
                                    <div class="flex items-baseline gap-1.5" dir="ltr">
                                        <span class="app-title text-3xl font-black">{{ number_format($finalPrice, 0) }}</span>
                                        <span class="app-soft text-xs font-bold">EGP</span>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300 whitespace-nowrap">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                                    <span>{{ $plan->duration_days }} {{ __('Days') }}</span>
                                </span>
                            </div>

                            <!-- Limits & Features -->
                            <ul class="space-y-2.5 text-xs">
                                <li class="flex items-center justify-between gap-2">
                                    <span class="app-muted font-medium flex items-center gap-2">
                                        <i data-lucide="users" class="w-4 h-4 app-soft"></i>
                                        <span>{{ __('Users') }}</span>
                                    </span>
                                    <span class="app-title font-black">{{ number_format($plan->max_students) }}</span>
                                </li>
                                <li class="flex items-center justify-between gap-2">
                                    <span class="app-muted font-medium flex items-center gap-2">
                                        <i data-lucide="hard-drive" class="w-4 h-4 app-soft"></i>
                                        <span>{{ __('Storage') }}</span>
                                    </span>
                                    <span class="app-title font-black" dir="ltr">{{ $plan->storage_limit_gb }} GB</span>
                                </li>
                                @if($plan->has_protected_video)
                                    <li class="flex items-center justify-between gap-2">
                                        <span class="text-emerald-700 dark:text-emerald-400 font-bold flex items-center gap-2">
                                            <i data-lucide="shield-check" class="w-4 h-4"></i>
                                            <span>{{ __('Protected Video Enabled') }}</span>
                                        </span>
                                        <span class="app-title font-bold text-[11px]" dir="ltr">
                                            {{ rtrim(rtrim(number_format((float) $plan->video_storage_gb, 1, '.', ''), '0'), '.') }}GB / {{ rtrim(rtrim(number_format((float) $plan->video_bandwidth_gb, 0, '.', ''), '0'), '.') }}GB
                                        </span>
                                    </li>
                                @endif
                            </ul>
                        </div>

                        <!-- Flexible Admin Actions -->
                        <div class="pt-4 flex flex-wrap items-center gap-2" style="border-top: 1px solid var(--border-primary);">
                            <a href="{{ route('admin.plans.edit', $plan) }}"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold app-title no-underline transition-premium hover:opacity-85"
                                style="background: var(--surface-muted); border: 1px solid var(--border-primary); min-height: 40px;">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                <span>{{ __('Edit') }}</span>
                            </a>

                            <form action="{{ route('admin.plans.toggle', $plan) }}" method="POST" class="flex-1">
                                @csrf @method('PATCH')
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold cursor-pointer transition-premium {{ $isActive ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' }}"
                                    style="min-height: 40px;">
                                    <i data-lucide="{{ $isActive ? 'pause-circle' : 'play-circle' }}" class="w-3.5 h-3.5"></i>
                                    <span>{{ $isActive ? __('Deactivate') : __('Activate') }}</span>
                                </button>
                            </form>

                            <form action="{{ route('admin.plans.duplicate', $plan) }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="inline-flex items-center justify-center rounded-xl app-soft hover:text-indigo-600 cursor-pointer transition-premium"
                                    style="background: var(--surface-muted); border: 1px solid var(--border-primary); width: 40px; height: 40px;"
                                    title="{{ __('Duplicate') }}" aria-label="{{ __('Duplicate') }}">
                                    <i data-lucide="copy" class="w-4 h-4"></i>
                                </button>
                            </form>

                            @if($isProtectedFromDelete)
                                <span class="inline-flex items-center justify-center rounded-xl app-soft opacity-40 cursor-not-allowed"
                                    style="background: var(--surface-muted); border: 1px solid var(--border-primary); width: 40px; height: 40px;"
                                    title="{{ __('Cannot delete a plan that has linked teachers or subscriptions. Deactivate it instead to preserve billing history.') }}">
                                    <i data-lucide="lock" class="w-4 h-4"></i>
                                </span>
                            @else
                                <form action="{{ route('admin.plans.destroy', $plan) }}" method="POST"
                                    class="js-confirm-action"
                                    data-confirm-message="{{ __('Are you sure?') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                        class="inline-flex items-center justify-center rounded-xl app-soft hover:text-rose-600 cursor-pointer transition-premium"
                                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); width: 40px; height: 40px;"
                                        title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if($plans->hasPages())
            <div class="premium-card px-6 py-4">
                {{ $plans->links() }}
            </div>
        @endif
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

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
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 text-white rounded-xl font-bold text-xs sm:text-sm transition-premium shadow-md no-underline whitespace-nowrap"
                style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 44px;">
                <i data-lucide="plus" class="w-4 h-4"></i>
                <span>{{ __('Add New Plan') }}</span>
            </a>
        </div>

        <!-- Plans Table -->
        <div class="premium-card overflow-hidden">
            <div class="overflow-x-auto w-full">
                <table class="min-w-[960px] w-full text-start border-collapse">
                    <thead style="background: var(--surface-muted); border-bottom: 1px solid var(--border-primary);">
                        <tr>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-start">{{ __('Plan Identity') }}</th>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-center">{{ __('System Limits') }}</th>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-center">{{ __('Financials') }}</th>
                            <th class="app-soft px-5 py-3.5 text-[11px] font-bold text-center">{{ __('Status') }}</th>
                            <th class="app-soft px-6 py-3.5 text-[11px] font-bold text-end">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse ($plans as $plan)
                            @php
                                $isProtectedFromDelete = ($plan->users_count ?? 0) > 0 || ($plan->subscriptions_count ?? 0) > 0;
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-premium">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 shrink-0 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                            <i data-lucide="package" class="w-5 h-5"></i>
                                        </div>
                                        <div>
                                            <p class="app-title text-sm font-bold leading-tight">{{ $plan->name }}</p>
                                            @if($plan->description)
                                                <p class="app-soft text-[11px] mt-0.5 max-w-[240px] truncate" title="{{ $plan->description }}">{{ $plan->description }}</p>
                                            @endif
                                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                                <span class="app-soft text-[10px] font-bold">{{ number_format($plan->users_count ?? 0) }} {{ __('Teachers on plan') }}</span>
                                                <span class="app-soft text-[10px]">·</span>
                                                <span class="app-soft text-[10px] font-bold">{{ number_format($plan->subscriptions_count ?? 0) }} {{ __('Subscriptions') }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex flex-col items-center gap-1.5">
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                                            <i data-lucide="users" class="w-3 h-3 app-soft"></i>
                                            <span class="app-title text-[11px] font-bold">{{ number_format($plan->max_students) }} {{ __('Users') }}</span>
                                        </div>
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-indigo-50/70 dark:bg-indigo-500/10 rounded-full">
                                            <i data-lucide="hard-drive" class="w-3 h-3 text-indigo-500 dark:text-indigo-400"></i>
                                            <span class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300" dir="ltr">{{ $plan->storage_limit_gb }} GB</span>
                                        </div>
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-50 dark:bg-amber-500/10 rounded-full">
                                            <i data-lucide="calendar" class="w-3 h-3 text-amber-500"></i>
                                            <span class="text-[11px] font-bold text-amber-700 dark:text-amber-300">{{ $plan->duration_days }} {{ __('Days') }}</span>
                                        </div>
                                        @if($plan->has_protected_video)
                                            <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 dark:bg-emerald-500/10 rounded-full">
                                                <i data-lucide="shield-check" class="w-3 h-3 text-emerald-500"></i>
                                                <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300">{{ __('Protected Video Enabled') }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <div class="inline-flex flex-col items-center px-4 py-1.5 rounded-xl" style="background: var(--surface-muted); border: 1px solid var(--border-primary);" dir="ltr">
                                        <span class="app-title text-sm font-black">{{ number_format((float) $plan->price, 0) }}</span>
                                        <span class="app-soft text-[10px] font-bold">EGP</span>
                                    </div>
                                    @if((float) $plan->discount_percentage > 0)
                                        <span class="block mt-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                            -{{ rtrim(rtrim(number_format((float) $plan->discount_percentage, 2, '.', ''), '0'), '.') }}%
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-bold {{ $plan->status === 'active' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                        {{ $plan->status === 'active' ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-end">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.plans.edit', $plan) }}"
                                            class="p-2 app-soft hover:text-indigo-600 transition-premium rounded-lg"
                                            style="background: var(--surface-muted);"
                                            title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}">
                                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                                        </a>
                                        @if($isProtectedFromDelete)
                                            <span class="p-2 app-soft opacity-40 rounded-lg cursor-not-allowed"
                                                style="background: var(--surface-muted);"
                                                title="{{ __('Cannot delete a plan that has linked teachers or subscriptions. Deactivate it instead to preserve billing history.') }}">
                                                <i data-lucide="lock" class="w-4 h-4"></i>
                                            </span>
                                        @else
                                            <form action="{{ route('admin.plans.destroy', $plan) }}" method="POST"
                                                class="js-confirm-action"
                                                data-confirm-message="{{ __('Are you sure?') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="p-2 app-soft hover:text-rose-600 transition-premium rounded-lg cursor-pointer"
                                                    style="background: var(--surface-muted);"
                                                    title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="app-soft px-6 py-16 text-center text-sm font-bold">
                                    <div class="flex flex-col items-center gap-2">
                                        <i data-lucide="package-x" class="w-8 h-8 opacity-30"></i>
                                        <span>{{ __('No licensing plans configured.') }}</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($plans->hasPages())
                <div class="px-6 py-4" style="border-top: 1px solid var(--border-primary);">
                    {{ $plans->links() }}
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

@extends('layouts.admin')

@section('content')
    @php
        $hasFilters = ($search ?? '') !== '' || ($typeFilter ?? '') !== '' || ($statusFilter ?? 'all') !== 'all';
        $typeMeta = [
            'info' => [
                'label' => __('Info'),
                'class' => 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400',
            ],
            'warning' => [
                'label' => __('Warning'),
                'class' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
            ],
            'success' => [
                'label' => __('Success'),
                'class' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
            ],
        ];
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500 mb-20">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Broadcast Hub') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Manage targeted system notifications.') }}</p>
            </div>
            <button type="button"
                id="openCreateBroadcast"
                class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm transition-premium shadow-md whitespace-nowrap shrink-0"
                style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 46px; padding-inline: 1.25rem;">
                <i data-lucide="plus" class="w-4 h-4" style="color: #fff !important;"></i>
                <span>{{ __('New Broadcast') }}</span>
            </button>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Total Broadcasts') }}</p>
                <p class="app-title text-2xl font-black mt-1">{{ number_format($stats['total'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Live Now') }}</p>
                <p class="text-2xl font-black mt-1 text-emerald-600 dark:text-emerald-400">{{ number_format($stats['active'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Global Broadcasts') }}</p>
                <p class="text-2xl font-black mt-1 text-indigo-600 dark:text-indigo-400">{{ number_format($stats['global'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Targeted Broadcasts') }}</p>
                <p class="text-2xl font-black mt-1 text-amber-600 dark:text-amber-400">{{ number_format($stats['targeted'] ?? 0) }}</p>
            </div>
        </div>

        <!-- Priority Rule Hint -->
        <div class="rounded-xl px-4 py-3 flex items-start gap-2.5 text-xs font-semibold app-muted"
            style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
            <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5 text-indigo-600 dark:text-indigo-400"></i>
            <span><strong class="app-title">{{ __('Priority Rule') }}:</strong> {{ __('If multiple broadcasts match a user, Manual targeting overrides Plan targeting, and Plan overrides Global.') }}</span>
        </div>

        <!-- Filter Bar -->
        <form action="{{ route('admin.announcements.index') }}" method="GET" class="premium-card p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative" style="flex: 1 1 240px; min-width: 200px;">
                    <i data-lucide="search" class="w-4 h-4 app-soft"
                        style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; pointer-events: none;"></i>
                    <input type="text"
                        name="search"
                        value="{{ $search ?? '' }}"
                        placeholder="{{ __('Search messages...') }}"
                        class="w-full rounded-xl text-sm"
                        style="height: 46px; min-height: 46px; padding-top: 0.5rem !important; padding-bottom: 0.5rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                </div>

                <div style="flex: 0 1 170px; min-width: 140px;">
                    <select name="type"
                        class="w-full rounded-xl text-sm font-semibold"
                        style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        <option value="">{{ __('All Themes') }}</option>
                        <option value="info" @selected(($typeFilter ?? '') === 'info')>{{ __('Info') }}</option>
                        <option value="warning" @selected(($typeFilter ?? '') === 'warning')>{{ __('Warning') }}</option>
                        <option value="success" @selected(($typeFilter ?? '') === 'success')>{{ __('Success') }}</option>
                    </select>
                </div>

                <div style="flex: 0 1 170px; min-width: 140px;">
                    <select name="status"
                        class="w-full rounded-xl text-sm font-semibold"
                        style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        <option value="all" @selected(($statusFilter ?? 'all') === 'all')>{{ __('All Statuses') }}</option>
                        <option value="active" @selected(($statusFilter ?? 'all') === 'active')>{{ __('Live') }}</option>
                        <option value="paused" @selected(($statusFilter ?? 'all') === 'paused')>{{ __('Paused') }}</option>
                    </select>
                </div>

                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm shrink-0"
                    style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 46px; padding-inline: 1.25rem;">
                    <i data-lucide="filter" class="w-4 h-4"></i>
                    <span>{{ __('Apply') }}</span>
                </button>

                @if ($hasFilters)
                    <a href="{{ route('admin.announcements.index') }}"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl font-bold text-xs sm:text-sm no-underline shrink-0"
                        style="min-height: 46px; padding-inline: 1rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        <span>{{ __('Reset Filters') }}</span>
                    </a>
                @endif
            </div>
        </form>

        @if ($announcements->isEmpty())
            <!-- Empty State -->
            <div class="premium-card p-12 sm:p-16 text-center">
                <div class="flex flex-col items-center gap-3 max-w-md mx-auto">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl"
                        style="background: var(--surface-muted); color: var(--brand-primary);">
                        <i data-lucide="megaphone" class="w-8 h-8"></i>
                    </div>
                    <h2 class="app-title text-lg font-bold mt-1">{{ __('No broadcasts found.') }}</h2>
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-3">
                        @if ($hasFilters)
                            <a href="{{ route('admin.announcements.index') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm no-underline"
                                style="min-height: 44px; padding-inline: 1.25rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                <span>{{ __('Reset Filters') }}</span>
                            </a>
                        @endif
                        <button type="button"
                            id="openCreateFromEmpty"
                            class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm shadow-md"
                            style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 44px; padding-inline: 1.25rem;">
                            <i data-lucide="plus" class="w-4 h-4" style="color: #fff !important;"></i>
                            <span>{{ __('Create First Broadcast') }}</span>
                        </button>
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
                                <th class="px-6 py-4 text-xs font-bold app-soft text-start">{{ __('Message Broadcast') }}</th>
                                <th class="px-4 py-4 text-xs font-bold app-soft text-center">{{ __('Audience') }}</th>
                                <th class="px-4 py-4 text-xs font-bold app-soft text-center">{{ __('Status') }}</th>
                                <th class="px-4 py-4 text-xs font-bold app-soft text-center">{{ __('Date') }}</th>
                                <th class="px-6 py-4 text-xs font-bold app-soft text-end">{{ __('Control') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($announcements as $announcement)
                                @php
                                    $meta = $typeMeta[$announcement->type] ?? $typeMeta['info'];
                                    $audienceLabel = match ($announcement->target_type) {
                                        'all' => __('Global'),
                                        'plan' => $announcement->plan?->name ?? __('Deleted Plan'),
                                        default => ($announcement->users_count ?? 0) . ' ' . __('Manual'),
                                    };
                                @endphp
                                <tr class="transition-premium" style="border-bottom: 1px solid var(--border-primary);">
                                    <td class="px-6 py-4 text-start" style="max-width: 420px;">
                                        <p class="text-sm font-bold app-title leading-relaxed break-words">{{ $announcement->message }}</p>
                                        <span class="mt-2 inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $meta['class'] }}">
                                            {{ $meta['label'] }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex px-3 py-1 rounded-lg text-xs font-bold app-title"
                                            style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                                            {{ $audienceLabel }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        @if ($announcement->is_active)
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 text-[11px] font-bold">
                                                <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                                                {{ __('Live') }}
                                            </span>
                                        @else
                                            <span class="inline-flex px-3 py-1 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 text-[11px] font-bold">
                                                {{ __('Paused') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <div class="text-sm font-semibold app-title whitespace-nowrap">{{ $announcement->created_at?->translatedFormat('M d, Y') }}</div>
                                        <div class="text-[11px] app-soft mt-0.5" dir="ltr">{{ $announcement->created_at?->format('H:i') }}</div>
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <form action="{{ route('admin.announcements.toggle', $announcement) }}" method="POST"
                                                class="{{ $announcement->is_active ? 'js-confirm-action' : '' }}"
                                                data-confirm-message="{{ __('Pause this broadcast?') }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="p-2 rounded-lg transition-colors {{ $announcement->is_active ? 'text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-500/10' : 'app-soft hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                                    title="{{ $announcement->is_active ? __('Deactivate') : __('Activate') }}">
                                                    <i data-lucide="{{ $announcement->is_active ? 'pause' : 'play' }}" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                            <button type="button"
                                                class="js-edit-broadcast p-2 rounded-lg app-soft hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-500/10 transition-colors"
                                                title="{{ __('Edit Broadcast') }}"
                                                data-action="{{ route('admin.announcements.update', $announcement) }}"
                                                data-users-url="{{ route('admin.announcements.users', $announcement) }}"
                                                data-message="{{ $announcement->message }}"
                                                data-type="{{ $announcement->type }}"
                                                data-target-type="{{ $announcement->target_type }}"
                                                data-target-plan-id="{{ $announcement->target_plan_id ?? '' }}"
                                                data-is-active="{{ $announcement->is_active ? '1' : '0' }}">
                                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                                            </button>
                                            <form action="{{ route('admin.announcements.destroy', $announcement) }}" method="POST"
                                                class="js-confirm-action"
                                                data-confirm-message="{{ __('Are you sure you want to delete this broadcast?') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="p-2 rounded-lg app-soft hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors"
                                                    title="{{ __('Delete Broadcast') }}">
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

            <!-- Mobile Cards -->
            <div class="space-y-3 md:hidden">
                @foreach ($announcements as $announcement)
                    @php
                        $meta = $typeMeta[$announcement->type] ?? $typeMeta['info'];
                        $audienceLabel = match ($announcement->target_type) {
                            'all' => __('Global'),
                            'plan' => $announcement->plan?->name ?? __('Deleted Plan'),
                            default => ($announcement->users_count ?? 0) . ' ' . __('Manual'),
                        };
                    @endphp
                    <div class="premium-card p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $meta['class'] }}">
                                {{ $meta['label'] }}
                            </span>
                            @if ($announcement->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400 text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full animate-pulse"></span>
                                    {{ __('Live') }}
                                </span>
                            @else
                                <span class="inline-flex px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 text-[11px] font-bold">
                                    {{ __('Paused') }}
                                </span>
                            @endif
                        </div>
                        <p class="text-sm font-bold app-title leading-relaxed break-words">{{ $announcement->message }}</p>
                        <div class="flex items-center justify-between text-xs app-soft">
                            <span>{{ $audienceLabel }}</span>
                            <span>{{ $announcement->created_at?->translatedFormat('M d, Y') }}</span>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <form action="{{ route('admin.announcements.toggle', $announcement) }}" method="POST"
                                class="flex-1 {{ $announcement->is_active ? 'js-confirm-action' : '' }}"
                                data-confirm-message="{{ __('Pause this broadcast?') }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl py-2 text-xs font-bold"
                                    style="background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                                    <i data-lucide="{{ $announcement->is_active ? 'pause' : 'play' }}" class="w-4 h-4"></i>
                                    <span>{{ $announcement->is_active ? __('Deactivate') : __('Activate') }}</span>
                                </button>
                            </form>
                            <button type="button"
                                class="js-edit-broadcast inline-flex items-center justify-center rounded-xl p-2"
                                style="background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);"
                                title="{{ __('Edit Broadcast') }}"
                                data-action="{{ route('admin.announcements.update', $announcement) }}"
                                data-message="{{ $announcement->message }}"
                                data-type="{{ $announcement->type }}"
                                data-target-type="{{ $announcement->target_type }}"
                                data-target-plan-id="{{ $announcement->target_plan_id ?? '' }}"
                                data-users-url="{{ route('admin.announcements.users', $announcement) }}"
                                data-is-active="{{ $announcement->is_active ? '1' : '0' }}">
                                <i data-lucide="edit-3" class="w-4 h-4"></i>
                            </button>
                            <form action="{{ route('admin.announcements.destroy', $announcement) }}" method="POST"
                                class="js-confirm-action"
                                data-confirm-message="{{ __('Are you sure you want to delete this broadcast?') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center justify-center rounded-xl p-2 text-rose-600 dark:text-rose-400"
                                    style="background: var(--surface-muted); border: 1px solid var(--border-primary);"
                                    title="{{ __('Delete Broadcast') }}">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($announcements->hasPages())
                <div class="premium-card px-6 py-4">
                    {{ $announcements->links() }}
                </div>
            @endif
        @endif
    </div>

    <!-- Create / Edit Modal -->
    <div id="broadcastModal"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 {{ $errors->any() ? '' : 'hidden' }}"
        role="dialog"
        aria-modal="true">
        <div class="premium-card w-full max-w-xl p-6 sm:p-8 shadow-2xl relative overflow-y-auto max-h-[90vh]">
            <button type="button"
                id="closeBroadcastModal"
                class="app-soft hover:text-rose-600 transition-colors"
                style="position: absolute; top: 1.25rem; inset-inline-end: 1.25rem;">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>

            @php
                $safeOldMethod = in_array(old('_method'), ['POST', 'PUT'], true) ? old('_method') : 'POST';
                $announcementsBaseUrl = url('/admin/announcements');
                $rawOldAction = (string) old('_form_action', '');
                $safeOldAction = ($rawOldAction !== '' && str_starts_with($rawOldAction, $announcementsBaseUrl))
                    ? $rawOldAction
                    : route('admin.announcements.store');
                $isEditOld = $safeOldMethod === 'PUT';
            @endphp

            <h2 id="modalTitle" class="app-title text-xl font-bold tracking-tight mb-1">{{ $isEditOld ? __('Edit Broadcast') : __('Launch Broadcast') }}</h2>
            <p class="app-muted text-xs mb-6">{{ __('Send a notification to specific platform users.') }}</p>

            @if ($errors->any())
                <div class="mb-5 rounded-xl p-3 text-xs font-semibold text-rose-700 dark:text-rose-300"
                    style="background: rgba(244, 63, 94, 0.08); border: 1px solid rgba(244, 63, 94, 0.25);">
                    <ul class="space-y-1 list-disc ps-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="broadcastForm" action="{{ $safeOldAction }}" method="POST" class="space-y-5">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="{{ $safeOldMethod }}">
                <input type="hidden" name="_form_action" id="formActionInput" value="{{ $safeOldAction }}">

                <div>
                    <label for="broadcast_message" class="mb-1.5 block text-xs font-bold app-title">{{ __('Message Text') }}</label>
                    <textarea id="broadcast_message"
                        name="message"
                        rows="3"
                        maxlength="1000"
                        required
                        class="w-full rounded-xl text-sm"
                        style="border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">{{ old('message') }}</textarea>
                </div>

                <!-- Live Preview -->
                <div class="rounded-xl p-3.5 space-y-1.5" style="border: 1px dashed var(--border-primary); background: var(--surface-muted);">
                    <div class="flex items-center justify-between text-[11px] font-bold app-soft">
                        <span>{{ __('Preview') }}</span>
                        <span id="previewAudience"></span>
                    </div>
                    <div id="previewBanner" class="rounded-lg px-3 py-2 text-xs font-semibold bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300 break-words">
                        {{ __('Your broadcast message will appear here...') }}
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="broadcast_type" class="mb-1.5 block text-xs font-bold app-title">{{ __('Theme') }}</label>
                        <select id="broadcast_type"
                            name="type"
                            class="w-full rounded-xl text-sm font-semibold"
                            style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                            <option value="info" @selected(old('type', 'info') === 'info')>{{ __('Information') }}</option>
                            <option value="warning" @selected(old('type') === 'warning')>{{ __('Warning') }}</option>
                            <option value="success" @selected(old('type') === 'success')>{{ __('Success') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="broadcast_target_type" class="mb-1.5 block text-xs font-bold app-title">{{ __('Audience') }}</label>
                        <select id="broadcast_target_type"
                            name="target_type"
                            class="w-full rounded-xl text-sm font-semibold"
                            style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                            <option value="all" @selected(old('target_type', 'all') === 'all')>{{ __('Global') }}</option>
                            <option value="plan" @selected(old('target_type') === 'plan')>{{ __('By Plan') }}</option>
                            <option value="manual" @selected(old('target_type') === 'manual')>{{ __('Manual') }}</option>
                        </select>
                    </div>
                </div>

                <div id="planField" class="{{ old('target_type') === 'plan' ? '' : 'hidden' }}">
                    <label for="broadcast_plan" class="mb-1.5 block text-xs font-bold app-title">{{ __('Select Plan') }}</label>
                    <select id="broadcast_plan"
                        name="target_plan_id"
                        class="w-full rounded-xl text-sm font-semibold"
                        style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected((string) old('target_plan_id') === (string) $plan->id)>{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- AJAX Teacher Search Picker (No full-table checkbox dump!) -->
                <div id="manualField" class="{{ old('target_type') === 'manual' ? '' : 'hidden' }} space-y-2.5">
                    <label for="teacherSearchInput" class="block text-xs font-bold app-title">{{ __('Target Instructors') }}</label>
                    <div class="relative">
                        <i data-lucide="search" class="w-4 h-4 app-soft"
                            style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; pointer-events: none;"></i>
                        <input type="text"
                            id="teacherSearchInput"
                            autocomplete="off"
                            placeholder="{{ __('Search teachers by name or email...') }}"
                            class="w-full rounded-xl text-sm"
                            style="height: 44px; min-height: 44px; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                    </div>
                    <div id="teacherSearchResults" class="rounded-xl p-2 space-y-1 max-h-40 overflow-y-auto hidden"
                        style="border: 1px solid var(--border-primary); background: var(--surface-muted);"></div>
                    <div>
                        <p class="text-[11px] font-bold app-soft mb-1.5">{{ __('Selected Teachers') }}</p>
                        <p id="teacherLoadStatus" class="hidden text-xs font-semibold mb-2"></p>
                        <input type="hidden" name="preserve_existing_users" id="preserveExistingUsers" value="0">
                        <div id="selectedTeachersChips" class="flex flex-wrap gap-2"></div>
                        <div id="selectedTeachersInputs"></div>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" id="liveCheck"
                        @checked(old('is_active', '1') == '1')
                        class="w-4 h-4 rounded text-indigo-600 focus:ring-indigo-500">
                    <span class="text-xs font-bold app-title">{{ __('Live Immediately') }}</span>
                </label>

                <div class="flex flex-wrap items-center gap-3 pt-3" style="border-top: 1px solid var(--border-primary);">
                    <button type="submit"
                        id="modalSubmitBtn"
                        class="flex-1 inline-flex items-center justify-center rounded-xl font-bold text-sm shadow-md"
                        style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 46px; padding-inline: 1.5rem;">
                        {{ $isEditOld ? __('Update Broadcast') : __('Launch Now') }}
                    </button>
                    <button type="button"
                        id="cancelBroadcastModal"
                        class="inline-flex items-center justify-center rounded-xl font-bold text-sm"
                        style="min-height: 46px; padding-inline: 1.25rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                        {{ __('Cancel') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (() => {
            const modal = document.getElementById('broadcastModal');
            const form = document.getElementById('broadcastForm');
            const formMethod = document.getElementById('formMethod');
            const formActionInput = document.getElementById('formActionInput');
            const modalTitle = document.getElementById('modalTitle');
            const modalSubmitBtn = document.getElementById('modalSubmitBtn');
            const msgInput = document.getElementById('broadcast_message');
            const typeSelect = document.getElementById('broadcast_type');
            const targetSelect = document.getElementById('broadcast_target_type');
            const planSelect = document.getElementById('broadcast_plan');
            const planField = document.getElementById('planField');
            const manualField = document.getElementById('manualField');
            const liveCheck = document.getElementById('liveCheck');
            const previewBanner = document.getElementById('previewBanner');
            const previewAudience = document.getElementById('previewAudience');
            const searchInput = document.getElementById('teacherSearchInput');
            const searchResults = document.getElementById('teacherSearchResults');
            const chipsContainer = document.getElementById('selectedTeachersChips');
            const inputsContainer = document.getElementById('selectedTeachersInputs');
            const teacherLoadStatus = document.getElementById('teacherLoadStatus');
            const preserveExistingUsersInput = document.getElementById('preserveExistingUsers');

            const storeUrl = @json(route('admin.announcements.store'));
            const searchUrl = @json(route('admin.announcements.teachers-search'));
            const labels = {
                createTitle: @json(__('Launch Broadcast')),
                editTitle: @json(__('Edit Broadcast')),
                createBtn: @json(__('Launch Now')),
                editBtn: @json(__('Update Broadcast')),
                placeholder: @json(__('Your broadcast message will appear here...')),
                allTeachers: @json(__('All active teachers')),
                selectedPlan: @json(__('Selected plan')),
                teachersSelected: @json(__('teachers selected')),
                noMatches: @json(__('No matching teachers found.')),
                loadingTargets: @json(__('Loading selected teachers...')),
                failedLoadTargets: @json(__('Failed to load selected teachers. Close and try again.')),
                truncatedWarning: @json(__('This broadcast targets more than 500 teachers. Existing recipients will be preserved when you save.')),
            };

            const selectedTeachers = new Map();
            let activeEditRequestId = 0;
            let targetsLoadBlocked = false;
            let recipientsLocked = false;

            const setRecipientsLocked = (locked) => {
                recipientsLocked = locked;
                if (searchInput) {
                    searchInput.disabled = locked;
                    searchInput.style.opacity = locked ? '0.55' : '1';
                }
                chipsContainer.querySelectorAll('button').forEach((btn) => {
                    btn.classList.toggle('hidden', locked);
                });
            };

            const setTargetStatus = (message, tone = 'muted') => {
                if (!teacherLoadStatus) return;
                if (!message) {
                    teacherLoadStatus.textContent = '';
                    teacherLoadStatus.classList.add('hidden');
                    return;
                }
                teacherLoadStatus.textContent = message;
                teacherLoadStatus.className = 'text-xs font-semibold mb-2 ';
                if (tone === 'error') {
                    teacherLoadStatus.className += 'text-rose-600 dark:text-rose-400';
                } else if (tone === 'warning') {
                    teacherLoadStatus.className += 'text-amber-600 dark:text-amber-400';
                } else {
                    teacherLoadStatus.className += 'app-soft';
                }
            };

            const syncSubmitState = () => {
                const blocked = targetsLoadBlocked && targetSelect.value === 'manual';
                modalSubmitBtn.disabled = blocked;
                modalSubmitBtn.style.opacity = blocked ? '0.55' : '1';
                modalSubmitBtn.style.cursor = blocked ? 'not-allowed' : 'pointer';
            };

            const renderChips = () => {
                chipsContainer.innerHTML = '';
                inputsContainer.innerHTML = '';
                selectedTeachers.forEach((teacher, id) => {
                    const chip = document.createElement('span');
                    chip.className = 'inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-bold';
                    chip.style.background = 'var(--surface-muted)';
                    chip.style.border = '1px solid var(--border-primary)';
                    chip.style.color = 'var(--text-primary)';

                    const nameSpan = document.createElement('span');
                    nameSpan.textContent = teacher.name;

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.textContent = '×';
                    removeBtn.className = 'text-rose-500 font-black px-1';
                    removeBtn.addEventListener('click', () => {
                        selectedTeachers.delete(id);
                        renderChips();
                        updatePreview();
                    });

                    chip.appendChild(nameSpan);
                    chip.appendChild(removeBtn);
                    chipsContainer.appendChild(chip);

                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'user_ids[]';
                    hidden.value = String(id);
                    inputsContainer.appendChild(hidden);
                });
            };

            const toggleAudienceFields = () => {
                const v = targetSelect.value;
                planField.classList.toggle('hidden', v !== 'plan');
                manualField.classList.toggle('hidden', v !== 'manual');
                syncSubmitState();
                updatePreview();
            };

            const updatePreview = () => {
                const text = (msgInput.value || '').trim();
                previewBanner.textContent = text !== '' ? text : labels.placeholder;

                previewBanner.className = 'rounded-lg px-3 py-2 text-xs font-semibold break-words ';
                if (typeSelect.value === 'warning') {
                    previewBanner.className += 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300';
                } else if (typeSelect.value === 'success') {
                    previewBanner.className += 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300';
                } else {
                    previewBanner.className += 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300';
                }

                if (targetSelect.value === 'all') {
                    previewAudience.textContent = labels.allTeachers;
                } else if (targetSelect.value === 'plan') {
                    const opt = planSelect && planSelect.selectedOptions[0];
                    previewAudience.textContent = opt ? opt.textContent : labels.selectedPlan;
                } else {
                    previewAudience.textContent = `${selectedTeachers.size} ${labels.teachersSelected}`;
                }
            };

            const openCreateModal = () => {
                activeEditRequestId++;
                targetsLoadBlocked = false;
                setRecipientsLocked(false);
                if (preserveExistingUsersInput) preserveExistingUsersInput.value = '0';
                setTargetStatus('');
                form.action = storeUrl;
                formMethod.value = 'POST';
                if (formActionInput) formActionInput.value = storeUrl;
                modalTitle.textContent = labels.createTitle;
                modalSubmitBtn.textContent = labels.createBtn;
                msgInput.value = '';
                typeSelect.value = 'info';
                targetSelect.value = 'all';
                liveCheck.checked = true;
                selectedTeachers.clear();
                renderChips();
                toggleAudienceFields();
                modal.classList.remove('hidden');
            };

            const closeModal = () => {
                activeEditRequestId++;
                modal.classList.add('hidden');
            };

            document.getElementById('openCreateBroadcast')?.addEventListener('click', openCreateModal);
            document.getElementById('openCreateFromEmpty')?.addEventListener('click', openCreateModal);
            document.getElementById('closeBroadcastModal')?.addEventListener('click', closeModal);
            document.getElementById('cancelBroadcastModal')?.addEventListener('click', closeModal);

            modal.addEventListener('click', (e) => {
                if (e.target === modal) closeModal();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
            });

            document.querySelectorAll('.js-edit-broadcast').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const actionUrl = btn.dataset.action || storeUrl;
                    form.action = actionUrl;
                    formMethod.value = 'PUT';
                    if (formActionInput) formActionInput.value = actionUrl;
                    modalTitle.textContent = labels.editTitle;
                    modalSubmitBtn.textContent = labels.editBtn;
                    msgInput.value = btn.dataset.message || '';
                    typeSelect.value = btn.dataset.type || 'info';
                    targetSelect.value = btn.dataset.targetType || 'all';
                    if (planSelect && btn.dataset.targetPlanId) {
                        planSelect.value = btn.dataset.targetPlanId;
                    }
                    liveCheck.checked = btn.dataset.isActive === '1';
                    selectedTeachers.clear();
                    renderChips();
                    toggleAudienceFields();
                    modal.classList.remove('hidden');

                    if (btn.dataset.targetType === 'manual' && btn.dataset.usersUrl) {
                        const requestId = ++activeEditRequestId;
                        targetsLoadBlocked = true;
                        if (preserveExistingUsersInput) preserveExistingUsersInput.value = '0';
                        setTargetStatus(labels.loadingTargets, 'muted');
                        syncSubmitState();
                        try {
                            const res = await fetch(btn.dataset.usersUrl, {
                                headers: { 'Accept': 'application/json' },
                            });
                            if (requestId !== activeEditRequestId) return;
                            if (!res.ok) {
                                setTargetStatus(labels.failedLoadTargets, 'error');
                                syncSubmitState();
                                return;
                            }
                            const payload = await res.json();
                            if (requestId !== activeEditRequestId) return;
                            const rows = Array.isArray(payload.data) ? payload.data : [];
                            rows.forEach((teacher) => {
                                selectedTeachers.set(Number(teacher.id), teacher);
                            });
                            if (payload.truncated === true) {
                                if (preserveExistingUsersInput) preserveExistingUsersInput.value = '1';
                                setTargetStatus(labels.truncatedWarning, 'warning');
                                renderChips();
                                setRecipientsLocked(true);
                            } else {
                                setTargetStatus('');
                                setRecipientsLocked(false);
                                renderChips();
                            }
                            targetsLoadBlocked = false;
                            updatePreview();
                            syncSubmitState();
                        } catch (_) {
                            if (requestId !== activeEditRequestId) return;
                            setTargetStatus(labels.failedLoadTargets, 'error');
                            syncSubmitState();
                        }
                    } else {
                        activeEditRequestId++;
                        targetsLoadBlocked = false;
                        setRecipientsLocked(false);
                        if (preserveExistingUsersInput) preserveExistingUsersInput.value = '0';
                        setTargetStatus('');
                        syncSubmitState();
                    }
                });
            });

            targetSelect.addEventListener('change', toggleAudienceFields);
            typeSelect.addEventListener('change', updatePreview);
            planSelect?.addEventListener('change', updatePreview);
            msgInput.addEventListener('input', updatePreview);
            updatePreview();

            let searchTimer = null;
            const fetchTeacherOptions = async (q = '') => {
                try {
                    const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const payload = await res.json();
                    const rows = Array.isArray(payload.data) ? payload.data : [];
                    searchResults.innerHTML = '';
                    if (rows.length === 0) {
                        const empty = document.createElement('p');
                        empty.className = 'text-xs app-soft p-2 text-center';
                        empty.textContent = labels.noMatches;
                        searchResults.appendChild(empty);
                    } else {
                        rows.forEach((teacher) => {
                            const item = document.createElement('button');
                            item.type = 'button';
                            item.className = 'w-full text-start px-3 py-2 rounded-lg text-xs font-semibold hover:opacity-80 flex items-center justify-between gap-2';
                            item.style.background = 'var(--surface-elevated)';
                            item.style.color = 'var(--text-primary)';

                            const nameSpan = document.createElement('span');
                            nameSpan.textContent = teacher.name;

                            const emailSpan = document.createElement('span');
                            emailSpan.className = 'app-soft text-[11px]';
                            emailSpan.textContent = teacher.email;

                            item.appendChild(nameSpan);
                            item.appendChild(emailSpan);
                            item.addEventListener('click', () => {
                                selectedTeachers.set(Number(teacher.id), teacher);
                                renderChips();
                                updatePreview();
                                searchResults.classList.add('hidden');
                                searchInput.value = '';
                            });
                            searchResults.appendChild(item);
                        });
                    }
                    searchResults.classList.remove('hidden');
                } catch (_) {
                    // Ignore aborted/transient network errors.
                }
            };

            searchInput?.addEventListener('focus', () => {
                if (recipientsLocked) return;
                fetchTeacherOptions(searchInput.value.trim());
            });

            searchInput?.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    if (recipientsLocked) return;
                    fetchTeacherOptions(searchInput.value.trim());
                }, 200);
            });

            document.querySelectorAll('.js-confirm-action').forEach((f) => {
                f.addEventListener('submit', (event) => {
                    const msg = f.dataset.confirmMessage;
                    if (msg && !window.confirm(msg)) {
                        event.preventDefault();
                    }
                });
            });
        })();
    </script>
@endsection

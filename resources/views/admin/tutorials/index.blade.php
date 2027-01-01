@extends('layouts.admin')

@section('content')
    @php
        $hasFilters = ($search ?? '') !== '' || ($statusFilter ?? 'all') !== 'all' || ($audienceFilter ?? 'all') !== 'all';
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500 mb-20">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Tutorial Management') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Manage instructional videos for teachers.') }}</p>
            </div>
            <a href="{{ route('admin.tutorials.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm transition-premium shadow-md no-underline whitespace-nowrap shrink-0"
                style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 46px; padding-inline: 1.25rem;">
                <i data-lucide="plus" class="w-4 h-4" style="color: #fff !important;"></i>
                <span style="color: #fff !important;">{{ __('Add New Video') }}</span>
            </a>
        </div>

        <!-- KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Total Videos') }}</p>
                <p class="app-title text-2xl font-black mt-1">{{ number_format($stats['total'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Active Videos') }}</p>
                <p class="text-2xl font-black mt-1 text-emerald-600 dark:text-emerald-400">{{ number_format($stats['active'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Global Videos') }}</p>
                <p class="text-2xl font-black mt-1 text-indigo-600 dark:text-indigo-400">{{ number_format($stats['global'] ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold">{{ __('Targeted Videos') }}</p>
                <p class="text-2xl font-black mt-1 text-amber-600 dark:text-amber-400">{{ number_format($stats['targeted'] ?? 0) }}</p>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('admin.tutorials.index') }}" class="premium-card p-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative" style="flex: 1 1 240px; min-width: 200px;">
                    <i data-lucide="search" class="w-4 h-4 app-soft"
                        style="position: absolute; top: 50%; transform: translateY(-50%); inset-inline-start: 0.875rem; pointer-events: none;"></i>
                    <input type="text"
                        name="q"
                        value="{{ $search ?? '' }}"
                        placeholder="{{ __('Search videos by title...') }}"
                        class="w-full rounded-xl text-sm"
                        style="height: 46px; min-height: 46px; padding-top: 0.5rem !important; padding-bottom: 0.5rem !important; padding-inline-start: 2.75rem !important; padding-inline-end: 1rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                </div>

                <div style="flex: 0 1 170px; min-width: 140px;">
                    <select name="status"
                        class="w-full rounded-xl text-sm font-semibold"
                        style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        <option value="all" @selected(($statusFilter ?? 'all') === 'all')>{{ __('All Statuses') }}</option>
                        <option value="active" @selected(($statusFilter ?? 'all') === 'active')>{{ __('Active') }}</option>
                        <option value="hidden" @selected(($statusFilter ?? 'all') === 'hidden')>{{ __('Hidden') }}</option>
                    </select>
                </div>

                <div style="flex: 0 1 170px; min-width: 140px;">
                    <select name="audience"
                        class="w-full rounded-xl text-sm font-semibold"
                        style="min-height: 46px; line-height: 1.5 !important; padding-top: 0.45rem !important; padding-bottom: 0.45rem !important; padding-inline-start: 0.875rem !important; padding-inline-end: 2rem !important; border: 1px solid var(--border-primary); background: var(--surface-muted); color: var(--text-primary);">
                        <option value="all" @selected(($audienceFilter ?? 'all') === 'all')>{{ __('All Audiences') }}</option>
                        <option value="global" @selected(($audienceFilter ?? 'all') === 'global')>{{ __('All Teachers') }}</option>
                        <option value="targeted" @selected(($audienceFilter ?? 'all') === 'targeted')>{{ __('Targeted Videos') }}</option>
                    </select>
                </div>

                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm shrink-0"
                    style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 46px; padding-inline: 1.25rem;">
                    <i data-lucide="filter" class="w-4 h-4"></i>
                    <span>{{ __('Filter') }}</span>
                </button>

                @if ($hasFilters)
                    <a href="{{ route('admin.tutorials.index') }}"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl font-bold text-xs sm:text-sm no-underline shrink-0"
                        style="min-height: 46px; padding-inline: 1rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        <span>{{ __('Reset Filters') }}</span>
                    </a>
                @endif
            </div>
        </form>

        @if ($tutorials->isEmpty())
            <!-- Empty State -->
            <div class="premium-card p-12 sm:p-16 text-center">
                <div class="flex flex-col items-center gap-3 max-w-md mx-auto">
                    <div class="flex h-16 w-16 items-center justify-center rounded-2xl"
                        style="background: var(--surface-muted); color: var(--brand-primary);">
                        <i data-lucide="video" class="w-8 h-8"></i>
                    </div>
                    <h2 class="app-title text-lg font-bold mt-1">
                        {{ $hasFilters ? __('No videos match your search or filter.') : __('No videos added yet.') }}
                    </h2>
                    <div class="mt-3 flex flex-wrap items-center justify-center gap-3">
                        @if ($hasFilters)
                            <a href="{{ route('admin.tutorials.index') }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm no-underline"
                                style="min-height: 44px; padding-inline: 1.25rem; background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                                <span>{{ __('Reset Filters') }}</span>
                            </a>
                        @endif
                        <a href="{{ route('admin.tutorials.create') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl font-bold text-xs sm:text-sm shadow-md no-underline"
                            style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); color: #fff !important; min-height: 44px; padding-inline: 1.25rem;">
                            <i data-lucide="plus" class="w-4 h-4" style="color: #fff !important;"></i>
                            <span style="color: #fff !important;">{{ __('Add First Video') }}</span>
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
                                <th class="px-6 py-4 text-xs font-bold app-soft text-start">{{ __('Video Info') }}</th>
                                <th class="px-4 py-4 text-xs font-bold app-soft text-center">{{ __('Audience') }}</th>
                                <th class="px-4 py-4 text-xs font-bold app-soft text-center">{{ __('Status') }}</th>
                                <th class="px-4 py-4 text-xs font-bold app-soft text-center">{{ __('Order') }}</th>
                                <th class="px-6 py-4 text-xs font-bold app-soft text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tutorials as $tutorial)
                                <tr class="transition-premium" style="border-bottom: 1px solid var(--border-primary);">
                                    <td class="px-6 py-4 text-start">
                                        <div class="flex items-center gap-3.5">
                                            <div class="w-16 h-10 shrink-0 rounded-lg overflow-hidden flex items-center justify-center"
                                                style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                                                @if ($tutorial->youtube_id)
                                                    <img src="https://img.youtube.com/vi/{{ $tutorial->youtube_id }}/mqdefault.jpg"
                                                        alt="{{ $tutorial->title }}"
                                                        loading="lazy"
                                                        class="w-full h-full object-cover">
                                                @else
                                                    <i data-lucide="video" class="w-4 h-4 app-soft"></i>
                                                @endif
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-bold app-title truncate">{{ $tutorial->title }}</p>
                                                <a href="{{ $tutorial->video_url }}" target="_blank" rel="noopener noreferrer"
                                                    class="text-[11px] app-soft hover:underline block truncate max-w-xs" dir="ltr">
                                                    {{ $tutorial->video_url }}
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex px-3 py-1 rounded-lg text-xs font-bold app-title"
                                            style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                                            {{ $tutorial->targetUser?->name ?? __('All Teachers') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex px-3 py-1 rounded-full text-[11px] font-bold {{ $tutorial->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                            {{ $tutorial->is_active ? __('Active') : __('Hidden') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="text-sm font-black app-title" dir="ltr">{{ $tutorial->order }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <form method="POST" action="{{ route('admin.tutorials.toggle', $tutorial) }}"
                                                class="{{ $tutorial->is_active ? 'js-confirm-action' : '' }}"
                                                data-confirm-message="{{ __('Hide this video from teachers?') }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="p-2 rounded-lg transition-colors {{ $tutorial->is_active ? 'text-emerald-600 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-500/10' : 'app-soft hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                                                    title="{{ $tutorial->is_active ? __('Deactivate') : __('Activate') }}">
                                                    <i data-lucide="{{ $tutorial->is_active ? 'eye' : 'eye-off' }}" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.tutorials.edit', $tutorial) }}"
                                                class="p-2 rounded-lg app-soft hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-500/10 transition-colors"
                                                title="{{ __('Edit Video') }}">
                                                <i data-lucide="edit-2" class="w-4 h-4"></i>
                                            </a>
                                            <form method="POST" action="{{ route('admin.tutorials.destroy', $tutorial) }}"
                                                class="js-confirm-action"
                                                data-confirm-message="{{ __('Are you sure you want to delete this video?') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="p-2 rounded-lg app-soft hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-colors"
                                                    title="{{ __('Delete Video') }}">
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
                @foreach ($tutorials as $tutorial)
                    <div class="premium-card p-4 space-y-3">
                        <div class="flex items-start gap-3">
                            <div class="w-20 h-12 shrink-0 rounded-lg overflow-hidden flex items-center justify-center"
                                style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                                @if ($tutorial->youtube_id)
                                    <img src="https://img.youtube.com/vi/{{ $tutorial->youtube_id }}/mqdefault.jpg"
                                        alt="{{ $tutorial->title }}"
                                        loading="lazy"
                                        class="w-full h-full object-cover">
                                @else
                                    <i data-lucide="video" class="w-4 h-4 app-soft"></i>
                                @endif
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold app-title leading-tight">{{ $tutorial->title }}</p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px]">
                                    <span class="px-2 py-0.5 rounded-full font-bold {{ $tutorial->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                                        {{ $tutorial->is_active ? __('Active') : __('Hidden') }}
                                    </span>
                                    <span class="app-soft font-semibold">{{ $tutorial->targetUser?->name ?? __('All Teachers') }}</span>
                                    <span class="app-soft font-semibold" dir="ltr">#{{ $tutorial->order }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 pt-1">
                            <form method="POST" action="{{ route('admin.tutorials.toggle', $tutorial) }}"
                                class="flex-1 {{ $tutorial->is_active ? 'js-confirm-action' : '' }}"
                                data-confirm-message="{{ __('Hide this video from teachers?') }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl py-2 text-xs font-bold"
                                    style="background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);">
                                    <i data-lucide="{{ $tutorial->is_active ? 'eye-off' : 'eye' }}" class="w-4 h-4"></i>
                                    <span>{{ $tutorial->is_active ? __('Deactivate') : __('Activate') }}</span>
                                </button>
                            </form>
                            <a href="{{ route('admin.tutorials.edit', $tutorial) }}"
                                class="inline-flex items-center justify-center rounded-xl p-2 no-underline"
                                style="background: var(--surface-muted); color: var(--text-primary); border: 1px solid var(--border-primary);"
                                title="{{ __('Edit Video') }}">
                                <i data-lucide="edit-2" class="w-4 h-4"></i>
                            </a>
                            <form method="POST" action="{{ route('admin.tutorials.destroy', $tutorial) }}"
                                class="js-confirm-action"
                                data-confirm-message="{{ __('Are you sure you want to delete this video?') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center justify-center rounded-xl p-2 text-rose-600 dark:text-rose-400"
                                    style="background: var(--surface-muted); border: 1px solid var(--border-primary);"
                                    title="{{ __('Delete Video') }}">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($tutorials->hasPages())
                <div class="premium-card px-6 py-4">
                    {{ $tutorials->links() }}
                </div>
            @endif
        @endif
    </div>

    <script>
        document.querySelectorAll('.js-confirm-action').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const msg = form.dataset.confirmMessage;
                if (msg && !window.confirm(msg)) {
                    event.preventDefault();
                }
            });
        });
    </script>
@endsection

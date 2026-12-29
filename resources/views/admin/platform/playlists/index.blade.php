@extends('layouts.admin')

@section('content')
    @php
        $scopeLabels = [
            'all' => __('All Students'),
            'groups' => __('Specific Groups'),
            'students' => __('Specific Students'),
        ];
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Educational Playlists') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Manage and monitor curated content collections.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="premium-card px-5 py-3 flex flex-col items-center border-s-4" style="border-inline-start-color: var(--brand-primary) !important;">
                    <span class="app-muted text-[10px] font-bold uppercase tracking-wider">{{ __('Total Playlists') }}</span>
                    <span class="app-title text-xl font-bold">{{ number_format($totalPlaylists) }}</span>
                </div>
                @if($hasFilters)
                    <div class="premium-card px-5 py-3 flex flex-col items-center border-s-4" style="border-inline-start-color: #10b981 !important;">
                        <span class="app-muted text-[10px] font-bold uppercase tracking-wider">{{ __('Filtered Results') }}</span>
                        <span class="text-xl font-bold text-emerald-600 dark:text-emerald-400">{{ number_format($playlists->total()) }}</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-4 sm:p-5">
            <form action="{{ route('admin.platform.playlists.index') }}" method="GET" class="space-y-3">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none app-soft">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}" maxlength="255"
                            aria-label="{{ __('Search playlist name or instructor...') }}"
                            class="w-full ps-10 pe-4 rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding-top: 0.5rem; padding-bottom: 0.5rem;"
                            placeholder="{{ __('Search playlist name or instructor...') }}">
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 rounded-xl px-6 text-sm font-bold text-white shadow-md transition-premium hover:opacity-95 cursor-pointer whitespace-nowrap"
                            style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 44px;">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                            <span>{{ __('Filter') }}</span>
                        </button>
                        @if($hasFilters)
                            <a href="{{ route('admin.platform.playlists.index') }}"
                                title="{{ __('Clear Filters') }}"
                                aria-label="{{ __('Clear Filters') }}"
                                class="inline-flex items-center justify-center rounded-xl transition-premium hover:opacity-90 shrink-0"
                                style="background: var(--danger-soft); border: 1px solid color-mix(in srgb, #f43f5e 25%, transparent); color: #e11d48; width: 44px; height: 44px;">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <select name="teacher_id" aria-label="{{ __('Instructor') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding: 0.5rem 0.875rem;">
                        <option value="">{{ __('All Instructors') }}</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) request('teacher_id') === (string) $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>

                    <select name="status" aria-label="{{ __('Status') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding: 0.5rem 0.875rem;">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                        <option value="stopped" @selected(request('status') === 'stopped')>{{ __('Stopped') }}</option>
                    </select>
                </div>
            </form>
            @foreach(['search', 'teacher_id', 'status'] as $field)
                @error($field)
                    <p class="mt-2 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            @endforeach
        </div>

        <!-- Playlists Table -->
        <div class="space-y-4">
            <div class="premium-card overflow-hidden">
                <div class="overflow-x-auto w-full">
                    <table class="min-w-[780px] w-full text-start border-collapse">
                        <thead>
                            <tr>
                                <th class="px-6 py-4 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Playlist Detail') }}</th>
                                <th class="px-5 py-4 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Instructor') }}</th>
                                <th class="px-4 py-4 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Videos') }}</th>
                                <th class="px-4 py-4 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Access') }}</th>
                                <th class="px-4 py-4 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Students') }}</th>
                                <th class="px-4 py-4 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Status') }}</th>
                                <th class="px-6 py-4 text-end text-[11px] font-bold uppercase tracking-wider">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-primary);">
                            @forelse($playlists as $playlist)
                                @php
                                    $otherFilesCount = max(0, (int) $playlist->materials_count - (int) $playlist->videos_count);
                                    $isAllScope = $playlist->access_scope === 'all';
                                    $isGroupsScope = $playlist->access_scope === 'groups';
                                    $eligibleCount = $isGroupsScope
                                        ? (int) ($playlist->eligible_group_students_count ?? 0)
                                        : (int) ($playlist->subject?->students_count ?? 0);
                                @endphp
                                <tr class="transition-premium hover:bg-[var(--brand-soft)]" style="border-color: var(--border-primary);">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center"
                                                style="background: var(--brand-soft); color: var(--brand-primary);">
                                                <i data-lucide="layers" class="w-5 h-5"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.platform.playlists.show', $playlist) }}"
                                                    class="app-title text-sm font-bold leading-tight hover:text-[var(--brand-primary)] transition-colors block truncate">
                                                    {{ $playlist->name }}
                                                </a>
                                                <div class="mt-1 flex flex-wrap items-center gap-2">
                                                    <span class="app-soft text-[11px] font-medium">{{ $playlist->subject?->name ?? __('N/A') }}</span>
                                                    <span class="app-soft inline-flex items-center gap-1 text-[10px] font-bold">
                                                        <i data-lucide="eye" class="w-3 h-3"></i>
                                                        {{ number_format($playlist->views_count ?? 0) }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if($playlist->subject?->user)
                                            <a href="{{ route('admin.teachers.show', $playlist->subject->user) }}"
                                                class="app-title text-xs font-bold hover:text-[var(--brand-primary)] transition-colors block leading-none">
                                                {{ $playlist->subject->user->name }}
                                            </a>
                                            <p class="app-soft text-[11px] mt-1" dir="ltr">{{ $playlist->subject->user->email }}</p>
                                        @else
                                            <span class="app-soft text-xs font-semibold">{{ __('N/A') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-sm font-black app-title"
                                            style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                                            {{ number_format($playlist->videos_count ?? 0) }}
                                        </span>
                                        @if($otherFilesCount > 0)
                                            <p class="app-soft text-[10px] font-semibold mt-1">
                                                {{ __('+:count files', ['count' => $otherFilesCount]) }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <div class="flex flex-col items-center gap-1">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                                style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                                {{ $scopeLabels[$playlist->access_scope] ?? $playlist->access_scope }}
                                            </span>
                                            <span class="app-soft text-[10px] font-medium">
                                                {{ $playlist->requires_payment ? __('Playlist payment') : __('Monthly subscription') }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        @if(($isAllScope || $isGroupsScope) && ! $playlist->requires_payment)
                                            <span class="text-sm font-black" style="color: var(--brand-primary);">{{ number_format($eligibleCount) }}</span>
                                            <p class="app-soft text-[10px] font-semibold mt-0.5">{{ __('Eligible') }}</p>
                                        @else
                                            <span class="text-sm font-black" style="color: var(--brand-primary);">{{ number_format($playlist->students_count ?? 0) }}</span>
                                            <p class="app-soft text-[10px] font-semibold mt-0.5">
                                                {{ $playlist->paid_students_count ? __(':count paid', ['count' => $playlist->paid_students_count]) : __('Assigned') }}
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-center">
                                        <form action="{{ route('admin.platform.playlists.toggle', $playlist) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-3 py-1 rounded-full text-[11px] font-bold transition-premium cursor-pointer"
                                                style="{{ $playlist->is_active ? 'background: var(--success-soft); color: #059669;' : 'background: var(--danger-soft); color: #e11d48;' }}">
                                                {{ $playlist->is_active ? __('Active') : __('Stopped') }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <a href="{{ route('admin.platform.playlists.show', $playlist) }}"
                                            class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold transition-premium hover:opacity-85 no-underline"
                                            style="background: var(--brand-soft); color: var(--brand-primary);"
                                            title="{{ __('Open Playlist Analysis') }}">
                                            <i data-lucide="bar-chart-2" class="w-4 h-4"></i>
                                            <span>{{ __('Analysis') }}</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-8 py-14 text-center app-muted text-sm font-semibold">
                                        <div class="flex flex-col items-center gap-2">
                                            <i data-lucide="layers" class="w-8 h-8 opacity-40"></i>
                                            <span>{{ __('No playlists found.') }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($playlists->hasPages())
                <div class="premium-card px-6 py-4">
                    {{ $playlists->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection

@extends('layouts.admin')

@section('content')
    @php
        $isRtl = app()->getLocale() === 'ar';
        $scopeLabels = [
            'all' => __('All Students'),
            'groups' => __('Specific Groups'),
            'students' => __('Specific Students'),
        ];
        $otherFilesCount = max(0, (int) $playlist->materials_count - (int) $playlist->videos_count);
        $paidLabel = $playlist->requires_payment ? __('Paid') : __('Paid This Month');
        $unpaidLabel = $playlist->requires_payment ? __('Unpaid') : __('Unpaid This Month');
    @endphp

    <div class="space-y-4 animate-in fade-in duration-500">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <a href="{{ route('admin.platform.playlists.index') }}"
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl transition-premium hover:opacity-85"
                    style="background: var(--surface-secondary); border: 1px solid var(--border-primary); color: var(--text-secondary);"
                    title="{{ __('Back to Playlists') }}"
                    aria-label="{{ __('Back to Playlists') }}">
                    <i data-lucide="{{ $isRtl ? 'arrow-right' : 'arrow-left' }}" class="w-5 h-5"></i>
                </a>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight truncate">{{ $playlist->name }}</h1>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                            style="{{ $playlist->is_active ? 'background: var(--success-soft); color: #059669;' : 'background: var(--danger-soft); color: #e11d48;' }}">
                            {{ $playlist->is_active ? __('Active') : __('Stopped') }}
                        </span>
                    </div>
                    <p class="app-muted text-sm mt-0.5">
                        {{ __('Subject') }}:
                        <span class="app-title font-semibold">{{ $playlist->subject?->name ?? __('N/A') }}</span>
                        @if($playlist->subject?->user)
                            ·
                            <a href="{{ route('admin.teachers.show', $playlist->subject->user) }}"
                                class="font-bold hover:opacity-80 transition-opacity"
                                style="color: var(--brand-primary);">
                                {{ $playlist->subject->user->name }}
                            </a>
                        @endif
                    </p>
                </div>
            </div>

            <form action="{{ route('admin.platform.playlists.toggle', $playlist) }}" method="POST" class="shrink-0"
                data-confirm="{{ $playlist->is_active ? __('Are you sure you want to stop access to this playlist?') : __('Are you sure you want to restore access to this playlist?') }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white transition-premium shadow-md cursor-pointer {{ $playlist->is_active ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                    <i data-lucide="{{ $playlist->is_active ? 'shield-off' : 'shield-check' }}" class="w-4 h-4"></i>
                    <span>{{ $playlist->is_active ? __('Stop Playlist Access') : __('Restore Playlist Access') }}</span>
                </button>
            </form>
        </div>

        <!-- 5 Consolidated KPI Cards -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider">{{ __('Videos Count') }}</p>
                <p class="mt-1.5 text-xl font-black app-title">{{ number_format($playlist->videos_count ?? 0) }}</p>
                @if($otherFilesCount > 0)
                    <p class="app-soft text-[10px] mt-0.5">{{ __('+:count files', ['count' => $otherFilesCount]) }}</p>
                @endif
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider">{{ __('Total Views') }}</p>
                <p class="mt-1.5 text-xl font-black app-title">{{ number_format($playlist->views_count ?? 0) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider">{{ __('Eligible Students') }}</p>
                <p class="mt-1.5 text-xl font-black" style="color: var(--brand-primary);">{{ number_format($eligibleStudents->total()) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider">{{ $paidLabel }}</p>
                <p class="mt-1.5 text-xl font-black text-emerald-600 dark:text-emerald-400">{{ number_format($paidTotalCount) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[11px] font-bold uppercase tracking-wider">{{ __('Price') }}</p>
                <p class="mt-1.5 text-xl font-black app-title" dir="ltr">
                    @if($playlist->requires_payment)
                        {{ number_format($playlist->price ?? 0) }} <span class="text-xs font-bold app-muted">{{ __('EGP') }}</span>
                    @else
                        <span class="text-xs font-bold app-muted">{{ __('Monthly subscription') }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <!-- Eligible Students (Compact 2-Column Grid, Paginated, O(1) lookup) -->
            <div class="premium-card p-4 lg:col-span-2">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <div>
                        <h3 class="app-title text-base font-bold">{{ __('Student Access Overview') }}</h3>
                        <p class="mt-0.5 text-xs app-muted">
                            {{ $playlist->requires_payment
                                ? __('Students matching this playlist scope and their playlist payment status.')
                                : __('Students matching this playlist scope and their current month subject payment status.') }}
                        </p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold shrink-0"
                        style="background: var(--brand-soft); color: var(--brand-primary);">
                        {{ number_format($eligibleStudents->total()) }}
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @forelse($eligibleStudents as $student)
                        @php $isPaid = isset($paidStudentIdMap[$student->id]); @endphp
                        <div class="flex items-center justify-between gap-2 rounded-xl px-3.5 py-2.5"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                            <div class="min-w-0">
                                <a href="{{ route('admin.platform.students.show', $student) }}"
                                    class="app-title text-xs sm:text-sm font-bold hover:text-[var(--brand-primary)] transition-colors block truncate">
                                    {{ $student->full_name }}
                                </a>
                                <p class="app-soft text-[11px] mt-0.5" dir="ltr">{{ $student->phone }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold"
                                style="{{ $isPaid ? 'background: var(--success-soft); color: #059669;' : 'background: var(--surface-secondary); border: 1px solid var(--border-primary); color: var(--text-muted);' }}">
                                {{ $isPaid ? $paidLabel : $unpaidLabel }}
                            </span>
                        </div>
                    @empty
                        <div class="sm:col-span-2 rounded-2xl px-4 py-8 text-center text-sm app-muted"
                            style="background: var(--surface-muted); border: 1px dashed var(--border-primary);">
                            {{ __('No students currently match this playlist scope.') }}
                        </div>
                    @endforelse
                </div>

                @if($eligibleStudents->hasPages())
                    <div class="mt-3 pt-3" style="border-top: 1px solid var(--border-primary);">
                        {{ $eligibleStudents->links() }}
                    </div>
                @endif
            </div>

            <!-- Sharing & Targeting (Compact 2-Column Details Grid) -->
            <div class="premium-card p-4 space-y-3">
                <div>
                    <h3 class="app-title text-base font-bold">{{ __('Sharing & Targeting') }}</h3>
                    <p class="mt-0.5 text-xs app-muted">{{ __('Access rules and linked instructor details.') }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-2">
                    <div class="rounded-xl p-3 flex items-center justify-between gap-2" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                        <span class="app-soft text-[11px] font-bold">{{ __('Access Scope') }}</span>
                        <span class="text-xs font-bold app-title">{{ $scopeLabels[$playlist->access_scope] ?? $playlist->access_scope }}</span>
                    </div>

                    <div class="rounded-xl p-3 flex items-center justify-between gap-2" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                        <span class="app-soft text-[11px] font-bold">{{ __('Payment Mode') }}</span>
                        <span class="text-xs font-bold app-title">{{ $playlist->requires_payment ? __('Playlist payment') : __('Monthly subscription') }}</span>
                    </div>

                    <div class="rounded-xl p-3 flex items-center justify-between gap-2" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                        <span class="app-soft text-[11px] font-bold">{{ __('Instructor') }}</span>
                        @if($playlist->subject?->user)
                            <a href="{{ route('admin.teachers.show', $playlist->subject->user) }}"
                                class="text-xs font-bold hover:opacity-80 transition-opacity truncate"
                                style="color: var(--brand-primary);">
                                {{ $playlist->subject->user->name }}
                            </a>
                        @else
                            <span class="text-xs font-bold app-title">{{ __('N/A') }}</span>
                        @endif
                    </div>

                    <div class="rounded-xl p-3 flex items-center justify-between gap-2" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                        <span class="app-soft text-[11px] font-bold">{{ __('Subject') }}</span>
                        <span class="text-xs font-bold app-title truncate">{{ $playlist->subject?->name ?? __('N/A') }}</span>
                    </div>

                    <div class="rounded-xl p-3 flex items-center justify-between gap-2" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                        <span class="app-soft text-[11px] font-bold">{{ __('Added') }}</span>
                        <span class="text-xs font-bold app-title">{{ $playlist->created_at->translatedFormat('j M Y') }}</span>
                    </div>

                    <div class="rounded-xl p-3 sm:col-span-2 lg:col-span-1" style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                        <p class="app-soft text-[11px] font-bold">{{ __('Target Groups') }}</p>
                        @if($playlist->groups->isNotEmpty())
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach($playlist->groups as $group)
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold app-title"
                                        style="background: var(--surface-secondary); border: 1px solid var(--border-primary);">
                                        {{ $group->name }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-1 text-xs font-semibold app-muted">{{ __('All groups') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Watchers (Paginated) -->
        <div class="premium-card overflow-hidden">
            <div class="px-6 py-4" style="border-bottom: 1px solid var(--border-primary);">
                <h3 class="app-title text-lg font-bold">{{ __('Student Watchers') }}</h3>
                <p class="mt-0.5 text-xs app-muted">{{ __('Who watched this playlist and how many times.') }}</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-start border-collapse">
                    <thead>
                        <tr>
                            <th class="px-6 py-3.5 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Student') }}</th>
                            <th class="px-5 py-3.5 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Phone') }}</th>
                            <th class="px-5 py-3.5 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Group') }}</th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Views') }}</th>
                            <th class="px-6 py-3.5 text-end text-[11px] font-bold uppercase tracking-wider">{{ __('Last Watched') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--border-primary);">
                        @forelse($watchers as $watcher)
                            <tr class="transition-premium hover:bg-[var(--brand-soft)]" style="border-color: var(--border-primary);">
                                <td class="px-6 py-4 text-sm font-bold app-title">{{ $watcher->full_name ?? __('Unknown Student') }}</td>
                                <td class="px-5 py-4 text-sm app-muted" dir="ltr">{{ $watcher->phone ?? '—' }}</td>
                                <td class="px-5 py-4 text-sm app-muted">{{ $watcher->group_name ?? __('Unknown') }}</td>
                                <td class="px-5 py-4 text-center app-title font-bold">{{ number_format($watcher->views_count) }}</td>
                                <td class="px-6 py-4 text-end text-xs app-soft font-semibold">
                                    {{ \Carbon\Carbon::parse($watcher->last_watched_at)->translatedFormat('j M Y · h:i A') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center app-muted text-sm font-semibold">
                                    {{ __('No watchers found yet for this playlist.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($watchers->hasPages())
                <div class="px-6 py-4" style="border-top: 1px solid var(--border-primary);">
                    {{ $watchers->links() }}
                </div>
            @endif
        </div>

        <!-- Playlist Content -->
        <div class="premium-card overflow-hidden">
            <div class="px-6 py-4" style="border-bottom: 1px solid var(--border-primary);">
                <h3 class="app-title text-lg font-bold">{{ __('Playlist Content') }}</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-start border-collapse">
                    <thead>
                        <tr>
                            <th class="px-6 py-3.5 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Asset Detail') }}</th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Student Views') }}</th>
                            <th class="px-5 py-3.5 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Access Status') }}</th>
                            <th class="px-6 py-3.5 text-end text-[11px] font-bold uppercase tracking-wider">{{ __('Control') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y" style="border-color: var(--border-primary);">
                        @forelse($playlist->materials as $item)
                            @php
                                $isBunny = $item->file_type === 'bunny_video';
                                $isYoutube = $item->file_type === 'youtube_video';
                                $isVideo = $isBunny || $isYoutube;
                                $icon = match ($item->file_type) {
                                    'bunny_video' => 'shield-check',
                                    'youtube_video' => 'play-circle',
                                    'pdf' => 'file-text',
                                    'image' => 'image',
                                    default => 'file',
                                };
                                $iconStyle = match ($item->file_type) {
                                    'bunny_video' => 'background: var(--brand-soft); color: var(--brand-primary);',
                                    'youtube_video' => 'background: var(--danger-soft); color: #e11d48;',
                                    'pdf' => 'background: var(--warning-soft); color: #b45309;',
                                    'image' => 'background: var(--success-soft); color: #059669;',
                                    default => 'background: var(--surface-muted); color: var(--text-muted);',
                                };
                                $typeLabel = match ($item->file_type) {
                                    'bunny_video' => __('Protected Video (Bunny)'),
                                    'youtube_video' => __('Regular Video (YouTube)'),
                                    'pdf' => 'PDF',
                                    'image' => __('Image'),
                                    default => strtoupper((string) $item->file_type),
                                };
                            @endphp
                            <tr class="transition-premium hover:bg-[var(--brand-soft)]" style="border-color: var(--border-primary);">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 shrink-0 rounded-xl flex items-center justify-center" style="{{ $iconStyle }}">
                                            <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="app-title text-sm font-bold leading-tight truncate">{{ $item->name }}</p>
                                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                                <span class="rounded-md px-1.5 py-0.5 text-[10px] font-bold" style="{{ $iconStyle }}">
                                                    {{ $typeLabel }}
                                                </span>
                                                <span class="app-soft text-[11px]">
                                                    {{ $item->created_at?->translatedFormat('j M Y') }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($isVideo)
                                        <div class="inline-flex flex-col items-center px-3 py-1.5 rounded-xl" style="background: var(--surface-muted);">
                                            <span class="text-base font-black app-title">{{ number_format($item->unique_views_count ?? 0) }}</span>
                                            <span class="app-soft text-[10px] font-bold">{{ __('Unique Students') }}</span>
                                        </div>
                                    @else
                                        <span class="app-soft text-xs font-semibold">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold"
                                        style="{{ $item->is_active ? 'background: var(--success-soft); color: #059669;' : 'background: var(--danger-soft); color: #e11d48;' }}">
                                        {{ $item->is_active ? __('Active') : __('Disabled') }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-end">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <form action="{{ route('admin.platform.materials.toggle', $item) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                title="{{ $item->is_active ? __('Disable') : __('Enable') }}"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl transition-premium cursor-pointer"
                                                style="{{ $item->is_active ? 'background: var(--danger-soft); color: #e11d48;' : 'background: var(--success-soft); color: #059669;' }}">
                                                <i data-lucide="{{ $item->is_active ? 'pause' : 'play' }}" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                        @if($isYoutube && $item->public_token)
                                            <a href="{{ url('/v/' . $item->public_token) }}" target="_blank" rel="noopener noreferrer"
                                                title="{{ __('Open video') }}"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl transition-premium hover:text-[var(--brand-primary)]"
                                                style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                                <i data-lucide="external-link" class="w-4 h-4"></i>
                                            </a>
                                        @elseif($isBunny)
                                            <a href="{{ route('admin.bunny.index') }}"
                                                title="{{ __('Protected Video Monitor') }}"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl transition-premium"
                                                style="background: var(--brand-soft); color: var(--brand-primary);">
                                                <i data-lucide="shield-check" class="w-4 h-4"></i>
                                            </a>
                                        @elseif(! $isVideo && $item->file_path)
                                            <a href="{{ route('admin.platform.materials.preview', $item) }}" target="_blank" rel="noopener noreferrer"
                                                title="{{ __('Preview file') }}"
                                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl transition-premium hover:text-[var(--brand-primary)]"
                                                style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                                <i data-lucide="eye" class="w-4 h-4"></i>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-8 py-12 text-center app-muted text-sm font-semibold">
                                    {{ __('No items in this playlist yet.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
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

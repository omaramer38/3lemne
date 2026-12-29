@extends('layouts.admin')

@section('content')
    @php
        $formatSize = function (?int $bytes): string {
            if (! $bytes || $bytes <= 0) {
                return '—';
            }
            if ($bytes >= 1024 * 1024 * 1024) {
                return number_format($bytes / 1024 / 1024 / 1024, 2) . ' GB';
            }
            if ($bytes >= 1024 * 1024) {
                return number_format($bytes / 1024 / 1024, 2) . ' MB';
            }
            return number_format($bytes / 1024, 1) . ' KB';
        };
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Cloud Assets') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Global file management and storage monitoring.') }}</p>
            </div>
        </div>

        <!-- Storage & Content Type KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3">
            <div class="premium-card p-4">
                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Total Files') }}</p>
                <p class="app-title text-xl font-black mt-1">{{ number_format($overview['total_count']) }}</p>
            </div>
            <div class="premium-card p-4">
                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Files Storage (PDF/Images)') }}</p>
                <p class="text-xl font-black mt-1" style="color: var(--brand-primary);" dir="ltr">
                    {{ $overview['total_storage_bytes'] > 0 ? $formatSize($overview['total_storage_bytes']) : '0 KB' }}
                </p>
                <p class="app-soft text-[10px] mt-0.5">{{ __('Local server disk') }}</p>
            </div>
            <a href="{{ route('admin.platform.materials', ['type' => 'bunny_video']) }}" class="premium-card p-4 block no-underline transition-premium hover:opacity-90">
                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Protected Video') }}</p>
                <p class="text-xl font-black mt-1 text-indigo-600 dark:text-indigo-400">{{ number_format($overview['bunny_videos_count']) }}</p>
            </a>
            <a href="{{ route('admin.platform.materials', ['type' => 'youtube_video']) }}" class="premium-card p-4 block no-underline transition-premium hover:opacity-90">
                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Regular Video') }}</p>
                <p class="text-xl font-black mt-1 text-rose-600 dark:text-rose-400">{{ number_format($overview['youtube_videos_count']) }}</p>
            </a>
            <div class="premium-card p-4">
                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('PDF & Images') }}</p>
                <p class="text-xl font-black mt-1 text-amber-600 dark:text-amber-400">{{ number_format($overview['docs_count']) }}</p>
            </div>
            <a href="{{ route('admin.platform.materials', ['status' => 'disabled']) }}" class="premium-card p-4 block no-underline transition-premium hover:opacity-90">
                <p class="app-soft text-[10px] font-bold uppercase tracking-wider">{{ __('Disabled') }}</p>
                <p class="text-xl font-black mt-1 {{ $overview['disabled_count'] > 0 ? 'text-rose-600 dark:text-rose-400' : 'app-title' }}">{{ number_format($overview['disabled_count']) }}</p>
            </a>
        </div>

        @if($topStorageTeachers->isNotEmpty())
            <div class="premium-card px-5 py-3.5 flex flex-wrap items-center gap-3">
                <span class="app-soft text-[11px] font-bold uppercase tracking-wider flex items-center gap-1.5">
                    <i data-lucide="hard-drive" class="w-3.5 h-3.5"></i>
                    <span>{{ __('Top Storage Usage') }}:</span>
                </span>
                @foreach($topStorageTeachers as $topTeacher)
                    <a href="{{ route('admin.platform.materials', ['teacher_id' => $topTeacher->id, 'sort' => 'largest']) }}"
                        class="inline-flex items-center gap-2 rounded-xl px-3 py-1.5 text-xs font-bold transition-premium hover:opacity-85 no-underline"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary);">
                        <span>{{ $topTeacher->name }}</span>
                        <span class="text-[11px] font-black" style="color: var(--brand-primary);" dir="ltr">{{ $formatSize((int) $topTeacher->total_bytes) }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        <!-- Global Video Control -->
        <div class="premium-card p-5" style="background: var(--warning-soft) !important; border-color: color-mix(in srgb, #f59e0b 30%, transparent) !important;">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 shrink-0 rounded-2xl flex items-center justify-center"
                        style="background: color-mix(in srgb, #f59e0b 20%, transparent); color: #b45309;">
                        <i data-lucide="shield-alert" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h2 class="app-title text-base font-bold">{{ __('Global Video System Control') }}</h2>
                        <p class="app-muted text-xs sm:text-sm mt-0.5">{{ __('Toggle the entire video delivery system. Use this to reduce server load during peak times.') }}</p>
                    </div>
                </div>
                <form action="{{ route('admin.platform.settings.toggleVideo') }}" method="POST" class="shrink-0"
                    data-confirm="{{ $videoSystemActive ? __('Are you sure you want to disable the video system for all students?') : __('Are you sure you want to enable the video system?') }}">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white transition-premium shadow-md cursor-pointer {{ $videoSystemActive ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700' }}">
                        <i data-lucide="{{ $videoSystemActive ? 'power' : 'play' }}" class="w-4 h-4"></i>
                        <span>{{ $videoSystemActive ? __('Disable Video System') : __('Enable Video System') }}</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-4 sm:p-5">
            <form action="{{ route('admin.platform.materials') }}" method="GET" class="space-y-3">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none app-soft">
                            <i data-lucide="search" class="w-4 h-4"></i>
                        </div>
                        <input type="text" name="search" value="{{ request('search') }}" maxlength="255"
                            aria-label="{{ __('Search file name or instructor...') }}"
                            class="w-full ps-10 pe-4 rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding-top: 0.5rem; padding-bottom: 0.5rem;"
                            placeholder="{{ __('Search file name or instructor...') }}">
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="submit"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 rounded-xl px-6 text-sm font-bold text-white shadow-md transition-premium hover:opacity-95 cursor-pointer whitespace-nowrap"
                            style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%); min-height: 44px;">
                            <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                            <span>{{ __('Filter') }}</span>
                        </button>
                        @if($hasFilters)
                            <a href="{{ route('admin.platform.materials') }}"
                                title="{{ __('Clear Filters') }}"
                                aria-label="{{ __('Clear Filters') }}"
                                class="inline-flex items-center justify-center rounded-xl transition-premium hover:opacity-90 shrink-0"
                                style="background: var(--danger-soft); border: 1px solid color-mix(in srgb, #f43f5e 25%, transparent); color: #e11d48; width: 44px; height: 44px;">
                                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <select name="teacher_id" aria-label="{{ __('Instructor') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding: 0.5rem 0.875rem;">
                        <option value="">{{ __('All Instructors') }}</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) request('teacher_id') === (string) $teacher->id)>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="type" aria-label="{{ __('All Formats') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding: 0.5rem 0.875rem;">
                        <option value="">{{ __('All Formats') }}</option>
                        <option value="bunny_video" @selected(request('type') === 'bunny_video')>{{ __('Protected Video (Bunny)') }}</option>
                        <option value="youtube_video" @selected(request('type') === 'youtube_video')>{{ __('Regular Video (YouTube)') }}</option>
                        <option value="pdf" @selected(request('type') === 'pdf')>{{ __('PDF Documents') }}</option>
                        <option value="image" @selected(request('type') === 'image')>{{ __('Images') }}</option>
                    </select>

                    <select name="status" aria-label="{{ __('Status') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding: 0.5rem 0.875rem;">
                        <option value="">{{ __('All Statuses') }}</option>
                        <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
                        <option value="disabled" @selected(request('status') === 'disabled')>{{ __('Disabled') }}</option>
                    </select>

                    <select name="sort" aria-label="{{ __('Sort By') }}"
                        class="w-full rounded-xl text-xs sm:text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary); min-height: 44px; line-height: 1.5; padding: 0.5rem 0.875rem;">
                        <option value="latest" @selected($sort === 'latest')>{{ __('Latest') }}</option>
                        <option value="largest" @selected($sort === 'largest')>{{ __('Largest Size') }}</option>
                        <option value="most_viewed" @selected($sort === 'most_viewed')>{{ __('Most Viewed') }}</option>
                    </select>
                </div>
            </form>
            @foreach(['search', 'teacher_id', 'type', 'status', 'sort'] as $field)
                @error($field)
                    <p class="mt-2 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            @endforeach
        </div>

        <!-- Assets Table -->
        <div class="space-y-4">
            <div class="premium-card overflow-hidden">
                <div class="overflow-x-auto w-full">
                    <table class="min-w-[880px] w-full text-start border-collapse">
                        <thead>
                            <tr>
                                <th class="px-6 py-4 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Asset Detail') }}</th>
                                <th class="px-5 py-4 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Instructor') }}</th>
                                <th class="px-5 py-4 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Playlist') }}</th>
                                <th class="px-5 py-4 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Stats') }}</th>
                                <th class="px-5 py-4 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Status') }}</th>
                                <th class="px-6 py-4 text-end text-[11px] font-bold uppercase tracking-wider">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="border-color: var(--border-primary);">
                            @forelse($materials as $material)
                                @php
                                    $isBunny = $material->file_type === 'bunny_video';
                                    $isYoutube = $material->file_type === 'youtube_video';
                                    $isVideo = $isBunny || $isYoutube;
                                    $icon = match ($material->file_type) {
                                        'bunny_video' => 'shield-check',
                                        'youtube_video' => 'play-circle',
                                        'pdf' => 'file-text',
                                        'image' => 'image',
                                        default => 'file',
                                    };
                                    $iconStyle = match ($material->file_type) {
                                        'bunny_video' => 'background: var(--brand-soft); color: var(--brand-primary);',
                                        'youtube_video' => 'background: var(--danger-soft); color: #e11d48;',
                                        'pdf' => 'background: var(--warning-soft); color: #b45309;',
                                        'image' => 'background: var(--success-soft); color: #059669;',
                                        default => 'background: var(--surface-muted); color: var(--text-muted);',
                                    };
                                    $typeBadge = match ($material->file_type) {
                                        'bunny_video' => ['label' => __('Protected Video (Bunny)'), 'style' => 'background: var(--brand-soft); color: var(--brand-primary);'],
                                        'youtube_video' => ['label' => __('Regular Video (YouTube)'), 'style' => 'background: var(--danger-soft); color: #e11d48;'],
                                        'pdf' => ['label' => 'PDF', 'style' => 'background: var(--warning-soft); color: #b45309;'],
                                        'image' => ['label' => __('Image'), 'style' => 'background: var(--success-soft); color: #059669;'],
                                        default => ['label' => strtoupper((string) $material->file_type), 'style' => 'background: var(--surface-muted); color: var(--text-muted);'],
                                    };
                                @endphp
                                <tr class="transition-premium hover:bg-[var(--brand-soft)]" style="border-color: var(--border-primary);">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center" style="{{ $iconStyle }}">
                                                <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
                                            </div>
                                            <div class="max-w-[260px] min-w-0">
                                                <p class="app-title text-sm font-bold leading-tight truncate" title="{{ $material->name }}">{{ $material->name }}</p>
                                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                                    <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[10px] font-bold" style="{{ $typeBadge['style'] }}">
                                                        {{ $typeBadge['label'] }}
                                                    </span>
                                                    <span class="app-soft text-[11px] truncate">{{ $material->subject?->name ?? __('Global') }}</span>
                                                    <span class="app-soft text-[10px]">· {{ $material->created_at?->translatedFormat('j M Y') }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if($material->subject?->user)
                                            <a href="{{ route('admin.teachers.show', $material->subject->user) }}"
                                                class="app-title text-xs font-bold hover:text-[var(--brand-primary)] transition-colors block leading-none">
                                                {{ $material->subject->user->name }}
                                            </a>
                                            <p class="app-soft text-[11px] mt-1" dir="ltr">{{ $material->subject->user->email }}</p>
                                        @else
                                            <span class="app-soft text-xs font-semibold">{{ __('N/A') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        @if($material->playlist)
                                            <span class="inline-flex rounded-lg px-2.5 py-1 text-[11px] font-bold"
                                                style="background: var(--brand-soft); color: var(--brand-primary);">
                                                {{ $material->playlist->name }}
                                            </span>
                                        @else
                                            <span class="app-soft text-[11px]">{{ __('None') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        @if($isVideo)
                                            <div class="flex flex-col items-center">
                                                <span class="app-title text-xs font-black">{{ number_format($material->views_count ?? 0) }}</span>
                                                <span class="app-soft text-[10px]">{{ __('Views') }}</span>
                                            </div>
                                        @else
                                            <span class="app-title text-xs font-bold" dir="ltr">
                                                {{ $formatSize($material->file_size_bytes) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <form action="{{ route('admin.platform.materials.toggle', $material) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="px-3 py-1 rounded-full text-[11px] font-bold transition-premium cursor-pointer"
                                                style="{{ $material->is_active ? 'background: var(--success-soft); color: #059669;' : 'background: var(--danger-soft); color: #e11d48;' }}">
                                                {{ $material->is_active ? __('Active') : __('Disabled') }}
                                            </button>
                                        </form>
                                        @if($isBunny && $material->video_status)
                                            <p class="app-soft text-[10px] font-semibold mt-1">{{ __(ucfirst($material->video_status)) }}</p>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-end">
                                        <div class="flex items-center justify-end gap-2">
                                            @if($isYoutube && $material->public_token)
                                                <a href="{{ url('/v/' . $material->public_token) }}" target="_blank" rel="noopener noreferrer"
                                                    title="{{ __('Open video') }}"
                                                    aria-label="{{ __('Open video') }}"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl transition-premium hover:text-[var(--brand-primary)]"
                                                    style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                                    <i data-lucide="external-link" class="w-4 h-4"></i>
                                                </a>
                                            @elseif($isBunny)
                                                <a href="{{ route('admin.bunny.index') }}"
                                                    title="{{ __('Protected Video Monitor') }}"
                                                    aria-label="{{ __('Protected Video Monitor') }}"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl transition-premium hover:text-[var(--brand-primary)]"
                                                    style="background: var(--brand-soft); border: 1px solid var(--border-primary); color: var(--brand-primary);">
                                                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                                                </a>
                                            @elseif(! $isVideo && $material->file_path)
                                                <a href="{{ route('admin.platform.materials.preview', $material) }}" target="_blank" rel="noopener noreferrer"
                                                    title="{{ __('Preview file') }}"
                                                    aria-label="{{ __('Preview file') }}"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl transition-premium hover:text-[var(--brand-primary)]"
                                                    style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                                </a>
                                            @endif
                                            <form action="{{ route('admin.platform.materials.destroy', $material) }}" method="POST"
                                                data-confirm="{{ __('Are you sure you want to permanently delete this file?') }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    title="{{ __('Delete') }}"
                                                    aria-label="{{ __('Delete') }}"
                                                    class="inline-flex h-9 w-9 items-center justify-center rounded-xl transition-premium hover:text-rose-600 cursor-pointer"
                                                    style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-8 py-14 text-center app-muted text-sm font-semibold">
                                        <div class="flex flex-col items-center gap-2">
                                            <i data-lucide="file-x" class="w-8 h-8 opacity-40"></i>
                                            <span>{{ __('No materials found.') }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($materials->hasPages())
                <div class="premium-card px-6 py-4">
                    {{ $materials->links() }}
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

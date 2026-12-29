@extends('layouts.admin')

@section('content')
    @php
        $isRtl = app()->getLocale() === 'ar';
        $formatSubjectCount = function (int $count) use ($isRtl): string {
            if (! $isRtl) {
                return $count === 1 ? '1 ' . __('Subject') : $count . ' ' . __('Subjects');
            }

            return match (true) {
                $count === 0 => __('No subjects'),
                $count === 1 => 'مادة واحدة',
                $count === 2 => 'مادتان',
                $count <= 10 => "{$count} مواد",
                default => "{$count} مادة",
            };
        };
    @endphp

    <div class="space-y-6 animate-in fade-in duration-500">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="app-title text-2xl sm:text-3xl font-bold tracking-tight">{{ __('Student Registry') }}</h1>
                <p class="app-muted text-sm mt-1">{{ __('Manage and monitor the global student population.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="premium-card px-5 py-3 flex flex-col items-center border-s-4" style="border-inline-start-color: var(--brand-primary) !important;">
                    <span class="app-muted text-[10px] font-bold uppercase tracking-wider">{{ __('Total Students') }}</span>
                    <span class="app-title text-xl font-bold">{{ number_format($totalStudents) }}</span>
                </div>
                @if($hasFilters)
                    <div class="premium-card px-5 py-3 flex flex-col items-center border-s-4" style="border-inline-start-color: #10b981 !important;">
                        <span class="app-muted text-[10px] font-bold uppercase tracking-wider">{{ __('Filtered Results') }}</span>
                        <span class="text-xl font-bold text-emerald-600 dark:text-emerald-400">{{ number_format($students->total()) }}</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-4 sm:p-5">
            <form action="{{ route('admin.platform.students') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                <div class="relative md:col-span-6">
                    <div class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none app-soft">
                        <i data-lucide="search" class="w-4 h-4"></i>
                    </div>
                    <input id="student-search" type="text" name="search" value="{{ request('search') }}" maxlength="255"
                        aria-label="{{ __('Search Students') }}"
                        class="w-full ps-10 pe-4 py-2.5 rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary);"
                        placeholder="{{ __('Search name, phone, or email...') }}">
                </div>

                <div class="md:col-span-3">
                    <select id="teacher-filter" name="teacher_id"
                        aria-label="{{ __('Added By') }}"
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm font-medium transition-premium focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                        style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-primary);">
                        <option value="">{{ __('All Instructors') }}</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) request('teacher_id') === (string) $teacher->id)>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2 md:col-span-3">
                    <button type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-sm font-bold text-white shadow-md transition-premium hover:opacity-95 cursor-pointer"
                        style="background: linear-gradient(135deg, var(--brand-primary) 0%, var(--brand-secondary) 100%);">
                        <i data-lucide="sliders-horizontal" class="w-4 h-4"></i>
                        <span>{{ __('Apply Filter') }}</span>
                    </button>
                    @if($hasFilters)
                        <a href="{{ route('admin.platform.students') }}"
                            title="{{ __('Clear Filters') }}"
                            aria-label="{{ __('Clear Filters') }}"
                            class="inline-flex items-center justify-center h-[42px] w-[42px] shrink-0 rounded-xl transition-premium hover:opacity-90"
                            style="background: var(--danger-soft); border: 1px solid color-mix(in srgb, #f43f5e 25%, transparent); color: #e11d48;">
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                        </a>
                    @endif
                </div>
            </form>
            @error('search')
                <p class="mt-2 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
            @error('teacher_id')
                <p class="mt-2 text-xs font-semibold text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        <!-- Students List -->
        <div class="space-y-4">
            <!-- Mobile Cards (Visible on Mobile Only) -->
            <div class="grid grid-cols-1 gap-4 md:hidden">
                @forelse($students as $student)
                    @php
                        $displayName = $student->full_name ?: ($student->user?->name ?? __('Unknown Student'));
                        $avatarInitial = mb_strtoupper(mb_substr($displayName, 0, 1));
                    @endphp
                    <div class="premium-card p-5 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 shrink-0 rounded-2xl flex items-center justify-center font-black text-base"
                                    style="background: var(--brand-soft); color: var(--brand-primary);">
                                    {{ $avatarInitial }}
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.platform.students.show', $student) }}"
                                        class="app-title block truncate font-bold hover:opacity-80 leading-tight transition-opacity">
                                        {{ $displayName }}
                                    </a>
                                    <p class="app-soft text-[11px] font-semibold mt-1">#{{ $student->id }}</p>
                                </div>
                            </div>
                            <a href="{{ route('admin.platform.students.show', $student) }}"
                               title="{{ __('View student details') }}"
                               aria-label="{{ __('View student details') }}"
                               class="p-2.5 rounded-xl shrink-0 transition-premium hover:opacity-85"
                               style="background: var(--brand-soft); color: var(--brand-primary);">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </a>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3" style="border-top: 1px solid var(--border-primary); border-bottom: 1px solid var(--border-primary);">
                            <div class="col-span-2 pb-1">
                                <span class="app-soft text-[10px] font-bold uppercase tracking-wider block mb-1">{{ __('Added By') }}</span>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="app-title text-xs font-semibold truncate" dir="ltr">{{ $student->user?->email ?? __('N/A') }}</span>
                                    @if($student->phone)
                                        <button type="button" data-copy="{{ $student->phone }}" onclick="copyStudentValue(this)"
                                            title="{{ __('Copy phone number') }}"
                                            class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[10px] font-bold transition-colors shrink-0"
                                            style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                            <i data-lucide="copy" class="w-3 h-3"></i>
                                            <span dir="ltr">{{ $student->phone }}</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <div>
                                <span class="app-soft text-[10px] font-bold uppercase tracking-wider block mb-1">{{ __('Enrolled Subjects') }}</span>
                                <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">{{ $formatSubjectCount((int) ($student->subjects_count ?? 0)) }}</span>
                            </div>
                            <div>
                                <span class="app-soft text-[10px] font-bold uppercase tracking-wider block mb-1">{{ __('Date Joined') }}</span>
                                <span class="app-title text-xs font-semibold">{{ $student->created_at->translatedFormat('j M Y') }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center space-y-3">
                        <p class="app-muted text-sm font-bold">{{ __('No students found.') }}</p>
                        @if($hasFilters)
                            <a href="{{ route('admin.platform.students') }}"
                                class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition-premium"
                                style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                <span>{{ __('Clear Filters') }}</span>
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table (Visible on Desktop Only) -->
            <div class="hidden md:block premium-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px]">
                        <thead>
                            <tr>
                                <th class="px-6 py-4 text-start text-[11px] font-bold uppercase tracking-wider">{{ __('Full Name') }}</th>
                                <th class="px-6 py-4 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Added By') }}</th>
                                <th class="px-6 py-4 text-center text-[11px] font-bold uppercase tracking-wider">{{ __('Enrolled Subjects') }}</th>
                                <th class="px-6 py-4 text-end text-[11px] font-bold uppercase tracking-wider">{{ __('Date Joined') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y" style="--tw-divide-opacity: 1; border-color: var(--border-primary);">
                            @forelse($students as $student)
                                @php
                                    $displayName = $student->full_name ?: ($student->user?->name ?? __('Unknown Student'));
                                    $avatarInitial = mb_strtoupper(mb_substr($displayName, 0, 1));
                                @endphp
                                <tr class="transition-premium group hover:bg-[var(--brand-soft)]" style="border-color: var(--border-primary);">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3.5">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl font-black text-sm transition-transform group-hover:scale-105"
                                                style="background: var(--brand-soft); color: var(--brand-primary);">
                                                {{ $avatarInitial }}
                                            </div>
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.platform.students.show', $student) }}"
                                                   class="app-title block truncate text-sm font-bold leading-none transition-colors hover:text-[var(--brand-primary)]">
                                                    {{ $displayName }}
                                                </a>
                                                <div class="mt-1.5 flex items-center gap-x-2">
                                                    <span class="app-soft text-[11px] font-semibold">#{{ $student->id }}</span>
                                                    @if($student->phone)
                                                        <span class="h-1 w-1 rounded-full" style="background: var(--text-soft);"></span>
                                                        <button type="button" data-copy="{{ $student->phone }}" onclick="copyStudentValue(this)"
                                                            title="{{ __('Copy phone number') }}"
                                                            class="app-muted inline-flex items-center gap-1 text-[11px] font-semibold transition-colors hover:text-[var(--brand-primary)] cursor-pointer">
                                                            <span dir="ltr">{{ $student->phone }}</span>
                                                            <i data-lucide="copy" class="w-3 h-3 opacity-60"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <p class="app-title text-xs font-bold">{{ $student->user?->name ?? __('N/A') }}</p>
                                        <p class="app-soft text-[11px] font-medium mt-1" dir="ltr">{{ $student->user?->email ?? __('N/A') }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <div class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-emerald-600 dark:text-emerald-400"
                                             style="background: var(--success-soft); border: 1px solid color-mix(in srgb, #10b981 22%, transparent);"
                                             title="{{ __('Total active subjects across all instructors') }}">
                                            <i data-lucide="book-open" class="h-3.5 w-3.5"></i>
                                            <span class="text-[11px] font-bold">{{ $formatSubjectCount((int) ($student->subjects_count ?? 0)) }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center justify-end gap-4">
                                            <div class="text-end">
                                                <p class="app-title text-sm font-bold leading-none">{{ $student->created_at->translatedFormat('j M Y') }}</p>
                                                <p class="app-soft mt-1.5 text-[11px] font-medium">{{ $student->created_at->translatedFormat('h:i A') }}</p>
                                            </div>
                                            <a href="{{ route('admin.platform.students.show', $student) }}"
                                               title="{{ __('View student details') }}"
                                               aria-label="{{ __('View student details') }}"
                                               class="flex h-9 w-9 items-center justify-center rounded-xl transition-premium hover:text-white hover:bg-[var(--brand-primary)]"
                                               style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                                <i data-lucide="eye" class="h-4 w-4"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-8 py-14 text-center">
                                        <div class="flex flex-col items-center gap-3">
                                            <div class="h-12 w-12 rounded-2xl flex items-center justify-center app-soft"
                                                style="background: var(--surface-muted); border: 1px solid var(--border-primary);">
                                                <i data-lucide="users" class="w-6 h-6"></i>
                                            </div>
                                            <p class="app-muted text-sm font-bold">{{ __('No students found.') }}</p>
                                            @if($hasFilters)
                                                <a href="{{ route('admin.platform.students') }}"
                                                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition-premium"
                                                    style="background: var(--surface-muted); border: 1px solid var(--border-primary); color: var(--text-secondary);">
                                                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                                    <span>{{ __('Clear Filters') }}</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            @if($students->hasPages())
                <div class="premium-card px-6 py-4">
                    {{ $students->links() }}
                </div>
            @endif
        </div>
    </div>

    <script>
        function copyStudentValue(button) {
            const value = button.dataset.copy;
            if (!value || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(value).then(() => {
                button.classList.add('text-emerald-600');
                setTimeout(() => button.classList.remove('text-emerald-600'), 1200);
            }).catch(() => {});
        }
    </script>
@endsection

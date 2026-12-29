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

    <div class="space-y-8 animate-in fade-in duration-500">

        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-white tracking-tight">{{ __('Student Registry') }}</h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ __('Manage and monitor the global student population.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="premium-card px-6 py-3 flex flex-col items-center border-s-4 border-indigo-500 bg-white dark:bg-slate-900">
                    <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Total Students') }}</span>
                    <span class="text-xl font-bold text-slate-900 dark:text-white">{{ number_format($totalStudents) }}</span>
                </div>
                @if($hasFilters)
                    <div class="premium-card px-6 py-3 flex flex-col items-center border-s-4 border-emerald-500 bg-white dark:bg-slate-900">
                        <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">{{ __('Filtered Results') }}</span>
                        <span class="text-xl font-bold text-emerald-600 dark:text-emerald-400">{{ number_format($students->total()) }}</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Filters -->
        <div class="premium-card p-6 md:p-8 bg-white dark:bg-slate-900">
            <form action="{{ route('admin.platform.students') }}" method="GET" class="flex flex-col lg:flex-row items-stretch lg:items-end gap-4">
                <div class="flex-1 w-full">
                    <label for="student-search" class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2 block">{{ __('Search Students') }}</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 start-0 ps-4 flex items-center pointer-events-none">
                            <i data-lucide="search" class="w-5 h-5 text-slate-400 group-focus-within:text-indigo-500 transition-premium"></i>
                        </div>
                        <input id="student-search" type="text" name="search" value="{{ request('search') }}" maxlength="255"
                            class="w-full ps-12 pe-4 py-3.5 bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 rounded-2xl text-sm md:text-base font-medium text-slate-900 dark:text-white placeholder:text-slate-400 focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-400 transition-premium"
                            placeholder="{{ __('Search name, phone, or email...') }}">
                    </div>
                </div>

                <div class="w-full lg:w-64">
                    <label for="teacher-filter" class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2 block">{{ __('Added By') }}</label>
                    <select id="teacher-filter" name="teacher_id"
                        class="w-full px-4 py-3.5 bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 rounded-2xl text-sm font-medium text-slate-900 dark:text-white focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-400 transition-premium">
                        <option value="">{{ __('All Instructors') }}</option>
                        @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) request('teacher_id') === (string) $teacher->id)>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-3 w-full lg:w-auto">
                    <button type="submit" class="flex-1 lg:flex-none px-8 h-[52px] bg-slate-900 dark:bg-indigo-600 text-white rounded-2xl font-bold text-xs uppercase tracking-wider hover:bg-indigo-600 dark:hover:bg-indigo-500 shadow-lg shadow-slate-200 dark:shadow-none transition-premium">
                        {{ __('Apply Filter') }}
                    </button>
                    @if($hasFilters)
                        <a href="{{ route('admin.platform.students') }}"
                            title="{{ __('Clear Filters') }}"
                            aria-label="{{ __('Clear Filters') }}"
                            class="flex-shrink-0 inline-flex items-center justify-center h-[52px] w-[52px] bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-300 rounded-2xl hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-600 dark:hover:text-rose-400 transition-premium shadow-sm">
                            <i data-lucide="rotate-ccw" class="w-5 h-5"></i>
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
                    <div class="premium-card p-5 space-y-4 bg-white dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-12 h-12 shrink-0 rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center font-black text-lg">
                                    {{ $avatarInitial }}
                                </div>
                                <div class="min-w-0">
                                    <a href="{{ route('admin.platform.students.show', $student) }}" class="block truncate font-black text-slate-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 leading-tight transition-colors">
                                        {{ $displayName }}
                                    </a>
                                    <p class="text-[11px] font-bold text-slate-400 mt-1">#{{ $student->id }}</p>
                                </div>
                            </div>
                            <a href="{{ route('admin.platform.students.show', $student) }}"
                               title="{{ __('View student details') }}"
                               aria-label="{{ __('View student details') }}"
                               class="p-2.5 text-indigo-600 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-500/15 rounded-xl shrink-0">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </a>
                        </div>

                        <div class="grid grid-cols-2 gap-3 py-3 border-y border-slate-100 dark:border-slate-800">
                            <div class="col-span-2 pb-1">
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">{{ __('Added By') }}</span>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $student->user?->email ?? __('N/A') }}</span>
                                    @if($student->phone)
                                        <button type="button" data-copy="{{ $student->phone }}" onclick="copyStudentValue(this)"
                                            title="{{ __('Copy phone number') }}"
                                            class="inline-flex items-center gap-1 rounded-lg bg-slate-100 dark:bg-slate-800 px-2 py-1 text-[10px] font-bold text-slate-600 dark:text-slate-300 hover:bg-indigo-50 hover:text-indigo-600 transition-colors shrink-0">
                                            <i data-lucide="copy" class="w-3 h-3"></i>
                                            <span dir="ltr">{{ $student->phone }}</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">{{ __('Enrolled Subjects') }}</span>
                                <span class="text-xs font-black text-emerald-600 dark:text-emerald-400">{{ $formatSubjectCount((int) ($student->subjects_count ?? 0)) }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block mb-1">{{ __('Date Joined') }}</span>
                                <span class="text-xs font-bold text-slate-900 dark:text-white">{{ $student->created_at->translatedFormat('j M Y') }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="premium-card p-10 text-center bg-white dark:bg-slate-900 space-y-3">
                        <p class="text-slate-500 dark:text-slate-400 text-sm font-bold">{{ __('No students found.') }}</p>
                        @if($hasFilters)
                            <a href="{{ route('admin.platform.students') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-slate-800 px-4 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-indigo-50 hover:text-indigo-600 transition-colors">
                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                <span>{{ __('Clear Filters') }}</span>
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            <!-- Desktop Table (Visible on Desktop Only) -->
            <div class="hidden md:block premium-card overflow-hidden bg-white dark:bg-slate-900">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[760px]">
                        <thead>
                            <tr class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-100 dark:border-slate-800">
                                <th class="px-6 py-4 text-start text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Full Name') }}</th>
                                <th class="px-6 py-4 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Added By') }}</th>
                                <th class="px-6 py-4 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Enrolled Subjects') }}</th>
                                <th class="px-6 py-4 text-end text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Date Joined') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @forelse($students as $student)
                                @php
                                    $displayName = $student->full_name ?: ($student->user?->name ?? __('Unknown Student'));
                                    $avatarInitial = mb_strtoupper(mb_substr($displayName, 0, 1));
                                @endphp
                                <tr class="hover:bg-indigo-50/40 dark:hover:bg-slate-800/50 transition-premium group">
                                    <td class="px-6 py-5">
                                        <div class="flex items-center gap-4">
                                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 font-black text-sm shadow-sm group-hover:scale-105 transition-transform">
                                                {{ $avatarInitial }}
                                            </div>
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.platform.students.show', $student) }}"
                                                   class="block truncate text-sm font-black text-slate-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 leading-none transition-colors">
                                                    {{ $displayName }}
                                                </a>
                                                <div class="mt-2 flex items-center gap-x-2">
                                                    <span class="text-[11px] font-bold text-slate-400">#{{ $student->id }}</span>
                                                    @if($student->phone)
                                                        <span class="h-1 w-1 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                                                        <button type="button" data-copy="{{ $student->phone }}" onclick="copyStudentValue(this)"
                                                            title="{{ __('Copy phone number') }}"
                                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-500 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                                            <span dir="ltr">{{ $student->phone }}</span>
                                                            <i data-lucide="copy" class="w-3 h-3 opacity-60"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <p class="text-xs font-bold text-slate-900 dark:text-white">{{ $student->user?->name ?? __('N/A') }}</p>
                                        <p class="text-[11px] font-medium text-slate-400 mt-1" dir="ltr">{{ $student->user?->email ?? __('N/A') }}</p>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <div class="inline-flex items-center gap-2 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 px-3.5 py-1.5 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-500/20"
                                             title="{{ __('Total active subjects across all instructors') }}">
                                            <i data-lucide="book-open" class="h-3.5 w-3.5"></i>
                                            <span class="text-[11px] font-bold">{{ $formatSubjectCount((int) ($student->subjects_count ?? 0)) }}</span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="flex items-center justify-end gap-4">
                                            <div class="text-end">
                                                <p class="text-sm font-bold text-slate-900 dark:text-white leading-none">{{ $student->created_at->translatedFormat('j M Y') }}</p>
                                                <p class="mt-1.5 text-[11px] font-medium text-slate-400">{{ $student->created_at->translatedFormat('h:i A') }}</p>
                                            </div>
                                            <a href="{{ route('admin.platform.students.show', $student) }}"
                                               title="{{ __('View student details') }}"
                                               aria-label="{{ __('View student details') }}"
                                               class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50 dark:bg-slate-800 text-slate-500 dark:text-slate-300 hover:bg-indigo-600 hover:text-white transition-premium shadow-sm border border-slate-100 dark:border-slate-700">
                                                <i data-lucide="eye" class="h-5 w-5"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-8 py-14 text-center">
                                        <div class="flex flex-col items-center gap-3">
                                            <div class="h-12 w-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center">
                                                <i data-lucide="users" class="w-6 h-6"></i>
                                            </div>
                                            <p class="text-sm font-bold text-slate-600 dark:text-slate-300">{{ __('No students found.') }}</p>
                                            @if($hasFilters)
                                                <a href="{{ route('admin.platform.students') }}" class="inline-flex items-center gap-2 rounded-xl bg-slate-100 dark:bg-slate-800 px-4 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-indigo-50 hover:text-indigo-600 transition-colors">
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
                <div class="bg-white dark:bg-slate-900 px-6 py-4 rounded-2xl shadow-sm border border-slate-100 dark:border-slate-800">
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

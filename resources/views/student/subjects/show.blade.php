@extends('layouts.app')

@section('content')
@php
    $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
@endphp
<div class="max-w-6xl mx-auto px-4 py-6 sm:py-8">
    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <a href="{{ route('student.dashboard') }}" class="w-10 h-10 shrink-0 rounded-xl bg-gray-100 dark:bg-slate-800 flex items-center justify-center text-gray-500 hover:bg-gray-200 transition">
                    <i data-lucide="{{ app()->getLocale() === 'ar' ? 'arrow-right' : 'arrow-left' }}" class="w-5 h-5"></i>
                </a>
                <h1 class="text-2xl sm:text-3xl font-bold app-title">{{ $subject->name }}</h1>
            </div>
            <p class="app-muted text-sm">{{ $t('Explore educational playlists and materials.', 'تصفح قوائم التشغيل والمواد التعليمية.') }}</p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            @php
                $totalMaterialsInSubject = $availablePlaylists->sum(fn($p) => $p->materials->count()) + $availableGeneralMaterials->count();
                $totalWatchedInSubject = $watchedMaterialIds ? count(array_intersect($watchedMaterialIds, 
                    $availablePlaylists->flatMap(fn($p) => $p->materials->pluck('id'))->concat($availableGeneralMaterials->pluck('id'))->toArray()
                )) : 0;
                $subjectPercentage = $totalMaterialsInSubject ? round(($totalWatchedInSubject / $totalMaterialsInSubject) * 100) : 0;
            @endphp

            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center sm:gap-3">
                <div class="px-3.5 py-2 bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 flex items-center gap-2.5 shadow-sm">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 dark:bg-emerald-500/15 flex items-center justify-center">
                        <i data-lucide="line-chart" class="w-4 h-4 text-emerald-600"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase font-bold text-gray-400 leading-tight">{{ $t('Total Progress', 'نسبة الإنجاز') }}</p>
                        <p class="text-sm font-bold app-title">{{ $subjectPercentage }}%</p>
                    </div>
                </div>

                <div class="px-3.5 py-2 bg-white dark:bg-slate-800 rounded-xl border border-gray-200 dark:border-slate-700 flex items-center gap-2.5 shadow-sm">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-blue-50 dark:bg-blue-500/15 flex items-center justify-center">
                        <i data-lucide="calendar-check" class="w-4 h-4 text-blue-600"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase font-bold text-gray-400 leading-tight">{{ $t('Month Access', 'اشتراك الشهر') }}</p>
                        <p class="text-sm font-bold {{ $paidThisMonth ? 'text-emerald-600' : 'text-rose-500' }}">
                            {{ $paidThisMonth ? $t('Paid', 'مدفوع') : $t('Payment Required', 'مطلوب الدفع') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center sm:gap-2">
                <a href="{{ route('student.assignments.index', $subject) }}" class="px-4 py-2.5 bg-indigo-600 text-white rounded-xl text-xs sm:text-sm font-bold hover:bg-indigo-700 transition shadow-sm flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i data-lucide="file-text" class="w-4 h-4 shrink-0"></i>
                    <span>{{ $t('Assignments', 'الواجبات والتكليفات') }}</span>
                </a>
                <a href="{{ route('student.quizzes.list', $subject) }}" class="px-4 py-2.5 bg-blue-600 text-white rounded-xl text-xs sm:text-sm font-bold hover:bg-blue-700 transition shadow-sm flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i data-lucide="award" class="w-4 h-4 shrink-0"></i>
                    <span>{{ $t('My Quizzes', 'كويزاتي') }}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Playlists Section -->
    <div class="space-y-8">
        @if($availablePlaylists->count() > 0)
            <div class="grid grid-cols-1 gap-6">
                @foreach($availablePlaylists as $playlist)
                    @php
                        $playlistMaterials = $playlist->materials;
                        $watchedInPlaylist = $playlistMaterials->filter(fn($m) => in_array($m->id, $watchedMaterialIds))->count();
                        $totalInPlaylist = $playlistMaterials->count();
                        $playlistPercentage = $totalInPlaylist ? round(($watchedInPlaylist / $totalInPlaylist) * 100) : 0;
                    @endphp
                    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm">
                        <div class="p-6 bg-gray-50 border-b border-gray-200">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div>
                                    <h2 class="text-xl font-bold text-gray-800 mb-1">{{ $playlist->name }}</h2>
                                    @if($playlist->description)
                                        <p class="text-sm text-gray-600">{{ $playlist->description }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-4">
                                    <div class="text-right">
                                        <p class="text-[10px] uppercase font-bold text-gray-400 mb-1">Playlist Progress</p>
                                        <div class="flex items-center gap-2">
                                            <div class="w-32 h-2 bg-gray-200 rounded-full overflow-hidden">
                                                <div class="h-full bg-green-500 transition-all duration-500" style="width: {{ $playlistPercentage }}%"></div>
                                            </div>
                                            <span class="text-xs font-bold text-gray-700">{{ $playlistPercentage }}%</span>
                                        </div>
                                    </div>
                                    @if($playlist->requires_payment)
                                        <span class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full uppercase">
                                            Unlocked
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="p-4">
                            @if($playlist->materials->count() > 0)
                                <div class="mb-4 flex items-center justify-between rounded-xl bg-gray-50 px-4 py-3">
                                    <p class="text-sm font-medium text-gray-600">Open this playlist from inside your account only.</p>
                                    <a href="{{ route('student.playlists.show', $playlist) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700">
                                        Open Playlist
                                    </a>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                    @foreach($playlist->materials as $material)
                                        @php $isWatched = in_array($material->id, $watchedMaterialIds); @endphp
                                        <div class="group relative bg-white rounded-xl border {{ $isWatched ? 'border-green-200 bg-green-50/10' : 'border-gray-100' }} p-4 hover:border-blue-500 hover:shadow-md transition">
                                            @if($isWatched)
                                                <div class="absolute -top-2 -right-2 w-6 h-6 bg-green-500 text-white rounded-full flex items-center justify-center shadow-sm z-10">
                                                    <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                                                </div>
                                            @endif
                                            
                                            <div class="flex items-center gap-4">
                                                <div class="w-12 h-12 rounded-xl {{ $material->file_type === 'youtube_video' ? ($isWatched ? 'bg-green-100 text-green-600' : 'bg-red-50 text-red-600') : 'bg-blue-50 text-blue-600' }} flex items-center justify-center shrink-0">
                                                    @if($material->file_type === 'youtube_video')
                                                        <i data-lucide="play-circle" class="w-7 h-7"></i>
                                                    @else
                                                        <i data-lucide="file-text" class="w-7 h-7"></i>
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <h3 class="font-bold text-gray-800 truncate" title="{{ $material->name }}">{{ $material->name }}</h3>
                                                    <div class="flex items-center gap-2">
                                                        <p class="text-xs text-gray-500">{{ $material->file_type === 'youtube_video' ? 'Video Class' : 'Document' }}</p>
                                                        @if($isWatched)
                                                            <span class="text-[10px] font-bold text-green-600 bg-green-100 px-1.5 py-0.5 rounded">WATCHED</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            @if($material->file_type === 'youtube_video')
                                                <a href="{{ route('student.materials.watch', $material) }}" class="mt-4 flex items-center justify-center w-full py-2 {{ $isWatched ? 'bg-green-600 text-white' : 'bg-gray-50 text-gray-700' }} rounded-lg text-sm font-bold group-hover:bg-blue-600 group-hover:text-white transition">
                                                    {{ $isWatched ? 'Watch Again' : 'Watch Now' }}
                                                </a>
                                            @else
                                                <a href="{{ asset('storage/' . $material->file_path) }}" download class="mt-4 flex items-center justify-center w-full py-2 bg-gray-50 text-gray-700 rounded-lg text-sm font-bold group-hover:bg-blue-600 group-hover:text-white transition">
                                                    Download
                                                </a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-center py-6 text-gray-500 italic">No materials added to this playlist yet.</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-amber-50 rounded-2xl border border-amber-200 p-8 text-center">
                <div class="w-16 h-16 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-4 text-amber-600">
                    <i data-lucide="lock" class="w-8 h-8"></i>
                </div>
                <h3 class="text-lg font-bold text-amber-800 mb-1">No Unlocked Playlists</h3>
                <p class="text-amber-700 max-w-md mx-auto">You don't have access to any playlists in this subject yet. Please ensure your subscription is active or that you have been assigned to a group.</p>
            </div>
        @endif

        <!-- General Materials (Unassigned) -->
        @if($availableGeneralMaterials->count() > 0)
            <div>
                <h2 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                    <i data-lucide="file-text" class="w-5 h-5 text-blue-600"></i>
                    General Materials
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($availableGeneralMaterials as $material)
                        @php $isWatched = in_array($material->id, $watchedMaterialIds); @endphp
                        <div class="group relative bg-white rounded-xl border {{ $isWatched ? 'border-green-200 bg-green-50/10' : 'border-gray-200' }} p-4 hover:border-blue-500 hover:shadow-md transition">
                            @if($isWatched)
                                <div class="absolute -top-2 -right-2 w-6 h-6 bg-green-500 text-white rounded-full flex items-center justify-center shadow-sm z-10">
                                    <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                                </div>
                            @endif

                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl {{ $material->file_type === 'youtube_video' ? ($isWatched ? 'bg-green-100 text-green-600' : 'bg-red-50 text-red-600') : 'bg-blue-50 text-blue-600' }} flex items-center justify-center shrink-0">
                                    @if($material->file_type === 'youtube_video')
                                        <i data-lucide="play-circle" class="w-7 h-7"></i>
                                    @else
                                        <i data-lucide="file-text" class="w-7 h-7"></i>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-bold text-gray-800 truncate">{{ $material->name }}</h3>
                                    <div class="flex items-center gap-2">
                                        <p class="text-xs text-gray-500">{{ $material->file_type === 'youtube_video' ? 'Video' : 'File' }}</p>
                                        @if($isWatched)
                                            <span class="text-[10px] font-bold text-green-600 bg-green-100 px-1.5 py-0.5 rounded">WATCHED</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            
                            @if($material->file_type === 'youtube_video')
                                <a href="{{ route('student.materials.watch', $material) }}" class="mt-4 flex items-center justify-center w-full py-2 {{ $isWatched ? 'bg-green-600 text-white' : 'bg-gray-50 text-gray-700' }} rounded-lg text-sm font-bold group-hover:bg-blue-600 group-hover:text-white transition">
                                    {{ $isWatched ? 'Watch Again' : 'Watch Video' }}
                                </a>
                            @else
                                <a href="{{ asset('storage/' . $material->file_path) }}" download class="mt-4 flex items-center justify-center w-full py-2 bg-gray-50 text-gray-700 rounded-lg text-sm font-bold group-hover:bg-blue-600 group-hover:text-white transition">
                                    Download
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Watch Progress Summary Table -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-200 dark:border-slate-700 overflow-hidden shadow-sm mt-12">
            <div class="p-6 border-b border-gray-200 dark:border-slate-700">
                <h2 class="text-xl font-bold app-title">{{ __('My Watch History') }}</h2>
                <p class="text-sm app-muted mt-1">{{ __('A detailed list of your progress in this subject.') }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 dark:bg-slate-700/50 text-gray-500 dark:text-gray-400 text-xs uppercase font-bold tracking-wider">
                        <tr>
                            <th class="px-6 py-4">{{ __('Material Name') }}</th>
                            <th class="px-6 py-4">{{ __('Type') }}</th>
                            <th class="px-6 py-4 text-center">{{ __('Status') }}</th>
                            <th class="px-6 py-4 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-slate-700">
                        @php
                            $allAccessibleMaterials = $availablePlaylists->flatMap(fn($p) => $p->materials)->concat($availableGeneralMaterials);
                        @endphp
                        @forelse($allAccessibleMaterials as $material)
                            @php $isWatched = in_array($material->id, $watchedMaterialIds); @endphp
                            <tr class="{{ $isWatched ? 'bg-green-50/5' : '' }}">
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-800 dark:text-gray-200">{{ $material->name }}</div>
                                    @if($material->playlist)
                                        <div class="text-xs text-gray-400">{{ $material->playlist->name }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    {{ $material->file_type === 'youtube_video' ? 'Video' : 'File' }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    @if($isWatched)
                                        <span class="inline-flex items-center gap-1 px-2 py-1 bg-green-100 text-green-700 text-[10px] font-bold rounded-md">
                                            <i data-lucide="check" class="w-3 h-3"></i>
                                            COMPLETED
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-1 bg-gray-100 text-gray-400 text-[10px] font-bold rounded-md">
                                            PENDING
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right">
                                    @if($material->file_type === 'youtube_video')
                                        <a href="{{ route('student.materials.watch', $material) }}" class="text-sm font-bold text-blue-600 hover:text-blue-800">
                                            {{ $isWatched ? 'Review' : 'Watch' }}
                                        </a>
                                    @else
                                        <a href="{{ asset('storage/' . $material->file_path) }}" download class="text-sm font-bold text-blue-600 hover:text-blue-800">
                                            Download
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-gray-500 italic">
                                    {{ __('No materials found.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════════ --}}
        {{-- QUIZZES SECTION                                                     --}}
        {{-- ═══════════════════════════════════════════════════════════════════ --}}
        <div class="mt-10">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold app-title flex items-center gap-2">
                    <i data-lucide="clipboard-list" class="w-5 h-5 text-blue-600"></i>
                    {{ __('الكويزات') }}
                </h2>
                <a href="{{ route('student.quizzes.list', $subject) }}"
                   class="text-sm font-semibold text-blue-600 hover:text-blue-700">
                    {{ __('عرض الكل') }} →
                </a>
            </div>

            @if($quizzes->isEmpty())
                <p class="text-sm app-muted italic">{{ __('مفيش كويزات متاحة لك في المادة دي.') }}</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($quizzes as $item)
                        @php
                            $quiz    = $item['quiz'];
                            $attempt = $item['attempt'];
                        @endphp
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-5 flex flex-col gap-3 shadow-sm">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold app-title text-base leading-snug">{{ $quiz->title }}</h3>
                                @if($item['can_take'])
                                    <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-100 text-emerald-700 text-[10px] font-bold rounded-full uppercase">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        {{ __('مفتوح') }}
                                    </span>
                                @elseif($item['is_upcoming'])
                                    <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-amber-100 text-amber-700 text-[10px] font-bold rounded-full uppercase">
                                        <i data-lucide="clock" class="w-3 h-3"></i>
                                        {{ __('قادم') }}
                                    </span>
                                @elseif($item['has_taken'])
                                    <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-blue-100 text-blue-700 text-[10px] font-bold rounded-full uppercase">
                                        <i data-lucide="check-circle" class="w-3 h-3"></i>
                                        {{ __('تم') }}
                                    </span>
                                @else
                                    <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 bg-gray-100 text-gray-500 text-[10px] font-bold rounded-full uppercase">
                                        {{ __('انتهى') }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-4 text-xs app-muted">
                                <span class="inline-flex items-center gap-1">
                                    <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                                    {{ $item['timing']->start_time->format('d M H:i') }}
                                </span>
                                @if($attempt && $attempt->score !== null)
                                    <span class="inline-flex items-center gap-1 text-blue-600 font-semibold">
                                        <i data-lucide="award" class="w-3.5 h-3.5"></i>
                                        {{ $attempt->score }} / {{ $quiz->total_score ?? $quiz->questions_count }}
                                    </span>
                                @endif
                            </div>

                            @if($item['can_take'])
                                <form method="POST" action="{{ route('quizzes.start', [$subject, $quiz]) }}">
                                    @csrf
                                    <button type="submit"
                                        class="w-full py-2.5 bg-emerald-600 text-white rounded-xl font-semibold text-sm hover:bg-emerald-700 transition">
                                        {{ __('ابدأ الكويز') }} →
                                    </button>
                                </form>
                            @elseif($attempt)
                                <a href="{{ route('quizzes.result', [$subject, $quiz, $attempt]) }}"
                                   class="block w-full py-2.5 text-center bg-blue-50 dark:bg-blue-500/10 text-blue-700 dark:text-blue-300 rounded-xl font-semibold text-sm hover:bg-blue-100 transition">
                                    {{ __('شوف النتيجة') }}
                                </a>
                            @else
                                <div class="w-full py-2.5 text-center bg-gray-50 dark:bg-slate-700 text-gray-400 rounded-xl text-sm">
                                    {{ $item['is_upcoming'] ? __('لسه ما فتحش') : __('انتهى') }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ═══════════════════════════════════════════════════════════════════ --}}
        {{-- ASSIGNMENTS SECTION                                                 --}}
        {{-- ═══════════════════════════════════════════════════════════════════ --}}
        <div class="mt-10 mb-20">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-bold app-title flex items-center gap-2">
                    <i data-lucide="file-text" class="w-5 h-5 text-indigo-600"></i>
                    {{ __('الواجبات') }}
                </h2>
                <a href="{{ route('student.assignments.index', $subject) }}"
                   class="text-sm font-semibold text-indigo-600 hover:text-indigo-700">
                    {{ __('عرض الكل') }} →
                </a>
            </div>

            @if($assignments->isEmpty())
                <p class="text-sm app-muted italic">{{ __('مفيش واجبات حالياً.') }}</p>
            @else
                <div class="space-y-3">
                    @foreach($assignments as $assignment)
                        @php
                            $submission = $assignment->submissions->first();
                            $now        = now();
                            $isOpen     = $now->between($assignment->start_time, $assignment->due_time);
                            $isLate     = $now->gt($assignment->due_time);
                        @endphp
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-gray-100 dark:border-slate-700 p-4 flex items-center gap-4 shadow-sm">
                            <div class="w-10 h-10 rounded-xl
                                {{ $submission ? 'bg-emerald-100 text-emerald-600' : ($isLate ? 'bg-red-100 text-red-500' : 'bg-amber-100 text-amber-600') }}
                                flex items-center justify-center shrink-0">
                                <i data-lucide="{{ $submission ? 'check-circle' : ($isLate ? 'x-circle' : 'clock') }}" class="w-5 h-5"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-semibold app-title truncate text-sm">{{ $assignment->title }}</p>
                                <p class="text-xs app-muted mt-0.5">
                                    {{ __('الموعد النهائي:') }} {{ $assignment->due_time->format('d M Y H:i') }}
                                    @if($submission && $submission->score !== null)
                                        · <span class="text-blue-600 font-semibold">{{ $submission->score }} / {{ $assignment->total_points }}</span>
                                    @endif
                                </p>
                            </div>
                            <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}"
                               class="shrink-0 px-3 py-1.5 rounded-xl text-xs font-semibold
                                   {{ $submission ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700' : 'bg-indigo-600 text-white hover:bg-indigo-700' }}
                                   transition">
                                {{ $submission ? __('عرض التسليم') : __('سلّم الآن') }}
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

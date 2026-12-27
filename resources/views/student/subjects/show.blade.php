@extends('layouts.app')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $t = fn (string $en, string $ar) => $isAr ? $ar : $en;
    $allAccessibleMaterials = $availablePlaylists->flatMap(fn ($p) => $p->materials)->concat($availableGeneralMaterials);
    $watchedSet = $watchedMaterialSet ?? array_flip($watchedMaterialIds ?? []);
    $accessibleVideos = $allAccessibleMaterials->filter(fn ($m) => $m->isVideo());
    $totalVideosInSubject = $accessibleVideos->count();
    $totalWatchedInSubject = $accessibleVideos->filter(fn ($m) => isset($watchedSet[$m->id]))->count();
    $subjectPercentage = $totalVideosInSubject > 0 ? (int) round(($totalWatchedInSubject / $totalVideosInSubject) * 100) : 0;
    $playlistNameMap = $playlistNamesByMaterialId ?? [];
@endphp
<div class="max-w-6xl mx-auto px-4 py-6 sm:py-8 pb-32">
    {{-- Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-3 mb-2">
                <a href="{{ route('student.dashboard') }}"
                   class="w-10 h-10 shrink-0 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                    <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="w-5 h-5"></i>
                </a>
                <h1 class="text-2xl sm:text-3xl font-extrabold app-title">{{ $subject->name }}</h1>
            </div>
            <p class="app-muted text-sm">{{ $t('Explore educational playlists, lessons, and materials.', 'تصفح قوائم التشغيل والدروس والمواد التعليمية.') }}</p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center sm:gap-3">
                <div class="px-3.5 py-2 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center gap-2.5 shadow-sm">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-emerald-50 dark:bg-emerald-500/15 flex items-center justify-center">
                        <i data-lucide="line-chart" class="w-4 h-4 text-emerald-600 dark:text-emerald-400"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase font-bold app-muted leading-tight">{{ $t('Total Progress', 'نسبة الإنجاز') }}</p>
                        <p class="text-sm font-bold app-title" dir="ltr">{{ $subjectPercentage }}%</p>
                    </div>
                </div>

                <div class="px-3.5 py-2 bg-white dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center gap-2.5 shadow-sm">
                    <div class="w-8 h-8 shrink-0 rounded-full bg-indigo-50 dark:bg-indigo-500/15 flex items-center justify-center">
                        <i data-lucide="calendar-check" class="w-4 h-4 text-indigo-600 dark:text-indigo-400"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="text-[10px] uppercase font-bold app-muted leading-tight">{{ $t('Month Access', 'اشتراك الشهر') }}</p>
                        <p class="text-sm font-bold {{ $paidThisMonth ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500 dark:text-rose-400' }}">
                            {{ $paidThisMonth ? $t('Paid', 'مدفوع') : $t('Payment Required', 'مطلوب الدفع') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:items-center sm:gap-2">
                <a href="{{ route('student.assignments.index', $subject) }}"
                   class="px-4 py-2.5 bg-indigo-600 text-white rounded-xl text-xs sm:text-sm font-bold hover:bg-indigo-700 transition shadow-sm flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i data-lucide="file-text" class="w-4 h-4 shrink-0"></i>
                    <span>{{ $t('Assignments', 'الواجبات والتكليفات') }}</span>
                </a>
                <a href="{{ route('student.quizzes.list', $subject) }}"
                   class="px-4 py-2.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs sm:text-sm font-bold hover:bg-slate-50 dark:hover:bg-slate-700 transition shadow-sm flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i data-lucide="clipboard-list" class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400"></i>
                    <span>{{ $t('My Quizzes', 'كويزاتي') }}</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Playlists Section --}}
    <div class="space-y-8">
        @if($availablePlaylists->count() > 0)
            <div class="grid grid-cols-1 gap-6">
                @foreach($availablePlaylists as $playlist)
                    @php
                        $playlistMaterials = $playlist->materials;
                        $playlistVideos = $playlistMaterials->filter(fn ($m) => $m->isVideo());
                        $watchedInPlaylist = $playlistVideos->filter(fn ($m) => isset($watchedSet[$m->id]))->count();
                        $totalInPlaylist = $playlistVideos->count();
                        $playlistPercentage = $totalInPlaylist > 0 ? (int) round(($watchedInPlaylist / $totalInPlaylist) * 100) : 0;
                    @endphp
                    <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden shadow-sm">
                        <div class="p-5 sm:p-6 bg-slate-50/80 dark:bg-slate-900/40 border-b border-slate-200 dark:border-slate-700">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-xl font-extrabold app-title">{{ $playlist->name }}</h2>
                                        @if($playlist->requires_payment)
                                            <span class="px-2.5 py-0.5 bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold rounded-full">
                                                {{ $t('Unlocked', 'مفتوحة') }}
                                            </span>
                                        @endif
                                    </div>
                                    @if($playlist->description)
                                        <p class="text-sm app-muted mt-1">{{ $playlist->description }}</p>
                                    @endif
                                </div>
                                <div class="shrink-0">
                                    <p class="text-[11px] font-bold app-muted mb-1">{{ $t('Playlist Progress', 'تقدم القائمة') }}</p>
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-36 h-2 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                                            <div class="h-full bg-indigo-600 transition-all duration-500 rounded-full" style="width: {{ $playlistPercentage }}%"></div>
                                        </div>
                                        <span class="text-xs font-extrabold app-title" dir="ltr">{{ $playlistPercentage }}%</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-5">
                            @if($playlist->materials->count() > 0)
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                    @foreach($playlist->materials as $material)
                                        @php $isWatched = isset($watchedSet[$material->id]); @endphp
                                        <div class="group relative bg-white dark:bg-slate-900/40 rounded-xl border {{ $isWatched ? 'border-emerald-200 dark:border-emerald-500/40' : 'border-slate-200 dark:border-slate-700' }} p-4 hover:border-indigo-400 dark:hover:border-indigo-500 hover:shadow-md transition flex flex-col">
                                            @if($isWatched)
                                                <div class="absolute -top-2 -end-2 w-6 h-6 bg-emerald-500 text-white rounded-full flex items-center justify-center shadow-sm z-10">
                                                    <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                                                </div>
                                            @endif

                                            <div class="flex items-center gap-3.5">
                                                <div class="w-12 h-12 rounded-xl {{ $material->isVideo() ? ($isWatched ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400') : 'bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400' }} flex items-center justify-center shrink-0">
                                                    <i data-lucide="{{ $material->isVideo() ? 'play-circle' : 'file-text' }}" class="w-6 h-6"></i>
                                                </div>
                                                <div class="min-w-0">
                                                    <h3 class="font-bold app-title truncate" title="{{ $material->name }}">{{ $material->name }}</h3>
                                                    <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                                        <p class="text-xs app-muted">{{ $material->isVideo() ? $t('Video Lesson', 'درس فيديو') : $t('Document', 'ملف / ملزمة') }}</p>
                                                        @if($isWatched)
                                                            <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-100 dark:bg-emerald-500/20 px-1.5 py-0.5 rounded">{{ $t('WATCHED', 'تمت المشاهدة') }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>

                                            @if($material->isVideo())
                                                <a href="{{ route('student.materials.watch', $material) }}"
                                                   class="mt-4 flex items-center justify-center gap-1.5 w-full py-2.5 {{ $isWatched ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }} rounded-xl text-sm font-bold transition">
                                                    <i data-lucide="play" class="w-4 h-4"></i>
                                                    <span>{{ $isWatched ? $t('Watch Again', 'مشاهدة مرة أخرى') : $t('Watch Now', 'شاهد الآن') }}</span>
                                                </a>
                                            @else
                                                <a href="{{ route('student.materials.download', $material) }}"
                                                   class="mt-4 flex items-center justify-center gap-1.5 w-full py-2.5 bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-100 hover:bg-indigo-600 hover:text-white rounded-xl text-sm font-bold transition">
                                                    <i data-lucide="download" class="w-4 h-4"></i>
                                                    <span>{{ $t('Download', 'تحميل الملف') }}</span>
                                                </a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-center py-8 app-muted text-sm">{{ $t('No materials added to this playlist yet.', 'لم يتم إضافة دروس أو ملفات لهذه القائمة بعد.') }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-amber-50 dark:bg-amber-500/10 rounded-2xl border border-amber-200 dark:border-amber-500/30 p-8 text-center">
                <div class="w-16 h-16 bg-amber-100 dark:bg-amber-500/20 rounded-full flex items-center justify-center mx-auto mb-4 text-amber-600 dark:text-amber-300">
                    <i data-lucide="lock" class="w-8 h-8"></i>
                </div>
                <h3 class="text-lg font-bold text-amber-800 dark:text-amber-200 mb-1">{{ $t('No Unlocked Playlists', 'لا توجد قوائم تشغيل متاحة حالياً') }}</h3>
                <p class="text-amber-700 dark:text-amber-300/90 text-sm max-w-md mx-auto">
                    {{ $t("You don't have access to any playlists in this subject yet. Please ensure your subscription is active or that you have been assigned to a group.", 'لا يوجد لديك صلاحية وصول لقوائم تشغيل في هذه المادة بعد. تأكد من تفعيل اشتراكك أو إضافتك لمجموعة.') }}
                </p>
            </div>
        @endif

        {{-- General Materials (Unassigned) --}}
        @if($availableGeneralMaterials->count() > 0)
            <div>
                <h2 class="text-xl font-extrabold app-title mb-4 flex items-center gap-2">
                    <i data-lucide="folder-open" class="w-5 h-5 text-indigo-600 dark:text-indigo-400"></i>
                    <span>{{ $t('General Materials', 'مواد وملازم عامة') }}</span>
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($availableGeneralMaterials as $material)
                        @php $isWatched = isset($watchedSet[$material->id]); @endphp
                        <div class="group relative bg-white dark:bg-slate-800 rounded-xl border {{ $isWatched ? 'border-emerald-200 dark:border-emerald-500/40' : 'border-slate-200 dark:border-slate-700' }} p-4 hover:border-indigo-400 dark:hover:border-indigo-500 hover:shadow-md transition flex flex-col">
                            @if($isWatched)
                                <div class="absolute -top-2 -end-2 w-6 h-6 bg-emerald-500 text-white rounded-full flex items-center justify-center shadow-sm z-10">
                                    <i data-lucide="check" class="w-3.5 h-3.5 stroke-[3]"></i>
                                </div>
                            @endif

                            <div class="flex items-center gap-3.5">
                                <div class="w-12 h-12 rounded-xl {{ $material->isVideo() ? ($isWatched ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400') : 'bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400' }} flex items-center justify-center shrink-0">
                                    <i data-lucide="{{ $material->isVideo() ? 'play-circle' : 'file-text' }}" class="w-6 h-6"></i>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-bold app-title truncate">{{ $material->name }}</h3>
                                    <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                        <p class="text-xs app-muted">{{ $material->isVideo() ? $t('Video Lesson', 'درس فيديو') : $t('File', 'ملف') }}</p>
                                        @if($isWatched)
                                            <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-100 dark:bg-emerald-500/20 px-1.5 py-0.5 rounded">{{ $t('WATCHED', 'تمت المشاهدة') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @if($material->isVideo())
                                <a href="{{ route('student.materials.watch', $material) }}"
                                   class="mt-4 flex items-center justify-center gap-1.5 w-full py-2.5 {{ $isWatched ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }} rounded-xl text-sm font-bold transition">
                                    <i data-lucide="play" class="w-4 h-4"></i>
                                    <span>{{ $isWatched ? $t('Watch Again', 'مشاهدة مرة أخرى') : $t('Watch Video', 'شاهد الفيديو') }}</span>
                                </a>
                            @else
                                <a href="{{ route('student.materials.download', $material) }}"
                                   class="mt-4 flex items-center justify-center gap-1.5 w-full py-2.5 bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-100 hover:bg-indigo-600 hover:text-white rounded-xl text-sm font-bold transition">
                                    <i data-lucide="download" class="w-4 h-4"></i>
                                    <span>{{ $t('Download', 'تحميل الملف') }}</span>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Watch Progress Summary Table (ZERO N+1 via precomputed $playlistNameMap) --}}
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden shadow-sm mt-10">
            <div class="p-5 sm:p-6 border-b border-slate-200 dark:border-slate-700">
                <h2 class="text-xl font-extrabold app-title">{{ $t('My Watch History', 'سجل المشاهدة والتقدم') }}</h2>
                <p class="text-sm app-muted mt-1">{{ $t('A detailed list of your progress in this subject.', 'قائمة مفصلة بمدى تقدمك في دروس وملازم هذه المادة.') }}</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start">
                    <thead class="bg-slate-50 dark:bg-slate-900/40 text-slate-500 dark:text-slate-400 text-xs font-bold">
                        <tr>
                            <th class="px-6 py-4 text-start">{{ $t('Material Name', 'اسم الدرس / الملف') }}</th>
                            <th class="px-6 py-4 text-start">{{ $t('Type', 'النوع') }}</th>
                            <th class="px-6 py-4 text-center">{{ $t('Status', 'الحالة') }}</th>
                            <th class="px-6 py-4 text-end">{{ $t('Action', 'الإجراء') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                        @forelse($allAccessibleMaterials as $material)
                            @php
                                $isWatched = isset($watchedSet[$material->id]);
                                $pName = $playlistNameMap[$material->id] ?? null;
                            @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/30 transition">
                                <td class="px-6 py-4">
                                    <div class="font-semibold app-title">{{ $material->name }}</div>
                                    @if($pName)
                                        <div class="text-xs app-muted mt-0.5">{{ $pName }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-sm app-muted">
                                    {{ $material->isVideo() ? $t('Video', 'فيديو') : $t('File', 'ملف') }}
                                </td>
                                <td class="px-6 py-4 text-center">
                                    @if($isWatched)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold rounded-full">
                                            <i data-lucide="check" class="w-3 h-3"></i>
                                            {{ $t('COMPLETED', 'مكتمل') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-300 text-[11px] font-bold rounded-full">
                                            {{ $t('PENDING', 'لم يُشاهد') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-end">
                                    @if($material->isVideo())
                                        <a href="{{ route('student.materials.watch', $material) }}" class="text-sm font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                            {{ $isWatched ? $t('Review', 'مراجعة') : $t('Watch', 'مشاهدة') }}
                                        </a>
                                    @else
                                        <a href="{{ route('student.materials.download', $material) }}" class="text-sm font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                            {{ $t('Download', 'تحميل') }}
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center app-muted text-sm">
                                    {{ $t('No materials found.', 'لا توجد دروس أو ملفات متاحة بعد.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- QUIZZES SECTION --}}
        <div class="mt-10">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-extrabold app-title flex items-center gap-2">
                    <i data-lucide="clipboard-list" class="w-5 h-5 text-indigo-600 dark:text-indigo-400"></i>
                    <span>{{ $t('Quizzes', 'الكويزات') }}</span>
                </h2>
                <a href="{{ route('student.quizzes.list', $subject) }}"
                   class="inline-flex items-center gap-1 text-sm font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                    <span>{{ $t('View All', 'عرض الكل') }}</span>
                    <i data-lucide="{{ $isAr ? 'arrow-left' : 'arrow-right' }}" class="w-4 h-4"></i>
                </a>
            </div>

            @if($quizzes->isEmpty())
                <p class="text-sm app-muted">{{ $t('No quizzes available for you in this subject.', 'مفيش كويزات متاحة لك في المادة دي.') }}</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($quizzes as $item)
                        @php
                            $quiz         = $item['quiz'];
                            $attempt      = $item['attempt'];
                            $isAbsent     = (bool) ($item['is_absent'] ?? ($attempt && $attempt->status === 'absent'));
                            $isInProgress = (bool) ($item['is_in_progress'] ?? ($attempt && ! $attempt->is_completed && ! $isAbsent));
                            $isCompleted  = (bool) ($item['is_completed'] ?? ($attempt && $attempt->is_completed && ! $isAbsent));
                            $hasMaxScore  = $quiz->total_score !== null && (float) $quiz->total_score > 0;
                        @endphp
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-5 flex flex-col gap-3 shadow-sm">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold app-title text-base leading-snug">{{ $quiz->title }}</h3>
                                @if($item['can_take'])
                                    <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold rounded-full">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        {{ $isInProgress ? $t('In Progress', 'قيد الحل') : $t('Open', 'مفتوح') }}
                                    </span>
                                @elseif($isAbsent)
                                    <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 bg-rose-100 dark:bg-rose-500/20 text-rose-700 dark:text-rose-300 text-[11px] font-bold rounded-full">
                                        {{ $t('Absent', 'غائب') }}
                                    </span>
                                @elseif($isCompleted)
                                    <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 bg-indigo-100 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold rounded-full">
                                        <i data-lucide="check-circle" class="w-3 h-3"></i>
                                        {{ $t('Completed', 'تم') }}
                                    </span>
                                @elseif($isInProgress)
                                    <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 text-[11px] font-bold rounded-full">
                                        {{ $t('Incomplete', 'غير مكتمل') }}
                                    </span>
                                @elseif($item['is_upcoming'])
                                    <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300 text-[11px] font-bold rounded-full">
                                        <i data-lucide="clock" class="w-3 h-3"></i>
                                        {{ $t('Upcoming', 'قادم') }}
                                    </span>
                                @else
                                    <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 text-[11px] font-bold rounded-full">
                                        {{ $t('Ended', 'انتهى') }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-4 text-xs app-muted">
                                @if($item['timing']?->start_time)
                                    <span class="inline-flex items-center gap-1">
                                        <i data-lucide="calendar" class="w-3.5 h-3.5"></i>
                                        <span dir="ltr">{{ $item['timing']->start_time->format('d M H:i') }}</span>
                                    </span>
                                @endif
                                @if($isCompleted && $attempt->score !== null)
                                    <span class="inline-flex items-center gap-1 text-indigo-600 dark:text-indigo-400 font-bold" dir="ltr">
                                        <i data-lucide="award" class="w-3.5 h-3.5"></i>
                                        @if($hasMaxScore)
                                            {{ number_format((float) $attempt->score, 1) }} / {{ number_format((float) $quiz->total_score, 1) }}
                                        @else
                                            {{ number_format((float) $attempt->score, 1) }}
                                        @endif
                                    </span>
                                @endif
                            </div>

                            @if($item['can_take'])
                                <form method="POST" action="{{ route('quizzes.start', [$subject, $quiz]) }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full py-2.5 bg-indigo-600 text-white rounded-xl font-bold text-sm hover:bg-indigo-700 transition inline-flex items-center justify-center gap-1.5">
                                        <span>{{ $isInProgress ? $t('Resume Quiz', 'استكمال الكويز') : $t('Start Quiz', 'ابدأ الكويز') }}</span>
                                        <i data-lucide="{{ $isAr ? 'arrow-left' : 'arrow-right' }}" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            @elseif($isCompleted)
                                <a href="{{ route('quizzes.result', [$subject, $quiz, $attempt]) }}?from=subject"
                                   class="block w-full py-2.5 text-center bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 rounded-xl font-bold text-sm hover:bg-indigo-100 dark:hover:bg-indigo-500/25 transition">
                                    {{ $t('View Result', 'عرض النتيجة') }}
                                </a>
                            @else
                                <div class="w-full py-2.5 text-center bg-slate-100 dark:bg-slate-700/70 text-slate-500 dark:text-slate-300 rounded-xl text-sm font-medium">
                                    {{ $isAbsent ? $t('Absent', 'لم تحضر الاختبار') : ($isInProgress ? $t('Incomplete', 'محاولة غير مكتملة') : ($item['is_upcoming'] ? $t('Not started yet', 'لم يبدأ بعد') : $t('Ended', 'انتهى'))) }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ASSIGNMENTS SECTION --}}
        <div class="mt-10 mb-16">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-xl font-extrabold app-title flex items-center gap-2">
                    <i data-lucide="file-text" class="w-5 h-5 text-indigo-600 dark:text-indigo-400"></i>
                    <span>{{ $t('Assignments', 'الواجبات') }}</span>
                </h2>
                <a href="{{ route('student.assignments.index', $subject) }}"
                   class="inline-flex items-center gap-1 text-sm font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                    <span>{{ $t('View All', 'عرض الكل') }}</span>
                    <i data-lucide="{{ $isAr ? 'arrow-left' : 'arrow-right' }}" class="w-4 h-4"></i>
                </a>
            </div>

            @if($assignments->isEmpty())
                <p class="text-sm app-muted">{{ $t('No assignments available right now.', 'مفيش واجبات حالياً.') }}</p>
            @else
                <div class="space-y-3">
                    @foreach($assignments as $assignment)
                        @php
                            $submission   = $assignment->submissions->first();
                            $isMissedSub  = $submission && $submission->status === 'missed';
                            $hasSubmitted = $submission && ! $isMissedSub;
                            $now          = now();
                            $hasWindow    = $assignment->start_time && $assignment->due_time;
                            $isOpen       = $hasWindow && $now->between($assignment->start_time, $assignment->due_time);
                            $isLate       = $isMissedSub || ($assignment->due_time && $now->gt($assignment->due_time));
                            $isUpcoming   = ! $isMissedSub && $assignment->start_time && $now->lt($assignment->start_time);
                        @endphp
                        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 p-4 flex items-center gap-4 shadow-sm">
                            <div class="w-10 h-10 rounded-xl
                                {{ $hasSubmitted ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-300' : ($isLate ? 'bg-rose-100 dark:bg-rose-500/20 text-rose-500 dark:text-rose-300' : 'bg-amber-100 dark:bg-amber-500/20 text-amber-600 dark:text-amber-300') }}
                                flex items-center justify-center shrink-0">
                                <i data-lucide="{{ $hasSubmitted ? 'check-circle' : ($isLate ? 'x-circle' : 'clock') }}" class="w-5 h-5"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-bold app-title truncate text-sm">{{ $assignment->title }}</p>
                                <p class="text-xs app-muted mt-0.5">
                                    @if($assignment->due_time)
                                        {{ $t('Due:', 'الموعد النهائي:') }} <span dir="ltr">{{ $assignment->due_time->format('d M Y H:i') }}</span>
                                    @endif
                                    @if($hasSubmitted && $submission->score !== null)
                                        · <span class="text-indigo-600 dark:text-indigo-400 font-bold" dir="ltr">{{ number_format((float) $submission->score, 1) }} / {{ number_format((float) $assignment->total_points, 1) }}</span>
                                    @endif
                                </p>
                            </div>
                            <a href="{{ route('student.assignments.show', [$subject, $assignment]) }}?from=subject"
                               class="shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold transition
                                   {{ $hasSubmitted
                                       ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300'
                                       : ($isLate
                                           ? 'bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300'
                                           : ($isUpcoming
                                               ? 'bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300'
                                               : 'bg-indigo-600 text-white hover:bg-indigo-700')) }}">
                                @if($hasSubmitted)
                                    {{ $t('View Submission', 'عرض التسليم') }}
                                @elseif($isMissedSub)
                                    {{ $t('Missed', 'فات الموعد') }}
                                @elseif($isLate)
                                    {{ $t('Deadline Passed', 'انتهى الموعد') }}
                                @elseif($isUpcoming)
                                    {{ $t('View Details', 'عرض التفاصيل') }}
                                @else
                                    {{ $t('Submit Now', 'سلّم الآن') }}
                                @endif
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

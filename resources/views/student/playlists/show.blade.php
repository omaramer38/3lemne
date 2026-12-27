@extends('layouts.public-quiz')

@section('portal_label', app()->getLocale() === 'ar' ? 'بوابة الدروس' : __('Video Portal'))
@section('page_title', $playlist->name)

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $watchedSet = $watchedMaterialSet ?? array_flip($watchedMaterialIds ?? []);
    $videoCount = $playlist->materials->filter(fn ($m) => $m->isVideo())->count();
    $fileCount = $playlist->materials->count() - $videoCount;
@endphp
<div class="space-y-6 sm:space-y-8 pb-16">
    <!-- Top Back Navigation -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        @if (empty($isPublicAccess))
            <a href="{{ route('student.subjects.show', $playlist->subject_id) }}"
                class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition hover:border-indigo-300 hover:text-indigo-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:hover:border-indigo-400/50 dark:hover:bg-white/10 dark:hover:text-white">
                <i data-lucide="arrow-right" class="h-4 w-4 ltr:rotate-180"></i>
                <span>{{ $isAr ? 'العودة للمادة' : __('Back to Subject') }}</span>
            </a>
            <a href="{{ route('student.dashboard') }}"
                class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 shadow-sm transition hover:bg-slate-50 hover:text-indigo-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white">
                <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                <span>{{ $isAr ? 'لوحة الطالب' : __('Student Dashboard') }}</span>
            </a>
        @else
            <button type="button" onclick="window.history.length > 1 ? window.history.back() : window.location.href='{{ route('student.login') }}'"
                class="inline-flex items-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-indigo-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:hover:bg-white/10 dark:hover:text-white">
                <i data-lucide="arrow-right" class="h-4 w-4 ltr:rotate-180"></i>
                <span>{{ $isAr ? 'رجوع' : __('Back') }}</span>
            </button>
        @endif
    </div>

    <!-- Playlist Header -->
    <div class="rounded-2xl sm:rounded-[2rem] border border-slate-200 bg-white p-5 sm:p-8 shadow-xl dark:border-white/10 dark:bg-white/5 dark:shadow-2xl dark:backdrop-blur">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex items-start gap-4 sm:gap-5 min-w-0">
                <div class="flex h-14 w-14 sm:h-16 sm:w-16 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg">
                    <i data-lucide="list-video" class="h-7 w-7 sm:h-8 sm:w-8"></i>
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-black text-emerald-700 dark:text-emerald-400">
                        <i data-lucide="shield-check" class="h-3.5 w-3.5 shrink-0"></i>
                        <span>{{ $isAr ? 'تم التحقق من الصلاحية' : __('Access Verified') }}</span>
                        <span>•</span>
                        <span class="truncate">{{ $student->full_name }}</span>
                    </div>
                    <h1 class="mt-2 text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 dark:text-white break-words">{{ $playlist->name }}</h1>
                    <p class="mt-1.5 text-sm sm:text-base text-slate-500 dark:text-slate-300 font-medium">{{ $playlist->subject?->name }}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 sm:px-5 py-3 text-center dark:border-white/10 dark:bg-slate-900/50">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400">{{ $isAr ? 'الفيديوهات' : __('Videos') }}</p>
                    <p class="mt-1 text-xl font-black text-slate-900 dark:text-white">{{ $videoCount }}</p>
                </div>
                @if($fileCount > 0)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 sm:px-5 py-3 text-center dark:border-white/10 dark:bg-slate-900/50">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400">{{ $isAr ? 'الملفات' : __('Files') }}</p>
                        <p class="mt-1 text-xl font-black text-slate-900 dark:text-white">{{ $fileCount }}</p>
                    </div>
                @endif
                <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 sm:px-5 py-3 text-center dark:border-white/10 dark:bg-slate-900/50">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400">{{ $isAr ? 'الهاتف' : __('Phone') }}</p>
                    <p class="mt-1 text-sm font-black text-slate-800 dark:text-slate-200" dir="ltr">{{ $student->phone }}</p>
                </div>
            </div>
        </div>

        @if($playlist->description)
            <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5 text-sm sm:text-base text-slate-600 leading-relaxed dark:border-white/5 dark:bg-slate-950/40 dark:text-slate-300">
                {{ $playlist->description }}
            </div>
        @endif
    </div>

    <!-- Materials Grid -->
    <div class="grid gap-4 sm:gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($playlist->materials as $material)
            @php $isWatched = $material->isVideo() && isset($watchedSet[$material->id]); @endphp
            <div class="group relative flex flex-col overflow-hidden rounded-2xl sm:rounded-[2rem] border {{ $isWatched ? 'border-emerald-300 bg-emerald-50/70 dark:border-emerald-500/30 dark:bg-emerald-500/5' : 'border-slate-200 bg-white dark:border-white/10 dark:bg-white/5' }} p-5 sm:p-6 shadow-sm transition-all duration-300 hover:border-emerald-500/50 hover:shadow-xl">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex h-12 w-12 sm:h-14 sm:w-14 shrink-0 items-center justify-center rounded-2xl {{ $material->isVideo() ? ($isWatched ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400' : 'bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-400') : 'bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-400' }}">
                        <i data-lucide="{{ $material->isVideo() ? 'play' : 'file-text' }}" class="h-6 w-6 sm:h-7 sm:w-7"></i>
                    </div>
                    <div class="flex flex-col items-end gap-1.5">
                        @if($material->isVideo())
                            <div class="flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-black text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 {{ $isWatched ? '' : 'animate-pulse' }}"></span>
                                {{ $material->isBunnyVideo() ? ($isAr ? 'فيديو محمي' : __('Protected')) : ($isAr ? 'فيديو' : __('Video')) }}
                            </div>
                        @else
                            <div class="rounded-full bg-sky-100 px-2.5 py-1 text-[10px] font-black text-sky-700 dark:bg-sky-500/20 dark:text-sky-300">
                                {{ $isAr ? 'ملف / ملزمة' : __('File') }}
                            </div>
                        @endif
                        @if($isWatched)
                            <div class="flex items-center gap-1 rounded-full bg-emerald-600 px-2.5 py-1 text-[10px] font-black text-white shadow-sm">
                                <i data-lucide="check-circle-2" class="h-3 w-3"></i>
                                {{ $isAr ? 'تمت المشاهدة' : __('Watched') }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="mt-5">
                    <h3 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors break-words">{{ $material->name }}</h3>
                    <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400 line-clamp-2">
                        @if($isWatched)
                            {{ $isAr ? 'لقد شاهدت هذا الدرس بالفعل.' : __('You have already watched this lesson.') }}
                        @else
                            {{ $material->isVideo() ? ($isAr ? 'شاهد وتابع شرح الدرس.' : __('Watch and follow the lesson.')) : ($isAr ? 'تحميل ملفات ومرفقات الدرس.' : __('Download lesson attachments.')) }}
                        @endif
                    </p>
                </div>

                <div class="mt-auto pt-6">
                    @if($material->isVideo())
                        <a href="{{ route('student.materials.watch', $material) }}" class="flex w-full items-center justify-center gap-2 rounded-2xl {{ $isWatched ? 'bg-emerald-600 text-white hover:bg-emerald-500' : 'bg-indigo-600 text-white hover:bg-indigo-700 dark:bg-white dark:text-slate-900 dark:hover:bg-emerald-400' }} px-5 py-3.5 text-sm font-black transition-all active:scale-95">
                            <i data-lucide="{{ $isWatched ? 'refresh-cw' : 'play-circle' }}" class="h-5 w-5"></i>
                            {{ $isWatched ? ($isAr ? 'مشاهدة مرة أخرى' : __('Watch Again')) : ($isAr ? 'مشاهدة الآن' : __('Watch Now')) }}
                        </a>
                    @else
                        <a href="{{ route('student.materials.download', $material) }}" class="flex w-full items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-slate-100 px-5 py-3.5 text-sm font-black text-slate-800 transition-all hover:bg-indigo-600 hover:text-white dark:border-transparent dark:bg-white/10 dark:text-white dark:hover:bg-white/20">
                            <i data-lucide="download" class="h-5 w-5"></i>
                            {{ $isAr ? 'تحميل الملف' : __('Download') }}
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center">
                <div class="mx-auto h-20 w-20 flex items-center justify-center rounded-3xl bg-slate-100 text-slate-400 dark:bg-white/5 dark:text-slate-500">
                    <i data-lucide="video-off" class="h-10 w-10"></i>
                </div>
                <h3 class="mt-6 text-xl font-bold text-slate-900 dark:text-white">{{ $isAr ? 'لا توجد دروس بعد' : __('No videos yet') }}</h3>
                <p class="mt-2 text-slate-500 dark:text-slate-400">{{ $isAr ? 'تحقق مرة أخرى لاحقاً لمشاهدة المحتوى الجديد.' : __('Check back later for new content.') }}</p>
            </div>
        @endforelse
    </div>
</div>
@endsection

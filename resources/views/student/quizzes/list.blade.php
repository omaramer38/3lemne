@extends('layouts.app')

@section('content')
@php
    $t = fn (string $en, string $ar) => app()->getLocale() === 'ar' ? $ar : $en;
@endphp
    <div class="space-y-8">
        {{-- Header --}}
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('student.subjects.show', $subject) }}"
                   class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <i data-lucide="{{ app()->getLocale() === 'ar' ? 'arrow-right' : 'arrow-left' }}" class="h-5 w-5"></i>
                </a>
                <div>
                    <h1 class="app-title text-2xl font-black sm:text-3xl">{{ $subject->name }} — {{ $t('Quizzes', 'الكويزات') }}</h1>
                    <p class="app-muted mt-1 text-sm">{{ $t('Available, upcoming, and completed quizzes for this subject', 'الكويزات المتاحة والقادمة والمكتملة لهذه المادة') }}</p>
                </div>
            </div>
        </div>

        {{-- Quiz Cards --}}
        @if ($quizzes->count() > 0)
            <div class="space-y-5">
                @php
                    $upcomingCount = collect($quizzes)->filter(fn($q) => $q['is_upcoming'])->count();
                    $availableCount = collect($quizzes)->filter(fn($q) => $q['can_take'])->count();
                    $completedCount = collect($quizzes)->filter(fn($q) => $q['has_taken'])->count();
                @endphp

                {{-- Summary --}}
                <div class="grid grid-cols-3 gap-3 sm:gap-4">
                    <div class="rounded-2xl border border-blue-200 bg-blue-50/80 p-4 text-center dark:border-blue-500/20 dark:bg-blue-500/10">
                        <p class="text-xs font-bold text-slate-600 dark:text-slate-300 sm:text-sm">{{ $t('Available Now', 'متاح الآن') }}</p>
                        <p class="mt-1 text-2xl font-black text-blue-600 dark:text-blue-400">{{ $availableCount }}</p>
                    </div>
                    <div class="rounded-2xl border border-amber-200 bg-amber-50/80 p-4 text-center dark:border-amber-500/20 dark:bg-amber-500/10">
                        <p class="text-xs font-bold text-slate-600 dark:text-slate-300 sm:text-sm">{{ $t('Upcoming', 'قادم') }}</p>
                        <p class="mt-1 text-2xl font-black text-amber-600 dark:text-amber-400">{{ $upcomingCount }}</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 text-center dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <p class="text-xs font-bold text-slate-600 dark:text-slate-300 sm:text-sm">{{ $t('Completed', 'مكتمل') }}</p>
                        <p class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ $completedCount }}</p>
                    </div>
                </div>

                {{-- Available Quizzes --}}
                @php $hasAvailable = false; @endphp
                @foreach ($quizzes as $item)
                    @if ($item['can_take'])
                        @php $hasAvailable = true; @endphp
                        <div class="surface-card rounded-2xl border border-emerald-200 p-5 transition hover:shadow-md dark:border-emerald-500/25 sm:p-6">
                            <div class="mb-4 flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="app-title text-lg font-black sm:text-xl">{{ $item['quiz']->title }}</h2>
                                    @if ($item['quiz']->description)
                                        <p class="app-muted mt-1 text-sm">{{ $item['quiz']->description }}</p>
                                    @endif
                                </div>
                                <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                                    {{ $t('AVAILABLE', 'متاح الآن') }}
                                </span>
                            </div>

                            <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Questions', 'عدد الأسئلة') }}</p>
                                    <p class="app-title mt-0.5 font-bold">{{ $item['quiz']->questions_count }}</p>
                                </div>
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Duration', 'المدة') }}</p>
                                    <p class="app-title mt-0.5 font-bold">{{ $item['quiz']->duration_minutes }} {{ $t('min', 'دقيقة') }}</p>
                                </div>
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Ends At', 'ينتهي الساعة') }}</p>
                                    <p class="app-title mt-0.5 font-bold" dir="ltr">{{ $item['timing']->end_time->format('H:i') }}</p>
                                </div>
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Time Left', 'الوقت المتبقي') }}</p>
                                    <p class="app-title mt-0.5 font-bold">{{ $item['timing']->end_time->diffInMinutes(now()) }} {{ $t('min', 'دقيقة') }}</p>
                                </div>
                            </div>

                            <form action="{{ route('quizzes.start', [$subject, $item['quiz']]) }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
                                    {{ $t('Start Quiz', 'ابدأ الكويز الآن') }}
                                </button>
                            </form>
                        </div>
                    @endif
                @endforeach

                @if (!$hasAvailable)
                    <div class="surface-card-muted rounded-2xl border border-slate-200 p-6 text-center dark:border-slate-700">
                        <p class="app-muted text-sm font-semibold">{{ $t('No quizzes available right now', 'لا توجد كويزات متاحة حاليًا') }}</p>
                    </div>
                @endif

                {{-- Upcoming Quizzes --}}
                @foreach ($quizzes as $item)
                    @if ($item['is_upcoming'])
                        <div class="surface-card rounded-2xl border border-amber-200 p-5 dark:border-amber-500/25 sm:p-6">
                            <div class="mb-4 flex items-start justify-between gap-3">
                                <div>
                                    <h2 class="app-title text-lg font-black sm:text-xl">{{ $item['quiz']->title }}</h2>
                                    @if ($item['quiz']->description)
                                        <p class="app-muted mt-1 text-sm">{{ $item['quiz']->description }}</p>
                                    @endif
                                </div>
                                <span class="shrink-0 rounded-full bg-amber-100 px-3 py-1 text-xs font-black text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                                    {{ $t('UPCOMING', 'قادم') }}
                                </span>
                            </div>

                            <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Questions', 'عدد الأسئلة') }}</p>
                                    <p class="app-title mt-0.5 font-bold">{{ $item['quiz']->questions_count }}</p>
                                </div>
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Duration', 'المدة') }}</p>
                                    <p class="app-title mt-0.5 font-bold">{{ $item['quiz']->duration_minutes }} {{ $t('min', 'دقيقة') }}</p>
                                </div>
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Starts At', 'يبدأ في') }}</p>
                                    <p class="app-title mt-0.5 font-bold" dir="ltr">{{ $item['timing']->start_time->format('d/m H:i') }}</p>
                                </div>
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Starts In', 'يبدأ خلال') }}</p>
                                    <p class="app-title mt-0.5 font-bold">{{ $item['timing']->start_time->diffInHours(now()) }} {{ $t('h', 'ساعة') }}</p>
                                </div>
                            </div>

                            <button disabled
                                class="w-full cursor-not-allowed rounded-xl bg-slate-200 px-4 py-2.5 text-sm font-bold text-slate-500 dark:bg-slate-700 dark:text-slate-400">
                                {{ $t('Coming Soon', 'قريبًا') }}
                            </button>
                        </div>
                    @endif
                @endforeach

                {{-- Completed Quizzes --}}
                @foreach ($quizzes as $item)
                    @if ($item['has_taken'])
                        <div class="surface-card rounded-2xl border border-slate-200 p-5 dark:border-slate-700 sm:p-6">
                            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="app-title text-lg font-black sm:text-xl">{{ $item['quiz']->title }}</h2>
                                    @if ($item['quiz']->description)
                                        <p class="app-muted mt-1 text-sm">{{ $item['quiz']->description }}</p>
                                    @endif
                                </div>
                                <div class="text-end">
                                    <span class="mb-1.5 inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                                        {{ $t('COMPLETED', 'مكتمل') }}
                                    </span>
                                    <p class="text-xl font-black text-emerald-600 dark:text-emerald-400 sm:text-2xl" dir="ltr">
                                        {{ number_format($item['attempt']->score, 1) }} / {{ number_format($item['quiz']->total_score, 1) }}
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 items-center gap-4 sm:grid-cols-4">
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Questions', 'عدد الأسئلة') }}</p>
                                    <p class="app-title mt-0.5 font-bold">{{ $item['quiz']->questions_count }}</p>
                                </div>
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Submitted At', 'تم التسليم في') }}</p>
                                    <p class="app-title mt-0.5 font-bold" dir="ltr">{{ $item['attempt']->submitted_at->format('d/m H:i') }}</p>
                                </div>
                                <div>
                                    <p class="app-muted text-xs font-semibold">{{ $t('Correct Answers', 'الإجابات الصحيحة') }}</p>
                                    <p class="app-title mt-0.5 font-bold" dir="ltr">
                                        {{ $item['attempt']->getCorrectAnswersCount() }}/{{ $item['quiz']->questions_count }}
                                    </p>
                                </div>
                                <div class="text-end">
                                    <a href="{{ route('quizzes.result', [$subject, $item['quiz'], $item['attempt']]) }}"
                                       class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-50 px-4 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300">
                                        <span>{{ $t('View Result', 'عرض النتيجة') }}</span>
                                        <i data-lucide="{{ app()->getLocale() === 'ar' ? 'arrow-left' : 'arrow-right' }}" class="h-3.5 w-3.5"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        @else
            <div class="surface-card rounded-2xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700">
                <p class="app-muted text-base font-semibold">{{ $t('No quizzes available for this subject yet.', 'لا توجد كويزات متاحة لهذه المادة حتى الآن.') }}</p>
            </div>
        @endif
    </div>
@endsection

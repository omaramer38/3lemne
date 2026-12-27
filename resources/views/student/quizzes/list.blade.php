@extends('layouts.app')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $t = fn (string $en, string $ar) => $isAr ? $ar : $en;
    $now = now();
    $availableQuizzes = $quizzes->filter(fn ($q) => ! empty($q['can_take']))->values();
    $upcomingQuizzes = $quizzes->filter(fn ($q) => ! empty($q['is_upcoming']) && empty($q['can_take']))->values();
    $completedQuizzes = $quizzes->filter(fn ($q) => ! empty($q['is_completed']))->values();
    $missedOrAbsentQuizzes = $quizzes->filter(fn ($q) => empty($q['can_take']) && empty($q['is_upcoming']) && empty($q['is_completed']))->values();
@endphp
    <div class="space-y-6 sm:space-y-8 pb-20">
        {{-- Header --}}
        <div class="flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('student.subjects.show', $subject) }}"
                   class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-600 shadow-sm transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <i data-lucide="{{ $isAr ? 'arrow-right' : 'arrow-left' }}" class="h-5 w-5"></i>
                </a>
                <div class="min-w-0">
                    <h1 class="app-title text-2xl font-black sm:text-3xl truncate">{{ $subject->name }} — {{ $t('Quizzes', 'الكويزات') }}</h1>
                    <p class="app-muted mt-1 text-sm">{{ $t('Available, upcoming, and completed quizzes for this subject', 'الكويزات المتاحة والقادمة والمكتملة لهذه المادة') }}</p>
                </div>
            </div>
        </div>

        @if ($quizzes->isNotEmpty())
            <div class="space-y-5">
                {{-- Summary --}}
                <div class="grid grid-cols-3 gap-3 sm:gap-4">
                    <div class="rounded-2xl border border-blue-200 bg-blue-50/80 p-4 text-center dark:border-blue-500/20 dark:bg-blue-500/10">
                        <p class="text-xs font-bold text-slate-600 dark:text-slate-300 sm:text-sm">{{ $t('Available Now', 'متاح الآن') }}</p>
                        <p class="mt-1 text-2xl font-black text-blue-600 dark:text-blue-400">{{ $availableQuizzes->count() }}</p>
                    </div>
                    <div class="rounded-2xl border border-amber-200 bg-amber-50/80 p-4 text-center dark:border-amber-500/20 dark:bg-amber-500/10">
                        <p class="text-xs font-bold text-slate-600 dark:text-slate-300 sm:text-sm">{{ $t('Upcoming', 'قادم') }}</p>
                        <p class="mt-1 text-2xl font-black text-amber-600 dark:text-amber-400">{{ $upcomingQuizzes->count() }}</p>
                    </div>
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 text-center dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <p class="text-xs font-bold text-slate-600 dark:text-slate-300 sm:text-sm">{{ $t('Completed', 'مكتمل') }}</p>
                        <p class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400">{{ $completedQuizzes->count() }}</p>
                    </div>
                </div>

                {{-- Available / In-Progress Quizzes --}}
                @forelse ($availableQuizzes as $item)
                    @php
                        $isInProgress = ! empty($item['is_in_progress']);
                        $minsLeft = $item['timing']?->end_time ? (int) max(0, $now->diffInMinutes($item['timing']->end_time, false)) : 0;
                    @endphp
                    <div class="surface-card rounded-2xl border border-emerald-200 p-5 transition hover:shadow-md dark:border-emerald-500/25 sm:p-6">
                        <div class="mb-4 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="app-title text-lg font-black sm:text-xl break-words">{{ $item['quiz']->title }}</h2>
                                @if ($item['quiz']->description)
                                    <p class="app-muted mt-1 text-sm">{{ $item['quiz']->description }}</p>
                                @endif
                            </div>
                            <span class="shrink-0 rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                                {{ $isInProgress ? $t('IN PROGRESS', 'قيد الحل') : $t('AVAILABLE', 'متاح الآن') }}
                            </span>
                        </div>

                        <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Questions', 'عدد الأسئلة') }}</p>
                                <p class="app-title mt-0.5 font-bold">{{ $item['quiz']->questions_count }}</p>
                            </div>
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Duration', 'المدة') }}</p>
                                <p class="app-title mt-0.5 font-bold">{{ $item['quiz']->duration_minutes }} {{ $t('min', 'دقيقة') }}</p>
                            </div>
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Ends At', 'ينتهي الساعة') }}</p>
                                <p class="app-title mt-0.5 font-bold">
                                    <span dir="ltr" class="inline-block">{{ $item['timing']?->end_time?->format('h:i A') ?? '—' }}</span>
                                </p>
                            </div>
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Time Left', 'الوقت المتبقي') }}</p>
                                <p class="app-title mt-0.5 font-bold">{{ $minsLeft }} {{ $t('min', 'دقيقة') }}</p>
                            </div>
                        </div>

                        <form action="{{ route('quizzes.start', [$subject, $item['quiz']]) }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="w-full rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-emerald-700">
                                {{ $isInProgress ? $t('Resume Quiz', 'استكمال الكويز') : $t('Start Quiz', 'ابدأ الكويز الآن') }}
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="surface-card-muted rounded-2xl border border-slate-200 p-6 text-center dark:border-slate-700">
                        <p class="app-muted text-sm font-semibold">{{ $t('No quizzes available right now', 'لا توجد كويزات متاحة حاليًا') }}</p>
                    </div>
                @endforelse

                {{-- Upcoming Quizzes --}}
                @foreach ($upcomingQuizzes as $item)
                    @php
                        $minsUntilStart = $item['timing']?->start_time ? (int) max(0, $now->diffInMinutes($item['timing']->start_time, false)) : 0;
                        $hoursUntilStart = intdiv($minsUntilStart, 60);
                    @endphp
                    <div class="surface-card rounded-2xl border border-amber-200 p-5 dark:border-amber-500/25 sm:p-6">
                        <div class="mb-4 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="app-title text-lg font-black sm:text-xl break-words">{{ $item['quiz']->title }}</h2>
                                @if ($item['quiz']->description)
                                    <p class="app-muted mt-1 text-sm">{{ $item['quiz']->description }}</p>
                                @endif
                            </div>
                            <span class="shrink-0 rounded-full bg-amber-100 px-3 py-1 text-xs font-black text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">
                                {{ $t('UPCOMING', 'قادم') }}
                            </span>
                        </div>

                        <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Questions', 'عدد الأسئلة') }}</p>
                                <p class="app-title mt-0.5 font-bold">{{ $item['quiz']->questions_count }}</p>
                            </div>
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Duration', 'المدة') }}</p>
                                <p class="app-title mt-0.5 font-bold">{{ $item['quiz']->duration_minutes }} {{ $t('min', 'دقيقة') }}</p>
                            </div>
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Starts At', 'يبدأ في') }}</p>
                                <p class="app-title mt-0.5 font-bold">
                                    <span dir="ltr" class="inline-block">{{ $item['timing']?->start_time?->format('d/m h:i A') ?? '—' }}</span>
                                </p>
                            </div>
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Starts In', 'يبدأ خلال') }}</p>
                                <p class="app-title mt-0.5 font-bold">
                                    @if ($hoursUntilStart >= 1)
                                        {{ $hoursUntilStart }} {{ $t('h', 'ساعة') }}
                                    @else
                                        {{ $minsUntilStart }} {{ $t('min', 'دقيقة') }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <button disabled
                            class="w-full cursor-not-allowed rounded-xl bg-slate-200 px-4 py-2.5 text-sm font-bold text-slate-500 dark:bg-slate-700 dark:text-slate-400">
                            {{ $t('Coming Soon', 'قريبًا') }}
                        </button>
                    </div>
                @endforeach

                {{-- Completed Quizzes --}}
                @foreach ($completedQuizzes as $item)
                    @php
                        $canReveal = ! empty($item['can_reveal_answers']);
                        $totalScore = (float) ($item['quiz']->total_score ?? 0);
                        $attemptScore = (float) ($item['attempt']->score ?? 0);
                    @endphp
                    <div class="surface-card rounded-2xl border border-slate-200 p-5 dark:border-slate-700 sm:p-6">
                        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="app-title text-lg font-black sm:text-xl break-words">{{ $item['quiz']->title }}</h2>
                                @if ($item['quiz']->description)
                                    <p class="app-muted mt-1 text-sm">{{ $item['quiz']->description }}</p>
                                @endif
                            </div>
                            <div class="text-end shrink-0">
                                <span class="mb-1.5 inline-block rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                                    {{ $t('COMPLETED', 'مكتمل') }}
                                </span>
                                @if ($canReveal)
                                    <p class="text-xl font-black text-emerald-600 dark:text-emerald-400 sm:text-2xl">
                                        <span dir="ltr" class="inline-block">{{ number_format($attemptScore, 1) }} / {{ number_format($totalScore, 1) }}</span>
                                    </p>
                                @else
                                    <p class="text-xs font-bold app-muted">
                                        {{ $t('Score hidden until quiz ends', 'الدرجة مخفية حتى نهاية الامتحان') }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 items-center gap-4 sm:grid-cols-4">
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Questions', 'عدد الأسئلة') }}</p>
                                <p class="app-title mt-0.5 font-bold">{{ $item['quiz']->questions_count }}</p>
                            </div>
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Submitted At', 'تم التسليم في') }}</p>
                                <p class="app-title mt-0.5 font-bold">
                                    <span dir="ltr" class="inline-block">{{ $item['attempt']?->submitted_at?->format('d/m h:i A') ?? '—' }}</span>
                                </p>
                            </div>
                            <div class="text-start">
                                <p class="app-muted text-xs font-semibold">{{ $t('Correct Answers', 'الإجابات الصحيحة') }}</p>
                                <p class="app-title mt-0.5 font-bold">
                                    @if ($canReveal)
                                        <span dir="ltr" class="inline-block">{{ $item['correct_count'] }}/{{ $item['quiz']->questions_count }}</span>
                                    @else
                                        <span>—</span>
                                    @endif
                                </p>
                            </div>
                            <div class="text-end col-span-2 sm:col-span-1">
                                <a href="{{ route('quizzes.result', [$subject, $item['quiz'], $item['attempt']]) }}"
                                   class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 rounded-xl bg-indigo-50 px-4 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-100 dark:bg-indigo-500/15 dark:text-indigo-300">
                                    <span>{{ $t('View Result', 'عرض النتيجة') }}</span>
                                    <i data-lucide="{{ $isAr ? 'arrow-left' : 'arrow-right' }}" class="h-3.5 w-3.5"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach

                {{-- Missed / Absent / Expired Incomplete Quizzes --}}
                @foreach ($missedOrAbsentQuizzes as $item)
                    @php
                        $isAbsent = ! empty($item['is_absent']);
                        $isInProgress = ! empty($item['is_in_progress']);
                    @endphp
                    <div class="surface-card rounded-2xl border border-slate-200 p-5 opacity-90 dark:border-slate-700 sm:p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="app-title text-lg font-black break-words">{{ $item['quiz']->title }}</h2>
                                <p class="app-muted mt-1 text-xs">
                                    {{ $t('Ended At:', 'انتهى في:') }}
                                    <span dir="ltr" class="inline-block">{{ $item['timing']?->end_time?->format('d/m h:i A') ?? '—' }}</span>
                                </p>
                            </div>
                            <span class="shrink-0 rounded-full px-3 py-1 text-xs font-black {{ $isAbsent ? 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-300' }}">
                                {{ $isAbsent ? $t('ABSENT', 'غائب') : ($isInProgress ? $t('INCOMPLETE', 'غير مكتمل') : $t('ENDED', 'فات الموعد')) }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="surface-card rounded-2xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700">
                <p class="app-muted text-base font-semibold">{{ $t('No quizzes available for this subject yet.', 'لا توجد كويزات متاحة لهذه المادة حتى الآن.') }}</p>
            </div>
        @endif
    </div>
@endsection

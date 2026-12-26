@extends('layouts.app')

@section('content')
@php
    $isAr = app()->getLocale() === 'ar';
    $stats = $dashboardStats ?? [
        'subjects_count' => $subjects->count(),
        'upcoming_quizzes_count' => (int) $upcomingQuizCounts->sum(),
        'completed_quizzes_count' => (int) $attemptCounts->sum(),
        'pending_assignments_count' => (int) $pendingAssignmentCounts->sum(),
    ];
@endphp
<div class="max-w-6xl mx-auto px-4 py-6 pb-40 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold app-title">
                {{ __('أهلاً،') }} <bdi>{{ $student->full_name }}</bdi>! 👋
            </h1>
            <p class="app-muted text-sm mt-1">
                {{ $isAr ? 'اختر المادة لمتابعة دروسك وواجباتك واختباراتك' : __('Choose a subject to continue your lessons, assignments, and quizzes.') }}
            </p>
        </div>
    </div>

    {{-- Quick Student KPI Summary --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 p-4 shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                <i data-lucide="book-open" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-xs font-semibold app-muted">{{ $isAr ? 'المواد المسجّلة' : __('Enrolled Subjects') }}</p>
                <p class="text-xl font-black app-title leading-tight">{{ $stats['subjects_count'] }}</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 p-4 shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
                <i data-lucide="bell-ring" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-xs font-semibold app-muted">{{ $isAr ? 'كويزات قادمة / متاحة' : __('Upcoming Quizzes') }}</p>
                <p class="text-xl font-black app-title leading-tight">{{ $stats['upcoming_quizzes_count'] }}</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 p-4 shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center shrink-0">
                <i data-lucide="check-circle-2" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-xs font-semibold app-muted">{{ $isAr ? 'كويزات مكتملة' : __('Completed Quizzes') }}</p>
                <p class="text-xl font-black app-title leading-tight">{{ $stats['completed_quizzes_count'] }}</p>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-100 dark:border-slate-700 p-4 shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 flex items-center justify-center shrink-0">
                <i data-lucide="clock" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-xs font-semibold app-muted">{{ $isAr ? 'واجبات معلقة' : __('Pending Assignments') }}</p>
                <p class="text-xl font-black app-title leading-tight">{{ $stats['pending_assignments_count'] }}</p>
            </div>
        </div>
    </div>

    {{-- Live / Upcoming Quiz Alert Banner (cached) --}}
    @if(!empty($quizNotification['count']) && !empty($quizNotification['next_quiz']))
        @php
            $nq = $quizNotification['next_quiz'];
            $startAt = $nq['start_time'] ? \Carbon\Carbon::parse($nq['start_time']) : null;
            $endAt = $nq['end_time'] ? \Carbon\Carbon::parse($nq['end_time']) : null;
        @endphp
        <div class="rounded-2xl border {{ $nq['is_live'] ? 'border-emerald-200 bg-emerald-50/90 dark:border-emerald-500/30 dark:bg-emerald-500/10' : 'border-amber-200 bg-amber-50/90 dark:border-amber-500/30 dark:bg-amber-500/10' }} p-4 sm:p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $nq['is_live'] ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white' }}">
                        <i data-lucide="bell-ring" class="h-5 w-5"></i>
                    </div>
                    <div>
                        <p class="text-sm font-black app-title">
                            {{ $nq['is_live'] ? __('يوجد كويز متاح الآن!') : __('تم إضافة كويز جديد قادم!') }}
                            <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[11px] font-bold text-white ms-1">{{ $quizNotification['count'] }}</span>
                        </p>
                        <p class="mt-1 text-xs font-semibold app-muted">
                            <bdi>{{ $nq['title'] }}</bdi> · <bdi>{{ $nq['subject_name'] }}</bdi>
                            @if($startAt)
                                · {{ __('الموعد:') }} <strong dir="ltr">{{ $startAt->format('d/m h:i A') }}</strong>
                            @endif
                            @if($endAt)
                                — <span dir="ltr">{{ $endAt->format('h:i A') }}</span>
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ route('student.quizzes.list', $nq['subject_id']) }}" class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-indigo-700">
                    <i data-lucide="clipboard-list" class="h-4 w-4"></i>
                    <span>{{ __('عرض الكويزات') }}</span>
                </a>
            </div>
        </div>
    @endif

    {{-- Section Title --}}
    <div class="flex items-center justify-between">
        <h2 class="text-lg font-extrabold app-title">
            {{ $isAr ? 'موادي الدراسية' : __('My Subjects') }}
        </h2>
    </div>

    {{-- Subjects Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($subjects as $subject)
            @php
                $takenCount   = $attemptCounts[$subject->id] ?? 0;
                $pendingCount = $pendingAssignmentCounts[$subject->id] ?? 0;
                $newQuizCount = $upcomingQuizCounts[$subject->id] ?? 0;
                $colors = ['from-indigo-600 to-violet-600', 'from-blue-600 to-indigo-700', 'from-emerald-500 to-teal-600', 'from-violet-600 to-purple-700', 'from-orange-500 to-amber-600', 'from-cyan-500 to-sky-600'];
                $color = $colors[$subject->id % count($colors)];
                $teacherName = $subject->teacher?->name ?? ($isAr ? 'غير محدد' : __('Unknown'));
            @endphp
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden hover:shadow-md transition-all group flex flex-col">
                {{-- Colored top bar --}}
                <div class="h-28 bg-gradient-to-r {{ $color }} p-5 flex flex-col justify-end relative">
                    @if($newQuizCount > 0)
                        <span class="absolute top-3 end-3 inline-flex items-center gap-1 rounded-full bg-rose-500 px-2.5 py-1 text-[10px] font-black text-white shadow">
                            <i data-lucide="bell" class="w-3 h-3"></i>
                            {{ $newQuizCount }} {{ $isAr ? 'كويز جديد' : __('new') }}
                        </span>
                    @endif
                    <h3 class="text-lg font-bold text-white leading-tight break-words">{{ $subject->name }}</h3>
                    <p class="text-white/85 text-xs mt-0.5">
                        {{ $isAr ? 'أ.' : __('Mr./Ms.') }} <bdi dir="auto">{{ $teacherName }}</bdi>
                    </p>
                </div>

                {{-- Stats row --}}
                <div class="px-5 py-3 border-b border-gray-50 dark:border-slate-700 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600 dark:text-slate-300">
                    <span class="inline-flex items-center gap-1 font-medium">
                        <i data-lucide="clipboard-check" class="w-3.5 h-3.5 text-emerald-500"></i>
                        {{ $takenCount }} {{ $isAr ? 'كويز مكتمل' : __('completed') }}
                    </span>
                    @if($pendingCount > 0)
                        <span class="inline-flex items-center gap-1 text-amber-600 dark:text-amber-400 font-semibold">
                            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                            {{ $pendingCount }} {{ $isAr ? 'واجب معلق' : __('pending') }}
                        </span>
                    @endif
                </div>

                {{-- Actions --}}
                <div class="p-4 mt-auto space-y-2">
                    <a href="{{ route('student.subjects.show', $subject) }}"
                       class="block w-full bg-indigo-600 text-white text-center py-2.5 rounded-xl text-sm font-bold hover:bg-indigo-700 transition">
                        {{ __('افتح المادة') }}
                    </a>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('student.quizzes.list', $subject) }}"
                           class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-slate-50 dark:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-600 transition">
                            <i data-lucide="clipboard-list" class="w-4 h-4 text-indigo-500 dark:text-indigo-300"></i>
                            <span>{{ __('كويزاتي') }}</span>
                        </a>
                        <a href="{{ route('student.assignments.index', $subject) }}"
                           class="inline-flex items-center justify-center gap-1.5 px-3 py-2 bg-slate-50 dark:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-600 transition">
                            <i data-lucide="file-text" class="w-4 h-4 text-amber-500 dark:text-amber-300"></i>
                            <span>{{ __('واجباتي') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white dark:bg-slate-800 rounded-2xl border-2 border-dashed border-gray-200 dark:border-slate-700 p-14 text-center">
                <div class="w-16 h-16 bg-indigo-50 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="book-open" class="w-8 h-8 text-indigo-400"></i>
                </div>
                <h3 class="text-lg font-semibold app-title mb-1">{{ __('مفيش مواد متاحة') }}</h3>
                <p class="app-muted text-sm">{{ __('تواصل مع المدرس عشان يضيفك على المادة.') }}</p>
            </div>
        @endforelse
    </div>

    <div class="h-40 md:hidden"></div>
</div>
@endsection

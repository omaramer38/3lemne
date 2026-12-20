@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-4 py-6 pb-40">

    {{-- Header --}}
    <div class="mb-8 flex items-center justify-between flex-wrap gap-3">
        <div>
            <h1 class="text-2xl font-extrabold app-title">
                {{ __('أهلاً،') }} {{ $student->full_name }}! 👋
            </h1>
            <p class="app-muted text-sm mt-1">{{ __('اختار المادة اللي عايز تشتغل عليها') }}</p>
        </div>
        <a href="{{ route('student.profile') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 text-sm font-semibold hover:bg-indigo-100 dark:hover:bg-indigo-500/20 transition">
            <i data-lucide="user-circle" class="w-4 h-4"></i>
            {{ __('بروفايلي') }}
        </a>
    </div>

    {{-- Live / Upcoming Quiz Alert Banner (Redis-cached) --}}
    @if(!empty($quizNotification['count']) && !empty($quizNotification['next_quiz']))
        @php
            $nq = $quizNotification['next_quiz'];
            $startAt = $nq['start_time'] ? \Carbon\Carbon::parse($nq['start_time']) : null;
            $endAt = $nq['end_time'] ? \Carbon\Carbon::parse($nq['end_time']) : null;
        @endphp
        <div class="mb-6 rounded-2xl border {{ $nq['is_live'] ? 'border-emerald-200 bg-emerald-50/90 dark:border-emerald-500/30 dark:bg-emerald-500/10' : 'border-amber-200 bg-amber-50/90 dark:border-amber-500/30 dark:bg-amber-500/10' }} p-4 sm:p-5">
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
                            {{ $nq['title'] }} · {{ $nq['subject_name'] }}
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

    {{-- Subjects Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($subjects as $subject)
            @php
                $takenCount   = $attemptCounts[$subject->id] ?? 0;
                $pendingCount = $pendingAssignmentCounts[$subject->id] ?? 0;
                $newQuizCount = $upcomingQuizCounts[$subject->id] ?? 0;
                $colors = ['from-blue-600 to-indigo-700', 'from-emerald-500 to-teal-600', 'from-violet-600 to-purple-700', 'from-orange-500 to-amber-600', 'from-rose-500 to-pink-600', 'from-cyan-500 to-sky-600'];
                $color = $colors[$subject->id % count($colors)];
            @endphp
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-700 overflow-hidden hover:shadow-md transition-all group">
                {{-- Colored top bar --}}
                <div class="h-28 bg-gradient-to-r {{ $color }} p-5 flex flex-col justify-end relative">
                    @if($newQuizCount > 0)
                        <span class="absolute top-3 left-3 inline-flex items-center gap-1 rounded-full bg-rose-500 px-2.5 py-1 text-[10px] font-black text-white shadow">
                            <i data-lucide="bell" class="w-3 h-3"></i>
                            {{ $newQuizCount }} {{ __('كويز جديد') }}
                        </span>
                    @endif
                    <h2 class="text-lg font-bold text-white leading-tight">{{ $subject->name }}</h2>
                    <p class="text-white/75 text-xs mt-0.5">{{ __('أ.') }} {{ $subject->teacher->name }}</p>
                </div>

                {{-- Stats row --}}
                <div class="px-5 py-3 border-b border-gray-50 dark:border-slate-700 flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                    <span class="inline-flex items-center gap-1">
                        <i data-lucide="clipboard-check" class="w-3.5 h-3.5 text-emerald-500"></i>
                        {{ $takenCount }} {{ __('كويز') }}
                    </span>
                    @if($pendingCount > 0)
                        <span class="inline-flex items-center gap-1 text-amber-600 dark:text-amber-400 font-semibold">
                            <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                            {{ $pendingCount }} {{ __('واجب معلق') }}
                        </span>
                    @endif
                </div>

                {{-- Actions --}}
                <div class="p-4 flex gap-2">
                    <a href="{{ route('student.subjects.show', $subject) }}"
                       class="flex-1 bg-indigo-600 text-white text-center py-2.5 rounded-xl text-sm font-semibold hover:bg-indigo-700 transition">
                        {{ __('افتح المادة') }}
                    </a>
                    <a href="{{ route('student.quizzes.list', $subject) }}"
                       class="px-3 bg-gray-50 dark:bg-slate-700 text-gray-600 dark:text-gray-300 text-center py-2.5 rounded-xl font-medium hover:bg-gray-100 dark:hover:bg-slate-600 transition"
                       title="{{ __('كويزاتي') }}">
                        <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                    </a>
                    <a href="{{ route('student.assignments.index', $subject) }}"
                       class="px-3 bg-gray-50 dark:bg-slate-700 text-gray-600 dark:text-gray-300 text-center py-2.5 rounded-xl font-medium hover:bg-gray-100 dark:hover:bg-slate-600 transition"
                       title="{{ __('واجباتي') }}">
                        <i data-lucide="file-text" class="w-5 h-5"></i>
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-gray-50 dark:bg-slate-800 rounded-2xl border-2 border-dashed border-gray-200 dark:border-slate-700 p-14 text-center">
                <div class="w-16 h-16 bg-gray-100 dark:bg-slate-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="book-open" class="w-8 h-8 text-gray-400"></i>
                </div>
                <h3 class="text-lg font-semibold app-title mb-1">{{ __('مفيش مواد متاحة') }}</h3>
                <p class="app-muted text-sm">{{ __('تواصل مع المدرس عشان يضيفك على المادة.') }}</p>
            </div>
        @endforelse
    </div>

    <div class="h-40 md:hidden"></div>
</div>
@endsection
